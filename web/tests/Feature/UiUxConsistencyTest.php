<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UiUxConsistencyTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $username, string $role = 'customer'): User
    {
        $user = new User([
            'username' => $username,
            'full_name' => ucfirst($username),
            'email' => $username . '@example.test',
            'password' => Hash::make('StrongPass123!'),
            'has_custom_password' => true,
        ]);
        $user->role = $role;
        $user->save();

        return $user;
    }

    public function test_css_and_js_enforce_unified_m3_bottom_sheet_handles_swipe_and_helpers(): void
    {
        $css = file_get_contents(public_path('css/app.css'));
        $js = file_get_contents(public_path('js/app.js'));

        $this->assertNotFalse($css);
        $this->assertNotFalse($js);

        // Unified M3 32px x 4px drag handle sizing & mobile deduplication class
        $this->assertStringContainsString('width: 32px;', $css);
        $this->assertStringContainsString('height: 4px;', $css);
        $this->assertStringContainsString('.m3-hide-on-mobile-sheet', $css);
        $this->assertStringContainsString('.m3-mobile-hub-handle', $css);
        $this->assertStringContainsString('.sheet-handle-bar', $css);

        // Static modal handle suppression, top-anchored mobile search, 2-col compact mobile grid, zero height-jitter
        $this->assertStringContainsString('.modal[data-bs-backdrop="static"] .modal-header::before', $css);
        $this->assertStringContainsString('.modal.m3-cmd-modal .modal-dialog', $css);
        $this->assertStringContainsString('.menu-items-grid.m3-grid-2', $css);
        $this->assertStringContainsString('.menu-items-grid.m3-grid-single-mobile', $css);
        $this->assertStringNotContainsString('height: 5px !important;', $css);

        // Dark Mode QR quiet-zone exemption & global .btn-light tonal bridge
        $this->assertStringContainsString('[data-bs-theme="dark"] .bg-white:not([data-keep-white]):not(canvas):not(img)', $css);
        $this->assertStringContainsString('[data-bs-theme="dark"] .btn-light:not([data-keep-white])', $css);

        // Batch 4 CSS Architecture: defined tokens, valid modal cascade order, no undefined --topbar-height
        $this->assertStringContainsString('--inverse-surface:', $css);
        $this->assertStringContainsString('--inverse-on-surface:', $css);
        $this->assertStringContainsString('--font-mono:', $css);
        $this->assertStringNotContainsString('--topbar-height', $css);
        $this->assertStringContainsString('.form-control-lg,', $css);

        $baseModalPos = strpos($css, '/* === M3 MODAL BASE RULES (SINGLE SOURCE');
        $mobileModalSafeAreaPos = strpos($css, 'padding: 10px 20px calc(16px + env(safe-area-inset-bottom, 0px)) 20px !important;');
        $this->assertNotFalse($baseModalPos);
        $this->assertNotFalse($mobileModalSafeAreaPos);
        $this->assertLessThan($mobileModalSafeAreaPos, $baseModalPos, 'Base desktop modal rules must precede mobile bottom-sheet modal overrides.');

        // Batch 6 CSS Fundamentals: sticky-safe overflow-x: clip & clean font inheritance (no universal *::before font override)
        $this->assertStringContainsString('overflow-x: clip;', $css);
        $this->assertDoesNotMatchRegularExpression('/\*\s*,\s*\*::before\s*,\s*\*::after\s*\{\s*font-family:/s', $css);
        $this->assertDoesNotMatchRegularExpression('/\.main-content\s*\{[^}]*\boverflow:\s*hidden\s*;/s', $css);

        // Batch 7 Utility Bridges & Responsive Helpers
        $this->assertStringContainsString('.min-w-0 { min-width: 0 !important; }', $css);
        $this->assertStringContainsString('.w-sm-auto { width: auto !important; }', $css);
        $this->assertStringContainsString('.w-md-auto { width: auto !important; }', $css);
        $this->assertStringContainsString('.w-lg-auto { width: auto !important; }', $css);
        $this->assertStringContainsString('.btn-xs {', $css);
        $this->assertStringContainsString('.border-sm-0 { border: 0 !important; }', $css);
        $this->assertStringContainsString('.border-sm-top-0 { border-top: 0 !important; }', $css);
        $this->assertStringContainsString('.p-md-3\.5 { padding: 0.875rem !important; }', $css);

        // Batch 8 & Batch 9 Responsive Typography, Utility Bridges, Dark Mode Safeguards & Flat Mobile Nav
        $this->assertStringContainsString('.fs-sm-3 { font-size: 1.75rem !important; }', $css);
        $this->assertStringContainsString('.fs-md-5 { font-size: 1.25rem !important; }', $css);
        $this->assertStringContainsString('.fs-md-4 { font-size: 1.5rem !important; }', $css);
        $this->assertStringContainsString('.fs-md-1 { font-size: 2.25rem !important; }', $css);
        $this->assertStringContainsString('.h2-md { font-size: 1.75rem !important; }', $css);
        $this->assertStringContainsString('.tracking-wider { letter-spacing: 0.05em !important; }', $css);
        $this->assertStringContainsString('.max-height-150 { max-height: 150px !important; }', $css);
        $this->assertStringContainsString('.ring-2 {', $css);
        $this->assertStringContainsString('[data-bs-theme="dark"] .table-light,', $css);
        $this->assertStringContainsString('[data-bs-theme="dark"] .bg-primary.text-white {', $css);
        $this->assertStringContainsString('.btn-md-normal {', $css);
        $this->assertStringContainsString('.btn-sm-sm {', $css);
        $this->assertStringContainsString('.mobile-nav-more-dot {', $css);
        $this->assertStringNotContainsString('rgba(11, 87, 208, 0.2)', $css);

        // Extended swipe-to-dismiss coverage & global M3 helpers
        $this->assertStringContainsString('.m3-mobile-hub-handle', $js);
        $this->assertStringContainsString('.vcc-drawer-handle', $js);
        $this->assertStringContainsString('.vpn-drawer-handle', $js);
        $this->assertStringContainsString('window.m3Notify =', $js);
        $this->assertStringContainsString('window.m3CopyText =', $js);

        // Public JS totp-engine must also be free of native alert/prompt calls
        $totpJs = file_get_contents(public_path('js/totp-engine.js'));
        $this->assertNotFalse($totpJs);
        $this->assertDoesNotMatchRegularExpression('/\b(alert|confirm|prompt)\s*\(/', $totpJs);
    }

    public function test_guest_bottom_nav_exposes_more_menu_without_duplicate_cart_and_compact_sheet_header(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertOk();

        $html = $response->getContent();
        $this->assertStringContainsString('id="bottomNavMenuToggle"', $html);
        $this->assertStringContainsString('class="sheet-header-mobile d-lg-none sticky-top', $html);
        $this->assertStringContainsString('m3-hide-on-mobile-sheet', $html);
        $this->assertStringNotContainsString('cm-gm2', $html);
        $this->assertStringNotContainsString('min-height: 58px !important;', $html);

        // Guest hero greeting must NOT show hardcoded store owner name 'dzulfikrialifajri'
        if (preg_match('/<h1 class="m3-dash-headline"[^>]*>(.*?)<\/h1>/s', $html, $heroMatch)) {
            $this->assertStringNotContainsString('dzulfikrialifajri', $heroMatch[1]);
        } else {
            $this->fail('Dashboard hero headline not found.');
        }

        // Guest bottom nav should NOT render duplicate cart link inside mobile-bottom-nav
        if (preg_match('/<nav class="mobile-bottom-nav[^"]*"[^>]*>(.*?)<\/nav>/s', $html, $matches)) {
            $this->assertStringNotContainsString('href="' . route('cart.index') . '"', $matches[1]);
        } else {
            $this->fail('Mobile bottom navigation element not found.');
        }
    }

    public function test_customer_and_admin_mobile_sheets_deduplicate_bottom_nav_items_and_preserve_desktop_links(): void
    {
        $customer = $this->makeUser('ui_customer', 'customer');
        $admin = $this->makeUser('ui_admin', 'admin');

        $custHtml = $this->actingAs($customer)->get(route('dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('Ui_customer', $custHtml);
        $this->assertStringContainsString('href="' . route('profile') . '"', $custHtml);
        $this->assertStringContainsString('m3-grid-single-mobile', $custHtml);
        $this->assertStringContainsString('m3-hide-on-mobile-sheet', $custHtml);
        $this->assertStringNotContainsString('class="sidebar-header"', $custHtml);

        $adminHtml = $this->actingAs($admin)
            ->withSession(['active_panel_mode' => 'admin'])
            ->get(route('admin.custom-payments.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Ui_admin', $adminHtml);
        $this->assertStringContainsString('m3-hide-on-mobile-sheet', $adminHtml);
        $this->assertStringContainsString('m3-sheet-modal', $adminHtml);
        $this->assertStringContainsString('m3-sheet-handle', $adminHtml);
        $this->assertStringContainsString('cp-qr-caption', $adminHtml);

        // Admin wallet page must render visible Desktop & Mobile header buttons (not trapped in dead action_bar_buttons)
        $walletHtml = $this->actingAs($admin)
            ->withSession(['active_panel_mode' => 'admin'])
            ->get(route('admin.wallet.index'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('id="btnOpenNewUserRuleTop"', $walletHtml);
        $this->assertStringContainsString('data-bs-target="#injectWalletModal"', $walletHtml);
        $this->assertStringNotContainsString('class="d-flex d-md-none gap-2 mb-3"', $walletHtml);

        // Admin should NOT see duplicate API Reseller (H2H) inside #sidebarMenuBelanja
        if (preg_match('/<div id="sidebarMenuBelanja"[^>]*>(.*?)<div id="sidebarMenuManagement"/s', $adminHtml, $belanjaMatch)) {
            $this->assertStringNotContainsString(route('developer.api.index'), $belanjaMatch[1]);
        } else {
            $this->fail('Could not isolate #sidebarMenuBelanja for admin check.');
        }
    }

    public function test_catalog_detail_and_checkout_avoid_duplicate_mobile_action_buttons(): void
    {
        $customer = $this->makeUser('ui_buyer', 'customer');
        $product = Product::create([
            'name' => 'Akun Digital Uji UI',
            'description' => 'Produk uji duplikasi tombol mobile',
            'price' => 25000,
            'is_vpn' => false,
            'is_vcc' => false,
            'is_suspended' => false,
        ]);
        StockUnit::create([
            'product_id' => $product->id,
            'raw_text' => 'test@example.com|secret123',
            'is_sold' => false,
        ]);

        $showHtml = $this->actingAs($customer)->get(route('catalog.show', $product->id))->assertOk()->getContent();
        // Sub-header duplicate cart icon removed; desktop buy wrapper hidden on < lg
        $this->assertStringNotContainsString('title="Lihat Keranjang"', $showHtml);
        $this->assertStringContainsString('d-none d-lg-flex flex-column gap-2', $showHtml);
        $this->assertStringContainsString('id="btnMobileBuyNow"', $showHtml);

        $reviewHtml = $this->actingAs($customer)
            ->get(route('checkout.review', ['product' => $product->id, 'quantity' => 1]))
            ->assertOk()
            ->getContent();
        // Desktop pay button hidden on < lg (matches d-lg-none mobile bar) and mobile button uses requestSubmit()
        $this->assertStringContainsString('id="btnConfirmPay"', $reviewHtml);
        $this->assertStringContainsString('d-none d-lg-flex align-items-center justify-content-center gap-2 btn-buy-now', $reviewHtml);
        $this->assertStringContainsString('finalForm.requestSubmit()', $reviewHtml);

        // Chat Dark Mode adaptive contrast & Profile 2FA QR quiet-zone
        $chatHtml = $this->actingAs($customer)->get(route('chat.index'))->assertOk()->getContent();
        $this->assertStringContainsString('color-mix(in srgb, var(--on-primary, #ffffff) 76%, transparent)', $chatHtml);
        $this->assertStringContainsString('[data-bs-theme="dark"] .chat-tick-read', $chatHtml);

        $profileHtml = $this->actingAs($customer)->get(route('profile'))->assertOk()->getContent();
        $this->assertStringContainsString('color-mix(in srgb, currentColor 12%, transparent)', $profileHtml);
    }

    public function test_targeted_pages_render_without_native_browser_dialogs(): void
    {
        $admin = $this->makeUser('ui_audit_admin', 'admin');

        $seller = $this->makeUser('ui_audit_seller', 'seller');

        $routes = [
            route('admin.remote-control.index'),
            route('tools.2fa-generator'),
            route('developer.api.index'),
            route('escrow.create'),
            route('admin.escrow.create'),
            route('admin.custom-payments.index'),
            route('admin.products.index'),
            route('admin.settings.index'),
            route('admin.panel-licenses.index'),
            route('admin.vpn-accounts.index'),
            route('admin.vpn-servers.index'),
            route('sellers.show', $seller->id),
        ];

        foreach ($routes as $url) {
            $response = $this->actingAs($admin)
                ->withSession(['active_panel_mode' => 'admin'])
                ->get($url);

            $response->assertOk();
            $body = $response->getContent();

            $this->assertDoesNotMatchRegularExpression(
                '/\b(return\s+confirm|prompt|alert)\s*\(/',
                $body,
                "Found native browser dialog call on rendered page: {$url}"
            );
        }
    }

    public function test_batch7_layout_darkmode_conflicts_and_responsive_tables(): void
    {
        $admin = $this->makeUser('batch7_admin', 'admin');
        $seller = $this->makeUser('batch7_seller', 'seller');

        // Dashboard complaint banner must not use data-keep-white + var(--primary) text
        $dashHtml = $this->actingAs($admin)->get(route('dashboard'))->assertOk()->getContent();
        if (preg_match('/<div class="m3-complaint-banner">.*?<\/div>\s*<\/div>/s', $dashHtml, $m)) {
            $this->assertStringNotContainsString('data-keep-white', $m[0]);
        }

        // Catalog skeleton grid matches 2/3/4 responsive product grid
        $catalogHtml = $this->actingAs($admin)->get(route('catalog.index'))->assertOk()->getContent();
        $this->assertStringContainsString('id="catalogSkeletonGrid"', $catalogHtml);
        $this->assertStringContainsString('dropdown-menu-md-end', $catalogHtml);
        $this->assertDoesNotMatchRegularExpression('/id="catalogSkeletonGrid"[^>]*>.*?col-12 col-sm-6 col-lg-4/s', $catalogHtml);

        // Custom Payment #cpSelectedCustomerBox must not mix d-none and d-flex on the same element
        $cpHtml = $this->actingAs($admin)->withSession(['active_panel_mode' => 'admin'])->get(route('admin.custom-payments.index'))->assertOk()->getContent();
        $this->assertDoesNotMatchRegularExpression('/id="cpSelectedCustomerBox"[^>]*\bd-flex\b/', $cpHtml);

        // Orders page must not mix d-none and d-flex on the same element
        $ordersHtml = $this->actingAs($admin)->get(route('orders.index'))->assertOk()->getContent();
        $this->assertDoesNotMatchRegularExpression('/\bd-none\b[^"]*\bd-flex\b/', $ordersHtml);

        // Seller profile must use M3 tonal container instead of hardcoded blue banner & shadows
        $sellerHtml = $this->actingAs($admin)->get(route('sellers.show', $seller->id))->assertOk()->getContent();
        $this->assertStringNotContainsString('#0d47a1', $sellerHtml);
        $this->assertStringContainsString('background: var(--primary-container);', $sellerHtml);

        // Gmail Checker wraps results table in table-responsive & avoids bg-white thead
        $gmailHtml = $this->actingAs($admin)->withSession(['active_panel_mode' => 'admin'])->get(route('admin.tools.gmail-checker'))->assertOk()->getContent();
        $this->assertStringContainsString('log-container table-responsive', $gmailHtml);
        $this->assertStringNotContainsString('<thead class="sticky-top bg-white">', $gmailHtml);
    }

    public function test_batch8_dark_mode_tonal_surfaces_and_management_pages(): void
    {
        $admin = $this->makeUser('batch8_admin', 'admin');
        $seller = $this->makeUser('batch8_seller', 'seller');

        // Create sample products for admin & seller product views
        $owned = Product::create([
            'name' => 'Seller Product Sample',
            'price' => 15000,
            'description' => 'Sample',
            'creator_id' => $seller->id,
            'is_suspended' => false,
        ]);

        // Admin products card header must use tonal container (no white text on pastel Dark Mode primary)
        $adminProdHtml = $this->actingAs($admin)
            ->withSession(['active_panel_mode' => 'admin'])
            ->get(route('admin.products.index'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('var(--on-primary-container)', $adminProdHtml);
        $this->assertStringNotContainsString('style="background: var(--primary); color: var(--on-primary);">', $adminProdHtml);

        // Seller products view must not lock worker card to rgba(248,249,250,0.8) or bg-info text-white
        $sellerProdHtml = $this->actingAs($seller)
            ->withSession(['active_panel_mode' => 'seller'])
            ->get(route('seller.products.index'))
            ->assertOk()
            ->getContent();
        $this->assertStringNotContainsString('rgba(248,249,250,0.8)', $sellerProdHtml);
        $this->assertStringNotContainsString('bg-info p-3 text-white', $sellerProdHtml);

        // Backup & Developer API Dark Mode contrast checks
        $backupHtml = $this->actingAs($admin)->withSession(['active_panel_mode' => 'admin'])->get(route('admin.backup.index'))->assertOk()->getContent();
        $this->assertStringNotContainsString('text-white-50', $backupHtml);

        $devApiHtml = $this->actingAs($admin)->get(route('developer.api.index'))->assertOk()->getContent();
        $this->assertStringNotContainsString('background: var(--primary); color: #fff;', $devApiHtml);

        // Seller dashboard, Stock, Users, Sellers, Warranties, 2FA Generator all render cleanly
        foreach ([
            [$seller, 'seller', route('seller.dashboard')],
            [$seller, 'seller', route('seller.stock.index')],
            [$admin, 'admin', route('admin.stock.index')],
            [$admin, 'admin', route('admin.users.index')],
            [$admin, 'admin', route('admin.sellers.index')],
            [$admin, null, route('warranties.index')],
            [$admin, null, route('tools.2fa-generator')],
        ] as [$actor, $panelMode, $url]) {
            $req = $this->actingAs($actor);
            if ($panelMode) {
                $req = $req->withSession(['active_panel_mode' => $panelMode]);
            }
            $req->get($url)->assertOk();
        }

        // Escrow show blade must not use low-contrast Dark Mode bg-primary text-white or bg-white bg-opacity-25 text-white
        $escrowBlade = file_get_contents(resource_path('views/escrow/show.blade.php'));
        $this->assertNotFalse($escrowBlade);
        $this->assertStringNotContainsString('bg-white bg-opacity-25 text-white', $escrowBlade);
        $this->assertStringNotContainsString('bg-primary text-white', $escrowBlade);

        // Admin VPN page tab badges and dropdowns must remain flat and Dark Mode adaptive
        $vpnHtml = $this->actingAs($admin)
            ->withSession(['active_panel_mode' => 'admin'])
            ->get(route('admin.vpn-accounts.index'))
            ->assertOk()
            ->getContent();
        $this->assertStringNotContainsString('dropdown-menu-end shadow-sm', $vpnHtml);
        $this->assertStringNotContainsString('badge rounded-pill bg-white text-primary', $vpnHtml);
    }

    public function test_batch8_restructured_sidebar_menu_hierarchy_and_role_based_bottom_nav(): void
    {
        $customer = $this->makeUser('menu_customer', 'customer');
        $seller = $this->makeUser('menu_seller', 'seller');
        $admin = $this->makeUser('menu_admin', 'admin');

        // 1. Customer menu grouping (3 logical groups) & Home hidden on mobile sheet
        $custHtml = $this->actingAs($customer)->get(route('dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('BELANJA &amp; TRANSAKSI', $custHtml);
        $this->assertStringContainsString('LAYANAN &amp; BANTUAN', $custHtml);
        $this->assertStringContainsString('AKUN &amp; KEAMANAN', $custHtml);
        $this->assertMatchesRegularExpression('/href="' . preg_quote(route('dashboard'), '/') . '"[^>]*class="menu-item[^"]*m3-hide-on-mobile-sheet/', $custHtml);

        // 2. Admin menu grouping (5 logical groups), unique Promo icon, role-based Bottom Nav, & Belanja Home accessible
        $adminHtml = $this->actingAs($admin)
            ->withSession(['active_panel_mode' => 'admin'])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->getContent();
        foreach ([
            'OPERASIONAL HARIAN',
            'KEUANGAN &amp; TAGIHAN',
            'PENGGUNA &amp; PROMOSI',
            'INFRASTRUKTUR &amp; TOOL',
            'SISTEM &amp; KEAMANAN',
        ] as $groupLabel) {
            $this->assertStringContainsString($groupLabel, $adminHtml);
        }
        $this->assertStringContainsString('fa-rectangle-ad', $adminHtml);

        if (preg_match('/<nav class="mobile-bottom-nav[^"]*"[^>]*>(.*?)<\/nav>/s', $adminHtml, $adminNav)) {
            $this->assertStringContainsString('href="' . route('admin.dashboard') . '"', $adminNav[1]);
            $this->assertStringContainsString('href="' . route('admin.orders.index') . '"', $adminNav[1]);
            $this->assertStringContainsString('href="' . route('admin.vpn-accounts.index') . '"', $adminNav[1]);
            $this->assertStringContainsString('href="' . route('admin.complaints.index') . '"', $adminNav[1]);
        } else {
            $this->fail('Admin mobile bottom nav not found.');
        }

        if (preg_match('/<div id="sidebarMenuBelanja"[^>]*>(.*?)<div id="sidebarMenuManagement"/s', $adminHtml, $adminBelanja)) {
            $this->assertDoesNotMatchRegularExpression('/href="' . preg_quote(route('dashboard'), '/') . '"[^>]*class="menu-item[^"]*m3-hide-on-mobile-sheet/', $adminBelanja[1]);
        } else {
            $this->fail('Admin #sidebarMenuBelanja block not found.');
        }

        // 3. Seller menu grouping (2 groups) & role-based Bottom Nav
        $sellerHtml = $this->actingAs($seller)
            ->withSession(['active_panel_mode' => 'seller'])
            ->get(route('seller.dashboard'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('OPERASIONAL TOKO', $sellerHtml);
        $this->assertStringContainsString('KEUANGAN &amp; TOKO', $sellerHtml);

        if (preg_match('/<nav class="mobile-bottom-nav[^"]*"[^>]*>(.*?)<\/nav>/s', $sellerHtml, $sellerNav)) {
            $this->assertStringContainsString('href="' . route('seller.dashboard') . '"', $sellerNav[1]);
            $this->assertStringContainsString('href="' . route('seller.orders.index') . '"', $sellerNav[1]);
            $this->assertStringContainsString('href="' . route('seller.complaints.index') . '"', $sellerNav[1]);
            $this->assertStringContainsString('href="' . route('seller.finance.index') . '"', $sellerNav[1]);
        } else {
            $this->fail('Seller mobile bottom nav not found.');
        }
    }

    public function test_batch9_dark_mode_guardrails_flat_m3_and_mobile_batch_cards(): void
    {
        $customer = $this->makeUser('b9_customer', 'customer');
        $seller = $this->makeUser('b9_seller', 'seller');
        $admin = $this->makeUser('b9_admin', 'admin');

        $product = Product::create([
            'name' => 'Produk Batch 9',
            'description' => 'Audit kontras dan Flat M3',
            'price' => 20000,
            'creator_id' => $seller->id,
            'is_suspended' => false,
        ]);
        StockUnit::create([
            'product_id' => $product->id,
            'seller_id' => $seller->id,
            'raw_text' => 'b9@example.com|pass123',
            'is_sold' => false,
        ]);

        // Chat & Catalog Show must not use bg-primary text-white (fails Dark Mode WCAG AA on pastel --primary)
        $chatHtml = $this->actingAs($customer)->get(route('chat.index'))->assertOk()->getContent();
        $this->assertStringNotContainsString('bg-primary text-white', $chatHtml);
        $this->assertStringNotContainsString('card border-0 shadow-sm chat-viewport-card', $chatHtml);

        $showHtml = $this->actingAs($customer)->get(route('catalog.show', $product->id))->assertOk()->getContent();
        $this->assertStringNotContainsString('bg-primary text-white', $showHtml);

        $reviewHtml = $this->actingAs($customer)
            ->get(route('checkout.review', ['product' => $product->id, 'quantity' => 1]))
            ->assertOk()
            ->getContent();
        $this->assertStringNotContainsString('card border-0 shadow-sm', $reviewHtml);

        // Management & operational pages must render cleanly without legacy table-light or card shadow-sm
        foreach ([
            [$admin, 'admin', route('admin.orders.index')],
            [$seller, 'seller', route('seller.orders.index')],
            [$admin, 'admin', route('admin.complaints.index')],
            [$seller, 'seller', route('seller.complaints.index')],
            [$admin, 'admin', route('admin.escrow.index')],
            [$admin, 'admin', route('admin.coupons.index')],
            [$seller, 'seller', route('seller.coupons.index')],
            [$admin, 'admin', route('admin.wallet.index')],
            [$seller, 'seller', route('seller.analytics')],
            [$admin, 'admin', route('admin.security.firewall')],
            [$admin, 'admin', route('admin.panel-licenses.index')],
            [$admin, 'admin', route('admin.remote-control.index')],
        ] as [$actor, $panelMode, $url]) {
            $html = $this->actingAs($actor)
                ->withSession(['active_panel_mode' => $panelMode])
                ->get($url)
                ->assertOk()
                ->getContent();

            $this->assertStringNotContainsString('table-light', $html, "Legacy table-light found on {$url}");
            $this->assertStringNotContainsString('card border-0 shadow-sm', $html, "Legacy card border-0 shadow-sm found on {$url}");
            $this->assertStringNotContainsString('card border-0 rounded-4 shadow-sm', $html, "Legacy card border-0 rounded-4 shadow-sm found on {$url}");
        }

        // GitHub Batch Checker must include mobile card list fallback alongside desktop table
        $batchBlade = file_get_contents(resource_path('views/admin/tools/github-checker/batch.blade.php'));
        $this->assertNotFalse($batchBlade);
        $this->assertStringContainsString('id="result-mobile-list"', $batchBlade);
        $this->assertStringContainsString('log-container table-responsive d-none d-md-block', $batchBlade);

        // VPN config selector modal must not mix d-flex + d-none on #vpnSelExtraDeviceRow
        $vpnModalBlade = file_get_contents(resource_path('views/partials/vpn-config-selector-modal.blade.php'));
        $this->assertNotFalse($vpnModalBlade);
        $this->assertDoesNotMatchRegularExpression('/class="[^"]*\bd-flex\b[^"]*\bd-none\b[^"]*"[^>]*id="vpnSelExtraDeviceRow"/', $vpnModalBlade);
    }

    public function test_batch10_admin_dashboard_redesign_swipe_tabs_real_drag_handles_and_unified_sheets(): void
    {
        $admin = $this->makeUser('b10_admin', 'admin');
        $seller = $this->makeUser('b10_seller', 'seller');

        // 1. Admin dashboard adopts Seller-style Hero Banner + Floating KPI Cards + Integrated Filters
        $adminDashHtml = $this->actingAs($admin)
            ->withSession(['active_panel_mode' => 'admin'])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('hero-admin-banner', $adminDashHtml);
        $this->assertStringContainsString('Admin Portal', $adminDashHtml);
        $this->assertStringContainsString('floating-stats-container', $adminDashHtml);
        $this->assertStringContainsString('seller-stat-card-wallet', $adminDashHtml);
        $this->assertStringContainsString('seller-stat-card-held', $adminDashHtml);
        $this->assertStringContainsString('id="sidebarSwipeViewport"', $adminDashHtml);
        $this->assertStringContainsString('id="sidebarSwipeTrack"', $adminDashHtml);
        $this->assertStringContainsString('data-has-management="1"', $adminDashHtml);

        // 2. Impersonation banner uses high-contrast text-dark + responsive mobile layout
        $impersonatedHtml = $this->actingAs($seller)
            ->withSession(['admin_impersonator_id' => $admin->id])
            ->get(route('seller.dashboard'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('m3-top-status-banner bg-warning text-dark', $impersonatedHtml);
        $this->assertStringNotContainsString('m3-top-status-banner bg-warning text-warning-emphasis', $impersonatedHtml);

        // 3. CSS guardrails: cascade order for .m3-hide-on-mobile-sheet, horizontal swipe track, unified sheet surface & real drag unlock
        $css = file_get_contents(public_path('css/app.css'));
        $this->assertNotFalse($css);

        $mobileMenuItemPos = strpos($css, 'display: flex !important;');
        $highSpecHidePos = strpos($css, '.sidebar .menu-item.m3-hide-on-mobile-sheet');
        $this->assertNotFalse($mobileMenuItemPos);
        $this->assertNotFalse($highSpecHidePos);
        $this->assertGreaterThan($mobileMenuItemPos, $highSpecHidePos, '.m3-hide-on-mobile-sheet high-specificity override must appear AFTER .menu-item { display: flex !important; }.');

        $this->assertStringContainsString('.m3-sidebar-swipe-track[data-has-management="1"]', $css);
        $this->assertStringContainsString('.modal.fade.show .modal-dialog.is-sheet-dragging', $css);
        $this->assertStringContainsString('.swal2-popup.is-sheet-dragging', $css);
        $this->assertStringContainsString('.modal-dialog.is-sheet-expanded', $css);
        $this->assertStringContainsString('[data-bs-theme="dark"] .seller-stat-card-gradient .btn-light {', $css);
        $this->assertStringNotContainsString("background-color: #ffffff !important;\n    color: #0d6efd !important;", $css);

        // 4. JS guardrails: horizontal menu tab swipe + real 1:1 modal/notif/Swal drag engine
        $js = file_get_contents(public_path('js/app.js'));
        $this->assertNotFalse($js);
        $this->assertStringContainsString('function initMobileMenuTabSwipe()', $js);
        $this->assertStringContainsString(".closest('.swal2-popup:not(.swal2-toast)')", $js);
        $this->assertStringContainsString("activeDialog.style.setProperty('transform'", $js);
        $this->assertStringContainsString("dialogToReset.classList.add('is-sheet-expanded')", $js);
    }

    public function test_batch11_modal_close_blur_kpi_carousel_tab_strip_outline_buttons_and_smooth_swipe(): void
    {
        $admin = $this->makeUser('b11_admin', 'admin');
        $seller = $this->makeUser('b11_seller', 'seller');

        // 1. CSS guardrails: modal close right-align, flat dim scrim, outline button borders, horizontal tab strip & KPI carousel
        $css = file_get_contents(public_path('css/app.css'));
        $this->assertNotFalse($css);
        $this->assertStringContainsString('margin: 0 0 0 auto !important;', $css);
        $this->assertStringContainsString('background-color: rgba(15, 17, 23, 0.48) !important;', $css);
        $this->assertStringContainsString('.btn-outline-danger {', $css);
        $this->assertStringContainsString('.btn-outline-warning {', $css);
        $this->assertStringContainsString('.btn-outline-info {', $css);
        $this->assertStringContainsString('.btn-outline-success {', $css);
        $this->assertStringContainsString('.m3-mobile-action-grid {', $css);
        $this->assertStringContainsString('.m3-kpi-carousel-track {', $css);
        $this->assertStringContainsString('flex-wrap: nowrap;', $css);
        $this->assertStringContainsString('overflow-x: auto;', $css);
        $this->assertStringContainsString('cubic-bezier(0.22, 1, 0.36, 1)', $css);

        // 2. JS guardrails: rAF swipe coalescing, velocity tracking, KPI carousel helper & tab strip auto-scroll
        $js = file_get_contents(public_path('js/app.js'));
        $this->assertNotFalse($js);
        $this->assertStringContainsString('function initM3KpiCarousels()', $js);
        $this->assertStringContainsString('window.scrollActiveM3TabIntoView', $js);
        $this->assertStringContainsString('fromSwipe: true, durationMs', $js);
        $this->assertStringContainsString('window.requestAnimationFrame(applyDragFrame)', $js);

        // 3. Rendered views: Admin & Seller dashboards use swipeable KPI carousels + dot indicators
        $adminDashHtml = $this->actingAs($admin)
            ->withSession(['active_panel_mode' => 'admin'])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('m3-kpi-carousel-track', $adminDashHtml);
        $this->assertStringContainsString('id="adminPrimaryKpiDots"', $adminDashHtml);
        $this->assertStringContainsString('id="adminSecondaryKpiDots"', $adminDashHtml);

        $sellerDashHtml = $this->actingAs($seller)
            ->withSession(['active_panel_mode' => 'seller'])
            ->get(route('seller.dashboard'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('m3-kpi-carousel-track', $sellerDashHtml);
        $this->assertStringContainsString('id="sellerPrimaryKpiDots"', $sellerDashHtml);

        // 4. Rendered views: Kelola Seller & Kelola Pelanggan use structured mobile action grid
        $sellersHtml = $this->actingAs($admin)
            ->get(route('admin.sellers.index'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('m3-mobile-action-grid', $sellersHtml);
        $this->assertStringContainsString('m3-action-icon-btn', $sellersHtml);

        $usersHtml = $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('m3-mobile-action-grid', $usersHtml);
        $this->assertStringContainsString('m3-action-icon-btn', $usersHtml);

        // 5. P&L hydrate returns scrollable tab strip
        $this->actingAs($admin)
            ->get(route('admin.finance.reports', ['tab' => 'pnl']))
            ->assertOk();
    }

    public function test_batch12_dim_scrim_notif_swipe_scroll_dismiss_footer_and_cart_hub(): void
    {
        $admin = $this->makeUser('b12_admin', 'admin');

        // 1. CSS guardrails: zero backdrop blur on modals/overlays, dim scrim, swipe-dismiss & Cart Hub styles
        $css = file_get_contents(public_path('css/app.css'));
        $this->assertNotFalse($css);
        $this->assertStringNotContainsString('backdrop-filter: blur(6px)', $css);
        $this->assertStringContainsString('background-color: rgba(15, 17, 23, 0.48) !important;', $css);
        $this->assertStringContainsString('.m3-notif-card.is-swiping-dismiss', $css);
        $this->assertStringContainsString('.m3-cart-popover {', $css);
        $this->assertStringContainsString('.m3-cart-card {', $css);
        $this->assertStringContainsString('.sidebar .m3-help-mobile-pill {', $css);

        // 2. JS guardrails: swipe-dismiss notifications/cart, continuous scroll-to-dismiss handoff, and M3CartHub
        $js = file_get_contents(public_path('js/app.js'));
        $this->assertNotFalse($js);
        $this->assertStringContainsString('function initMobileNotifSwipeDismiss()', $js);
        $this->assertStringContainsString('function initM3CartHub()', $js);
        $this->assertStringContainsString('Continuous Scroll-to-Dismiss Handoff', $js);
        $this->assertStringContainsString('collectScrollableAncestors', $js);
        $this->assertStringContainsString('getChainMaxScrollTop', $js);
        $this->assertStringContainsString('Continuous overscroll hand-off', $js);

        // 3. Rendered layout: Desktop Cart Popover + Mobile Cart Bottom Sheet + Mobile Footer Help & Logout side-by-side
        $html = $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('m3-cart-popover', $html);
        $this->assertStringContainsString('id="m3MobileCartHubModal"', $html);
        $this->assertStringContainsString('id="m3MobileCartHubBtn"', $html);
        $this->assertStringContainsString('m3-sidebar-footer-actions', $html);
        $this->assertStringContainsString('m3-help-mobile-pill', $html);
        $this->assertStringContainsString('m3-mobile-logout-btn', $html);

        // Mobile help pill must NOT contain "Chat Telegram" text
        $this->assertMatchesRegularExpression('/<a[^>]*class="m3-help-mobile-pill"[^>]*>.*?Butuh bantuan\?.*?<\/a>/s', $html);
        preg_match('/<a[^>]*class="m3-help-mobile-pill"[^>]*>.*?<\/a>/s', $html, $pillMatch);
        $this->assertNotEmpty($pillMatch);
        $this->assertStringNotContainsString('Chat Telegram', $pillMatch[0]);
    }
}
