<?php

namespace Tests\Feature;

use App\Http\Controllers\Prefs\SidebarController;
use App\Models\Company;
use App\Models\Quote;

class CrmDesignTest extends CrmTestCase
{
    public function test_brand_assets_come_from_the_website_folder_and_are_whitelisted(): void
    {
        $this->get(route('brand.asset', ['file' => 'logo.webp']))->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get(route('brand.asset', ['file' => 'geist-latin.woff2', 'v' => 1]))->assertOk()->assertHeader('Content-Type', 'font/woff2');
        $this->get(route('brand.asset', ['file' => 'app.css']))->assertNotFound();
        $this->get('/brand/assets/..%2F..%2F.env')->assertNotFound();
        // Les écrans de connexion affichent le logo du site.
        $this->get(route('login'))->assertOk()->assertSee('/brand/assets/logo.webp', false)
            ->assertSee('class="made-with"', false)->assertSee('https://www.persomy.com/fr/', false);
    }

    public function test_brand_guide_page_lists_logos_colors_and_fonts(): void
    {
        $this->actingAsRole('project-manager');
        $this->get(route('brand'))->assertOk()
            ->assertSee('logo-light.webp', false)->assertSee('#402371')->assertSee('Unbounded')->assertSee('IBM Plex Sans Arabic');
    }

    public function test_navigation_shows_only_allowed_sections_with_icons(): void
    {
        $this->actingAsRole('purchasing');
        $this->get(route('dashboard'))->assertOk()
            ->assertSee(route('companies.index'), false)
            ->assertDontSee(route('invoices.index'), false)
            ->assertDontSee(route('admin.settings.edit'), false)
            ->assertSee('class="icon"', false)
            ->assertSee('<h1 class="page-title">' . e(__('crm.nav.dashboard')) . '</h1>', false);
    }

    public function test_notifications_list_items_to_handle(): void
    {
        $this->actingAsRole('admin');
        $company = Company::query()->create(['name' => 'Omega']);
        Quote::query()->create(['company_id' => $company->id, 'status' => 'pending', 'locale' => 'fr', 'currency' => 'TND', 'issue_date' => today(), 'valid_until' => today()->addMonth()]);
        $this->get(route('dashboard'))->assertOk()->assertSee(trans_choice('crm.notifications.quotes_pending', 1, ['n' => 1]));

        $this->actingAsRole('marketing');
        $this->get(route('dashboard'))->assertOk()->assertDontSee(trans_choice('crm.notifications.quotes_pending', 1, ['n' => 1]));
    }

    public function test_sidebar_collapse_preference_is_remembered(): void
    {
        $this->actingAsRole('admin');
        $this->from(route('dashboard'))->post(route('prefs.sidebar'))->assertRedirect(route('dashboard'))->assertPlainCookie(SidebarController::COOKIE, 'collapsed');
        $this->withUnencryptedCookie(SidebarController::COOKIE, 'collapsed')->get(route('dashboard'))->assertOk()->assertSee('class="app side-collapsed"', false);
    }
}
