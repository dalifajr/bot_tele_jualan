<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\Product;
use App\Models\User;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    /**
     * Display the chat dashboard.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $selectedContactId = $request->query('contact_id');
        $selectedContact = null;

        // Get list of recent contacts
        // A contact is someone who has sent/received messages from/to Auth::id()
        $sentMessageUserIds = ChatMessage::where('sender_id', $user->id)
            ->pluck('receiver_id')
            ->toArray();

        $receivedMessageUserIds = ChatMessage::where('receiver_id', $user->id)
            ->pluck('sender_id')
            ->toArray();

        $contactIds = array_unique(array_merge($sentMessageUserIds, $receivedMessageUserIds));

        // If a specific contact_id was requested but not in history, append it
        if ($selectedContactId && (int)$selectedContactId !== (int)$user->id && !in_array($selectedContactId, $contactIds)) {
            $contactIds[] = $selectedContactId;
        }

        // Fetch user profiles for these contacts
        $contacts = User::whereIn('id', $contactIds)
            ->where('id', '!=', $user->id)
            ->get()
            ->map(function ($contact) use ($user) {
                // Get last message
                $lastMsg = ChatMessage::with('product')
                    ->where(function ($query) use ($user, $contact) {
                        $query->where('sender_id', $user->id)->where('receiver_id', $contact->id);
                    })
                    ->orWhere(function ($query) use ($user, $contact) {
                        $query->where('sender_id', $contact->id)->where('receiver_id', $user->id);
                    })
                    ->orderBy('created_at', 'desc')
                    ->orderBy('id', 'desc')
                    ->first();

                // Get unread count
                $unreadCount = ChatMessage::where('sender_id', $contact->id)
                    ->where('receiver_id', $user->id)
                    ->where('is_read', false)
                    ->count();

                $contact->last_message = $lastMsg ? $this->buildMessagePreview($lastMsg) : null;
                $contact->last_message_time = $lastMsg ? $lastMsg->created_at : null;
                $contact->unread_count = $unreadCount;
                return $contact;
            })
            ->sortByDesc('last_message_time');

        if ($selectedContactId && (int)$selectedContactId !== (int)$user->id) {
            $selectedContact = User::find($selectedContactId);
        }

        $mentionedProduct = null;
        $requestedProductId = $request->query('product_id');
        if ($selectedContact && $requestedProductId && is_numeric($requestedProductId)) {
            $mentionedProduct = Product::find((int) $requestedProductId);
        }

        return view('chat.index', compact('contacts', 'selectedContact', 'mentionedProduct'));
    }

    /**
     * Fetch message history between logged-in user and specified contact.
     */
    public function fetchMessages($contactId)
    {
        $user = Auth::user();
        
        // Mark received messages from this contact as read
        $markedRead = ChatMessage::where('sender_id', $contactId)
            ->where('receiver_id', $user->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        if ($markedRead > 0) {
            \Illuminate\Support\Facades\Cache::forget('nav:badges:u:' . $user->id . ':r:' . $user->role);
        }

        $messages = ChatMessage::with([
                'sender:id,full_name,username',
                'product',
                'replyTo.sender:id,full_name,username',
                'replyTo.product',
            ])
            ->where(function ($query) use ($user, $contactId) {
                $query->where('sender_id', $user->id)->where('receiver_id', $contactId);
            })
            ->orWhere(function ($query) use ($user, $contactId) {
                $query->where('sender_id', $contactId)->where('receiver_id', $user->id);
            })
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $contact = User::find($contactId);
        $contactPayload = null;
        if ($contact) {
            $contactName = $contact->full_name ?? $contact->username;
            $contactPayload = [
                'id' => (int) $contact->id,
                'name' => $contactName,
                'role_label' => $contact->role === 'admin' ? 'Administrator' : ($contact->role === 'seller' ? 'Seller' : 'Customer'),
                'avatar_url' => $contact->avatar ? \Illuminate\Support\Facades\Storage::url($contact->avatar) : null,
                'initial' => strtoupper(substr((string) $contactName, 0, 1)),
                'is_online' => $contact->isOnline(),
                'last_active_label' => $contact->last_active_label,
            ];
        }

        return response()->json([
            'success' => true,
            'contact' => $contactPayload,
            'contact_online' => $contact ? $contact->isOnline() : false,
            'contact_last_active' => $contact ? $contact->last_active_label : 'Offline',
            'messages' => $messages->map(fn (ChatMessage $msg) => $this->formatMessagePayload($msg, (int) $user->id))->values(),
        ]);
    }

    /**
     * Send a new chat message.
     */
    public function sendMessage(Request $request)
    {
        $authId = (int) Auth::id();

        $request->validate([
            'receiver_id' => 'required|integer|exists:users,id|not_in:' . $authId,
            'message' => 'required_without_all:attachment,product_id|nullable|string|max:5000',
            'attachment' => 'nullable|file|mimes:jpeg,png,jpg,gif,mp4,mov,avi,webm|max:102400',
            'product_id' => 'nullable|integer|exists:products,id',
            'reply_to_message_id' => 'nullable|integer|exists:chat_messages,id',
        ], [
            'receiver_id.not_in' => 'Tidak dapat mengirim pesan ke diri sendiri.',
            'message.required_without_all' => 'Pesan, lampiran, atau produk harus diisi.',
            'attachment.max' => 'Ukuran maksimal lampiran adalah 100MB.',
            'attachment.mimes' => 'Format lampiran yang didukung: foto atau video.',
        ]);

        $receiverId = (int) $request->input('receiver_id');
        $productId = $request->filled('product_id') ? (int) $request->input('product_id') : null;
        $replyToId = $request->filled('reply_to_message_id') ? (int) $request->input('reply_to_message_id') : null;

        // Strict thread-ownership validation to prevent cross-conversation IDOR on reply_to_message_id
        if ($replyToId !== null) {
            $replyTarget = ChatMessage::find($replyToId);
            $belongsToThread = $replyTarget && (
                ((int) $replyTarget->sender_id === $authId && (int) $replyTarget->receiver_id === $receiverId) ||
                ((int) $replyTarget->sender_id === $receiverId && (int) $replyTarget->receiver_id === $authId)
            );
            if (!$belongsToThread) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pesan yang dibalas tidak ditemukan dalam percakapan ini.',
                ], 422);
            }
        }

        $attachmentPath = null;
        $attachmentType = null;

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $attachmentPath = $file->store('chat_attachments', 'public');
            $mime = $file->getMimeType();
            $attachmentType = str_starts_with($mime, 'video/') ? 'video' : 'image';
        }

        $msg = ChatMessage::create([
            'sender_id' => $authId,
            'receiver_id' => $receiverId,
            'message' => $request->input('message'),
            'attachment_path' => $attachmentPath,
            'attachment_type' => $attachmentType,
            'product_id' => $productId,
            'reply_to_message_id' => $replyToId,
            'is_read' => false,
        ]);

        $msg->load([
            'sender:id,full_name,username',
            'product',
            'replyTo.sender:id,full_name,username',
            'replyTo.product',
        ]);

        // Notify receiver
        $receiver = User::find($receiverId);
        if ($receiver) {
            $senderName = Auth::user()->full_name ?? Auth::user()->username;
            $productName = $msg->product ? $msg->product->name : null;
            $receiver->notify(new \App\Notifications\NewChatMessageNotification(
                $msg->message,
                $senderName,
                $authId,
                $productName
            ));

            // Send telegram notification if connected
            if ($receiver->telegram_id) {
                \App\Services\TelegramService::notifyUserNewChatMessage($receiver, Auth::user(), $msg);
            }
        }

        return response()->json([
            'success' => true,
            'message' => $this->formatMessagePayload($msg, $authId),
        ]);
    }

    /**
     * Build a human-readable single-line preview for sidebar contacts and reply snippets.
     */
    private function buildMessagePreview(?ChatMessage $msg): string
    {
        if (!$msg) {
            return '';
        }

        $text = trim((string) ($msg->message ?? ''));
        if ($text !== '') {
            return $text;
        }

        if ($msg->product) {
            return '📦 ' . $msg->product->name;
        }

        if ($msg->attachment_path) {
            return $msg->attachment_type === 'video' ? '🎬 Video' : '📷 Foto';
        }

        return '';
    }

    /**
     * Standardize JSON payload for a chat message (including mentioned product & replied message).
     */
    private function formatMessagePayload(ChatMessage $msg, int $authUserId): array
    {
        $productPayload = null;
        if ($msg->product) {
            $isDeleted = method_exists($msg->product, 'trashed') && $msg->product->trashed();
            $productPayload = [
                'id' => $msg->product->id,
                'name' => $msg->product->name,
                'formatted_price' => $msg->product->formatted_price,
                'image_url' => $msg->product->image_url,
                'url' => $isDeleted ? null : route('catalog.show', $msg->product->id),
                'is_deleted' => $isDeleted,
            ];
        }

        $replyPayload = null;
        if ($msg->replyTo) {
            $replyMsg = $msg->replyTo;
            $replyPayload = [
                'id' => $replyMsg->id,
                'sender_name' => $replyMsg->sender
                    ? ($replyMsg->sender->full_name ?? $replyMsg->sender->username ?? 'User')
                    : 'User',
                'is_mine' => (int) $replyMsg->sender_id === $authUserId,
                'snippet' => Str::limit($this->buildMessagePreview($replyMsg), 120),
                'has_attachment' => (bool) $replyMsg->attachment_path,
                'attachment_type' => $replyMsg->attachment_type,
                'product_name' => $replyMsg->product ? $replyMsg->product->name : null,
            ];
        }

        return [
            'id' => $msg->id,
            'message' => (string) ($msg->message ?? ''),
            'attachment_path' => $msg->attachment_path ? asset('storage/' . $msg->attachment_path) : null,
            'attachment_type' => $msg->attachment_type,
            'is_read' => (bool) $msg->is_read,
            'is_mine' => (int) $msg->sender_id === $authUserId,
            'sender_name' => $msg->sender
                ? ($msg->sender->full_name ?? $msg->sender->username ?? 'User')
                : 'User',
            'time' => $msg->created_at ? $msg->created_at->format('H:i') : '',
            'product' => $productPayload,
            'reply_to' => $replyPayload,
        ];
    }

    /**
     * Search eligible users to start chat with.
     */
    public function searchUsers(Request $request)
    {
        try {
            $search = $request->query('q', '');
            $user = Auth::user();

            $limit = $search === '' ? 100 : 20;

            if ($user->role === 'admin') {
                // Admin can search all users except themselves
                $users = User::where('id', '!=', $user->id)
                    ->where(function ($query) use ($search) {
                        $query->where('username', 'like', "%{$search}%")
                            ->orWhere('full_name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->limit($limit)
                    ->get(['id', 'username', 'full_name', 'role']);
            } elseif ($user->role === 'seller') {
                // Seller can search admins, and customers who bought their products
                $adminIds = User::where('role', 'admin')->pluck('id')->toArray();
                
                $customerIds = Order::whereHas('items.product', function ($query) use ($user) {
                    $query->where('creator_id', $user->id);
                })
                ->pluck('customer_id')
                ->unique()
                ->toArray();
                
                $eligibleIds = array_unique(array_merge($adminIds, $customerIds));

                $users = User::whereIn('id', $eligibleIds)
                    ->where('id', '!=', $user->id)
                    ->where(function ($query) use ($search) {
                        $query->where('username', 'like', "%{$search}%")
                            ->orWhere('full_name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->limit($limit)
                    ->get(['id', 'username', 'full_name', 'role']);
            } else {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }

            return response()->json([
                'success' => true,
                'users' => $users->map(function ($u) {
                    return [
                        'id' => $u->id,
                        'name' => $u->full_name ?? $u->username,
                        'username' => $u->username,
                        'role' => $u->role
                    ];
                })
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("searchUsers failed: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
