<?php

namespace App\Http\Controllers;

use App\Models\ComplaintCase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ComplaintController extends Controller
{
    public function index()
    {
        $complaints = ComplaintCase::where('customer_id', Auth::id())
            ->with(['product', 'orderItem.product', 'order.items.product'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);
            
        return view('complaints.index', compact('complaints'));
    }

    public function show($id)
    {
        $complaint = ComplaintCase::where('customer_id', Auth::id())
            ->with(['product', 'seller', 'orderItem.product', 'order.items.product', 'order.stockUnits'])
            ->findOrFail($id);
            
        return view('complaints.show', compact('complaint'));
    }

    public function reopen($id)
    {
        $complaint = ComplaintCase::where('customer_id', Auth::id())
            ->with(['product.creator', 'seller', 'orderItem.product.creator', 'order.items.product.creator'])
            ->findOrFail($id);
        
        if (!in_array($complaint->status, ['done', 'rejected', 'refund_requested'])) {
            return redirect()->back()->with('error', __('Komplain belum ditutup atau diselesaikan.'));
        }

        if ($complaint->reopen_count >= 3) {
            return redirect()->back()->with('error', __('Batas maksimal pembukaan ulang (3 kali) telah tercapai.'));
        }

        $targetItem = $complaint->resolveTargetOrderItem();
        $isWarrantyActive = $complaint->order
            ? ($targetItem ? $complaint->order->isWarrantyActiveForItem($targetItem) : $complaint->order->is_warranty_active)
            : false;

        if (!$isWarrantyActive) {
            return redirect()->back()->with('error', __('Garansi toko untuk pesanan ini telah kedaluwarsa sehingga komplain tidak dapat dibuka kembali.'));
        }

        $complaint->update([
            'status' => 'review',
            'reopen_count' => $complaint->reopen_count + 1,
            'closed_at' => null,
            'updated_at' => now(),
        ]);

        \Illuminate\Support\Facades\DB::table('audit_logs')->insert([
            'action' => 'customer_reopen_complaint',
            'actor_id' => Auth::id(),
            'entity_type' => 'complaint_case',
            'entity_id' => $complaint->id,
            'detail' => "Reopened complaint #{$complaint->complaint_ref} (Attempt: {$complaint->reopen_count})",
            'created_at' => now(),
        ]);

        // Notify the exact target seller (multi-seller safe, no duplicate if owner is admin)
        $targetSeller = $complaint->resolveTargetSeller();
        $message = "Pelanggan membuka kembali (reopen) komplain {$complaint->complaint_ref}";
        $notifiedUserIds = [];
        if ($targetSeller) {
            $targetSeller->notify(new \App\Notifications\ComplaintNotification($complaint, 'reopen', $message));
            $notifiedUserIds[] = (int) $targetSeller->id;

            // Notify seller via Telegram
            if ($targetSeller->telegram_id) {
                \App\Services\TelegramService::notifySellerComplaintReopened($complaint, $targetSeller);
            }
        }
        
        // Notify admins (skip if already notified as product owner)
        \App\Models\User::where('role', 'admin')->get()->each(function ($admin) use ($complaint, $message, &$notifiedUserIds) {
            if (!in_array((int) $admin->id, $notifiedUserIds, true)) {
                $admin->notify(new \App\Notifications\ComplaintNotification($complaint, 'reopen', $message));
                $notifiedUserIds[] = (int) $admin->id;
            }
        });

        \App\Http\View\Composers\NavigationBadgeComposer::clearComplaintBadges((int) $complaint->customer_id, $targetSeller ? (int) $targetSeller->id : null);

        return redirect()->route('customer.complaints.show', $complaint->id)->with('success', __('Komplain berhasil dibuka kembali dan sedang ditinjau ulang oleh penjual.'));
    }
}
