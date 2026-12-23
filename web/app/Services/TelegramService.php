<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramService
{
    /**
     * Resolve base domain untuk tombol Mini App Telegram secara konsisten.
     */
    public static function resolveBaseDomain(): string
    {
        $candidates = [
            config('telegram.domain'),
            config('app.url'),
        ];

        $rootEnvPath = base_path('../.env');
        if (file_exists($rootEnvPath)) {
            $envContent = @file_get_contents($rootEnvPath) ?: '';
            if (preg_match('/^WEBSITE_DOMAIN=(.+)$/m', $envContent, $matches)) {
                $candidates[] = trim($matches[1], " \t\n\r\0\x0B\"'");
            }
        }

        // Prioritaskan domain publik (bukan localhost/127.0.0.1)
        foreach ($candidates as $candidate) {
            $clean = trim((string) $candidate, " \t\n\r\0\x0B\"'/");
            if (!empty($clean) && !str_contains($clean, 'localhost') && !str_contains($clean, '127.0.0.1')) {
                if (!str_starts_with($clean, 'http://') && !str_starts_with($clean, 'https://')) {
                    $clean = 'https://' . $clean;
                }
                return rtrim($clean, '/');
            }
        }

        // Fallback ke kandidat pertama yang tidak kosong
        foreach ($candidates as $candidate) {
            $clean = trim((string) $candidate, " \t\n\r\0\x0B\"'/");
            if (!empty($clean)) {
                if (!str_starts_with($clean, 'http://') && !str_starts_with($clean, 'https://')) {
                    $clean = 'https://' . $clean;
                }
                return rtrim($clean, '/');
            }
        }

        return rtrim(url('/'), '/');
    }

    /**
     * Kirim notifikasi pesanan baru ke semua admin yang memiliki telegram_id.
     */
    public static function notifyAdminNewOrder(Order $order)
    {
        $botToken = config('services.telegram.bot_token');
        
        if (empty($botToken)) {
            Log::warning("TELEGRAM_BOT_TOKEN kosong, notifikasi ke admin dilewati.");
            return;
        }

        $admins = User::where('role', 'admin')->whereNotNull('telegram_id')->get();
        if ($admins->isEmpty()) {
            return;
        }

        $customerName = $order->customer->full_name ?? $order->customer->username ?? '-';
        $itemCount = $order->items->count();
        $firstItem = $order->items->first();
        $productName = $firstItem ? ($firstItem->vpn_meta['label'] ?? $firstItem->product?->name ?? 'Produk') : 'Produk';
        
        if ($itemCount > 1) {
            $productName .= " (+" . ($itemCount - 1) . " item)";
        }

        $totalQty = $order->items->sum('quantity');
        $expiresAt = $order->expires_at ? $order->expires_at->format('d M Y, H:i') : '-';

        $text = "🆕 <b>Pesanan Baru (Via Web)</b>\n"
              . "Order Ref: <code>{$order->order_ref}</code>\n"
              . "Customer: " . htmlspecialchars($customerName) . " ({$order->customer->telegram_id})\n"
              . "Item: " . htmlspecialchars($productName) . "\n"
              . "Qty: {$totalQty}\n"
              . "Total Bayar: <b>Rp " . number_format($order->total_amount, 0, ',', '.') . "</b>\n"
              . "Batas Bayar: {$expiresAt} WIB\n\n"
              . "Status: <b>🟡 Menunggu Pembayaran</b>\n"
              . "🕒 Dibuat dari Website.";

        // Samakan callback_data dengan bot Python
        $keyboard = [
            'inline_keyboard' => [
                [
                    ['text' => '✅ Pembayaran Diterima', 'callback_data' => "adm:ord:paid:{$order->order_ref}"]
                ],
                [
                    ['text' => '❌ Batalkan Pesanan', 'callback_data' => "adm:ord:cancel:{$order->order_ref}"]
                ]
            ]
        ];

        $apiUrl = "https://api.telegram.org/bot{$botToken}/sendMessage";

        foreach ($admins as $admin) {
            try {
                $response = Http::post($apiUrl, [
                    'chat_id' => $admin->telegram_id,
                    'text' => $text,
                    'parse_mode' => 'HTML',
                    'reply_markup' => json_encode($keyboard)
                ]);

                if ($response->successful() && !$order->admin_notify_message_id) {
                    $order->admin_notify_chat_id = $admin->telegram_id;
                    $order->admin_notify_message_id = $response->json('result.message_id');
                    $order->save();
                }
            } catch (\Exception $e) {
                Log::error("Gagal mengirim notifikasi admin ke {$admin->telegram_id}: " . $e->getMessage());
            }
        }
    }

    /**
     * Update pesan notifikasi admin ketika status pesanan berubah.
     */
    public static function updateAdminOrderMessage(Order $order)
    {
        $botToken = config('services.telegram.bot_token');
        if (empty($botToken)) return;

        $chatId = $order->admin_notify_chat_id;
        $messageId = $order->admin_notify_message_id;

        if (!$chatId || !$messageId) {
            return;
        }

        $customerName = $order->customer->full_name ?? $order->customer->username ?? '-';
        $itemCount = $order->items->count();
        $firstItem = $order->items->first();
        $productName = $firstItem ? ($firstItem->vpn_meta['label'] ?? $firstItem->product?->name ?? 'Produk') : 'Produk';
        
        if ($itemCount > 1) {
            $productName .= " (+" . ($itemCount - 1) . " item)";
        }

        $totalQty = $order->items->sum('quantity');

        // Tentukan label status & emoji
        $statusText = '';
        if ($order->status === 'pending_payment') {
            $statusText = '🟡 Menunggu Pembayaran';
        } elseif (in_array($order->status, ['completed', 'paid', 'delivered'])) {
            $statusText = '🟢 Selesai';
        } elseif ($order->status === 'cancelled') {
            $statusText = '❌ Dibatalkan';
        } elseif ($order->status === 'expired') {
            $statusText = '⏰ Kadaluarsa / Waktu Habis';
        } else {
            $statusText = strtoupper($order->status);
        }

        $expiresAt = $order->expires_at ? $order->expires_at->format('d M Y, H:i') : '-';

        $text = "🆕 <b>Pesanan Baru (Via Web)</b>\n"
              . "Order Ref: <code>{$order->order_ref}</code>\n"
              . "Customer: " . htmlspecialchars($customerName) . " (" . ($order->customer->telegram_id ?? '-') . ")\n"
              . "Item: " . htmlspecialchars($productName) . "\n"
              . "Qty: {$totalQty}\n"
              . "Total Bayar: <b>Rp " . number_format($order->total_amount, 0, ',', '.') . "</b>\n"
              . "Batas Bayar: {$expiresAt} WIB\n\n"
              . "Status: <b>{$statusText}</b>\n"
              . "🕒 Dibuat dari Website.";

        // Jika statusnya bukan pending_payment, sembunyikan tombol aksi admin
        $keyboard = null;
        if ($order->status === 'pending_payment') {
            $keyboard = [
                'inline_keyboard' => [
                    [
                        ['text' => '✅ Pembayaran Diterima', 'callback_data' => "adm:ord:paid:{$order->order_ref}"]
                    ],
                    [
                        ['text' => '❌ Batalkan Pesanan', 'callback_data' => "adm:ord:cancel:{$order->order_ref}"]
                    ]
                ]
            ];
        }

        $apiUrl = "https://api.telegram.org/bot{$botToken}/editMessageText";

        try {
            Http::post($apiUrl, [
                'chat_id' => $chatId,
                'message_id' => $messageId,
                'text' => $text,
                'parse_mode' => 'HTML',
                'reply_markup' => $keyboard ? json_encode($keyboard) : json_encode(['inline_keyboard' => []])
            ]);
        } catch (\Exception $e) {
            Log::error("Gagal memperbarui notifikasi admin untuk Order {$order->order_ref}: " . $e->getMessage());
        }
    }


    /**
     * Kirim pesan tagihan + QRIS ke pelanggan yang melakukan order via Web.
     */
    public static function notifyCustomerNewOrder(Order $order, ?string $dynamicQris)
    {
        $botToken = config('services.telegram.bot_token');
        
        if (empty($botToken)) {
            Log::warning("TELEGRAM_BOT_TOKEN kosong, notifikasi ke customer dilewati.");
            return;
        }

        $customerTelegramId = $order->customer->telegram_id ?? null;
        if (!$customerTelegramId) {
            return;
        }

        $itemCount = $order->items->count();
        $firstItem = $order->items->first();
        $productName = $firstItem ? ($firstItem->vpn_meta['label'] ?? $firstItem->product?->name ?? 'Produk') : 'Produk';
        if ($itemCount > 1) {
            $productName .= " (+" . ($itemCount - 1) . " item)";
        }

        $totalQty = $order->items->sum('quantity');
        $expiresAt = $order->expires_at ? $order->expires_at->format('d M Y, H:i') : '-';

        $text = "🎉 <b>Pesanan Berhasil Dibuat (Via Web)</b>\n\n"
              . "Order Ref: <code>{$order->order_ref}</code>\n"
              . "Produk: {$productName}\n"
              . "Kuantitas: {$totalQty}\n"
              . "Total Tagihan: <b>Rp " . number_format($order->total_amount, 0, ',', '.') . "</b>\n"
              . "Batas Pembayaran: {$expiresAt} WIB\n\n";

        if ($dynamicQris) {
            $text .= "👇 <b>Silakan Scan QRIS berikut:</b>\n\n"
                   . "<i>Pesanan akan otomatis diproses segera setelah pembayaran diterima.</i>";
            
            // Kita bisa menggunakan sendPhoto dengan URL image QR Code dinamis dari API public.
            $qrImageUrl = "https://api.qrserver.com/v1/create-qr-code/?size=400x400&data=" . urlencode($dynamicQris);
            $apiUrl = "https://api.telegram.org/bot{$botToken}/sendPhoto";
            
            try {
                $response = Http::post($apiUrl, [
                    'chat_id' => $customerTelegramId,
                    'photo' => $qrImageUrl,
                    'caption' => $text,
                    'parse_mode' => 'HTML',
                ]);

                if ($response->successful()) {
                    $order->checkout_chat_id = $customerTelegramId;
                    $order->checkout_message_id = $response->json('result.message_id');
                    $order->save();
                }
            } catch (\Exception $e) {
                Log::error("Gagal mengirim QRIS photo ke {$customerTelegramId}: " . $e->getMessage());
            }

        } else {
            $text .= "⚠️ Payload QRIS belum diatur oleh admin.\n"
                   . "Silakan hubungi admin untuk melakukan pembayaran manual.";
                    
            $apiUrl = "https://api.telegram.org/bot{$botToken}/sendMessage";
            try {
                $response = Http::post($apiUrl, [
                    'chat_id' => $customerTelegramId,
                    'text' => $text,
                    'parse_mode' => 'HTML',
                ]);

                if ($response->successful()) {
                    $order->checkout_chat_id = $customerTelegramId;
                    $order->checkout_message_id = $response->json('result.message_id');
                    $order->save();
                }
            } catch (\Exception $e) {
                Log::error("Gagal mengirim text invoice ke {$customerTelegramId}: " . $e->getMessage());
            }
        }
    }

    /**
     * Kirim notifikasi pembatalan/expired pesanan ke pelanggan dengan mengubah pesan lamanya.
     */
    public static function notifyCustomerOrderCancelled(Order $order, string $reasonText)
    {
        $botToken = config('services.telegram.bot_token');
        if (empty($botToken)) return;

        $chatId = $order->checkout_chat_id;
        $messageId = $order->checkout_message_id;

        if (!$chatId || !$messageId) {
            return;
        }

        // Terjemahkan/format alasan pembatalan
        $reason = 'Alasan: ';
        if ($reasonText === 'cancelled_by_customer') {
            $reason .= 'Dibatalkan oleh pelanggan.';
        } elseif ($reasonText === 'cancelled_by_admin') {
            $reason .= 'Dibatalkan oleh admin.';
        } elseif ($reasonText === 'payment_timeout' || str_contains($reasonText, 'waktu pembayaran telah habis') || str_contains($reasonText, 'Batas waktu')) {
            $reason .= 'Waktu pembayaran telah habis.';
        } else {
            $reason .= $reasonText;
        }

        $text = "❌ <b>Pesanan Dibatalkan</b>\n\n"
              . "Order Ref: <code>{$order->order_ref}</code>\n"
              . "{$reason}\n\n"
              . "🔎 Cek status: <code>/order_status {$order->order_ref}</code>\n"
              . "Jika Anda butuh bantuan, hubungi admin.";

        $keyboard = [
            'inline_keyboard' => [
                [
                    ['text' => '📦 Cek Pesanan', 'callback_data' => 'cus:ord'],
                    ['text' => '🏠 Menu Utama', 'callback_data' => 'back:main']
                ]
            ]
        ];

        $apiUrlCaption = "https://api.telegram.org/bot{$botToken}/editMessageCaption";
        $apiUrlText = "https://api.telegram.org/bot{$botToken}/editMessageText";

        try {
            // Coba editMessageText terlebih dahulu (jika pesan dikirim sebagai text biasa)
            $response = Http::post($apiUrlText, [
                'chat_id' => $chatId,
                'message_id' => $messageId,
                'text' => $text,
                'parse_mode' => 'HTML',
                'reply_markup' => json_encode($keyboard)
            ]);

            // Jika gagal (karena tipe pesannya photo dengan caption), lakukan editMessageCaption
            if (!$response->successful()) {
                Http::post($apiUrlCaption, [
                    'chat_id' => $chatId,
                    'message_id' => $messageId,
                    'caption' => $text,
                    'parse_mode' => 'HTML',
                    'reply_markup' => json_encode($keyboard)
                ]);
            }
        } catch (\Exception $e) {
            Log::error("Gagal memperbarui Telegram checkout message pelanggan: " . $e->getMessage());
        }
    }

    /**
     * Kirim pesan detail pesanan (Delivery Message) ke pelanggan.
     */
    public static function notifyCustomerOrderDelivered(Order $order, $reservedStock, $vpnConfigs = [])
    {
        $botToken = config('services.telegram.bot_token');
        if (empty($botToken)) return;

        $customerTelegramId = $order->customer->telegram_id ?? null;
        if (!$customerTelegramId) return;

        $order->loadMissing('items.product');

        $text = "✅ <b>Pembayaran Berhasil Dikonfirmasi</b>\n"
              . "Order Ref: <code>{$order->order_ref}</code>\n";

        if ($order->items && $order->items->isNotEmpty()) {
            foreach ($order->items as $item) {
                $prodName = $item->vpn_meta['label'] ?? $item->product?->name ?? 'Produk';
                $priceFormatted = 'Rp ' . number_format($item->unit_price, 0, ',', '.');
                $text .= "Produk: " . htmlspecialchars($prodName) . "\n"
                      . "Harga: {$priceFormatted}\n"
                      . "Qty: {$item->quantity}\n\n";
            }
        } elseif (!empty($reservedStock) && count($reservedStock) > 0) {
            $firstProduct = $reservedStock[0]->product ?? null;
            $prodName = $firstProduct->name ?? 'Produk';
            $priceFormatted = 'Rp ' . number_format($firstProduct->price ?? $order->subtotal, 0, ',', '.');
            $text .= "Produk: " . htmlspecialchars($prodName) . "\n"
                  . "Harga: {$priceFormatted}\n"
                  . "Qty: " . count($reservedStock) . "\n\n";
        } else {
            $text .= "\n";
        }

        $totalFormatted = 'Rp ' . number_format($order->total_amount, 0, ',', '.');
        $text .= "Nilai Pesanan:\n{$totalFormatted}\n\n"
              . "Silakan cek pesanan dengan klik tombol dibawah:";

        // Build Mini App URL with deterministic access token
        $baseDomain = self::resolveBaseDomain();
        $accessToken = $order->generateTelegramAccessToken();
        $orderDetailUrl = "{$baseDomain}/orders/{$order->id}?token={$accessToken}";

        $isHttps = str_starts_with($orderDetailUrl, 'https://');
        $orderBtn = $isHttps
            ? ['text' => '📱 Cek Detail Pesanan', 'web_app' => ['url' => $orderDetailUrl]]
            : ['text' => '📱 Cek Detail Pesanan', 'url' => $orderDetailUrl];

        $replyMarkup = [
            'inline_keyboard' => [
                [$orderBtn],
            ],
        ];

        $apiUrl = "https://api.telegram.org/bot{$botToken}/sendMessage";
        try {
            // Delete original checkout QRIS message if possible to prevent double scanning
            $chatIdToDelete = $order->checkout_chat_id ?: $customerTelegramId;
            if ($chatIdToDelete && $order->checkout_message_id) {
                $deleteUrl = "https://api.telegram.org/bot{$botToken}/deleteMessage";
                $delResp = Http::post($deleteUrl, [
                    'chat_id' => $chatIdToDelete,
                    'message_id' => $order->checkout_message_id,
                ]);

                // Jika pesan tidak bisa dihapus (misal batasan bot), edit caption foto QRIS agar tulisan QRIS hilang
                if (!$delResp->successful()) {
                    $captionUrl = "https://api.telegram.org/bot{$botToken}/editMessageCaption";
                    Http::post($captionUrl, [
                        'chat_id' => $chatIdToDelete,
                        'message_id' => $order->checkout_message_id,
                        'caption' => "✅ <b>PEMBAYARAN DITERIMA & LUNAS</b>\n\nPesanan <code>{$order->order_ref}</code> telah diverifikasi. Silakan cek detail pesanan Anda melalui tombol di bawah ini.",
                        'parse_mode' => 'HTML',
                    ]);
                }
            }

            Http::post($apiUrl, [
                'chat_id' => $customerTelegramId,
                'text' => $text,
                'parse_mode' => 'HTML',
                'disable_web_page_preview' => true,
                'reply_markup' => json_encode($replyMarkup),
            ]);
        } catch (\Exception $e) {
            Log::error("Gagal mengirim delivery message ke {$customerTelegramId}: " . $e->getMessage());
        }
    }

    /**
     * Kirim file backup ke semua admin Telegram.
     */
    public static function sendBackupFile(string $filePath, string $caption = '')
    {
        $botToken = config('services.telegram.bot_token');
        if (empty($botToken)) {
            Log::warning("TELEGRAM_BOT_TOKEN kosong, kirim backup dilewati.");
            return false;
        }

        $admins = User::where('role', 'admin')->whereNotNull('telegram_id')->get();
        if ($admins->isEmpty()) {
            Log::warning("Tidak ada admin dengan telegram_id untuk dikirimi backup.");
            return false;
        }

        $apiUrl = "https://api.telegram.org/bot{$botToken}/sendDocument";
        $success = false;

        foreach ($admins as $admin) {
            try {
                $response = Http::attach(
                    'document',
                    file_get_contents($filePath),
                    basename($filePath)
                )->post($apiUrl, [
                    'chat_id' => $admin->telegram_id,
                    'caption' => $caption,
                    'parse_mode' => 'HTML',
                ]);

                if ($response->successful()) {
                    $success = true;
                } else {
                    Log::error("Gagal kirim file backup ke Telegram Admin {$admin->telegram_id}: " . $response->body());
                }
            } catch (\Exception $e) {
                Log::error("Gagal mengirim backup ke {$admin->telegram_id}: " . $e->getMessage());
            }
        }

        return $success;
    }

    /**
     * Kirim notifikasi ke seller ketika saldo tertahan dicairkan.
     */
    public static function notifySellerFundsReleased(User $seller, int $amount, string $orderRef, string $productName)
    {
        $botToken = config('services.telegram.bot_token');
        
        if (empty($botToken)) {
            Log::warning("TELEGRAM_BOT_TOKEN kosong, notifikasi pelepasan dana seller dilewati.");
            return;
        }

        if (!$seller->telegram_id) {
            return;
        }

        $formattedAmount = "Rp " . number_format($amount, 0, ',', '.');
        $text = "💰 <b>Saldo Tertahan Dicairkan!</b>\n\n"
              . "Halo " . htmlspecialchars($seller->full_name ?? $seller->username) . ",\n"
              . "Garansi produk telah berakhir dan saldo tertahan Anda sebesar <b>{$formattedAmount}</b> dari penjualan <b>" . htmlspecialchars($productName) . "</b> (Ref: <code>{$orderRef}</code>) telah berhasil dicairkan ke saldo wallet utama Anda.\n\n"
              . "Silakan periksa saldo wallet Anda di panel seller.";

        $apiUrl = "https://api.telegram.org/bot{$botToken}/sendMessage";
        try {
            Http::post($apiUrl, [
                'chat_id' => $seller->telegram_id,
                'text' => $text,
                'parse_mode' => 'HTML',
            ]);
        } catch (\Exception $e) {
            Log::error("Gagal mengirim notifikasi pelepasan dana seller ke {$seller->telegram_id}: " . $e->getMessage());
        }
    }
    /**
     * Kirim notifikasi ke Seller bahwa ada komplain baru.
     */
    public static function notifySellerNewComplaint(\App\Models\ComplaintCase $complaint)
    {
        $seller = $complaint->resolveTargetSeller();
        $product = $complaint->resolveTargetProduct();

        $customerName = $complaint->customer->full_name ?? $complaint->customer->username ?? '-';
        $productName = $product->name ?? 'Produk';
        
        $text = "⚠️ <b>Komplain Baru (Klaim Garansi)</b>\n"
              . "Ref Komplain: <code>{$complaint->complaint_ref}</code>\n"
              . "Order Ref: <code>{$complaint->order_ref_snapshot}</code>\n"
              . "Customer: " . htmlspecialchars($customerName) . " ({$complaint->customer_telegram_id})\n"
              . "Produk: " . htmlspecialchars($productName) . "\n\n"
              . "<b>Keluhan:</b>\n"
              . htmlspecialchars($complaint->complaint_text) . "\n\n"
              . "<i>Silakan periksa dan tindak lanjuti komplain di website</i>";

        // Notify seller
        if ($seller && $seller->telegram_id) {
            self::sendTelegramMessage($seller->telegram_id, $text);
        }

        // Notify all admins (if they are not already the seller)
        $admins = User::where('role', 'admin')->whereNotNull('telegram_id')->get();
        foreach ($admins as $admin) {
            if (!$seller || $admin->id !== $seller->id) {
                self::sendTelegramMessage($admin->telegram_id, $text);
            }
        }
    }

    /**
     * Kirim notifikasi ke Customer (dan opsional Seller) tentang update status komplain.
     */
    public static function notifyComplaintStatusUpdate(\App\Models\ComplaintCase $complaint)
    {
        $customerTelegramId = $complaint->customer_telegram_id ?: ($complaint->customer->telegram_id ?? null);
        if (!$customerTelegramId) return;

        $productName = $complaint->resolveTargetProduct()?->name ?? 'Produk';

        $statusLabel = '';
        if ($complaint->status === 'done') {
            $statusLabel = '✅ Disetujui / Selesai';
        } elseif ($complaint->status === 'rejected') {
            $statusLabel = '❌ Ditolak';
        } elseif ($complaint->status === 'refund_requested') {
            $statusLabel = '💸 Sedang Diproses Refund';
        } else {
            $statusLabel = 'Diproses (' . strtoupper($complaint->status) . ')';
        }

        $text = "📋 <b>Update Status Klaim Garansi</b>\n"
              . "Ref Komplain: <code>{$complaint->complaint_ref}</code>\n"
              . "Order Ref: <code>{$complaint->order_ref_snapshot}</code>\n"
              . "Produk: " . htmlspecialchars($productName) . "\n\n"
              . "Status Saat Ini: <b>{$statusLabel}</b>\n";

        if ($complaint->status === 'rejected' && $complaint->rejected_reason) {
            $text .= "\n<b>Alasan Penolakan:</b>\n" . htmlspecialchars($complaint->rejected_reason) . "\n";
        }
        
        if ($complaint->refund_note) {
            $text .= "\n<b>Catatan:</b>\n" . htmlspecialchars($complaint->refund_note) . "\n";
        }

        $text .= "\n<i>Silakan periksa perkembangan komplain di website</i>";

        self::sendTelegramMessage($customerTelegramId, $text);
    }

    /**
     * Kirim notifikasi ke Seller bahwa komplain dibuka kembali (reopened)
     */
    public static function notifySellerComplaintReopened(\App\Models\ComplaintCase $complaint, User $seller)
    {
        $customerName = $complaint->customer->full_name ?? $complaint->customer->username ?? '-';
        $productName = $complaint->resolveTargetProduct()?->name ?? 'Produk';
        
        $text = "⚠️ <b>Komplain Dibuka Kembali (Reopened)</b>\n"
              . "Ref Komplain: <code>{$complaint->complaint_ref}</code>\n"
              . "Order Ref: <code>{$complaint->order_ref_snapshot}</code>\n"
              . "Customer: " . htmlspecialchars($customerName) . "\n"
              . "Produk: " . htmlspecialchars($productName) . "\n\n"
              . "<i>Silakan periksa dan tindak lanjuti komplain di website</i>";

        // Notify seller
        if ($seller->telegram_id) {
            self::sendTelegramMessage($seller->telegram_id, $text);
        }

        // Notify all admins (if they are not already the seller)
        $admins = User::where('role', 'admin')->whereNotNull('telegram_id')->get();
        foreach ($admins as $admin) {
            if ($admin->id !== $seller->id) {
                self::sendTelegramMessage($admin->telegram_id, $text);
            }
        }
    }

    /**
     * Kirim notifikasi chat baru ke user tujuan via Telegram
     */
    public static function notifyUserNewChatMessage(User $receiver, User $sender, \App\Models\ChatMessage $msg)
    {
        if (!$receiver->telegram_id) return;

        $senderName = htmlspecialchars($sender->full_name ?? $sender->username ?? 'User');
        $messageText = htmlspecialchars(trim((string) ($msg->message ?? '')) ?: '-');

        $text = "<b>Notifikasi Chat Baru</b>\n"
              . "Pengirim: {$senderName}\n";

        if ($msg->relationLoaded('product') ? $msg->product : $msg->product()->first()) {
            $prod = $msg->product;
            $text .= "Produk: " . htmlspecialchars($prod->name) . " (" . htmlspecialchars($prod->formatted_price) . ")\n";
        }

        if ($msg->reply_to_message_id && ($replyMsg = ($msg->relationLoaded('replyTo') ? $msg->replyTo : $msg->replyTo()->first()))) {
            $replySnippet = trim((string) ($replyMsg->message ?? ''));
            if ($replySnippet === '' && $replyMsg->product) {
                $replySnippet = 'Produk: ' . $replyMsg->product->name;
            } elseif ($replySnippet === '' && $replyMsg->attachment_path) {
                $replySnippet = $replyMsg->attachment_type === 'video' ? 'Video' : 'Foto';
            }
            if ($replySnippet !== '') {
                $text .= "Membalas: \"" . htmlspecialchars(\Illuminate\Support\Str::limit($replySnippet, 80)) . "\"\n";
            }
        }

        $text .= "Pesan: {$messageText}\n";

        if ($msg->attachment_path) {
            $val = $msg->attachment_type === 'video' ? '1 Video' : '1 Foto';
            $text .= "Attachment: {$val}\n";
        }

        $text .= "\n<i>Silakan periksa dan balas pesan di website</i>";

        self::sendTelegramMessage($receiver->telegram_id, $text);
    }

    /**
     * Notify Admin when a user requests an IP unblock.
     */
    public static function notifyAdminUnblockRequest(User $admin, User $user, string $ip, string $location, string $device, string $browser)
    {
        if (!$admin->telegram_id) return;

        $text = "<b>Permintaan Buka Blokir IP</b>\n"
              . "Pengirim: " . htmlspecialchars($user->username) . " ({$user->role})\n"
              . "IP: " . htmlspecialchars($ip) . "\n"
              . "Lokasi: " . htmlspecialchars($location) . "\n"
              . "Perangkat: " . htmlspecialchars($device) . "\n"
              . "Browser: " . htmlspecialchars($browser) . "\n\n"
              . "<i>Silakan periksa dan balas pesan di website</i>";

        self::sendTelegramMessage($admin->telegram_id, $text);
    }

    /**
     * Notify VPN account owner via Telegram when account is expiring soon, with inline "Renew Sekarang" button.
     */
    public static function notifyVpnExpiring(\App\Models\VpnAccount $account, string $stage = '3d'): bool
    {
        $botToken = config('services.telegram.bot_token');
        $user = $account->user;
        if (empty($botToken) || !$user || empty($user->telegram_id)) {
            return false;
        }

        $isCritical = $stage === '1d';
        $emoji = $isCritical ? '🚨' : '⚠️';
        $title = $isCritical
            ? '<b>Akun VPN Anda Segera Berakhir!</b>'
            : '<b>Pengingat Masa Aktif Akun VPN</b>';
        $tzAbbr = \App\Support\SystemTimezone::abbr();
        $expStr = $account->expired_at ? $account->expired_at->format('d M Y, H:i') . ' ' . $tzAbbr : '-';
        $remaining = $account->expired_at ? $account->expired_at->diffForHumans(\App\Support\SystemTimezone::now()) : '-';
        $serverName = htmlspecialchars((string) ($account->vpnServer?->name ?: $account->display_domain ?: '-'));
        $username = htmlspecialchars((string) $account->username);
        $proto = strtoupper((string) $account->protocol);

        $text = "{$emoji} {$title}\n\n"
              . "Username: <code>{$username}</code>\n"
              . "Protokol: <b>{$proto}</b>\n"
              . "Server: {$serverName}\n"
              . "Berakhir Pada: <b>{$expStr}</b> ({$remaining})\n\n"
              . "Segera perpanjang agar koneksi VPN Anda tidak terputus.";

        $renewUrl = self::resolveBaseDomain() . '/my-vpn?renew=' . $account->id;
        $renewBtn = str_starts_with($renewUrl, 'https://')
            ? ['text' => '🔄 Renew Sekarang', 'web_app' => ['url' => $renewUrl]]
            : ['text' => '🔄 Renew Sekarang', 'url' => $renewUrl];

        $keyboard = [
            'inline_keyboard' => [
                [
                    $renewBtn,
                ],
            ],
        ];

        try {
            $response = Http::post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                'chat_id' => $user->telegram_id,
                'text' => $text,
                'parse_mode' => 'HTML',
                'reply_markup' => json_encode($keyboard),
                'disable_web_page_preview' => true,
            ]);

            if (!$response->successful()) {
                Log::warning("Telegram VPN expiring alert failed for chat {$user->telegram_id}: " . $response->body());
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::error("Gagal mengirim pengingat VPN expired ke {$user->telegram_id}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Notify VPN account owner via Telegram when Admin moves their account to another server
     * (single-account move or mass server migration), clearly informing them that configuration changed.
     */
    public static function notifyVpnServerMoved(
        \App\Models\VpnAccount $account,
        ?string $sourceServerName,
        string $targetServerName,
        ?string $reason = null,
        bool $zeroConfig = false
    ): bool {
        $botToken = config('services.telegram.bot_token');
        if (empty($botToken)) {
            return false;
        }

        $account->loadMissing(['user', 'vpnServer']);
        $user = $account->user;
        if (!$user || empty($user->telegram_id)) {
            return false;
        }

        $username = htmlspecialchars((string) $account->username);
        $proto = strtoupper((string) $account->protocol);
        $from = htmlspecialchars(trim((string) ($sourceServerName ?? '')) ?: 'Server Lama');
        $to = htmlspecialchars($targetServerName);
        $newDomain = htmlspecialchars((string) ($account->display_domain ?: '-'));
        $tzAbbr = \App\Support\SystemTimezone::abbr();
        $expStr = $account->expired_at ? $account->expired_at->format('d M Y, H:i') . ' ' . $tzAbbr : '-';
        $subUrl = $account->subscription_url;
        $reasonText = trim((string) ($reason ?? ''));

        if ($zeroConfig) {
            $text = "⚡ <b>Rute Server VPN Anda Dialihkan (Zero-Config)</b>\n\n"
                  . "Username: <code>{$username}</code>\n"
                  . "Protokol: <b>{$proto}</b>\n"
                  . "Region Asal: {$from}\n"
                  . "Region Tujuan: <b>{$to}</b>\n"
                  . "Domain Tetap: <code>{$newDomain}</code>\n"
                  . "Masa Aktif: <b>{$expStr}</b> (tetap utuh)\n";

            if ($reasonText !== '') {
                $text .= "Catatan: " . htmlspecialchars($reasonText) . "\n";
            }

            $text .= "\n✅ <b>Zero-Config:</b> Anda <b>TIDAK perlu mengganti konfigurasi VPN</b>. Cukup <i>reconnect</i> aplikasi VPN Anda apabila koneksi sempat jeda 1–2 detik.";
        } else {
            $text = "🔄 <b>Server Akun VPN Anda Dipindahkan</b>\n\n"
                  . "Username: <code>{$username}</code>\n"
                  . "Protokol: <b>{$proto}</b>\n"
                  . "Server Asal: {$from}\n"
                  . "Server Tujuan: <b>{$to}</b>\n"
                  . "Domain Baru: <code>{$newDomain}</code>\n"
                  . "Masa Aktif: <b>{$expStr}</b> (tetap utuh)\n";

            if ($reasonText !== '') {
                $text .= "Catatan: " . htmlspecialchars($reasonText) . "\n";
            }

            $text .= "\n⚠️ <b>Penting:</b> "
                   . (strtolower((string) $account->protocol) === 'ssh'
                        ? "Host/Domain server SSH & konfigurasi SlowDNS (NS / Public Key) akun Anda telah berubah. Gunakan detail konfigurasi terbaru di bawah ini:"
                        : "Konfigurasi/server akun VPN Anda telah berubah. Gunakan konfigurasi terbaru di bawah ini"
                            . ($subUrl ? " atau <b>refresh Link Subscription</b> Anda:" : ":"));

            $configBlock = self::formatMovedConfigForTelegram($account, $newDomain, $subUrl);
            if ($configBlock !== '') {
                $text .= "\n\n" . $configBlock;
            }
        }

        $myVpnUrl = self::resolveBaseDomain() . '/my-vpn';
        $openBtn = str_starts_with($myVpnUrl, 'https://')
            ? ['text' => '📱 Buka Akun VPN Saya', 'web_app' => ['url' => $myVpnUrl]]
            : ['text' => '📱 Buka Akun VPN Saya', 'url' => $myVpnUrl];

        $keyboard = [
            'inline_keyboard' => [
                [$openBtn],
            ],
        ];

        try {
            $response = Http::post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                'chat_id' => $user->telegram_id,
                'text' => $text,
                'parse_mode' => 'HTML',
                'reply_markup' => json_encode($keyboard),
                'disable_web_page_preview' => true,
            ]);

            if (!$response->successful()) {
                Log::warning("Telegram VPN server-moved alert failed for chat {$user->telegram_id}: " . $response->body());
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::error("Gagal mengirim notifikasi pindah server VPN ke {$user->telegram_id}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Format latest SSH/SlowDNS or Xray config details as HTML-safe, 1-tap-copyable Telegram lines
     * while respecting Telegram's 4096-character message limit.
     */
    private static function formatMovedConfigForTelegram(\App\Models\VpnAccount $account, string $escapedDomain, ?string $subUrl): string
    {
        $payload = is_array($account->config_payload) ? $account->config_payload : [];
        $proto = strtolower((string) $account->protocol);
        $lines = [];

        if ($proto === 'ssh') {
            $ssh = is_array($payload['ssh_info'] ?? null) ? $payload['ssh_info'] : [];
            $host = trim((string) ($ssh['host'] ?? $payload['domain'] ?? $account->display_domain ?: ''));
            $sshUser = trim((string) ($ssh['username'] ?? $account->username ?: ''));
            $sshPass = (string) ($ssh['password'] ?? $account->password ?? '');
            $ports = is_array($ssh['ports'] ?? null) ? $ssh['ports'] : [];
            $slowDns = is_array($ssh['slowdns'] ?? null) ? $ssh['slowdns'] : [];

            $lines[] = "📋 <b>Konfigurasi SSH Terbaru:</b>";
            $lines[] = "Host / Domain: <code>" . htmlspecialchars($host !== '' ? $host : '-') . "</code>";
            $lines[] = "Username: <code>" . htmlspecialchars($sshUser !== '' ? $sshUser : '-') . "</code>";
            if ($sshPass !== '') {
                $lines[] = "Password: <code>" . htmlspecialchars($sshPass) . "</code>";
            }

            if (!empty($ports)) {
                $openSsh = $ports['openssh'] ?? 22;
                $dropbear = $ports['dropbear'] ?? '109, 143';
                $wsTls = $ports['ws_tls'] ?? 443;
                $wsNtls = $ports['ws_ntls'] ?? 80;
                $udp = $ports['udp_custom'] ?? '1-65535';
                $lines[] = "OpenSSH / Dropbear: <code>" . htmlspecialchars((string) $openSsh) . " / " . htmlspecialchars((string) $dropbear) . "</code>";
                $lines[] = "WS TLS / Non-TLS: <code>" . htmlspecialchars((string) $wsTls) . " / " . htmlspecialchars((string) $wsNtls) . "</code>";
                $lines[] = "UDP Custom: <code>" . htmlspecialchars((string) $udp) . "</code>";
            } else {
                $lines[] = "OpenSSH / Dropbear: <code>22 / 109, 143</code>";
                $lines[] = "WS TLS / Non-TLS: <code>443 / 80</code>";
            }

            $nsDomain = trim((string) ($slowDns['ns_domain'] ?? $payload['slowdns']['ns_domain'] ?? ''));
            $nsHcDomain = trim((string) ($slowDns['ns_hc_domain'] ?? $payload['slowdns']['ns_hc_domain'] ?? ''));
            $pubKey = trim((string) ($slowDns['public_key'] ?? $payload['slowdns']['public_key'] ?? ''));
            $sdPorts = trim((string) ($slowDns['ports'] ?? $payload['slowdns']['ports'] ?? ''));

            if ($nsDomain !== '' || $nsHcDomain !== '' || $pubKey !== '') {
                $lines[] = "";
                $lines[] = "🐢 <b>SlowDNS Terbaru:</b>";
                if ($nsDomain !== '') {
                    $lines[] = "NS Domain: <code>" . htmlspecialchars($nsDomain) . "</code>";
                }
                if ($nsHcDomain !== '') {
                    $lines[] = "NS Domain (HC): <code>" . htmlspecialchars($nsHcDomain) . "</code>";
                }
                if ($sdPorts !== '') {
                    $lines[] = "Port SlowDNS: <code>" . htmlspecialchars($sdPorts) . "</code>";
                }
                if ($pubKey !== '') {
                    $lines[] = "Public Key: <code>" . htmlspecialchars($pubKey) . "</code>";
                }
            }

            $wsPayload = trim((string) ($ssh['ws_payload'] ?? ''));
            if ($wsPayload !== '') {
                $lines[] = "";
                $lines[] = "Payload WS:\n<code>" . htmlspecialchars($wsPayload) . "</code>";
            }

            // Fallback to raw formatted_text / config_link if structured ssh_info is completely empty
            if (empty($ssh) && $nsDomain === '' && $pubKey === '') {
                $rawText = trim((string) ($payload['formatted_text'] ?? $account->config_link ?? ''));
                if ($rawText !== '' && !str_starts_with($rawText, 'Failed:')) {
                    $cleanRaw = mb_substr($rawText, 0, 1800);
                    $lines[] = "";
                    $lines[] = "<pre>" . htmlspecialchars($cleanRaw) . "</pre>";
                }
            }
        } else {
            $links = is_array($payload['links'] ?? null) ? $payload['links'] : [];
            $lines[] = "📋 <b>Konfigurasi " . strtoupper($proto) . " Terbaru:</b>";
            $uuid = trim((string) ($account->uuid ?? $payload['uuid'] ?? ''));
            if ($uuid !== '') {
                $lines[] = "UUID / Password: <code>" . htmlspecialchars($uuid) . "</code>";
            }
            $lines[] = "Host / Domain: <code>{$escapedDomain}</code>";

            $addedLink = false;
            foreach (['tls' => 'Link TLS', 'ntls' => 'Link Non-TLS', 'grpc' => 'Link gRPC'] as $k => $lbl) {
                $val = trim((string) ($links[$k] ?? ''));
                if ($val !== '') {
                    $lines[] = "";
                    $lines[] = "<b>{$lbl}:</b>\n<code>" . htmlspecialchars($val) . "</code>";
                    $addedLink = true;
                }
            }

            if (!$addedLink) {
                $rawText = trim((string) ($payload['formatted_text'] ?? $account->config_link ?? ''));
                if ($rawText !== '' && !str_starts_with($rawText, 'Failed:')) {
                    $lines[] = "";
                    $lines[] = "<pre>" . htmlspecialchars(mb_substr($rawText, 0, 1600)) . "</pre>";
                }
            }

            if ($subUrl) {
                $lines[] = "";
                $lines[] = "<b>Link Subscription:</b>\n<code>" . htmlspecialchars($subUrl) . "</code>";
            }
        }

        $block = implode("\n", $lines);
        // Keep safe margin below Telegram's 4096-char limit without breaking HTML tags
        if (mb_strlen($block) > 2900) {
            $fallback = $subUrl
                ? "📋 Detail lengkap tersedia di menu <b>Akun VPN Saya</b>.\n\n<b>Link Subscription:</b>\n<code>" . htmlspecialchars($subUrl) . "</code>"
                : "📋 Detail konfigurasi lengkap telah diperbarui. Silakan salin ulang di menu <b>Akun VPN Saya</b>.";
            return $fallback;
        }

        return $block;
    }

    /**
     * Notify customer via Telegram when Admin or System suspends or unsuspends their VPN account.
     */
    public static function notifyVpnStatusChanged(\App\Models\VpnAccount $account, string $action, ?string $reason = null, string $actorRole = 'admin'): bool
    {
        $botToken = config('services.telegram.bot_token');
        if (empty($botToken)) {
            return false;
        }

        $account->loadMissing(['user', 'vpnServer']);
        $user = $account->user;
        if (!$user || empty($user->telegram_id)) {
            return false;
        }

        $proto = strtoupper((string) $account->protocol);
        $uname = e((string) $account->username);
        $srv = e((string) ($account->vpnServer?->name ?: $account->display_domain ?: 'Default'));
        $baseDomain = self::resolveBaseDomain();

        if ($action === 'suspended') {
            $reasonClean = trim((string) ($reason ?? ''));
            $isSystem = $actorRole === 'system';
            $adminId = $account->suspended_by_user_id
                ?: User::where('role', 'admin')->orderBy('id')->value('id');
            $chatUrl = $adminId ? "{$baseDomain}/chat?contact_id={$adminId}" : "{$baseDomain}/my-vpn";
            $vpnUrl = "{$baseDomain}/my-vpn";

            $header = $isSystem
                ? "⚠️ <b>Akun VPN Anda Disuspend Otomatis oleh Sistem</b>"
                : "🚫 <b>Akun VPN Anda Disuspend oleh Admin</b>";

            $footer = $isSystem
                ? "<i>Akun dikunci otomatis oleh sistem karena terdeteksi melanggar batas penggunaan dan tidak dapat diaktifkan mandiri. Silakan hubungi Admin melalui Chat untuk informasi atau pengaktifan kembali.</i>"
                : "<i>Akun terkunci sementara dan tidak dapat diaktifkan mandiri. Silakan hubungi Admin melalui Chat untuk informasi atau pengaktifan kembali.</i>";

            $text = "{$header}\n\n"
                . "Protokol: <b>{$proto}</b>\n"
                . "Username: <code>{$uname}</code>\n"
                . "Server: {$srv}\n"
                . ($reasonClean !== '' ? "Alasan: " . e($reasonClean) . "\n" : '')
                . "\n{$footer}";

            $chatBtn = str_starts_with($chatUrl, 'https://')
                ? ['text' => '💬 Chat Admin', 'web_app' => ['url' => $chatUrl]]
                : ['text' => '💬 Chat Admin', 'url' => $chatUrl];

            $vpnBtn = str_starts_with($vpnUrl, 'https://')
                ? ['text' => '📋 Akun VPN Saya', 'web_app' => ['url' => $vpnUrl]]
                : ['text' => '📋 Akun VPN Saya', 'url' => $vpnUrl];

            return self::sendMessage($user->telegram_id, $text, [
                'inline_keyboard' => [
                    [
                        $chatBtn,
                        $vpnBtn,
                    ],
                ],
            ]);
        }

        $expFmt = $account->expired_at ? $account->expired_at->format('d M Y, H:i') . ' WIB' : '-';
        $text = "✅ <b>Suspend Akun VPN Anda Telah Dibuka!</b>\n\n"
            . "Protokol: <b>{$proto}</b>\n"
            . "Username: <code>{$uname}</code>\n"
            . "Server: {$srv}\n"
            . "Aktif Hingga: <b>{$expFmt}</b>\n\n"
            . "<i>Akun VPN Anda kini aktif kembali dan siap digunakan.</i>";

        $vpnUrl = "{$baseDomain}/my-vpn";
        $vpnBtn = str_starts_with($vpnUrl, 'https://')
            ? ['text' => '🚀 Buka Akun VPN Saya', 'web_app' => ['url' => $vpnUrl]]
            : ['text' => '🚀 Buka Akun VPN Saya', 'url' => $vpnUrl];

        return self::sendMessage($user->telegram_id, $text, [
            'inline_keyboard' => [
                [
                    $vpnBtn,
                ],
            ],
        ]);
    }

    /**
     * Notify all admins via Telegram when a customer VPN account is auto-suspended by the VPN server system.
     */
    public static function notifyAdminVpnAutoSuspended(\App\Models\VpnAccount $account, ?string $reason = null): int
    {
        $botToken = config('services.telegram.bot_token');
        if (empty($botToken)) {
            return 0;
        }

        $admins = User::where('role', 'admin')->whereNotNull('telegram_id')->get();
        if ($admins->isEmpty()) {
            return 0;
        }

        $account->loadMissing(['user', 'vpnServer']);
        $proto = strtoupper((string) $account->protocol);
        $uname = e((string) $account->username);
        $srv = e((string) ($account->vpnServer?->name ?: $account->display_domain ?: 'Default'));
        $owner = $account->user;
        $ownerName = e((string) ($owner?->full_name ?: $owner?->username ?: 'Tidak diketahui'));
        $ownerHandle = $owner?->username ? ' (@' . e($owner->username) . ')' : '';
        $reasonClean = trim((string) ($reason ?? ''));

        $baseDomain = self::resolveBaseDomain();
        $manageUrl = "{$baseDomain}/admin/vpn-accounts?tab=accounts&search=" . urlencode((string) $account->username);
        $manageBtn = str_starts_with($manageUrl, 'https://')
            ? ['text' => '🔧 Kelola Akun VPN', 'web_app' => ['url' => $manageUrl]]
            : ['text' => '🔧 Kelola Akun VPN', 'url' => $manageUrl];

        $text = "🚨 <b>Auto-Suspend Sistem VPN</b>\n\n"
            . "Pelanggan: <b>{$ownerName}</b>{$ownerHandle}\n"
            . "Protokol: <b>{$proto}</b>\n"
            . "Username: <code>{$uname}</code>\n"
            . "Server: {$srv}\n"
            . "Limit IP: " . max(1, (int) ($account->ip_limit ?? 1)) . " IP\n"
            . ($reasonClean !== '' ? "Alasan: " . e($reasonClean) . "\n" : '')
            . "\n<i>Akun telah dikunci otomatis & notifikasi sudah dikirim ke bot pelanggan.</i>";

        $sent = 0;
        foreach ($admins as $admin) {
            if (empty($admin->telegram_id)) {
                continue;
            }
            if (self::sendMessage($admin->telegram_id, $text, ['inline_keyboard' => [[$manageBtn]]])) {
                $sent++;
            }
        }

        return $sent;
    }

    /**
     * Notify all admins via Telegram when a PanelXray VPS reports unauthorized file tampering.
     *
     * @param array<int, string> $tamperFiles
     */
    public static function notifyAdminPanelTamperDetected(
        \App\Models\PanelLicense $license,
        array $tamperFiles,
        bool $autoRevoked
    ): int {
        $botToken = config('services.telegram.bot_token');
        if (empty($botToken)) {
            return 0;
        }

        $admins = User::where('role', 'admin')->whereNotNull('telegram_id')->get();
        if ($admins->isEmpty()) {
            return 0;
        }

        $label = e((string) ($license->label ?: 'VPS Client'));
        $key = e((string) $license->license_key);
        $ip = e((string) ($license->last_ip ?: $license->allowed_ip ?: '-'));
        $wm = e((string) ($license->watermark_code ?: '-'));

        $cleanFiles = array_slice(array_values(array_unique(array_filter(array_map(
            fn ($f) => trim((string) $f),
            $tamperFiles
        )))), 0, 10);

        $fileLines = !empty($cleanFiles)
            ? implode("\n", array_map(fn ($f) => "• <code>" . e($f) . "</code>", $cleanFiles))
            : "• <code>(manifest signature invalid)</code>";

        $statusLine = $autoRevoked
            ? "🔒 <b>Tindakan:</b> Lisensi OTOMATIS DI-REVOKE &amp; VPS di-Hard-Lock."
            : "⚠️ <b>Tindakan:</b> Auto-Revoke OFF — hanya dicatat di log (perlu tindakan manual Admin).";

        $baseDomain = self::resolveBaseDomain();
        $manageUrl = "{$baseDomain}/admin/panel-licenses?q=" . urlencode((string) $license->license_key);
        $manageBtn = str_starts_with($manageUrl, 'https://')
            ? ['text' => '🛡️ Buka Lisensi PanelXray', 'web_app' => ['url' => $manageUrl]]
            : ['text' => '🛡️ Buka Lisensi PanelXray', 'url' => $manageUrl];

        $text = "🚨 <b>ALERT ANTI-TAMPER PANELXRAY</b>\n\n"
            . "Terdeteksi modifikasi file ilegal pada VPS!\n"
            . "Label: <b>{$label}</b>\n"
            . "License Key: <code>{$key}</code>\n"
            . "IP VPS: <code>{$ip}</code>\n"
            . "Watermark: <code>{$wm}</code>\n\n"
            . "<b>File dimodifikasi / rusak:</b>\n{$fileLines}\n\n"
            . $statusLine;

        $sent = 0;
        foreach ($admins as $admin) {
            if (empty($admin->telegram_id)) {
                continue;
            }
            if (self::sendMessage($admin->telegram_id, $text, ['inline_keyboard' => [[$manageBtn]]])) {
                $sent++;
            }
        }

        return $sent;
    }

    /**
     * Send QRIS wallet top-up invoice (with dynamic QRIS photo when available) to customer Telegram bot.
     */
    public static function notifyCustomerWalletTopupCreated(\App\Models\WalletTopup $topup, ?string $dynamicQris): bool
    {
        $botToken = config('services.telegram.bot_token');
        if (empty($botToken)) {
            return false;
        }

        $topup->loadMissing('user');
        $user = $topup->user;
        if (!$user || empty($user->telegram_id)) {
            return false;
        }

        $amountFmt = number_format((int) $topup->amount, 0, ',', '.');
        $totalFmt = number_format((int) $topup->total_pay, 0, ',', '.');
        $uniqueCode = (int) ($topup->unique_code ?? 0);
        $expiresAt = $topup->expires_at ? $topup->expires_at->format('d M Y, H:i') : '-';
        $walletUrl = self::resolveBaseDomain() . '/wallet';

        $text = "💳 <b>Tagihan Top-Up Dompet Saldo (QRIS)</b>\n\n"
            . "Referensi: <code>{$topup->topup_ref}</code>\n"
            . "Nominal Saldo: <b>Rp {$amountFmt}</b>\n"
            . "Kode Unik: <code>+{$uniqueCode}</code>\n"
            . "Total Bayar Tepat: <b>Rp {$totalFmt}</b>\n"
            . "Batas Pembayaran: {$expiresAt} WIB\n\n";

        $walletBtn = str_starts_with($walletUrl, 'https://')
            ? ['text' => '💼 Buka Halaman Dompet', 'web_app' => ['url' => $walletUrl]]
            : ['text' => '💼 Buka Halaman Dompet', 'url' => $walletUrl];

        $replyMarkup = [
            'inline_keyboard' => [
                [
                    $walletBtn,
                ],
            ],
        ];

        if (!empty($dynamicQris)) {
            $text .= "👇 <b>Scan QRIS di atas dengan nominal tepat Rp {$totalFmt}</b>.\n"
                . "<i>Saldo dompet akan masuk otomatis segera setelah pembayaran terdeteksi.</i>";
            $qrImageUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=400x400&data=' . urlencode($dynamicQris);

            try {
                $response = Http::timeout(10)->post("https://api.telegram.org/bot{$botToken}/sendPhoto", [
                    'chat_id' => (string) $user->telegram_id,
                    'photo' => $qrImageUrl,
                    'caption' => $text,
                    'parse_mode' => 'HTML',
                    'reply_markup' => json_encode($replyMarkup),
                ]);

                if ($response->successful()) {
                    return true;
                }
                Log::warning("Telegram wallet topup QRIS photo failed for chat {$user->telegram_id}: " . $response->body());
            } catch (\Throwable $e) {
                Log::warning("Telegram wallet topup QRIS photo error for chat {$user->telegram_id}: " . $e->getMessage());
            }
        }

        $text .= "<i>Silakan selesaikan pembayaran melalui halaman Dompet di website.</i>";
        return self::sendMessage($user->telegram_id, $text, $replyMarkup);
    }

    /**
     * Notify customer via Telegram with a direct MiniApp (web_app) button when Admin replaces
     * one or more account credentials in their delivered order.
     */
    public static function notifyCustomerOrderStockReplaced(Order $order, int $replacedCount = 1, array $productNames = []): bool
    {
        $botToken = config('services.telegram.bot_token');
        if (empty($botToken)) {
            return false;
        }

        $order->loadMissing('customer');
        $customer = $order->customer;
        $chatId = $customer?->telegram_id ?: $order->checkout_chat_id;
        if (empty($chatId)) {
            return false;
        }

        $baseDomain = self::resolveBaseDomain();
        $accessToken = $order->generateTelegramAccessToken();
        $orderDetailUrl = "{$baseDomain}/orders/{$order->id}?token={$accessToken}";

        $prodList = array_values(array_unique(array_filter($productNames)));
        $prodText = !empty($prodList) ? e(implode(', ', $prodList)) : 'Produk Pesanan';

        $text = "🔄 <b>Detail Akun pada Pesanan Anda Telah Diganti!</b>\n\n"
            . "Order Ref: <code>{$order->order_ref}</code>\n"
            . "Produk: <b>{$prodText}</b>\n"
            . "Jumlah Akun Diganti: <b>{$replacedCount} unit</b>\n\n"
            . "<i>Admin telah mengganti detail akun pada pesanan Anda dengan stok pengganti baru. Klik tombol di bawah untuk langsung melihat akun pengganti yang sudah ditandai.</i>";

        $btn = str_starts_with($orderDetailUrl, 'https://')
            ? ['text' => '📱 Buka Pesanan di MiniApp', 'web_app' => ['url' => $orderDetailUrl]]
            : ['text' => '🌐 Cek Detail Pesanan', 'url' => $orderDetailUrl];

        return self::sendMessage($chatId, $text, [
            'inline_keyboard' => [[$btn]],
        ]);
    }

    /**
     * Send Custom Payment invoice (with dynamic QRIS photo when available) to linked customer Telegram bot.
     */
    public static function notifyCustomerCustomPaymentCreated(\App\Models\CustomPayment $invoice, ?string $dynamicQris): bool
    {
        $botToken = config('services.telegram.bot_token');
        if (empty($botToken)) {
            return false;
        }

        $invoice->loadMissing('customer');
        $user = $invoice->customer;
        if (!$user || empty($user->telegram_id)) {
            return false;
        }

        $amountFmt = number_format((int) $invoice->amount, 0, ',', '.');
        $totalFmt = number_format((int) $invoice->total_pay, 0, ',', '.');
        $uniqueCode = (int) ($invoice->unique_code ?? 0);
        $expiresAt = $invoice->expires_at ? ($invoice->expires_at->format('d M Y, H:i') . ' WIB') : 'Tanpa Batas Waktu';
        $payUrl = self::resolveBaseDomain() . '/pay/' . $invoice->public_token;

        $text = "🧾 <b>Tagihan Pembayaran Baru (QRIS)</b>\n\n"
            . "No. Invoice: <code>{$invoice->invoice_ref}</code>\n"
            . "Judul: <b>" . e($invoice->title) . "</b>\n"
            . "Nominal Pokok: Rp {$amountFmt}\n";

        if ($uniqueCode > 0) {
            $text .= "Kode Unik: <code>+{$uniqueCode}</code>\n";
        }

        $text .= "Total Bayar Tepat: <b>Rp {$totalFmt}</b>\n"
            . "Batas Pembayaran: {$expiresAt}\n";

        if (!empty($invoice->notes)) {
            $text .= "Catatan: <i>" . e(\Illuminate\Support\Str::limit(trim((string) $invoice->notes), 260)) . "</i>\n";
        }

        $text .= "\n";

        $payBtn = str_starts_with($payUrl, 'https://')
            ? ['text' => '💳 Buka Halaman Tagihan', 'web_app' => ['url' => $payUrl]]
            : ['text' => '💳 Buka Halaman Tagihan', 'url' => $payUrl];

        $replyMarkup = [
            'inline_keyboard' => [
                [$payBtn],
            ],
        ];

        if (!empty($dynamicQris)) {
            $text .= "👇 <b>Scan QRIS di atas dengan nominal tepat Rp {$totalFmt}</b>.\n"
                . "<i>Status tagihan akan otomatis berubah menjadi LUNAS setelah pembayaran terdeteksi.</i>";
            $qrImageUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=400x400&data=' . urlencode($dynamicQris);

            try {
                $response = Http::timeout(10)->post("https://api.telegram.org/bot{$botToken}/sendPhoto", [
                    'chat_id' => (string) $user->telegram_id,
                    'photo' => $qrImageUrl,
                    'caption' => $text,
                    'parse_mode' => 'HTML',
                    'reply_markup' => json_encode($replyMarkup),
                ]);

                if ($response->successful()) {
                    return true;
                }
                Log::warning("Telegram custom payment QRIS photo failed for chat {$user->telegram_id}: " . $response->body());
            } catch (\Throwable $e) {
                Log::warning("Telegram custom payment QRIS photo error for chat {$user->telegram_id}: " . $e->getMessage());
            }
        }

        $text .= "<i>Silakan buka halaman tagihan untuk menyelesaikan pembayaran QRIS.</i>";
        return self::sendMessage($user->telegram_id, $text, $replyMarkup);
    }

    /**
     * Send Telegram confirmation when a Custom Payment invoice is paid (to linked customer and admin chat).
     */
    public static function notifyCustomPaymentPaid(\App\Models\CustomPayment $invoice): void
    {
        $botToken = config('services.telegram.bot_token');
        if (empty($botToken)) {
            return;
        }

        $invoice->loadMissing('customer');
        $totalFmt = number_format((int) $invoice->total_pay, 0, ',', '.');
        $payUrl = self::resolveBaseDomain() . '/pay/' . $invoice->public_token;

        // 1. Customer notification
        if ($invoice->customer && !empty($invoice->customer->telegram_id)) {
            $btn = str_starts_with($payUrl, 'https://')
                ? ['text' => '🧾 Lihat Struk Lunas', 'web_app' => ['url' => $payUrl]]
                : ['text' => '🧾 Lihat Struk Lunas', 'url' => $payUrl];

            $customerText = "✅ <b>Pembayaran Tagihan Berhasil!</b>\n\n"
                . "No. Invoice: <code>{$invoice->invoice_ref}</code>\n"
                . "Judul: <b>" . e($invoice->title) . "</b>\n"
                . "Total Dibayar: <b>Rp {$totalFmt}</b>\n"
                . "Metode: " . e($invoice->verified_source_label) . "\n\n"
                . "<i>Terima kasih! Pembayaran Anda telah diverifikasi.</i>";

            self::sendMessage($invoice->customer->telegram_id, $customerText, [
                'inline_keyboard' => [[$btn]],
            ]);
        }

        // 2. Admin alert (if admin_chat_id configured)
        $adminChatId = BotSetting::where('key', 'admin_chat_id')->value('value')
            ?? config('services.telegram.admin_chat_id');

        if (!empty($adminChatId) && (string) $adminChatId !== (string) ($invoice->customer?->telegram_id ?? '')) {
            $adminText = "💰 <b>Custom Payment Lunas!</b>\n\n"
                . "No. Invoice: <code>{$invoice->invoice_ref}</code>\n"
                . "Judul: <b>" . e($invoice->title) . "</b>\n"
                . "Penerima: " . e($invoice->display_recipient) . "\n"
                . "Total Masuk: <b>Rp {$totalFmt}</b>\n"
                . "Verifikasi: " . e($invoice->verified_source_label);

            self::sendMessage($adminChatId, $adminText);
        }
    }

    /**
     * Send an HTML Telegram message (with optional inline keyboard reply_markup).
     */
    public static function sendMessage(string|int $chatId, string $text, ?array $replyMarkup = null): bool
    {
        $botToken = config('services.telegram.bot_token');
        $chatIdStr = trim((string) $chatId);
        if (empty($botToken) || $chatIdStr === '') {
            return false;
        }

        $payload = [
            'chat_id' => $chatIdStr,
            'text' => $text,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true,
        ];
        if (!empty($replyMarkup)) {
            $payload['reply_markup'] = json_encode($replyMarkup);
        }

        try {
            $response = Http::timeout(10)->post("https://api.telegram.org/bot{$botToken}/sendMessage", $payload);

            if (!$response->successful()) {
                Log::warning("Telegram API failed for chat {$chatIdStr}: " . $response->body());
                return false;
            }
            return true;
        } catch (\Throwable $e) {
            Log::error("Gagal mengirim pesan Telegram ke {$chatIdStr}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Helper to send Telegram message (legacy alias for sendMessage).
     */
    public static function sendTelegramMessage(string $chatId, string $text)
    {
        return self::sendMessage($chatId, $text);
    }
}

