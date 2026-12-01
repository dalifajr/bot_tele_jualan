<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $userId = Auth::id();
        $status = $request->query('status');
        $search = trim((string)$request->query('search'));

        $query = Order::where('customer_id', $userId)->with(['items.product.creator', 'stockUnits'])->orderByDesc('id');

        // Status Filtering (Simplified Categories)
        if ($status === 'pending_payment') {
            $query->where('status', 'pending_payment');
        } elseif ($status === 'delivered') {
            $query->whereIn('status', ['delivered', 'paid']);
        } elseif ($status === 'cancelled_expired' || $status === 'cancelled') {
            $query->whereIn('status', ['cancelled', 'expired']);
        } elseif ($status && in_array($status, ['paid', 'expired'])) {
            $query->where('status', $status);
        }

        // Search by Product Name, Order Reference, and Nominal
        if ($search !== '') {
            $cleanNominal = preg_replace('/[^0-9]/', '', $search);
            $query->where(function ($q) use ($search, $cleanNominal) {
                $q->where('order_ref', 'like', "%{$search}%")
                  ->orWhereHas('items.product', function ($pq) use ($search) {
                      $pq->where('name', 'like', "%{$search}%");
                  });

                if (!empty($cleanNominal) && is_numeric($cleanNominal)) {
                    $q->orWhere('total_amount', (int)$cleanNominal)
                      ->orWhere('subtotal', (int)$cleanNominal);
                }
            });
        }

        $orders = $query->paginate(12)->withQueryString();

        return view('orders.index', compact('orders', 'status', 'search'));
    }

    protected function findAuthorizedOrder(Request $request, $id, array $with = []): Order
    {
        $order = Order::with(array_unique(array_merge($with, ['customer', 'items.product'])))
            ->where(function ($q) use ($id) {
                $q->where('id', $id)->orWhere('order_ref', $id);
            })
            ->firstOrFail();

        $user = Auth::user();
        if (!$user) {
            abort(404);
        }

        $isOwner = (int) $order->customer_id === (int) $user->id;
        $isAdmin = $user->role === 'admin';
        $hasValidToken = $order->verifyTelegramAccessToken($request->query('token'));
        $isSameTelegramUser = !empty($user->telegram_id) && (
            (string) $user->telegram_id === (string) $order->checkout_chat_id ||
            (string) $user->telegram_id === (string) optional($order->customer)->telegram_id
        );
        $isSellerOfOrder = $user->role === 'seller' && $order->items->contains(function ($item) use ($user) {
            return optional($item->product)->creator_id && (int) $item->product->creator_id === (int) $user->id;
        });

        if (!$isOwner && !$isAdmin && !$hasValidToken && !$isSameTelegramUser && !$isSellerOfOrder) {
            abort(404);
        }

        return $order;
    }

    public function show(Request $request, $id)
    {
        $order = $this->findAuthorizedOrder($request, $id, [
            'items.product.creator',
            'stockUnits.product',
            'complaintCase',
            'complaints.product',
            'complaints.seller',
            'complaints.orderItem',
            'vpnAccounts.vpnServer',
        ]);

        return view('orders.show', compact('order'));
    }

    public function cancel(Request $request, $id, \App\Services\OrderService $orderService)
    {
        $order = $this->findAuthorizedOrder($request, $id);

        try {
            $orderService->cancelOrder($order, 'cancelled_by_customer', Auth::id());
            return redirect()->back()->with('success', __('Pesanan berhasil dibatalkan.'));
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal membatalkan pesanan: ' . $e->getMessage());
        }
    }

    public function submitComplaint(Request $request, $id)
    {
        $order = $this->findAuthorizedOrder($request, $id, ['items.product.creator', 'complaints']);

        if ($order->status !== 'delivered') {
            return redirect()->back()->with('error', __('Komplain hanya dapat diajukan untuk pesanan yang sudah selesai (delivered).'));
        }

        // Resolve targeted OrderItem (required for multi-item orders; defaults to first item for single-item orders)
        $requestedItemId = $request->input('order_item_id');
        if ($requestedItemId) {
            $targetItem = $order->items->firstWhere('id', (int) $requestedItemId);
            if (!$targetItem) {
                return redirect()->back()->with('error', __('Item produk yang dipilih tidak ditemukan dalam pesanan ini.'));
            }
        } elseif ($order->items->count() === 1) {
            $targetItem = $order->items->first();
        } else {
            return redirect()->back()->with('error', __('Silakan pilih produk spesifik yang ingin dikomplain.'));
        }

        // Prevent duplicate complaint for the same item (or legacy unscoped complaint on single-item order)
        $existingForItem = $order->complaints->first(function ($cmp) use ($targetItem, $order) {
            if ($cmp->order_item_id) {
                return (int) $cmp->order_item_id === (int) $targetItem->id;
            }
            if ($cmp->product_id) {
                return (int) $cmp->product_id === (int) $targetItem->product_id;
            }
            return $order->items->count() === 1;
        });

        if ($existingForItem) {
            return redirect()->back()->with('error', __('Klaim garansi / komplain untuk produk ini sudah pernah diajukan.'));
        }

        if (!$order->isWarrantyActiveForItem($targetItem)) {
            return redirect()->back()->with('error', __('Garansi toko untuk produk ini telah kedaluwarsa atau tidak berlaku.'));
        }

        $request->validate([
            'order_item_id' => 'nullable|integer',
            'complaint_text' => 'required|string|min:10|max:1000',
            'attachment' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:10240',
        ], [
            'complaint_text.required' => 'Deskripsi keluhan wajib diisi.',
            'complaint_text.min' => 'Deskripsi keluhan minimal 10 karakter.',
            'complaint_text.max' => 'Deskripsi keluhan maksimal 1000 karakter.',
            'attachment.image' => 'Lampiran harus berupa gambar.',
            'attachment.mimes' => 'Lampiran harus berformat jpeg, png, jpg, atau gif.',
            'attachment.max' => 'Ukuran gambar maksimal 10MB.',
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $extension = $file->getClientOriginalExtension();
            // Force random filename to prevent arbitrary file upload bypass
            $filename = \Illuminate\Support\Str::random(40) . '.' . $extension;
            $attachmentPath = $file->storeAs('complaints', $filename, 'public');
        }

        $complaintRef = 'CMP-' . date('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(4));
        $targetProductId = $targetItem->product_id;
        $targetSellerId = $targetItem->product?->creator_id;

        $complaint = \App\Models\ComplaintCase::create([
            'complaint_ref' => $complaintRef,
            'customer_id' => Auth::id(),
            'customer_telegram_id' => Auth::user()->telegram_id ?: 0,
            'customer_username_snapshot' => Auth::user()->username,
            'order_id' => $order->id,
            'order_item_id' => $targetItem->id,
            'product_id' => $targetProductId,
            'seller_id' => $targetSellerId,
            'order_ref_snapshot' => $order->order_ref,
            'order_created_at_snapshot' => $order->created_at,
            'complaint_text' => $request->complaint_text,
            'attachment_path' => $attachmentPath,
            'status' => 'new',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        \App\Services\TelegramService::notifySellerNewComplaint($complaint);

        // Notify ONLY the specific seller who owns the complained product (avoid duplicate if owner is admin)
        $notifiedUserIds = [];
        if ($targetSellerId) {
            $seller = \App\Models\User::find($targetSellerId);
            if ($seller) {
                $seller->notify(new \App\Notifications\ComplaintNotification($complaint, 'new'));
                $notifiedUserIds[] = (int) $seller->id;
            }
        }
        
        // Notify admins (skip if already notified as product owner)
        \App\Models\User::where('role', 'admin')->get()->each(function ($admin) use ($complaint, &$notifiedUserIds) {
            if (!in_array((int) $admin->id, $notifiedUserIds, true)) {
                $admin->notify(new \App\Notifications\ComplaintNotification($complaint, 'new'));
                $notifiedUserIds[] = (int) $admin->id;
            }
        });

        \App\Http\View\Composers\NavigationBadgeComposer::clearComplaintBadges((int) $complaint->customer_id, $targetSellerId ? (int) $targetSellerId : null);

        return redirect()->back()->with('success', __('Komplain / klaim garansi berhasil diajukan. Kami akan segera meninjau keluhan Anda.'));
    }
}
