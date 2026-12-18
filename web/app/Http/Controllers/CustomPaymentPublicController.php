<?php

namespace App\Http\Controllers;

use App\Models\CustomPayment;
use App\Services\CustomPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomPaymentPublicController extends Controller
{
    public function __construct(
        protected CustomPaymentService $customPaymentService
    ) {}

    /**
     * Public & authenticated checkout/receipt view for a Custom Payment invoice via unguessable token.
     * Intentionally never exposes admin_notes, listener_payload, or customer contact/email.
     */
    public function show(string $token)
    {
        $invoice = CustomPayment::with(['customer:id,username,full_name'])
            ->where('public_token', $token)
            ->firstOrFail();

        if ($invoice->isPending() && $invoice->expires_at && $invoice->expires_at->isPast()) {
            $invoice->update(['status' => CustomPayment::STATUS_EXPIRED]);
            $invoice->refresh();
        }

        $qris = $invoice->isPending()
            ? $this->customPaymentService->buildQrisData($invoice)
            : ['configured' => false, 'dynamic_payload' => null, 'error' => null, 'bank_info' => ''];

        // Privacy-safe recipient label for public view
        $recipientLabel = null;
        if ($invoice->customer) {
            $recipientLabel = $invoice->customer->display_name
                ?: ($invoice->customer->full_name ?: $invoice->customer->username);
        } elseif (!empty($invoice->recipient_name)) {
            $recipientLabel = (string) $invoice->recipient_name;
        }

        $remainingSeconds = ($invoice->isPending() && $invoice->expires_at)
            ? max(0, (int) now()->diffInSeconds($invoice->expires_at, false))
            : null;

        return response()
            ->view('custom_payments.public', [
                'invoice' => $invoice,
                'qris' => $qris,
                'recipientLabel' => $recipientLabel,
                'remainingSeconds' => $remainingSeconds,
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * Lightweight JSON polling endpoint for live auto-paid transition on /pay/{token}.
     */
    public function status(string $token)
    {
        $invoice = CustomPayment::where('public_token', $token)->firstOrFail();

        if ($invoice->isPending() && $invoice->expires_at && $invoice->expires_at->isPast()) {
            $invoice->update(['status' => CustomPayment::STATUS_EXPIRED]);
            $invoice->refresh();
        }

        $remainingSeconds = ($invoice->isPending() && $invoice->expires_at)
            ? max(0, (int) now()->diffInSeconds($invoice->expires_at, false))
            : null;

        return response()
            ->json([
                'invoice_ref' => $invoice->invoice_ref,
                'status' => $invoice->status,
                'total_pay' => (int) $invoice->total_pay,
                'paid_at_formatted' => $invoice->paid_at ? ($invoice->paid_at->format('d M Y, H:i') . ' WIB') : null,
                'verified_source_label' => $invoice->isPaid() ? $invoice->verified_source_label : null,
                'remaining_seconds' => $remainingSeconds,
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    /**
     * Authenticated customer portal: "Tagihan Saya" (/bills).
     */
    public function customerIndex(Request $request)
    {
        $user = Auth::user();
        $this->customPaymentService->expireOverdueInvoices((int) $user->id);

        $status = (string) $request->query('status', 'all');
        $query = CustomPayment::where('customer_id', $user->id)
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('id');

        if (in_array($status, [
            CustomPayment::STATUS_PENDING,
            CustomPayment::STATUS_PAID,
            CustomPayment::STATUS_EXPIRED,
            CustomPayment::STATUS_CANCELLED,
        ], true)) {
            $query->where('status', $status);
        } else {
            $status = 'all';
        }

        $invoices = $query->paginate(10)->withQueryString();

        $summary = [
            'pending_count' => CustomPayment::where('customer_id', $user->id)
                ->where('status', CustomPayment::STATUS_PENDING)
                ->count(),
            'pending_total' => (int) CustomPayment::where('customer_id', $user->id)
                ->where('status', CustomPayment::STATUS_PENDING)
                ->sum('total_pay'),
            'paid_count' => CustomPayment::where('customer_id', $user->id)
                ->where('status', CustomPayment::STATUS_PAID)
                ->count(),
            'paid_total' => (int) CustomPayment::where('customer_id', $user->id)
                ->where('status', CustomPayment::STATUS_PAID)
                ->sum('total_pay'),
        ];

        return view('custom_payments.customer_index', compact('invoices', 'summary', 'status'));
    }
}
