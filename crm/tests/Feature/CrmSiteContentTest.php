<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Project;
use App\Models\Setting;
use App\Models\Site\SiteSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class CrmSiteContentTest extends CrmTestCase
{
    private string $public;

    protected function setUp(): void
    {
        parent::setUp();
        $this->public = sys_get_temp_dir() . '/crm-site-' . bin2hex(random_bytes(4));
        File::ensureDirectoryExists($this->public);
        config(['app.site_public_path' => $this->public]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->public);
        parent::tearDown();
    }

    private function site(string $table)
    {
        return DB::connection('site')->table($table);
    }

    public function test_marketing_manages_case_studies_and_the_site_sees_them_at_once(): void
    {
        $this->actingAsRole('marketing');
        $this->get(route('site.index', 'realisations'))->assertOk()->assertSee(__('site.types.realisations.new'));

        // Sans aucune langue : refusé, rien n'est écrit.
        $this->post(route('site.store', 'realisations'), ['status' => 'published', 'tr' => ['fr' => ['title' => '']]])
            ->assertSessionHasErrors('site');
        $this->assertSame(0, $this->site('projects')->count());

        $this->post(route('site.store', 'realisations'), [
            'status' => 'published', 'client_name' => 'Gamma', 'website_url' => 'https://gamma.example', 'featured' => '1', 'sort_order' => '3',
            'image_main_image' => UploadedFile::fake()->image('cover.png', 400, 300),
            'tr' => ['fr' => ['title' => 'Refonte du site Gamma', 'summary' => 'Un site plus rapide.'], 'ar' => ['title' => 'إعادة تصميم موقع غاما']],
        ])->assertRedirect();

        $row = $this->site('projects')->first();
        $this->assertSame('refonte-du-site-gamma', $row->slug);
        $this->assertSame('published', $row->status);
        $this->assertNotNull($row->published_at);
        $this->assertSame(1, (int) $row->featured);
        $this->assertFileExists($this->public . '/uploads/projects/' . $row->main_image);
        $this->assertSame(['ar', 'fr'], $this->site('project_translations')->where('project_id', $row->id)->orderBy('locale')->pluck('locale')->all());
        $this->get(route('site.upload', ['projects', $row->main_image]))->assertOk();

        // Contrôles repris de l'ancien /admin : lien en https, identifiant unique.
        $this->post(route('site.store', 'realisations'), ['slug' => 'refonte-du-site-gamma', 'website_url' => 'http://x.example', 'tr' => ['fr' => ['title' => 'Autre']]])
            ->assertSessionHasErrors('site');
        $this->assertSame(1, $this->site('projects')->count());

        // Retirer l'image supprime le fichier ; vider l'arabe supprime sa traduction.
        $old = $row->main_image;
        $this->put(route('site.update', ['realisations', $row->id]), [
            'slug' => $row->slug, 'status' => 'published', 'remove_main_image' => '1',
            'tr' => ['fr' => ['title' => 'Refonte du site Gamma'], 'ar' => ['title' => '']],
        ])->assertRedirect();
        $this->assertNull($this->site('projects')->value('main_image'));
        $this->assertFileDoesNotExist($this->public . '/uploads/projects/' . $old);
        $this->assertSame(['fr'], $this->site('project_translations')->pluck('locale')->all());

        $this->post(route('site.toggle', ['realisations', $row->id]))->assertRedirect();
        $this->assertSame('draft', $this->site('projects')->value('status'));
        $this->delete(route('site.destroy', ['realisations', $row->id]))->assertRedirect(route('site.index', 'realisations'));
        $this->assertSame(0, $this->site('projects')->count());
        $this->assertSame(0, $this->site('project_translations')->count());
    }

    public function test_other_content_types_and_access_rules(): void
    {
        $this->actingAsRole('marketing');
        $this->post(route('site.store', 'services'), ['icon' => 'cloud', 'is_active' => '1', 'tr' => ['fr' => ['title' => 'Cloud', 'content' => "## Livrables\n- Migration"]]])->assertRedirect();
        $this->assertSame('cloud', $this->site('services')->value('slug'));
        $this->post(route('site.store', 'services'), ['slug' => 'other', 'icon' => 'cloud', 'tr' => ['fr' => ['title' => 'Autre']]])->assertSessionHasErrors('site');

        $this->post(route('site.store', 'certifications'), ['url' => 'https://iso.example/check', 'year_obtained' => '2024', 'valid_until' => '2027-06-30', 'is_active' => '1', 'tr' => ['fr' => ['title' => 'ISO 27001', 'issuer' => 'Bureau']]])->assertRedirect();
        $this->assertSame(2024, (int) $this->site('certifications')->value('year_obtained'));
        $this->post(route('site.store', 'certifications'), ['year_obtained' => (string) (date('Y') + 1), 'tr' => ['fr' => ['title' => 'Futur']]])->assertSessionHasErrors('site');

        $this->post(route('site.store', 'blog-categories'), ['tr' => ['fr' => ['name' => 'Actualités']]])->assertRedirect();
        $cat = $this->site('blog_categories')->value('id');
        $this->post(route('site.store', 'blog'), ['category_id' => (string) $cat, 'status' => 'draft', 'author' => 'Persomy', 'published_at' => '2026-12-01T09:30', 'tr' => ['en' => ['title' => 'Hello world']]])->assertRedirect();
        $post = $this->site('blog_posts')->first();
        $this->assertSame('hello-world', $post->slug);
        $this->assertSame('2026-12-01 09:30:00', $post->published_at);

        // Pages fixes : modifiables, ni création ni suppression.
        $page = $this->site('pages')->insertGetId(['slug' => 'about']);
        $this->get(route('site.index', 'pages'))->assertOk()->assertSee(__('site.page_names.about'));
        $this->get(route('site.create', 'pages'))->assertNotFound();
        $this->put(route('site.update', ['pages', $page]), ['is_active' => '1', 'tr' => ['fr' => ['title' => 'À propos', 'intro' => 'Bonjour']]])->assertRedirect();
        $this->assertSame('Bonjour', $this->site('page_translations')->where('page_id', $page)->value('intro'));
        $this->delete(route('site.destroy', ['pages', $page]))->assertNotFound();

        $this->get(route('site.index', 'unknown'))->assertNotFound();

        // La finance n'a pas accès au site.
        $this->actingAsRole('finance');
        $this->get(route('site.index', 'realisations'))->assertForbidden();
        $this->get(route('site.settings'))->assertForbidden();
    }

    public function test_site_settings_are_edited_from_the_crm_and_reach_documents(): void
    {
        $this->actingAsRole('admin');
        $this->get(route('site.settings'))->assertOk();
        $this->put(route('site.settings.update'), ['site_name' => 'Persomy', 'default_locale' => 'fr', 'contact_email' => 'pas-un-email'])->assertSessionHasErrors('site');

        $this->put(route('site.settings.update'), [
            'site_name' => 'Persomy', 'default_locale' => 'fr', 'contact_email' => 'contact@example.test', 'contact_phone' => '+216 70 000 000',
            'address_tunis' => "Rue Exemple\nTunis", 'ai_crawlers' => 'search_only', 'contact_retention_days' => '180',
        ])->assertRedirect(route('site.settings'));
        $this->assertSame('contact@example.test', $this->site('site_settings')->where('setting_key', 'contact_email')->value('setting_value'));
        SiteSetting::flush();
        $this->assertSame('contact@example.test', Setting::get('company.email'));
        $this->assertSame("Rue Exemple\nTunis", Setting::get('company.address'));
    }

    public function test_contact_messages_are_handled_in_the_crm(): void
    {
        $this->actingAsRole('marketing');
        $recent = $this->site('contact_submissions')->insertGetId(['name' => 'Sana', 'email' => 'sana@example.test', 'message' => 'Bonjour', 'created_at' => now()]);
        $this->site('contact_submissions')->insert(['name' => 'Ancien', 'email' => 'old@example.test', 'message' => 'Vieux', 'created_at' => now()->subDays(400)]);

        $this->get(route('site.messages.index'))->assertOk()->assertSee('Sana');
        $this->get(route('site.messages.show', $recent))->assertOk()->assertSee('sana@example.test');
        $this->post(route('site.messages.status', $recent), ['status' => 'done'])->assertRedirect();
        $this->assertSame('done', $this->site('contact_submissions')->where('id', $recent)->value('status'));

        $this->post(route('site.messages.purge'))->assertRedirect();
        $this->assertSame(['Sana'], $this->site('contact_submissions')->pluck('name')->all());
    }

    public function test_case_studies_become_completed_projects_and_projects_can_be_published(): void
    {
        $user = $this->actingAsRole('admin');
        $insert = function (string $slug, ?string $client, bool $demo = false): int {
            $id = $this->site('projects')->insertGetId(['slug' => $slug, 'status' => 'published', 'is_demo' => $demo, 'client_name' => $client, 'published_at' => '2025-05-10 10:00:00']);
            $this->site('project_translations')->insert(['project_id' => $id, 'locale' => 'fr', 'title' => 'Site ' . $slug, 'summary' => 'Résumé ' . $slug]);
            return $id;
        };
        $gamma = $insert('gamma', 'Gamma');
        $insert('demo', 'Démo SARL', true);
        $insert('sans-client', null);

        $this->post(route('site.realisations.import'))->assertRedirect(route('projects.index', ['status' => 'completed']));
        $project = Project::query()->sole();
        $this->assertSame($gamma, $project->site_project_id);
        $this->assertSame('completed', $project->status);
        $this->assertSame('Site gamma', $project->name);
        $this->assertSame('Gamma', $project->company->name);
        $this->assertSame('2025-05-10', $project->due_date->toDateString());

        // Relancer l'import ne crée pas de doublon.
        $this->post(route('site.realisations.import'));
        $this->assertSame(1, Project::query()->count());

        // Projet du CRM → réalisation en brouillon sur le site, liée.
        $company = Company::query()->create(['name' => 'Delta']);
        $new = Project::query()->create(['code' => 'PRJ-T-1', 'name' => 'Portail Delta', 'company_id' => $company->id, 'status' => 'active', 'currency' => 'TND', 'created_by' => $user->id]);
        $this->get(route('projects.show', $new))->assertSee(__('crm.projects.site_publish'));
        $this->post(route('projects.publish-site', $new))->assertRedirect();
        $siteId = $new->fresh()->site_project_id;
        $this->assertNotNull($siteId);
        $site = $this->site('projects')->where('id', $siteId)->first();
        $this->assertSame(['portail-delta', 'draft', 'Delta'], [$site->slug, $site->status, $site->client_name]);
        $this->post(route('projects.publish-site', $new))->assertRedirect(route('site.edit', ['realisations', $siteId]));
        $this->assertSame(4, $this->site('projects')->count());
    }

    public function test_services_have_sub_services_shared_with_the_catalogue(): void
    {
        $this->actingAsRole('admin');
        $this->post(route('site.store', 'services'), ['icon' => 'web', 'is_active' => '1', 'tr' => ['fr' => ['title' => 'Sites web', 'content' => 'Contenu']]])->assertRedirect();
        $web = $this->site('services')->where('slug', 'sites-web')->value('id');
        $this->post(route('site.store', 'services'), ['icon' => 'web', 'is_active' => '1', 'parent_id' => (string) $web, 'tr' => ['fr' => ['title' => 'E-commerce', 'content' => 'Boutique']]])->assertRedirect();
        $shop = $this->site('services')->where('slug', 'e-commerce')->first();
        $this->assertSame((int) $web, (int) $shop->parent_id);

        // Liste : le sous-service suit son parent ; lien vers sa page sur le site.
        $this->get(route('site.index', 'services'))->assertOk()
            ->assertSeeInOrder(['Sites web', __('site.subservice'), 'E-commerce'])
            ->assertSee(config('app.site_url') . '/fr/services/sites-web/e-commerce', false);

        // Un seul niveau : un sous-service ne peut pas être parent, ni un service être son propre parent.
        $this->get(route('site.edit', ['services', $shop->id]))->assertOk();
        $form = $this->get(route('site.create', 'services'))->getContent();
        $this->assertStringContainsString('value="' . $web . '"', $form);
        $this->assertStringNotContainsString('<option value="' . $shop->id . '"', $form);
        $this->put(route('site.update', ['services', $web]), ['slug' => 'sites-web', 'icon' => 'web', 'is_active' => '1', 'parent_id' => (string) $web, 'tr' => ['fr' => ['title' => 'Sites web', 'content' => 'Contenu']]])
            ->assertSessionHasErrors('site');
        $this->post(route('site.store', 'services'), ['icon' => 'web', 'is_active' => '1', 'parent_id' => (string) $shop->id, 'tr' => ['fr' => ['title' => 'Petit-fils']]])
            ->assertSessionHasErrors('site');
        $this->assertNull($this->site('services')->where('slug', 'petit-fils')->first());

        // Un service qui a des sous-services ne se supprime pas.
        $this->delete(route('site.destroy', ['services', $web]))->assertSessionHasErrors('site');
        $this->assertNotNull($this->site('services')->find($web));

        // Catalogue : import du service et du sous-service, libellé « Service › Sous-service », filtre par service.
        \App\Models\Site\Service::flush();
        $this->post(route('products.import-site'));
        $this->assertSame(2, \App\Models\Product::query()->count());
        $this->get(route('products.index', ['service' => $web]))->assertOk()->assertSeeInOrder(['tree-root', 'Sites web', 'tree-leaf', 'E-commerce'], false);
        $product = \App\Models\Product::query()->where('site_service_id', $shop->id)->sole();
        $this->assertSame('Sites web – E-commerce', $product->name('fr'));
        $form = $this->get(route('products.edit', $product))->assertOk()->getContent();
        $this->assertStringContainsString('<optgroup label="Sites web">', $form);
        $this->put(route('products.update', $product), ['type' => 'service', 'site_service_id' => '999', 'unit' => 'flat', 'price' => '10', 'is_active' => '1'])
            ->assertSessionHasErrors('site_service_id');
    }
}
