<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\ClientAccount;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Event;
use App\Models\Lead;
use App\Models\PipelineStage;
use App\Services\LeadImporter;
use Illuminate\Support\Facades\DB;

class CrmPhase1Test extends CrmTestCase
{
    private function submission(array $attrs = []): int
    {
        return DB::connection('site')->table('contact_submissions')->insertGetId($attrs + [
            'name' => 'Sami Ben Ali', 'email' => 'Sami@Example.tn', 'company' => 'Acme SARL', 'subject' => 'Site e-commerce',
            'message' => 'Nous voulons une boutique en ligne.', 'locale' => 'fr', 'status' => 'new',
        ]);
    }

    public function test_site_requests_become_leads_once_and_site_table_is_untouched(): void
    {
        $id = $this->submission();
        $this->submission(['email' => 'spam@x.test', 'status' => 'spam']);
        $this->submission(['email' => 'done@x.test', 'status' => 'done']);

        $this->assertSame(1, app(LeadImporter::class)->import());
        $this->assertSame(0, app(LeadImporter::class)->import(), 'pas de doublon');

        $lead = Lead::query()->where('submission_id', $id)->firstOrFail();
        $this->assertSame('website', $lead->source);
        $this->assertSame('sami@example.tn', $lead->email);
        $this->assertSame('Acme SARL', $lead->company_name);
        $this->assertSame(PipelineStage::firstOpen()->id, $lead->stage_id);
        $this->assertSame('new', DB::connection('site')->table('contact_submissions')->where('id', $id)->value('status'));
    }

    public function test_site_request_to_client_end_to_end(): void
    {
        $this->actingAsRole('marketing');
        $this->submission();
        $this->post(route('leads.import-site'))->assertSessionHas('status');
        $lead = Lead::query()->firstOrFail();
        $this->get(route('leads.index'))->assertOk()->assertSee('Site e-commerce');

        $this->post(route('leads.convert', $lead))->assertRedirect();
        $company = Company::query()->where('name', 'Acme SARL')->firstOrFail();
        $this->assertSame('client', $company->status);
        $contact = Contact::query()->where('email', 'sami@example.tn')->firstOrFail();
        $this->assertSame($company->id, $contact->company_id);
        $this->assertTrue($contact->is_primary);
        $lead->refresh();
        $this->assertSame('won', $lead->stage->kind);
        $this->assertNotNull($lead->closed_at);
        $this->get(route('companies.show', $company))->assertOk()->assertSee('Sami Ben Ali');
    }

    public function test_moving_to_won_converts_and_lost_requires_reason(): void
    {
        $this->actingAsRole('marketing');
        $stage = PipelineStage::firstOpen();
        $a = Lead::query()->create(['title' => 'A', 'stage_id' => $stage->id, 'company_name' => 'Beta', 'currency' => 'TND', 'locale' => 'fr']);
        $b = Lead::query()->create(['title' => 'B', 'stage_id' => $stage->id, 'currency' => 'TND', 'locale' => 'fr']);
        $won = PipelineStage::query()->where('kind', 'won')->first();
        $lost = PipelineStage::query()->where('kind', 'lost')->first();

        $this->patch(route('leads.move', $a), ['stage_id' => $won->id])->assertRedirect();
        $this->assertTrue(Company::query()->where('name', 'Beta')->where('status', 'client')->exists());

        $this->patch(route('leads.move', $b), ['stage_id' => $lost->id])->assertSessionHasErrors('lost_reason');
        $this->patch(route('leads.move', $b), ['stage_id' => $lost->id, 'lost_reason' => 'Budget'])->assertSessionHasNoErrors();
        $this->assertSame('Budget', $b->fresh()->lost_reason);
    }

    public function test_site_project_clients_are_imported_with_logo(): void
    {
        DB::connection('site')->table('projects')->insert([
            ['slug' => 'p1', 'client_name' => 'Tunivisions', 'client_logo' => 'tv.png', 'website_url' => 'https://tunivisions.net'],
            ['slug' => 'p2', 'client_name' => 'tunivisions ', 'client_logo' => null, 'website_url' => null],
            ['slug' => 'p3', 'client_name' => null, 'client_logo' => null, 'website_url' => null],
        ]);
        $this->actingAsRole('admin');
        $this->post(route('companies.import-site'))->assertSessionHas('status');
        $this->post(route('companies.import-site'));
        $this->assertSame(1, Company::query()->count());
        $c = Company::query()->first();
        $this->assertSame('client', $c->status);
        $this->assertStringEndsWith('/uploads/clients/tv.png', $c->logoUrl());
    }

    public function test_company_crud_and_permissions(): void
    {
        $this->actingAsRole('purchasing');
        $this->get(route('companies.index'))->assertOk();
        $this->get(route('companies.create'))->assertForbidden();
        $this->get(route('leads.index'))->assertForbidden();

        $this->actingAsRole('marketing');
        $this->post(route('companies.store'), ['name' => 'Gamma', 'type' => 'company', 'status' => 'prospect', 'country' => 'tn', 'locale' => 'ar', 'currency' => 'TND', 'withholding_tax' => '1'])
            ->assertSessionHasNoErrors();
        $c = Company::query()->where('name', 'Gamma')->firstOrFail();
        $this->assertSame('TN', $c->country);
        $this->assertTrue($c->withholding_tax);
        $this->post(route('contacts.store', $c), ['last_name' => 'Trabelsi', 'email' => 'A@B.TN', 'locale' => 'fr', 'is_primary' => '1'])->assertSessionHasNoErrors();
        $this->post(route('contacts.store', $c), ['last_name' => 'Gharbi', 'locale' => 'fr', 'is_primary' => '1']);
        $this->assertSame(1, $c->contacts()->where('is_primary', true)->count(), 'un seul contact principal');

        $this->post(route('activities.store'), ['related_type' => 'company', 'related_id' => $c->id, 'type' => 'call', 'subject' => 'Premier appel'])->assertSessionHasNoErrors();
        $this->assertSame(1, Activity::query()->count());
        $this->get(route('companies.show', $c))->assertOk()->assertSee('Premier appel');
    }

    public function test_calendar_is_private_except_for_admins_and_ical_feed(): void
    {
        $other = $this->makeUser();
        $other->assignRole('purchasing');
        $foreign = Event::query()->create(['title' => 'RDV autre', 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHour(), 'user_id' => $other->id]);

        $me = $this->actingAsRole('marketing');
        $this->post(route('calendar.store'), ['title' => 'Démo client', 'starts_at' => now()->addDay()->format('Y-m-d\TH:i'), 'ends_at' => now()->addDay()->addHour()->format('Y-m-d\TH:i'), 'user_id' => $other->id])
            ->assertSessionHasNoErrors();
        $mine = Event::query()->where('title', 'Démo client')->firstOrFail();
        $this->assertSame($me->id, $mine->user_id, 'pas de création pour quelqu’un d’autre sans calendar.all');
        $this->get(route('calendar.index'))->assertOk()->assertSee('Démo client')->assertDontSee('RDV autre');
        $this->get(route('calendar.edit', $foreign))->assertForbidden();

        $this->post(route('calendar.ical-token'));
        $token = $me->fresh()->ical_token;
        $this->assertSame(48, strlen($token));
        $ics = $this->get(route('calendar.feed', $token))->assertOk()->assertHeader('Content-Type', 'text/calendar; charset=utf-8')->getContent();
        $this->assertStringContainsString('SUMMARY:Démo client', $ics);
        $this->assertStringNotContainsString('RDV autre', $ics);
        $this->get('/ical/' . str_repeat('a', 48) . '.ics')->assertNotFound();

        $this->actingAsRole('admin');
        $this->get(route('calendar.index'))->assertOk()->assertSee('RDV autre');
    }

    public function test_client_portal_invitation_and_login(): void
    {
        $company = Company::query()->create(['name' => 'Delta']);
        $contact = $company->contacts()->create(['last_name' => 'Client', 'email' => 'client@delta.tn', 'locale' => 'en']);

        $this->actingAsRole('marketing');
        $this->post(route('contacts.portal.invite', $contact))->assertForbidden();

        $this->actingAsRole('admin');
        $link = $this->post(route('contacts.portal.invite', $contact))->assertSessionHas('invite_link')->getSession()->get('invite_link');
        $this->assertNotNull(ClientAccount::query()->where('email', 'client@delta.tn')->first());
        $this->post(route('logout'));

        parse_str((string) parse_url($link, PHP_URL_QUERY), $q);
        $token = basename((string) parse_url($link, PHP_URL_PATH));
        $this->post(route('portal.password.store'), ['token' => $token, 'email' => $q['email'], 'password' => 'Client-pass-123', 'password_confirmation' => 'Client-pass-123'])
            ->assertRedirect(route('portal.login'));

        $this->post(route('portal.login'), ['email' => 'client@delta.tn', 'password' => 'Client-pass-123'])->assertRedirect(route('portal.home'));
        $this->get(route('portal.home'))->assertOk()->assertSee('Delta')->assertSee('lang="en"', false);
        // Un client n'accède pas à l'application interne.
        $this->get(route('companies.index'))->assertRedirect(route('login'));
    }

    public function test_guest_portal_redirects_to_portal_login(): void
    {
        $this->get(route('portal.home'))->assertRedirect(route('portal.login'));
        $this->get(route('portal.login'))->assertOk();
    }
}
