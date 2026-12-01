<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockUnit;
use App\Models\WithdrawalRequest;
use App\Models\User;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SellerController extends Controller
{
    use \App\Traits\ParsesStockBlocks;
    // ==========================================
    // SELLER DASHBOARD
    // ==========================================
    public function dashboard(Request $request)
    {
        \App\Services\HeldFundService::runOpportunisticRelease();

        $sellerId = Auth::id();
        $user = Auth::user();
        $productId = $request->query('product_id');

        // Held Balance
        $heldQuery = DB::table('held_funds')
            ->where('seller_id', $sellerId)
            ->where('status', 'held');
        if ($productId) {
            $heldQuery->where('product_id', $productId);
        }
        $heldBalance = (int) $heldQuery->sum('amount');

        // Stock stats
        $stockQuery = StockUnit::where('seller_id', $sellerId);
        if ($productId) {
            $stockQuery->where('product_id', $productId);
        }
        $readyStockCount = (clone $stockQuery)->where('stock_status', 'ready')->where('is_sold', false)->count();
        $savedStockCount = (clone $stockQuery)->whereIn('stock_status', ['saved_for_verification', 'saved_ready_notified'])->where('is_sold', false)->count();
        $soldStockCount = (clone $stockQuery)->where('is_sold', true)->count();

        // Finance stats
        $pendingWithdrawalCount = WithdrawalRequest::where('seller_id', $sellerId)->where('status', 'pending')->count();
        $approvedWithdrawalCount = WithdrawalRequest::where('seller_id', $sellerId)->where('status', 'approved')->count();

        // Filter rentang waktu untuk pendapatan kotor
        $earningsDays = $request->query('earnings_days', 'all');
        if (!in_array($earningsDays, ['7', '30', '90', '365', 'all'])) {
            $earningsDays = 'all';
        }

        $earningsQuery = DB::table('stock_units')
            ->join('products', 'stock_units.product_id', '=', 'products.id')
            ->join('orders', 'stock_units.sold_order_id', '=', 'orders.id')
            ->where('stock_units.seller_id', $sellerId)
            ->where('stock_units.is_sold', true);

        if ($productId) {
            $earningsQuery->where('stock_units.product_id', $productId);
        }

        if ($earningsDays !== 'all') {
            $dateLimit = now()->subDays((int) $earningsDays)->startOfDay();
            $earningsQuery->where('orders.created_at', '>=', $dateLimit);
        }

        $monthlyEarnings = (int) $earningsQuery->sum('products.price');

        // Log diagnostik untuk didebug di laravel.log
        \Log::info("DIAGNOSTIC - Seller Earnings Filter: days={$earningsDays}, sum={$monthlyEarnings}, sql=" . $earningsQuery->toSql() . ", bindings=" . json_encode($earningsQuery->getBindings()));

        if ($user->commission_per_product) {
            $monthlyCommission = (int) (clone $earningsQuery)->selectRaw("SUM(products.price * COALESCE(products.platform_fee_percent, " . (int)($user->platform_fee_percent ?? 10) . ") / 100) as comm")->value('comm');
        } else {
            $feePercent = $user->platform_fee_percent ?? 10;
            $monthlyCommission = (int) ($monthlyEarnings * $feePercent / 100);
        }
        $monthlyNet = $monthlyEarnings - $monthlyCommission;

        // 1. Total Sales (earnings sum of their sold stock units where orders are delivered)
        $totalSalesQuery = DB::table('stock_units')
            ->join('products', 'stock_units.product_id', '=', 'products.id')
            ->join('orders', 'stock_units.sold_order_id', '=', 'orders.id')
            ->where('stock_units.seller_id', $sellerId)
            ->where('stock_units.is_sold', true)
            ->where('orders.status', 'delivered');
        if ($productId) {
            $totalSalesQuery->where('stock_units.product_id', $productId);
        }
        $totalSales = (int) $totalSalesQuery->sum('products.price');

        // 2. Delivered orders containing their stock units
        $deliveredOrders = Order::where('status', 'delivered')
            ->whereHas('stockUnits', function ($query) use ($sellerId, $productId) {
                $query->where('seller_id', $sellerId);
                if ($productId) {
                    $query->where('product_id', $productId);
                }
            })->count();

        // 3. Cancelled and expired orders containing their stock units
        $cancelledOrders = Order::whereIn('status', ['cancelled', 'expired'])
            ->whereHas('stockUnits', function ($query) use ($sellerId, $productId) {
                $query->where('seller_id', $sellerId);
                if ($productId) {
                    $query->where('product_id', $productId);
                }
            })->count();

        $totalOrders = $deliveredOrders + $cancelledOrders;

        // 4. Total products owned by them
        $totalProducts = Product::where('creator_id', $sellerId)->count();

        // 5. Latest 5 delivered orders containing their stock units
        $latestOrders = Order::with(['customer', 'stockUnits.product'])
            ->where('status', 'delivered')
            ->whereHas('stockUnits', function ($query) use ($sellerId, $productId) {
                $query->where('seller_id', $sellerId);
                if ($productId) {
                    $query->where('product_id', $productId);
                }
            })
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        // 6. Dynamic trend logic based on filtered days
        $daysParam = $request->query('days', 7);
        if ($daysParam === 'all' || $daysParam === 'all_time') {
            $days = 'all';
        } else {
            $days = (int) $daysParam;
            if (!in_array($days, [7, 14, 30, 180, 365])) {
                $days = 7;
            }
        }

        $chartLabels = [];
        $chartData = [];

        if ($days === 'all') {
            for ($i = 11; $i >= 0; $i--) {
                $monthObj = now()->subMonths($i);
                $start = (clone $monthObj)->startOfMonth()->startOfDay();
                $end = (clone $monthObj)->endOfMonth()->endOfDay();

                $chartLabels[] = $monthObj->format('M Y');

                $chartDataQuery = DB::table('stock_units')
                    ->join('products', 'stock_units.product_id', '=', 'products.id')
                    ->join('orders', 'stock_units.sold_order_id', '=', 'orders.id')
                    ->where('stock_units.seller_id', $sellerId)
                    ->where('stock_units.is_sold', true)
                    ->where('orders.status', 'delivered')
                    ->whereBetween('orders.delivered_at', [$start, $end]);

                if ($productId) {
                    $chartDataQuery->where('stock_units.product_id', $productId);
                }

                $chartData[] = (int) $chartDataQuery->sum('products.price');
            }
        } else {
            for ($i = $days - 1; $i >= 0; $i--) {
                $dateObj = now()->subDays($i);
                $date = $dateObj->toDateString();

                if ($days > 30) {
                    $chartLabels[] = $dateObj->format('d M y');
                } else {
                    $chartLabels[] = $dateObj->format('d M');
                }

                $chartDataQuery = DB::table('stock_units')
                    ->join('products', 'stock_units.product_id', '=', 'products.id')
                    ->join('orders', 'stock_units.sold_order_id', '=', 'orders.id')
                    ->where('stock_units.seller_id', $sellerId)
                    ->where('stock_units.is_sold', true)
                    ->where('orders.status', 'delivered')
                    ->whereDate('orders.delivered_at', $date);

                if ($productId) {
                    $chartDataQuery->where('stock_units.product_id', $productId);
                }

                $chartData[] = (int) $chartDataQuery->sum('products.price');
            }
        }

        // Advanced Analytics for Seller Dashboard
        $ratingQuery = DB::table('reviews')
            ->join('products', 'reviews.product_id', '=', 'products.id')
            ->where('products.creator_id', $sellerId);
        if ($productId) {
            $ratingQuery->where('reviews.product_id', $productId);
        }
        $avgRating = $ratingQuery->avg('reviews.rating') ?? 0;
        $totalReviews = $ratingQuery->count();

        $topProductsQuery = DB::table('stock_units')
            ->join('products', 'stock_units.product_id', '=', 'products.id')
            ->select('products.name', 'products.price', DB::raw('count(stock_units.id) as units_sold'), DB::raw('sum(products.price) as total_earnings'))
            ->where('stock_units.seller_id', $sellerId)
            ->where('stock_units.is_sold', true);
        if ($productId) {
            $topProductsQuery->where('stock_units.product_id', $productId);
        }
        $topProducts = $topProductsQuery->groupBy('products.id', 'products.name', 'products.price')
            ->orderByDesc('units_sold')
            ->take(5)
            ->get();

        $productShareQuery = DB::table('stock_units')
            ->join('products', 'stock_units.product_id', '=', 'products.id')
            ->select('products.name', DB::raw('count(stock_units.id) as units_sold'))
            ->where('stock_units.seller_id', $sellerId)
            ->where('stock_units.is_sold', true);
        if ($productId) {
            $productShareQuery->where('stock_units.product_id', $productId);
        }
        $productShare = $productShareQuery->groupBy('products.id', 'products.name')
            ->orderByDesc('units_sold')
            ->get();

        $shareLabels = $productShare->pluck('name')->toArray();
        $shareData = $productShare->pluck('units_sold')->toArray();

        // Fetch products available for this seller to filter on the dashboard
        $products = Product::where('creator_id', $sellerId)
            ->orWhereHas('workers', function($q) use ($sellerId) {
                $q->where('user_id', $sellerId);
            })->orderBy('name')->get();

        return view('seller.dashboard', compact(
            'user',
            'readyStockCount',
            'savedStockCount',
            'soldStockCount',
            'pendingWithdrawalCount',
            'approvedWithdrawalCount',
            'monthlyEarnings',
            'monthlyCommission',
            'monthlyNet',
            'earningsDays',
            'totalSales',
            'deliveredOrders',
            'cancelledOrders',
            'totalOrders',
            'totalProducts',
            'latestOrders',
            'chartLabels',
            'chartData',
            'days',
            'heldBalance',
            'avgRating',
            'totalReviews',
            'topProducts',
            'shareLabels',
            'shareData',
            'products',
            'productId'
        ));
    }

    // ==========================================
    // STOCK MANAGEMENT
    // ==========================================
    public function stock(Request $request)
    {
        $sellerId = Auth::id();
        $status = $request->get('status');

        $query = StockUnit::with(['product', 'uploader', 'order.customer'])->where('seller_id', $sellerId);

        if ($status === 'ready') {
            $query->where('stock_status', 'ready')->where('is_sold', false);
        } elseif ($status === 'saved_for_verification') {
            $query->where('is_sold', false)->whereIn('stock_status', ['saved_for_verification', 'saved_ready_notified']);
        } elseif ($status === 'terjual') {
            $query->where('is_sold', true);
        }

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('raw_text', 'like', "%{$search}%")
                  ->orWhere('stock_status', 'like', "%{$search}%")
                  ->orWhereHas('product', function ($pq) use ($search) {
                      $pq->where('name', 'like', "%{$search}%");
                  })
                  ->orWhereHas('order.customer', function ($cq) use ($search) {
                      $cq->where('username', 'like', "%{$search}%")
                         ->orWhere('full_name', 'like', "%{$search}%")
                         ->orWhere('telegram_id', 'like', "%{$search}%");
                  });
            });
        }

        // Metrics
        $metricsQuery = StockUnit::where('seller_id', $sellerId);

        if ($request->filled('product_id')) {
            $metricsQuery->where('product_id', $request->product_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $metricsQuery->where(function ($q) use ($search) {
                $q->where('raw_text', 'like', "%{$search}%")
                  ->orWhere('stock_status', 'like', "%{$search}%")
                  ->orWhereHas('product', function ($pq) use ($search) {
                      $pq->where('name', 'like', "%{$search}%");
                  })
                  ->orWhereHas('order.customer', function ($cq) use ($search) {
                      $cq->where('username', 'like', "%{$search}%")
                         ->orWhere('full_name', 'like', "%{$search}%")
                         ->orWhere('telegram_id', 'like', "%{$search}%");
                  });
            });
        }

        $totalStock = (clone $metricsQuery)->count();
        $readyStock = (clone $metricsQuery)->where('is_sold', false)->where('stock_status', 'ready')->count();
        $awaitingStock = (clone $metricsQuery)->where('is_sold', false)->where('stock_status', 'awaiting_benefits')->count();
        $savedStock = (clone $metricsQuery)->where('is_sold', false)->whereIn('stock_status', ['saved_for_verification', 'saved_ready_notified'])->count();
        $soldStock = (clone $metricsQuery)->where('is_sold', true)->count();

        $stocks = $query->orderBy('created_at', 'desc')->paginate(15);

        // Fetch non-VPN products available for this seller to upload stock (either created by them or they are workers)
        $products = Product::where('is_vpn', false)
            ->where(function ($q) use ($sellerId) {
                $q->where('creator_id', $sellerId)
                    ->orWhereHas('workers', function ($wq) use ($sellerId) {
                        $wq->where('user_id', $sellerId);
                    });
            })
            ->orderBy('name')
            ->get();
        $allMoveProducts = $products;

        return view('seller.stock.index', compact(
            'stocks', 'products', 'allMoveProducts', 'status',
            'totalStock', 'readyStock', 'awaitingStock', 'savedStock', 'soldStock'
        ));
    }

    public function storeStock(Request $request)
    {
        $sellerId = Auth::id();
        $user = Auth::user();

        $request->validate([
            'product_id' => 'required|exists:products,id',
            'stock_status' => 'required|in:ready,saved_for_verification',
            'raw_text' => 'required|string',
        ]);

        // Verify seller is allowed to upload stock for this product
        $allowed = Product::where('id', $request->product_id)
            ->where(function($q) use ($sellerId) {
                $q->where('creator_id', $sellerId)
                  ->orWhereHas('workers', function($w) use ($sellerId) {
                      $w->where('user_id', $sellerId);
                  });
            })->exists();

        if (!$allowed) {
            return redirect()->back()->with('error', __('Anda tidak memiliki hak untuk mengunggah stok pada produk ini.'));
        }

        $stockStatus = $request->stock_status;
        $availableAt = null;
        if ($stockStatus === 'saved_for_verification') {
            $saveHours = (int)($user->seller_save_hours ?? 80);
            $availableAt = now()->addHours($saveHours);
        }

        // Split raw text into individual stock blocks supporting line dividers & double-newlines
        $product = Product::findOrFail($request->product_id);
        if ((bool) $product->is_vpn) {
            return redirect()->back()
                ->with('error', __('Produk VPN tidak menggunakan stok manual. Silakan kelola akun VPN melalui menu Kelola VPN.'))
                ->withInput();
        }
        $isVcc = (bool) $product->is_vcc;
        $vccServices = [];
        if ($isVcc) {
            $vccServices = (array) ($product->vcc_services ?? []);
            if (empty($vccServices)) {
                $vccServices = \App\Models\BotSetting::getVccServicesList();
            }
            if ($request->filled('vcc_services_target') && is_array($request->vcc_services_target)) {
                $filtered = array_intersect($vccServices, $request->vcc_services_target);
                if (!empty($filtered)) {
                    $vccServices = $filtered;
                }
            }
        }

        $blocks = $this->splitStockBlocks($request->raw_text);
        $count = 0;

        foreach ($blocks as $block) {
            if (!empty($block)) {
                if ($isVcc && !empty($vccServices)) {
                    $vccGroupId = (string) \Illuminate\Support\Str::uuid();
                    foreach ($vccServices as $service) {
                        StockUnit::create([
                            'product_id' => $request->product_id,
                            'raw_text' => $block,
                            'stock_status' => $stockStatus,
                            'vcc_service' => $service,
                            'vcc_group_id' => $vccGroupId,
                            'is_sold' => false,
                            'available_at' => $availableAt,
                            'seller_id' => $sellerId,
                            'uploaded_by_id' => $sellerId,
                        ]);
                        $count++;
                    }
                } else {
                    StockUnit::create([
                        'product_id' => $request->product_id,
                        'raw_text' => $block,
                        'stock_status' => $stockStatus,
                        'is_sold' => false,
                        'available_at' => $availableAt,
                        'seller_id' => $sellerId,
                        'uploaded_by_id' => $sellerId,
                    ]);
                    $count++;
                }
            }
        }

        if ($stockStatus === 'ready' && $count > 0) {
            try {
                \App\Services\RestockAlertService::notifySubscribers($product, $count);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Seller restock alert error: ' . $e->getMessage());
            }
        }

        return redirect()->route('seller.stock.index')->with('success', __(":count stok berhasil diunggah.", ["count" => $count]));
    }

    public function updateStock(Request $request, $id)
    {
        $sellerId = Auth::id();
        $user = Auth::user();

        $request->validate([
            'product_id' => 'required|exists:products,id',
            'stock_status' => 'required|in:ready,saved_for_verification',
            'raw_text' => 'required|string',
        ]);

        $stock = StockUnit::where('id', $id)
            ->where(function ($q) use ($sellerId) {
                $q->where('uploaded_by_id', $sellerId)
                  ->orWhere('seller_id', $sellerId);
            })->firstOrFail();

        if ($stock->is_sold) {
            return redirect()->route('seller.stock.index')->with('error', __('Stok yang sudah terjual tidak dapat diedit.'));
        }

        // Verify seller is allowed to manage this product
        $allowed = Product::where('id', $request->product_id)
            ->where(function($q) use ($sellerId) {
                $q->where('creator_id', $sellerId)
                  ->orWhereHas('workers', function($w) use ($sellerId) {
                      $w->where('user_id', $sellerId);
                  });
            })->exists();

        if (!$allowed) {
            return redirect()->back()->with('error', __('Anda tidak memiliki hak untuk mengelola stok pada produk ini.'));
        }

        $stockStatus = $request->stock_status;
        $availableAt = null;
        if ($stockStatus === 'saved_for_verification') {
            $saveHours = (int)($user->seller_save_hours ?? 80);
            $availableAt = now()->addHours($saveHours);
        }

        $stock->update([
            'product_id' => $request->product_id,
            'raw_text' => trim($request->raw_text),
            'stock_status' => $stockStatus,
            'available_at' => $availableAt,
        ]);

        return redirect()->route('seller.stock.index')->with('success', __('Detail stok berhasil diperbarui.'));
    }

    public function moveStock(Request $request, $id)
    {
        $sellerId = Auth::id();
        $user = Auth::user();

        $request->validate([
            'product_id' => 'required|exists:products,id',
            'stock_status' => 'required|in:ready,saved_for_verification,terjual',
        ]);

        $stock = StockUnit::where('seller_id', $sellerId)->findOrFail($id);

        // Verify seller is allowed to move stock to this product
        $allowed = Product::where('id', $request->product_id)
            ->where(function($q) use ($sellerId) {
                $q->where('creator_id', $sellerId)
                  ->orWhereHas('workers', function($w) use ($sellerId) {
                      $w->where('user_id', $sellerId);
                  });
            })->exists();

        if (!$allowed) {
            return redirect()->back()->with('error', __('Anda tidak memiliki hak untuk memindahkan stok ke produk ini.'));
        }

        $stock->product_id = $request->product_id;

        if ($request->stock_status === 'terjual') {
            $stock->is_sold = true;
        } else {
            $stock->is_sold = false;
            $stock->sold_order_id = null;
            $stock->stock_status = $request->stock_status;

            if ($request->stock_status === 'saved_for_verification') {
                $saveHours = (int)($user->seller_save_hours ?? 80);
                $stock->available_at = now()->addHours($saveHours);
            } else {
                $stock->available_at = null;
            }
        }

        $stock->save();

        return back()->with('success', __('Status/Produk stok berhasil dipindahkan.'));
    }

    public function checkoutStocks(Request $request)
    {
        $request->validate([
            'ids' => 'required|string',
        ]);

        $ids = json_decode($request->ids, true);
        if (!is_array($ids) || empty($ids)) {
            return back()->with('error', __('Tidak ada stok terpilih.'));
        }

        $user = \Illuminate\Support\Facades\Auth::user();

        // Limit pending orders
        $pendingCount = \App\Models\Order::where('customer_id', $user->id)
            ->where('status', 'pending_payment')
            ->count();
        if ($pendingCount >= 2) {
            return back()->with('error', __('Anda memiliki terlalu banyak pesanan yang menunggu pembayaran.'));
        }

        try {
            \Illuminate\Support\Facades\DB::beginTransaction();

            $stocks = StockUnit::with('product')
                ->whereIn('id', $ids)
                ->where('seller_id', $user->id) // Security: only allow checking out their own stocks from the seller stock table
                ->lockForUpdate()
                ->get();

            if ($stocks->count() !== count($ids)) {
                throw new \Exception(__('Beberapa stok tidak ditemukan atau bukan milik Anda.'));
            }

            $subtotal = 0;
            $itemsGroup = [];
            $reservedIds = [];

            foreach ($stocks as $stock) {
                if ($stock->is_sold || $stock->sold_order_id) {
                    throw new \Exception(__('Stok ID #:id sudah dibeli atau tidak tersedia.', ['id' => $stock->id]));
                }
                if (!in_array($stock->stock_status, ['ready', 'awaiting_benefits', 'saved_for_verification'])) {
                    throw new \Exception(__('Stok ID #:id memiliki status yang tidak valid untuk dicheckout.', ['id' => $stock->id]));
                }

                $product = $stock->product;
                if (!$product || $product->is_suspended) {
                    throw new \Exception(__('Produk untuk stok ID #:id tidak aktif.', ['id' => $stock->id]));
                }

                $subtotal += $product->price;
                
                if (!isset($itemsGroup[$product->id])) {
                    $itemsGroup[$product->id] = [
                        'product_id' => $product->id,
                        'price' => $product->price,
                        'quantity' => 0
                    ];
                }
                $itemsGroup[$product->id]['quantity']++;
                $reservedIds[] = $stock->id;
            }

            $uniqueCode = rand(1, 200);
            $totalAmount = $subtotal + $uniqueCode;
            
            $timestamp = now()->format('ymdHis');
            $randomHex = strtoupper(substr(md5(uniqid()), 0, 5));
            $orderRef = 'ORD' . $timestamp . $randomHex;

            $expiryMinutes = (int)(\App\Models\BotSetting::where('key', 'checkout_expiry_minutes')->value('value') ?? 15);
            $expiresAt = now()->addMinutes($expiryMinutes);

            $order = \App\Models\Order::create([
                'order_ref' => $orderRef,
                'customer_id' => $user->id,
                'subtotal' => $subtotal,
                'unique_code' => $uniqueCode,
                'total_amount' => $totalAmount,
                'status' => 'pending_payment',
                'expires_at' => $expiresAt,
            ]);

            foreach ($itemsGroup as $item) {
                \App\Models\OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['price'],
                ]);
            }

            \App\Models\Payment::create([
                'order_id' => $order->id,
                'payment_ref' => 'PAY-' . $orderRef,
                'expected_amount' => $totalAmount,
                'status' => 'pending',
            ]);

            foreach ($stocks as $stock) {
                $stock->update([
                    'stock_status' => 'reserved_checkout',
                    'sold_order_id' => $order->id
                ]);
            }

            \Illuminate\Support\Facades\DB::table('audit_logs')->insert([
                'action' => 'order_create_specific_stock',
                'actor_id' => $user->id,
                'entity_type' => 'order',
                'entity_id' => $order->id,
                'detail' => \App\Models\AuditLog::maskSensitiveData("qty=" . count($reservedIds) . "; subtotal={$subtotal}; total={$totalAmount}; reserved_stock_ids=[" . implode(',', $reservedIds) . "]"),
                'created_at' => now(),
            ]);

            \Illuminate\Support\Facades\DB::commit();

            \App\Services\TelegramService::notifyAdminNewOrder($order);
            \App\Models\User::where('role', 'admin')->get()->each(function ($admin) use ($order) {
                $admin->notify(new \App\Notifications\OrderCreatedNotification($order));
            });

            return redirect()->route('checkout.success', ['order_ref' => $orderRef])->with('checkout_new', true);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return back()->with('error', $e->getMessage());
        }
    }

    public function bulkMoveStock(Request $request)
    {
        $sellerId = Auth::id();
        $user = Auth::user();

        $request->validate([
            'ids' => 'required|string',
            'product_id' => 'nullable|exists:products,id',
            'stock_status' => 'required|in:ready,saved_for_verification',
        ]);

        $ids = json_decode($request->ids, true);
        if (!is_array($ids) || empty($ids)) {
            return back()->with('error', __('Tidak ada stok terpilih.'));
        }

        // Verify product if filled
        if ($request->filled('product_id')) {
            $allowed = Product::where('id', $request->product_id)
                ->where(function($q) use ($sellerId) {
                    $q->where('creator_id', $sellerId)
                      ->orWhereHas('workers', function($w) use ($sellerId) {
                          $w->where('user_id', $sellerId);
                      });
                })->exists();

            if (!$allowed) {
                return redirect()->back()->with('error', __('Anda tidak memiliki hak untuk memindahkan stok ke produk ini.'));
            }
        }

        $stockUnits = StockUnit::whereIn('id', $ids)->where('seller_id', $sellerId)->where('is_sold', false)->get();
        if ($stockUnits->isEmpty()) {
            return back()->with('error', __('Stok terpilih tidak ditemukan atau sudah terjual.'));
        }

        $saveHours = (int)($user->seller_save_hours ?? 80);

        $count = 0;
        foreach ($stockUnits as $stock) {
            if ($request->filled('product_id')) {
                $stock->product_id = $request->product_id;
            }
            $stock->stock_status = $stock->stock_status; // Keep or change
            $stock->stock_status = $request->stock_status;
            $stock->sold_order_id = null;

            if ($request->stock_status === 'saved_for_verification') {
                $stock->available_at = now()->addHours($saveHours);
            } else {
                $stock->available_at = null;
            }

            $stock->save();
            $count++;
        }

        return back()->with('success', __(":count status/produk stok berhasil dipindahkan secara masal.", ["count" => $count]));
    }

    public function destroyStock($id)
    {
        $stock = StockUnit::where('seller_id', Auth::id())->findOrFail($id);
        if ($stock->is_sold) {
            return redirect()->back()->with('error', __('Stok yang sudah terjual tidak dapat dihapus.'));
        }
        $stock->delete();
        return redirect()->back()->with('success', __('Stok berhasil dihapus.'));
    }

    public function bulkDestroyStock(Request $request)
    {
        $sellerId = Auth::id();

        $request->validate([
            'ids' => 'required|string',
        ]);

        $ids = json_decode($request->ids, true);
        if (!is_array($ids) || empty($ids)) {
            return back()->with('error', __('Tidak ada stok terpilih.'));
        }

        $count = StockUnit::whereIn('id', $ids)->where('seller_id', $sellerId)->where('is_sold', false)->delete();

        return back()->with('success', __(":count stok berhasil dihapus secara masal.", ["count" => $count]));
    }

    // ==========================================
    // PRODUCT MANAGEMENT (WITH WORKERS)
    // ==========================================
    public function products()
    {
        $sellerId = Auth::id();

        // Products owned by this seller
        $myProducts = Product::with(['workers', 'stockUnits'])->where('creator_id', $sellerId)->get();

        // Products this seller works on
        $workedProducts = Product::with('stockUnits')
            ->whereHas('workers', function($q) use ($sellerId) {
                $q->where('user_id', $sellerId);
            })->get();

        // All sellers available to be added as workers
        $allSellers = User::where('role', 'seller')->where('id', '!=', $sellerId)->get();

        return view('seller.products.index', compact('myProducts', 'workedProducts', 'allSellers'));
    }

    public function storeProduct(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|integer|min:0',
            'description' => 'nullable|string',
            'warranty_days' => 'required_if:enable_warranty,1|nullable|integer|min:1',
            'vcc_services' => 'required_if:is_vcc,1|nullable|array',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:2048',
        ]);

        $imagePath = null;
        if ($request->hasFile('image') && $request->file('image')->isValid()) {
            $imagePath = $request->file('image')->store('products', 'public');
        }

        Product::create([
            'name' => $request->name,
            'price' => $request->price,
            'description' => $request->description ?? '',
            'image' => $imagePath,
            'creator_id' => Auth::id(),
            'is_suspended' => false,
            'warranty_days' => $request->has('enable_warranty') ? $request->warranty_days : 0,
            'is_vcc' => $request->has('is_vcc'),
            'vcc_services' => $request->has('is_vcc') ? array_values(array_unique(array_filter((array)$request->input('vcc_services', [])))) : null,
        ]);

        return redirect()->route('seller.products.index')->with('success', __('Produk baru berhasil dibuat.'));
    }

    public function addWorker(Request $request, $id)
    {
        $product = Product::where('creator_id', Auth::id())->findOrFail($id);
        
        $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        $user = User::findOrFail($request->user_id);
        if ($user->role !== 'seller') {
            return redirect()->back()->with('error', __('Hanya pengguna dengan role seller yang dapat ditambahkan sebagai worker.'));
        }

        // Attach worker
        if (!$product->workers()->where('user_id', $user->id)->exists()) {
            $product->workers()->attach($user->id);
        }

        return redirect()->back()->with('success', __('Worker berhasil ditambahkan ke produk Anda.'));
    }

    public function removeWorker($id, $userId)
    {
        $product = Product::where('creator_id', Auth::id())->findOrFail($id);
        $ownerId = Auth::id();

        // Detach worker
        $product->workers()->detach($userId);

        // Transfer stock ownership to the product owner
        $stocks = StockUnit::where('product_id', $product->id)
            ->where('seller_id', $userId)
            ->get();

        foreach ($stocks as $stock) {
            $stock->uploaded_by_id = $stock->uploaded_by_id ?? $userId;
            $stock->seller_id = $ownerId;
            $stock->save();
        }

        return redirect()->back()->with('success', __('Worker berhasil dihapus dari produk Anda, dan kepemilikan stok miliknya telah dialihkan kepada Anda.'));
    }

    public function updateProduct(Request $request, $id)
    {
        $product = Product::where('creator_id', Auth::id())->findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|integer|min:0',
            'description' => 'nullable|string',
            'warranty_days' => 'required_if:enable_warranty,1|nullable|integer|min:1',
            'vcc_services' => 'required_if:is_vcc,1|nullable|array',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:2048',
        ]);

        $updateData = [
            'name' => $request->name,
            'price' => $request->price,
            'description' => $request->description ?? '',
            'warranty_days' => $request->has('enable_warranty') ? $request->warranty_days : 0,
            'is_vcc' => $request->has('is_vcc'),
            'vcc_services' => $request->has('is_vcc') ? array_values(array_unique(array_filter((array)$request->input('vcc_services', [])))) : null,
        ];

        if ($request->hasFile('image') && $request->file('image')->isValid()) {
            if ($product->image && \Illuminate\Support\Facades\Storage::disk('public')->exists($product->image)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($product->image);
            }
            $updateData['image'] = $request->file('image')->store('products', 'public');
        }

        $product->update($updateData);

        return redirect()->route('seller.products.index')->with('success', __('Informasi produk berhasil diperbarui.'));
    }

    public function destroyProduct($id)
    {
        $product = Product::where('creator_id', Auth::id())->findOrFail($id);

        try {
            $productId = $product->id;
            
            // Delete all unsold stock units of this product
            \App\Models\StockUnit::where('product_id', $productId)->where('is_sold', false)->delete();
            // Delete from all user carts
            \Illuminate\Support\Facades\DB::table('cart_items')->where('product_id', $productId)->delete();

            $product->delete();
            return redirect()->route('seller.products.index')->with('success', __('Produk berhasil dihapus.'));
        } catch (\Exception $e) {
            return redirect()->route('seller.products.index')->with('swal_error', 'Gagal menghapus produk: ' . $e->getMessage());
        }
    }

    public function exportUnsoldStock($id)
    {
        $product = \App\Models\Product::where('creator_id', Auth::id())->findOrFail($id);

        $stockUnits = \App\Models\StockUnit::with(['uploader', 'seller'])
            ->where('product_id', $product->id)
            ->where('is_sold', false)
            ->orderBy('created_at', 'desc')
            ->get();

        if ($stockUnits->isEmpty()) {
            return redirect()->back()->with('error', __('Tidak ada stok belum terjual yang tersedia untuk diekspor.'));
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Sisa Stok');
        $sheet->setShowGridlines(true);

        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 11,
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '198754'],
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color' => ['rgb' => 'D3D3D3'],
                ],
            ],
        ];

        $dataBorderStyle = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color' => ['rgb' => 'E0E0E0'],
                ],
            ],
        ];

        $headers = ['No', 'Produk', 'Detail Akun (Raw Text)', 'Status', 'Uploader', 'Tanggal Input'];
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '1', $header);
            $col++;
        }
        $sheet->getStyle('A1:F1')->applyFromArray($headerStyle);
        $sheet->getRowDimension(1)->setRowHeight(25);

        $row = 2;
        $no = 1;
        foreach ($stockUnits as $unit) {
            $sheet->setCellValue('A' . $row, $no++);
            $sheet->setCellValue('B' . $row, $product->name);
            $sheet->setCellValue('C' . $row, $unit->raw_text);
            $sheet->setCellValue('D' . $row, strtoupper($unit->stock_status));
            
            $uploaderName = $unit->uploader->full_name ?? $unit->uploader->username ?? ($unit->seller->full_name ?? $unit->seller->username ?? 'Seller');
            $sheet->setCellValue('E' . $row, $uploaderName);
            $sheet->setCellValue('F' . $row, $unit->created_at ? $unit->created_at->format('Y-m-d H:i:s') : '-');

            $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('D' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('F' . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

            $sheet->getStyle('A' . $row . ':F' . $row)->applyFromArray($dataBorderStyle);
            
            $statusColor = '000000';
            $statusBg = 'FFFFFF';
            if ($unit->stock_status === 'ready') {
                $statusColor = '198754';
                $statusBg = 'D1E7DD';
            } elseif ($unit->stock_status === 'awaiting_benefits') {
                $statusColor = 'A18000';
                $statusBg = 'FFF3CD';
            } elseif ($unit->stock_status === 'saved_for_verification') {
                $statusColor = '0D6EFD';
                $statusBg = 'CFF4FC';
            }

            if ($statusBg !== 'FFFFFF') {
                $sheet->getStyle('D' . $row)->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'color' => ['rgb' => $statusColor],
                    ],
                    'fill' => [
                        'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                        'startColor' => ['rgb' => $statusBg],
                    ],
                ]);
            }

            $sheet->getRowDimension($row)->setRowHeight(20);
            $row++;
        }

        foreach (range('A', 'F') as $colChar) {
            $sheet->getColumnDimension($colChar)->setAutoSize(true);
        }

        $filename = 'sisa_stok_' . str_replace(' ', '_', $product->name) . '_' . now()->format('Y-m-d_His') . '.xlsx';

        $responseHeaders = [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'max-age=0',
        ];

        return response()->stream(function () use ($spreadsheet) {
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, $responseHeaders);
    }

    // ==========================================
    // FINANCE & WITHDRAWALS
    // ==========================================
    public function finance(Request $request)
    {
        \App\Services\HeldFundService::runOpportunisticRelease();

        $sellerId = Auth::id();
        $user = Auth::user();

        // Held funds
        $heldFunds = \App\Models\HeldFund::with(['product', 'order'])
            ->where('seller_id', $sellerId)
            ->orderBy('created_at', 'desc')
            ->paginate(10, ['*'], 'held_page');

        if ($request->query('partial') === 'held_funds') {
            return view('seller.finance.partials.held_funds_list', compact('heldFunds'));
        }

        $withdrawals = WithdrawalRequest::where('seller_id', $sellerId)
            ->orderBy('created_at', 'desc')
            ->paginate(15, ['*'], 'page');

        // Fetch saved bank accounts
        $bankAccounts = \App\Models\SellerBankAccount::where('user_id', $sellerId)->get();

        $heldBalance = (int) DB::table('held_funds')
            ->where('seller_id', $sellerId)
            ->where('status', 'held')
            ->sum('amount');

        return view('seller.finance.index', compact('user', 'withdrawals', 'bankAccounts', 'heldBalance', 'heldFunds'));
    }

    public function requestWithdrawal(Request $request)
    {
        $sellerId = Auth::id();

        $request->validate([
            'amount' => 'required|integer|min:10000',
            'bank_account_id' => 'required|exists:seller_bank_accounts,id',
        ]);

        // Get bank account and verify it belongs to this seller
        $bankAccount = \App\Models\SellerBankAccount::where('user_id', $sellerId)->findOrFail($request->bank_account_id);

        $errorMessage = null;
        DB::transaction(function () use ($sellerId, $request, $bankAccount, &$errorMessage) {
            $lockedUser = User::where('id', $sellerId)->lockForUpdate()->firstOrFail();

            $pendingAmount = (int) WithdrawalRequest::where('seller_id', $sellerId)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->sum('amount');

            $availableBalance = max(0, (int) ($lockedUser->wallet_balance ?? 0) - $pendingAmount);

            if ($availableBalance < (int) $request->amount) {
                $errorMessage = $pendingAmount > 0
                    ? __('Saldo tersedia Anda tidak mencukupi karena masih ada penarikan tertunda sebesar Rp:pending.', ['pending' => number_format($pendingAmount, 0, ',', '.')])
                    : __('Saldo wallet Anda tidak mencukupi untuk melakukan penarikan.');
                return;
            }

            WithdrawalRequest::create([
                'seller_id' => $sellerId,
                'amount' => (int) $request->amount,
                'bank_name' => $bankAccount->bank_name,
                'account_number' => $bankAccount->account_number,
                'account_holder' => $bankAccount->account_holder,
                'status' => 'pending',
            ]);
        });

        if ($errorMessage !== null) {
            return redirect()->back()->with('error', $errorMessage);
        }

        return redirect()->route('seller.finance.index')->with('success', __('Pengajuan penarikan dana berhasil dikirim dan sedang menunggu verifikasi admin.'));
    }

    // ==========================================
    // SELLER SAVED BANK ACCOUNTS
    // ==========================================
    public function bankAccounts()
    {
        $sellerId = Auth::id();
        $user = Auth::user();

        $bankAccounts = \App\Models\SellerBankAccount::where('user_id', $sellerId)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('seller.finance.bank_accounts', compact('user', 'bankAccounts'));
    }

    public function storeBankAccount(Request $request)
    {
        $request->validate([
            'bank_name' => 'required|string|max:100',
            'account_number' => 'required|string|max:100',
            'account_holder' => 'required|string|max:255',
        ]);

        \App\Models\SellerBankAccount::create([
            'user_id' => Auth::id(),
            'bank_name' => $request->bank_name,
            'account_number' => $request->account_number,
            'account_holder' => $request->account_holder,
        ]);

        return redirect()->route('seller.bank-accounts.index')->with('success', __('Rekening bank berhasil disimpan.'));
    }

    public function destroyBankAccount($id)
    {
        $bankAccount = \App\Models\SellerBankAccount::where('user_id', Auth::id())->findOrFail($id);
        $bankAccount->delete();

        return redirect()->route('seller.bank-accounts.index')->with('success', __('Rekening bank berhasil dihapus.'));
    }

    // ==========================================
    // ORDER MANAGEMENT
    // ==========================================
    public function orders(Request $request)
    {
        $sellerId = Auth::id();
        $query = Order::with(['customer', 'items.product', 'stockUnits'])
            ->whereHas('items.product', function ($q) use ($sellerId) {
                $q->where('creator_id', $sellerId);
            })
            ->orderBy('created_at', 'desc');

        if ($request->filled('status')) {
            $status = $request->status;
            if ($status === 'delivered') {
                $query->whereIn('status', ['delivered', 'paid']);
            } elseif ($status === 'cancelled_expired' || $status === 'cancelled') {
                $query->whereIn('status', ['cancelled', 'expired']);
            } else {
                $query->where('status', $status);
            }
        }

        if ($request->filled('search')) {
            $search = trim((string)$request->search);
            $cleanNominal = preg_replace('/[^0-9]/', '', $search);
            $query->where(function ($q) use ($search, $cleanNominal) {
                $q->where('order_ref', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('username', 'like', "%{$search}%")
                         ->orWhere('full_name', 'like', "%{$search}%");
                  })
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
        $status = $request->status;
        $search = $request->search;

        return view('seller.orders.index', compact('orders', 'status', 'search'));
    }

    public function showOrder($id)
    {
        $sellerId = Auth::id();
        $order = Order::with(['customer', 'items.product.creator', 'stockUnits.product', 'complaints.product'])
            ->whereHas('items.product', function ($q) use ($sellerId) {
                $q->where('creator_id', $sellerId);
            })
            ->findOrFail($id);

        // Strict multi-seller privacy isolation: expose ONLY this seller's items, stocks, and complaints
        $sellerItems = $order->items->filter(fn ($item) => $item->product && (int) $item->product->creator_id === (int) $sellerId)->values();
        $sellerProductIds = $sellerItems->pluck('product_id')->all();

        $sellerStockUnits = $order->stockUnits->filter(function ($unit) use ($sellerId, $sellerProductIds) {
            if ($unit->seller_id) {
                return (int) $unit->seller_id === (int) $sellerId;
            }
            return in_array($unit->product_id, $sellerProductIds, true);
        })->values();

        $sellerComplaints = $order->complaints->filter(function ($cmp) use ($sellerId, $sellerProductIds) {
            if ($cmp->seller_id) {
                return (int) $cmp->seller_id === (int) $sellerId;
            }
            if ($cmp->product_id) {
                return in_array($cmp->product_id, $sellerProductIds, true);
            }
            return true;
        })->values();

        $isMultiSellerOrder = $order->isMultiSeller();
        $sellerSubtotal = (int) $sellerItems->sum(fn ($item) => (int) $item->unit_price * max(1, (int) $item->quantity));
        $sellerDiscount = (int) $sellerItems->sum(fn ($item) => (int) ($item->discount_amount ?? 0));
        if ($sellerDiscount <= 0 && !$isMultiSellerOrder && (int) ($order->discount_amount ?? 0) > 0) {
            $sellerDiscount = (int) $order->discount_amount;
        }
        $sellerNetTotal = max(0, $sellerSubtotal - $sellerDiscount);

        return view('seller.orders.show', compact(
            'order',
            'sellerItems',
            'sellerStockUnits',
            'sellerComplaints',
            'isMultiSellerOrder',
            'sellerSubtotal',
            'sellerDiscount',
            'sellerNetTotal'
        ));
    }

    public function cancelOrder($id, \App\Services\OrderService $orderService)
    {
        $order = Order::with('items.product.creator')
            ->whereHas('items.product', function ($q) {
                $q->where('creator_id', Auth::id());
            })
            ->findOrFail($id);

        if ($order->isMultiSeller()) {
            return redirect()->back()->with('error', __('Pesanan ini merupakan pesanan keranjang gabungan lintas penjual. Hubungi Admin untuk pembatalan agar tidak membatalkan item milik toko lain.'));
        }

        try {
            $orderService->cancelOrder($order, 'cancelled_by_seller', Auth::id());
            return redirect()->back()->with('success', __('Pesanan berhasil dibatalkan.'));
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal membatalkan pesanan: ' . $e->getMessage());
        }
    }

    // ==========================================
    // SETTINGS
    // ==========================================
    public function settings()
    {
        $user = Auth::user();
        return view('seller.settings.index', compact('user'));
    }

    public function updateSettings(Request $request)
    {
        $request->validate([
            'seller_save_hours' => 'required|integer|min:0|max:1000',
        ]);

        $user = Auth::user();
        $user->seller_save_hours = $request->seller_save_hours;
        $user->save();

        return redirect()->route('seller.settings.index')->with('success', __('Pengaturan jam karantina berhasil disimpan.'));
    }

    // ==========================================
    // COMPLAINTS MANAGEMENT
    // ==========================================
    public function complaints(Request $request)
    {
        $sellerId = Auth::id();
        $statusFilter = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('search', ''));

        $baseQuery = \App\Models\ComplaintCase::where(function ($q) use ($sellerId) {
            $q->where('seller_id', $sellerId)
              ->orWhere(function ($legacy) use ($sellerId) {
                  $legacy->whereNull('seller_id')
                         ->whereHas('order.stockUnits', function ($sq) use ($sellerId) {
                             $sq->where('seller_id', $sellerId);
                         });
              });
        });

        $statusCounts = (clone $baseQuery)->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        if ($statusFilter !== '' && in_array($statusFilter, ['new', 'review', 'refund_requested', 'done', 'rejected'], true)) {
            $baseQuery->where('status', $statusFilter);
        }

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('complaint_ref', 'like', "%{$search}%")
                    ->orWhere('order_ref_snapshot', 'like', "%{$search}%")
                    ->orWhere('customer_username_snapshot', 'like', "%{$search}%")
                    ->orWhere('complaint_text', 'like', "%{$search}%");
            });
        }

        $complaints = $baseQuery
            ->with(['customer', 'order', 'product', 'orderItem.product'])
            ->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('seller.complaints.index', compact('complaints', 'statusFilter', 'search', 'statusCounts'));
    }

    public function showComplaint($id)
    {
        $sellerId = Auth::id();

        $complaint = \App\Models\ComplaintCase::where(function ($q) use ($sellerId) {
            $q->where('seller_id', $sellerId)
              ->orWhere(function ($legacy) use ($sellerId) {
                  $legacy->whereNull('seller_id')
                         ->whereHas('order.stockUnits', function ($sq) use ($sellerId) {
                             $sq->where('seller_id', $sellerId);
                         });
              });
        })
        ->with(['customer', 'product', 'orderItem.product', 'order.items.product', 'order.stockUnits' => function ($query) use ($sellerId) {
            $query->where('seller_id', $sellerId);
        }])
        ->findOrFail($id);

        $targetProduct = $complaint->resolveTargetProduct();
        $targetOrderItem = $complaint->resolveTargetOrderItem();
        $refundableAmount = $complaint->calculateRefundableAmount();

        $resolutionService = app(\App\Services\ComplaintResolutionService::class);
        $orderTargetUnits = $resolutionService->getOrderUnitsForComplaint($complaint, (int) $sellerId);
        $vccService = $orderTargetUnits->first()?->vcc_service;
        $stockInfo = $resolutionService->getAvailableReplacementStocks($complaint, false, (int) $sellerId, $vccService);

        $availableStocks = $stockInfo['stocks'];
        $availableStockCount = $availableStocks->count();
        $randomStock = $availableStockCount > 0 ? $availableStocks->first() : null;

        return view('seller.complaints.show', compact(
            'complaint',
            'availableStocks',
            'availableStockCount',
            'randomStock',
            'orderTargetUnits',
            'targetProduct',
            'targetOrderItem',
            'refundableAmount'
        ));
    }

    public function updateComplaintStatus(Request $request, $id)
    {
        $sellerId = Auth::id();

        $complaint = \App\Models\ComplaintCase::where(function ($q) use ($sellerId) {
            $q->where('seller_id', $sellerId)
              ->orWhere(function ($legacy) use ($sellerId) {
                  $legacy->whereNull('seller_id')
                         ->whereHas('order.stockUnits', function ($sq) use ($sellerId) {
                             $sq->where('seller_id', $sellerId);
                         });
              });
        })
        ->findOrFail($id);

        $request->validate([
            'status' => 'required|string|in:review,done,rejected,refund,replacement',
            'rejected_reason' => 'required_if:status,rejected|nullable|string|max:500',
            'refund_note' => 'required_if:status,done,refund|nullable|string|max:500',
            'replacement_mode' => 'nullable|string|in:stock,manual',
            'replacement_data' => 'nullable|string',
            'replacement_stock_id' => 'nullable|integer',
            'problem_stock_id' => 'nullable|integer',
        ], [
            'rejected_reason.required_if' => 'Alasan penolakan wajib diisi jika status ditolak.',
            'refund_note.required_if' => 'Catatan penyelesaian/refund wajib diisi.',
        ]);

        if ($request->status === 'replacement') {
            $mode = $request->input('replacement_mode');
            if (!$mode) {
                $mode = $request->filled('replacement_stock_id') ? 'stock' : 'manual';
            }

            if ($mode === 'stock' && !$request->filled('replacement_stock_id')) {
                return back()->with('error', __('Silakan pilih stok pengganti atau gunakan mode input manual.'))->withInput();
            }
            if ($mode === 'manual' && !trim((string) $request->input('replacement_data', ''))) {
                return back()->withErrors(['replacement_data' => 'Data akun pengganti manual wajib diisi.'])->withInput();
            }

            $res = app(\App\Services\ComplaintResolutionService::class)->executeReplacement(
                (int) $complaint->id,
                [
                    'mode' => $mode,
                    'replacement_stock_id' => $request->input('replacement_stock_id'),
                    'problem_stock_id' => $request->input('problem_stock_id'),
                    'replacement_data' => $request->input('replacement_data'),
                    'refund_note' => $request->input('refund_note'),
                ],
                (int) $sellerId,
                false,
                (int) $sellerId
            );

            if (!$res['ok']) {
                return redirect()->back()->with('error', $res['error'] ?? __('Gagal mengganti akun.'))->withInput();
            }

            $complaint = $res['complaint'];
            \App\Services\TelegramService::notifyComplaintStatusUpdate($complaint);

            $customer = \App\Models\User::find($complaint->customer_id);
            if ($customer) {
                $customer->notify(new \App\Notifications\ComplaintNotification($complaint, 'status_update'));
            }

            \App\Http\View\Composers\NavigationBadgeComposer::clearComplaintBadges((int) $complaint->customer_id, (int) $sellerId);

            return redirect()->route('seller.complaints.show', $complaint->id)->with('success', __('Akun pengganti berhasil dikirim dan komplain ditandai selesai.'));
        }

        $updateData = [
            'status' => $request->status,
            'updated_at' => now(),
        ];

        if ($request->status === 'rejected') {
            $updateData['rejected_reason'] = $request->rejected_reason;
            $updateData['closed_at'] = now();
        } elseif ($request->status === 'done') {
            $updateData['refund_note'] = $request->refund_note;
            $updateData['closed_at'] = now();
        } elseif ($request->status === 'refund') {
            $updateData['status'] = 'refund_requested';
            $updateData['refund_requested_at'] = now();
            $updateData['refund_note'] = "Permintaan refund ke admin: " . $request->refund_note;
        }

        $complaint->update($updateData);
        
        \App\Services\TelegramService::notifyComplaintStatusUpdate($complaint);

        // Notify admins when seller escalates refund request to admin
        if ($request->status === 'refund') {
            $sellerName = Auth::user()->display_name ?? Auth::user()->full_name ?? Auth::user()->username ?? 'Seller';
            $adminMsg = "{$sellerName} mengajukan permintaan refund ke Admin untuk komplain {$complaint->complaint_ref} (pesanan {$complaint->order_ref_snapshot}): {$request->refund_note}";
            \App\Models\User::where('role', 'admin')->get()->each(function ($admin) use ($complaint, $adminMsg) {
                $admin->notify(new \App\Notifications\ComplaintNotification($complaint, 'refund_requested', $adminMsg));
            });
        }

        // Notify the customer in the web app
        $customer = \App\Models\User::find($complaint->customer_id);
        if ($customer) {
            $customer->notify(new \App\Notifications\ComplaintNotification($complaint, 'status_update'));
        }

        \App\Http\View\Composers\NavigationBadgeComposer::clearComplaintBadges((int) $complaint->customer_id, (int) $sellerId);

        // Put an audit log entry
        \Illuminate\Support\Facades\DB::table('audit_logs')->insert([
            'action' => 'seller_complaint_update_status',
            'actor_id' => $sellerId,
            'entity_type' => 'complaint_case',
            'entity_id' => $complaint->id,
            'detail' => "status={$request->status}; ref={$complaint->complaint_ref}",
            'created_at' => now(),
        ]);

        return redirect()->route('seller.complaints.show', $complaint->id)->with('success', __('Status komplain berhasil diperbarui.'));
    }

    // ==========================================
    // SELLER ANALYTICS & INSIGHTS
    // ==========================================
    public function analytics(Request $request)
    {
        $sellerId = Auth::id();
        $days = (int) $request->query('days', 30);
        if (!in_array($days, [7, 30, 90], true)) {
            $days = 30;
        }

        $startDate = now()->subDays($days - 1)->startOfDay();

        $orders = Order::where('status', 'delivered')
            ->where('created_at', '>=', $startDate)
            ->whereHas('items.product', fn ($q) => $q->where('creator_id', $sellerId))
            ->with(['items' => function ($q) use ($sellerId) {
                $q->whereHas('product', fn ($pq) => $pq->where('creator_id', $sellerId))->with('product');
            }])
            ->get();

        // Daily revenue trend
        $dailyLabels = [];
        $dailyRevenue = [];
        $dailyOrders = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $dateKey = now()->subDays($i)->format('Y-m-d');
            $dailyLabels[] = now()->subDays($i)->format('d M');
            $dailyRevenue[$dateKey] = 0;
            $dailyOrders[$dateKey] = 0;
        }

        // Peak hour buckets (per 4 hours)
        $hourBuckets = [
            '00-03' => 0,
            '04-07' => 0,
            '08-11' => 0,
            '12-15' => 0,
            '16-19' => 0,
            '20-23' => 0,
        ];

        $productStats = [];
        $totalRevenue = 0;
        $totalUnitsSold = 0;

        foreach ($orders as $order) {
            $dateKey = $order->created_at ? $order->created_at->format('Y-m-d') : null;
            $hour = $order->created_at ? (int) $order->created_at->format('H') : 0;
            $bucketIdx = (int) floor($hour / 4);
            $bucketKeys = array_keys($hourBuckets);
            if (isset($bucketKeys[$bucketIdx])) {
                $hourBuckets[$bucketKeys[$bucketIdx]]++;
            }

            $orderSellerRev = 0;
            foreach ($order->items as $item) {
                $lineTotal = max(0, ((int) $item->unit_price * (int) $item->quantity) - (int) ($item->discount_amount ?? 0));
                $orderSellerRev += $lineTotal;
                $totalUnitsSold += (int) $item->quantity;

                $pid = $item->product_id;
                if (!isset($productStats[$pid])) {
                    $productStats[$pid] = [
                        'id' => $pid,
                        'name' => $item->product?->name ?? __('Produk Terhapus'),
                        'units_sold' => 0,
                        'revenue' => 0,
                        'complaints' => 0,
                    ];
                }
                $productStats[$pid]['units_sold'] += (int) $item->quantity;
                $productStats[$pid]['revenue'] += $lineTotal;
            }

            $totalRevenue += $orderSellerRev;
            if ($dateKey && array_key_exists($dateKey, $dailyRevenue)) {
                $dailyRevenue[$dateKey] += $orderSellerRev;
                $dailyOrders[$dateKey]++;
            }
        }

        // Complaint ratio per product (Quality Health Score)
        $complaints = \App\Models\ComplaintCase::where('created_at', '>=', $startDate)
            ->whereHas('order.items.product', fn ($q) => $q->where('creator_id', $sellerId))
            ->with('order.items.product')
            ->get();

        foreach ($complaints as $cmp) {
            $firstSellerItem = $cmp->order?->items?->first(fn ($it) => $it->product && (int) $it->product->creator_id === (int) $sellerId);
            if ($firstSellerItem && isset($productStats[$firstSellerItem->product_id])) {
                $productStats[$firstSellerItem->product_id]['complaints']++;
            }
        }

        $topProducts = collect($productStats)
            ->map(function ($row) {
                $sold = max(1, $row['units_sold']);
                $complaintRate = round(($row['complaints'] / $sold) * 100, 1);
                $row['health_score'] = max(0, min(100, round(100 - $complaintRate, 1)));
                return $row;
            })
            ->sortByDesc('revenue')
            ->take(8)
            ->values();

        $totalOrdersCount = $orders->count();
        $totalComplaintsCount = $complaints->count();
        $overallHealthScore = $totalOrdersCount > 0
            ? max(0, min(100, round(100 - (($totalComplaintsCount / $totalOrdersCount) * 100), 1)))
            : 100.0;

        return view('seller.analytics', [
            'days' => $days,
            'totalRevenue' => $totalRevenue,
            'totalOrdersCount' => $totalOrdersCount,
            'totalUnitsSold' => $totalUnitsSold,
            'totalComplaintsCount' => $totalComplaintsCount,
            'overallHealthScore' => $overallHealthScore,
            'dailyLabels' => $dailyLabels,
            'dailyRevenueValues' => array_values($dailyRevenue),
            'dailyOrderValues' => array_values($dailyOrders),
            'hourBucketLabels' => array_keys($hourBuckets),
            'hourBucketValues' => array_values($hourBuckets),
            'topProducts' => $topProducts,
        ]);
    }
}
