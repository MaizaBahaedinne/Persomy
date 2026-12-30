<?php

namespace Tests\Feature;

use App\Models\ClientAccount;
use App\Models\Company;
use App\Models\Project;

class CrmPortalProjectsTest extends CrmTestCase
{
    public function test_client_sees_only_visible_projects_of_their_company(): void
    {
        $company = Company::query()->create(['name' => 'Zeta']);
        $other = Company::query()->create(['name' => 'Autre']);
        $contact = $company->contacts()->create(['last_name' => 'Client', 'email' => 'c@zeta.tn', 'locale' => 'fr']);
        $visible = Project::query()->create(['code' => 'PRJ-1', 'name' => 'Refonte du site', 'company_id' => $company->id, 'currency' => 'TND', 'status' => 'active', 'client_visible' => true, 'budget_amount' => 4321]);
        $visible->milestones()->create(['title' => 'Maquettes validées', 'position' => 1, 'completed_at' => now()]);
        $visible->milestones()->create(['title' => 'Mise en ligne', 'position' => 2, 'due_date' => today()->addMonth()]);
        $visible->tasks()->create(['title' => 'Tâche interne secrète', 'status' => 'done']);
        $visible->tasks()->create(['title' => 'Autre tâche', 'status' => 'todo']);
        $hidden = Project::query()->create(['code' => 'PRJ-2', 'name' => 'Projet interne', 'company_id' => $company->id, 'currency' => 'TND', 'status' => 'active']);
        $foreign = Project::query()->create(['code' => 'PRJ-3', 'name' => 'Projet d’un autre', 'company_id' => $other->id, 'currency' => 'TND', 'status' => 'active', 'client_visible' => true]);

        $this->actingAs(ClientAccount::query()->create(['contact_id' => $contact->id, 'email' => 'c@zeta.tn', 'is_active' => true]), 'client');
        $this->get(route('portal.home'))->assertOk()->assertSee(trans_choice('crm.portal.open_projects', 1, ['n' => 1]));
        $this->get(route('portal.projects'))->assertOk()->assertSee('Refonte du site')->assertSee('50 %')
            ->assertDontSee('Projet interne')->assertDontSee('un autre');
        $this->get(route('portal.projects.show', $visible))->assertOk()->assertSee('Maquettes validées')->assertSee('Mise en ligne')
            ->assertDontSee('Tâche interne secrète')->assertDontSee('4 321')->assertDontSee('4321');
        $this->get(route('portal.projects.show', $hidden))->assertNotFound();
        $this->get(route('portal.projects.show', $foreign))->assertNotFound();
    }
}
