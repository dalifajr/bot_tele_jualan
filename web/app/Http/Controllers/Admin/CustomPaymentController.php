<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BotSetting;
use App\Models\CustomPayment;
use App\Models\User;
use App\Services\CustomPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomPaymentController extends Controller
{
    public function __construct(
        protected CustomPaymentService $customPaymentService
    ) {}

    public function index(Request $request)
    {
        $this->customPaymentService->expireOverdueInvoices();

        $status = (string) $request->query('status', 'all');
        $target = (string) $request->query('target', 'all');
        $q = trim((string) $request->query('q', ''));

        $query = CustomPayment::with(['customer:id,username,full_name,email,telegram_id,role', 'creator:id,username,full_name', 'verifier:id,username,full_name'])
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

        if ($target === 'customer') {
            $query->whereNotNull('customer_id');
        } elseif ($target === 'guest') {
            $query->whereNull('customer_id');
        } else {
            $target = 'all';
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('invoice_ref', 'like', "%{$q}%")
                    ->orWhere('title', 'like', "%{$q}%")
                    ->orWhere('recipient_name', 'like', "%{$q}%")
                    ->orWhere('recipient_contact', 'like', "%{$q}%")
                    ->orWhere('notes', 'like', "%{$q}%")
                    ->orWhereHas('customer', function ($cq) use ($q) {
                        $cq->where('username', 'like', "%{$q}%")
                            ->orWhere('full_name', 'like', "%{$q}%")
                            ->orWhere('email', 'like', "%{$q}%");
                    });

                $numeric = preg_replace('/\D+/', '', $q);
                if ($numeric !== '' && ctype_digit($numeric)) {
                    $sub->orWhere('total_pay', (int) $numeric)
                        ->orWhere('amount', (int) $numeric);
                }
            });
        }

        $invoices = $query->paginate(12)->withQueryString();

        $stats = [
            'pending_count' => CustomPayment::where('status', CustomPayment::STATUS_PENDING)->count(),
            'pending_amount' => (int) CustomPayment::where('status', CustomPayment::STATUS_PENDING)->sum('total_pay'),
            'paid_count' => CustomPayment::where('status', CustomPayment::STATUS_PAID)->count(),
            'paid_auto_count' => CustomPayment::where('status', CustomPayment::STATUS_PAID)
                ->where('verified_source', 'like', 'ANDROID_LISTENER:%')
                ->count(),
            'paid_amount' => (int) CustomPayment::where('status', CustomPayment::STATUS_PAID)->sum('total_pay'),
            'paid_month_amount' => (int) CustomPayment::where('status', CustomPayment::STATUS_PAID)
                ->where('paid_at', '>=', now()->startOfMonth())
                ->sum('total_pay'),
            'inactive_count' => CustomPayment::whereIn('status', [
                CustomPayment::STATUS_EXPIRED,
                CustomPayment::STATUS_CANCELLED,
            ])->count(),
        ];

        $qrisStatic = trim((string) (BotSetting::where('key', 'qris_static_payload')->value('value') ?? ''));
        $qrisConfigured = $qrisStatic !== '';
        $dbListenerSecret = trim((string) (BotSetting::where('key', 'listener_shared_secret')->value('value') ?? ''));
        $envListenerSecret = trim((string) (config('services.listener.secret') ?: env('LISTENER_SHARED_SECRET', '')));
        $listenerSecretConfigured = ($dbListenerSecret !== '' && $dbListenerSecret !== 'change-me')
            || ($envListenerSecret !== '' && $envListenerSecret !== 'change-me');

        return view('admin.custom_payments.index', compact(
            'invoices',
            'stats',
            'status',
            'target',
            'q',
            'qrisConfigured',
            'listenerSecretConfigured'
        ));
    }

    /**
     * Lightweight JSON customer search for linking an invoice to a website customer.
     */
    public function searchCustomers(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $usersQuery = User::query()
            ->select(['id', 'username', 'full_name', 'email', 'telegram_id', 'role'])
            ->orderByDesc('id');

        if ($q !== '') {
            $usersQuery->where(function ($sub) use ($q) {
                $sub->where('username', 'like', "%{$q}%")
                    ->orWhere('full_name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('telegram_id', 'like', "%{$q}%");
                if (ctype_digit($q)) {
                    $sub->orWhere('id', (int) $q);
                }
            });
        }

        $items = $usersQuery->limit(15)->get()->map(function (User $u) {
            $name = $u->display_name ?: ($u->full_name ?: ($u->username ?: ('User #' . $u->id)));
            return [
                'id' => $u->id,
                'name' => $name,
                'username' => $u->username,
                'email' => $u->email,
                'role' => $u->role,
                'has_telegram' => !empty($u->telegram_id),
            ];
        })->values();

        return response()->json(['items' => $items]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:160'],
            'amount' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'target_mode' => ['nullable', 'in:customer,guest'],
            'customer_id' => ['nullable', 'integer', 'exists:users,id'],
            'recipient_name' => ['nullable', 'string', 'max:120'],
            'recipient_contact' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
            'use_unique_code' => ['nullable', 'boolean'],
            'expiry_minutes' => ['nullable', 'integer', 'min:0', 'max:43200'],
            'notify_customer' => ['nullable', 'boolean'],
        ], [
            'title.required' => __('Judul transaksi wajib diisi.'),
            'amount.required' => __('Nominal tagihan wajib diisi.'),
            'amount.min' => __('Nominal tagihan minimal Rp 1.000.'),
            'customer_id.exists' => __('Customer website yang dipilih tidak ditemukan.'),
        ]);

        $targetMode = (string) ($validated['target_mode'] ?? (!empty($validated['customer_id']) ? 'customer' : 'guest'));
        if ($targetMode === 'customer' && empty($validated['customer_id'])) {
            $msg = __('Silakan pilih customer website terlebih dahulu atau ubah mode ke Link Publik (Guest).');
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['status' => 'error', 'message' => $msg, 'errors' => ['customer_id' => [$msg]]], 422);
            }
            return back()->withErrors(['customer_id' => $msg])->withInput();
        }

        if ($targetMode === 'guest') {
            $validated['customer_id'] = null;
        }

        $validated['use_unique_code'] = $request->has('use_unique_code')
            ? $request->boolean('use_unique_code')
            : true;
        $validated['notify_customer'] = $request->has('notify_customer')
            ? $request->boolean('notify_customer')
            : true;

        try {
            $invoice = $this->customPaymentService->createInvoice(Auth::user(), $validated);
            $qris = $this->customPaymentService->buildQrisData($invoice);
        } catch (\Throwable $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $e->getMessage(),
                ], 422);
            }
            return back()->with('error', $e->getMessage())->withInput();
        }

        $payload = $this->serializeInvoiceForAdmin($invoice, $qris);
        $message = __('Tagihan :ref berhasil dibuat (Total: Rp :total).', [
            'ref' => $invoice->invoice_ref,
            'total' => number_format((int) $invoice->total_pay, 0, ',', '.'),
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'ok',
                'message' => $message,
                'invoice' => $payload,
                'refresh_islands' => ['custom-payments-kpi', 'custom-payments-list'],
            ], 201);
        }

        return redirect()->route('admin.custom-payments.index')->with('success', $message);
    }

    public function showJson(int $id)
    {
        $invoice = CustomPayment::with(['customer:id,username,full_name,email,telegram_id,role', 'creator:id,username,full_name', 'verifier:id,username,full_name'])
            ->findOrFail($id);

        if ($invoice->isPending() && $invoice->expires_at && $invoice->expires_at->isPast()) {
            $invoice->update(['status' => CustomPayment::STATUS_EXPIRED]);
            $invoice->refresh();
        }

        $qris = $invoice->isPending()
            ? $this->customPaymentService->buildQrisData($invoice)
            : ['configured' => false, 'dynamic_payload' => null, 'error' => null, 'bank_info' => ''];

        return response()->json([
            'status' => 'ok',
            'invoice' => $this->serializeInvoiceForAdmin($invoice, $qris),
        ]);
    }

    public function confirm(Request $request, int $id)
    {
        try {
            $invoice = $this->customPaymentService->confirmPayment(
                $id,
                Auth::id(),
                'ADMIN_MANUAL',
                trim((string) $request->input('note', '')) ?: null,
                true
            );
        } catch (\Throwable $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        }

        $message = __('Tagihan :ref berhasil dikonfirmasi LUNAS secara manual.', ['ref' => $invoice->invoice_ref]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'ok',
                'message' => $message,
                'refresh_islands' => ['custom-payments-kpi', 'custom-payments-list'],
            ]);
        }

        return back()->with('success', $message);
    }

    public function extend(Request $request, int $id)
    {
        $request->validate([
            'expiry_minutes' => ['nullable', 'integer', 'min:0', 'max:43200'],
        ]);

        $invoice = CustomPayment::findOrFail($id);
        $expiryMinutes = $request->has('expiry_minutes') ? (int) $request->input('expiry_minutes') : 1440;

        try {
            $res = $this->customPaymentService->extendInvoice($invoice, Auth::user(), $expiryMinutes > 0 ? $expiryMinutes : null);
        } catch (\Throwable $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        }

        /** @var CustomPayment $updated */
        $updated = $res['invoice'];
        $msg = $res['amount_changed']
            ? __('Tagihan :ref diaktifkan kembali dengan kode unik baru (Total: Rp :total).', [
                'ref' => $updated->invoice_ref,
                'total' => number_format((int) $updated->total_pay, 0, ',', '.'),
            ])
            : __('Masa berlaku tagihan :ref berhasil diperpanjang.', ['ref' => $updated->invoice_ref]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'ok',
                'message' => $msg,
                'invoice' => $this->serializeInvoiceForAdmin($updated, $this->customPaymentService->buildQrisData($updated)),
                'refresh_islands' => ['custom-payments-kpi', 'custom-payments-list'],
            ]);
        }

        return back()->with('success', $msg);
    }

    public function cancel(Request $request, int $id)
    {
        $invoice = CustomPayment::findOrFail($id);

        try {
            $updated = $this->customPaymentService->cancelInvoice(
                $invoice,
                Auth::user(),
                trim((string) $request->input('reason', '')) ?: null
            );
        } catch (\Throwable $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        }

        $msg = __('Tagihan :ref berhasil dibatalkan.', ['ref' => $updated->invoice_ref]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'ok',
                'message' => $msg,
                'refresh_islands' => ['custom-payments-kpi', 'custom-payments-list'],
            ]);
        }

        return back()->with('success', $msg);
    }

    public function destroy(Request $request, int $id)
    {
        $invoice = CustomPayment::findOrFail($id);

        if ($invoice->isPaid()) {
            $msg = __('Tagihan yang sudah lunas tidak boleh dihapus demi integritas riwayat keuangan.');
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['status' => 'error', 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        if ($invoice->isPending() && !$invoice->isEffectivelyExpired()) {
            $msg = __('Batalkan tagihan aktif terlebih dahulu sebelum menghapusnya.');
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['status' => 'error', 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $ref = $invoice->invoice_ref;
        $invoiceId = $invoice->id;
        $invoice->delete();

        if (Schema::hasTable('audit_logs')) {
            DB::table('audit_logs')->insert([
                'action' => 'custom_payment_deleted',
                'actor_id' => Auth::id(),
                'entity_type' => 'custom_payment',
                'entity_id' => $invoiceId,
                'detail' => "ref={$ref}",
                'created_at' => now(),
            ]);
        }

        $msg = __('Tagihan :ref berhasil dihapus.', ['ref' => $ref]);
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'ok',
                'message' => $msg,
                'refresh_islands' => ['custom-payments-kpi', 'custom-payments-list'],
            ]);
        }

        return back()->with('success', $msg);
    }

    protected function serializeInvoiceForAdmin(CustomPayment $invoice, array $qris): array
    {
        return [
            'id' => $invoice->id,
            'invoice_ref' => $invoice->invoice_ref,
            'public_token' => $invoice->public_token,
            'public_url' => $invoice->public_url,
            'title' => $invoice->title,
            'notes' => $invoice->notes,
            'admin_notes' => $invoice->admin_notes,
            'amount' => (int) $invoice->amount,
            'unique_code' => (int) $invoice->unique_code,
            'total_pay' => (int) $invoice->total_pay,
            'amount_formatted' => 'Rp ' . number_format((int) $invoice->amount, 0, ',', '.'),
            'total_pay_formatted' => 'Rp ' . number_format((int) $invoice->total_pay, 0, ',', '.'),
            'status' => $invoice->status,
            'is_guest' => $invoice->customer_id === null,
            'customer_id' => $invoice->customer_id,
            'recipient_display' => $invoice->display_recipient,
            'recipient_username' => $invoice->customer?->username,
            'recipient_contact' => $invoice->recipient_contact,
            'has_telegram' => !empty($invoice->customer?->telegram_id),
            'verified_source' => $invoice->verified_source,
            'verified_source_label' => $invoice->verified_source_label,
            'listener_payload' => $invoice->listener_payload,
            'expires_at_formatted' => $invoice->expires_at ? ($invoice->expires_at->format('d M Y, H:i') . ' WIB') : __('Tanpa Batas Waktu'),
            'paid_at_formatted' => $invoice->paid_at ? ($invoice->paid_at->format('d M Y, H:i') . ' WIB') : null,
            'created_at_formatted' => $invoice->created_at ? ($invoice->created_at->format('d M Y, H:i') . ' WIB') : '-',
            'share_message' => $invoice->buildShareMessage(),
            'qris_configured' => (bool) ($qris['configured'] ?? false),
            'qris_payload' => $qris['dynamic_payload'] ?? null,
            'bank_info' => $qris['bank_info'] ?? '',
        ];
    }
}
