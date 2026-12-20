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
}
