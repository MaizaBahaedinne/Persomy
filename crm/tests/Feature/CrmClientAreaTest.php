<?php

namespace Tests\Feature;

use App\Models\ClientAccount;
use App\Models\ClientRequest;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Project;
use App\Models\Site\Testimonial;
use Illuminate\Support\Facades\DB;

class CrmClientAreaTest extends CrmTestCase
{
    private Company $company;
    private Contact $contact;
    private ClientAccount $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->company = Company::query()->create(['name' => 'Zeta']);
        $this->contact = $this->company->contacts()->create(['first_name' => 'Lina', 'last_name' => 'Trabelsi', 'email' => 'lina@zeta.tn', 'job_title' => 'Gérante', 'locale' => 'fr']);
        $this->account = ClientAccount::query()->create(['contact_id' => $this->contact->id, 'email' => 'lina@zeta.tn', 'is_active' => true]);
        $this->account->forceFill(['password' => 'MotDePasse2027'])->save();
    }

    public function test_dashboard_and_header(): void
    {
        Project::query()->create(['code' => 'PRJ-1', 'name' => 'Refonte', 'company_id' => $this->company->id, 'currency' => 'TND', 'status' => 'active', 'client_visible' => true]);
        $this->actingAs($this->account, 'client');
        $this->get(route('portal.home'))->assertOk()
            ->assertSee(__('crm.portal.hello', ['name' => 'Lina']))->assertSee('Refonte')->assertSee(__('crm.portal.dash.to_pay'))
            ->assertSee('LT')->assertSee(route('portal.account'))->assertSee(__('crm.portal.notif.empty'));
    }

    public function test_client_request_round_trip(): void
    {
        $other = Company::query()->create(['name' => 'Autre']);
        $foreignProject = Project::query()->create(['code' => 'PRJ-9', 'name' => 'X', 'company_id' => $other->id, 'currency' => 'TND', 'client_visible' => true]);
        $project = Project::query()->create(['code' => 'PRJ-1', 'name' => 'Refonte', 'company_id' => $this->company->id, 'currency' => 'TND', 'client_visible' => true]);

        $this->actingAs($this->account, 'client');
        $this->get(route('portal.requests.create', ['project' => $project->id]))->assertOk()->assertSee('Refonte')->assertDontSee('>X<', false);
        $this->post(route('portal.requests.store'), ['category' => 'support', 'project_id' => $foreignProject->id, 'subject' => 'S', 'body' => 'B'])->assertSessionHasErrors('project_id');
        $this->post(route('portal.requests.store'), ['category' => 'support', 'project_id' => $project->id, 'subject' => 'Formulaire en panne', 'body' => 'Le formulaire de contact ne part plus.'])->assertRedirect();
        $r = ClientRequest::query()->firstOrFail();
        $this->assertSame(['open', $this->company->id, $project->id, 1], [$r->status, $r->company_id, $r->project_id, $r->messages()->count()]);

        // Côté équipe : notification, liste, réponse.
        $this->actingAsRole('project-manager');
        $this->get(route('dashboard'))->assertSee(trans_choice('crm.notifications.client_requests', 1, ['n' => 1]));
        $this->get(route('requests.index'))->assertOk()->assertSee('Formulaire en panne');
        $this->post(route('requests.reply', $r), ['body' => 'Corrigé, merci.', 'status' => 'answered'])->assertRedirect(route('requests.show', $r));
        $this->assertSame('answered', $r->fresh()->status);
        $this->actingAsRole('marketing');
        $this->get(route('requests.index'))->assertForbidden();

        // Le client voit la réponse (notification), la lit, puis répond : la demande se rouvre.
        $this->actingAs($this->account, 'client');
        $this->assertStringContainsString(__('crm.portal.notif.reply', ['subject' => \App\Services\PortalNotifications::isolate('Formulaire en panne')]), $this->get(route('portal.home'))->getContent());
        $this->get(route('portal.requests.show', $r))->assertOk()->assertSee('Corrigé, merci.')->assertSee(__('crm.portal.team'));
        $this->assertFalse($r->fresh()->hasUnreadReply());
        $this->post(route('portal.requests.reply', $r), ['body' => 'Encore un souci.'])->assertRedirect();
        $this->assertSame('open', $r->fresh()->status);
        $this->post(route('portal.requests.close', $r))->assertRedirect();
        $this->assertSame('closed', $r->fresh()->status);

        // Jamais les demandes d'un autre client.
        $foreign = ClientRequest::query()->create(['company_id' => $other->id, 'category' => 'other', 'subject' => 'Secret', 'last_message_at' => now()]);
        $this->get(route('portal.requests.show', $foreign))->assertNotFound();
        $this->get(route('portal.requests'))->assertDontSee('Secret');
    }

    public function test_review_on_completed_project_then_published_on_site(): void
    {
        DB::connection('site')->table('projects')->insert(['id' => 7, 'slug' => 'refonte', 'status' => 'published']);
        $project = Project::query()->create(['code' => 'PRJ-1', 'name' => 'Refonte', 'company_id' => $this->company->id, 'currency' => 'TND', 'status' => 'completed', 'client_visible' => true, 'site_project_id' => 7]);
        $running = Project::query()->create(['code' => 'PRJ-2', 'name' => 'Appli', 'company_id' => $this->company->id, 'currency' => 'TND', 'status' => 'active', 'client_visible' => true]);

        $this->actingAs($this->account, 'client');
        $this->get(route('portal.home'))->assertSee(__('crm.portal.review.invite_title', ['name' => \App\Services\PortalNotifications::isolate('Refonte')]));
        $this->get(route('portal.projects.show', $project))->assertSee(__('crm.portal.review.send'));
        $this->get(route('portal.projects.show', $running))->assertDontSee(__('crm.portal.review.send'));
        $this->post(route('portal.projects.review', $running), ['rating' => 5, 'body' => str_repeat('a', 30), 'author_name' => 'Lina', 'consent' => '1'])->assertForbidden();
        $this->post(route('portal.projects.review', $project), ['rating' => 5, 'body' => 'Trop court', 'author_name' => 'Lina'])->assertSessionHasErrors(['body', 'consent']);
        $this->post(route('portal.projects.review', $project), ['rating' => 5, 'body' => 'Équipe à l’écoute, site livré dans les temps.', 'author_name' => 'Lina Trabelsi', 'author_role' => 'Gérante', 'consent' => '1'])
            ->assertRedirect(route('portal.projects.show', $project));
        $review = Testimonial::query()->firstOrFail();
        $this->assertSame([7, $project->id, 'Zeta', false, 'fr'], [$review->project_id, $review->crm_project_id, $review->company_name, $review->is_published, $review->locale]);
        $this->assertNotNull($review->consent_at);
        $this->post(route('portal.projects.review', $project), ['rating' => 1, 'body' => str_repeat('b', 30), 'author_name' => 'X', 'consent' => '1']);
        $this->assertSame(1, Testimonial::query()->count());
        $this->get(route('portal.projects.show', $project))->assertSee(__('crm.portal.review.pending'));

        // Relecture et publication par l'équipe (site.manage).
        $this->actingAsRole('marketing');
        $this->get(route('dashboard'))->assertSee(trans_choice('crm.notifications.reviews_pending', 1, ['n' => 1]));
        $this->get(route('site.reviews.index'))->assertOk()->assertSee('Équipe à l’écoute');
        $this->put(route('site.reviews.update', $review->id), ['author_name' => 'Lina T.', 'author_role' => 'Gérante', 'company_name' => 'Zeta', 'body' => 'modifié'])->assertRedirect();
        $this->assertSame(['Lina T.', 'Équipe à l’écoute, site livré dans les temps.'], [$review->fresh()->author_name, $review->fresh()->body]);
        $this->post(route('site.reviews.toggle', $review->id))->assertRedirect();
        $this->assertTrue($review->fresh()->is_published);
        $this->assertNotNull($review->fresh()->published_at);
        $this->actingAsRole('finance');
        $this->get(route('site.reviews.index'))->assertForbidden();
    }

    public function test_account_language_and_password(): void
    {
        $this->actingAs($this->account, 'client');
        $this->get(route('portal.account'))->assertOk()->assertSee('Gérante')->assertSee('lina@zeta.tn');
        $this->put(route('portal.account.locale'), ['locale' => 'ar'])->assertRedirect(route('portal.account'));
        $this->assertSame('ar', $this->contact->fresh()->locale);
        $this->get(route('portal.account'))->assertSee('dir="rtl"', false);
        $this->put(route('portal.account.password'), ['current_password' => 'mauvais', 'password' => 'NouveauMotDePasse1', 'password_confirmation' => 'NouveauMotDePasse1'])->assertSessionHasErrors('current_password');
        $this->put(route('portal.account.password'), ['current_password' => 'MotDePasse2027', 'password' => 'NouveauMotDePasse1', 'password_confirmation' => 'NouveauMotDePasse1'])->assertRedirect(route('portal.account'));
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('NouveauMotDePasse1', $this->account->fresh()->password));
    }
}
