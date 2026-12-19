<?php

namespace Tests\Feature;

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
        $this->assertStringNotContainsString('height: 5px !important;', $css);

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
        $this->assertStringContainsString('m3-grid-2', $custHtml);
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
}
