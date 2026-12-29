<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Project;
use App\Models\Quote;
use App\Models\Task;
use App\Models\TaxRate;
use App\Models\TimeEntry;

class CrmProjectsTest extends CrmTestCase
{
    private function acceptedQuote(Company $company): Quote
    {
        $vat = TaxRate::query()->where('rate', 19)->value('id');
        $this->post(route('quotes.store'), [
            'company_id' => $company->id, 'title' => 'Refonte du site', 'locale' => 'fr', 'currency' => 'TND', 'issue_date' => today()->toDateString(),
            'valid_until' => today()->addMonth()->toDateString(), 'discount_percent' => '0', 'lines' => [
                ['kind' => 'section', 'description' => 'Conception'],
                ['kind' => 'item', 'description' => "Maquettes\nTrois pages", 'quantity' => '12', 'unit' => 'hour', 'unit_price' => '50', 'tax_rate_id' => $vat],
                ['kind' => 'section', 'description' => 'Développement'],
                ['kind' => 'item', 'description' => 'Intégration', 'quantity' => '1', 'unit' => 'flat', 'unit_price' => '900', 'tax_rate_id' => $vat],
            ],
        ]);
        $quote = Quote::query()->latest('id')->firstOrFail();
        $this->post(route('quotes.finalize', $quote));
        $this->post(route('quotes.decide', $quote), ['decision' => 'accept']);
        return $quote->fresh();
    }

    public function test_accepted_quote_becomes_a_project_with_milestones_and_tasks(): void
    {
        $this->actingAsRole('admin');
        $company = Company::query()->create(['name' => 'Gamma']);
        $quote = $this->acceptedQuote($company);
        $this->get(route('quotes.show', $quote))->assertSee(__('crm.projects.from_quote'));

        $this->post(route('quotes.project', $quote))->assertRedirect();
        $project = Project::query()->with(['milestones', 'tasks'])->firstOrFail();
        $this->assertSame('PRJ-' . now()->year . '-0001', $project->code);
        $this->assertSame('Refonte du site', $project->name);
        $this->assertSame('1500.000', (string) $project->budget_amount);
        $this->assertSame('12.00', (string) $project->budget_hours);
        $this->assertSame(['Conception', 'Développement'], $project->milestones->pluck('title')->all());
        $this->assertSame(['Maquettes', 'Intégration'], $project->tasks->pluck('title')->all());
        $this->assertSame('Trois pages', $project->tasks[0]->description);
        $this->assertSame('12.00', (string) $project->tasks[0]->estimate_hours);
        $this->assertSame($project->milestones[1]->id, $project->tasks[1]->milestone_id);

        // Un seul projet par devis ; le devis et la fiche client y renvoient.
        $this->post(route('quotes.project', $quote))->assertRedirect(route('projects.show', $project));
        $this->assertSame(1, Project::query()->count());
        $this->get(route('quotes.show', $quote))->assertSee($project->code);
        $this->get(route('companies.show', $company))->assertSee($project->name);
        foreach (\App\Http\Controllers\ProjectController::TABS as $tab) {
            $this->get(route('projects.show', ['project' => $project, 'tab' => $tab]))->assertOk();
        }
    }

    public function test_board_moves_follow_rights_and_update_progress(): void
    {
        $finance = $this->actingAsRole('finance');
        $this->actingAsRole('project-manager');
        $project = Project::query()->create(['code' => 'PRJ-T-1', 'name' => 'Site', 'company_id' => Company::query()->create(['name' => 'Delta'])->id, 'currency' => 'TND', 'status' => 'planned']);
        $this->post(route('tasks.store', $project), ['title' => 'Maquettes', 'assignee_id' => $finance->id])->assertSessionHasNoErrors();
        $this->post(route('tasks.store', $project), ['title' => 'Recette'])->assertSessionHasNoErrors();
        [$mine, $other] = Task::query()->orderBy('id')->get()->all();
        $mine->update(['estimate_hours' => 3]);
        $other->update(['estimate_hours' => 1]);

        // Glisser-déposer (JSON) : avancement pondéré par l'estimation, projet passé « en cours ».
        $this->postJson(route('tasks.move', [$project, $mine]), ['status' => 'done'])->assertOk()->assertJson(['ok' => true, 'progress' => 75]);
        $this->assertNotNull($mine->fresh()->completed_at);
        $this->assertSame('active', $project->fresh()->status);
        $this->post(route('tasks.move', [$project, $mine]), ['status' => 'in_progress'])->assertRedirect();
        $this->assertNull($mine->fresh()->completed_at);

        // La personne responsable avance sa tâche, pas celles des autres ; elle ne modifie rien d'autre.
        $this->actingAs($finance)->withSession(['2fa.passed' => true]);
        $this->post(route('tasks.move', [$project, $mine]), ['status' => 'review'])->assertRedirect();
        $this->assertSame('review', $mine->fresh()->status);
        $this->post(route('tasks.move', [$project, $other]), ['status' => 'done'])->assertForbidden();
        $this->put(route('tasks.update', [$project, $mine]), ['title' => 'X'])->assertForbidden();
        $this->get(route('projects.create'))->assertForbidden();
        $this->get(route('tasks.mine'))->assertOk()->assertSee('Maquettes')->assertDontSee('Recette');

        // Une tâche d'un autre projet n'est pas accessible par ce projet.
        $foreign = Project::query()->create(['code' => 'PRJ-T-2', 'name' => 'Autre', 'company_id' => $project->company_id, 'currency' => 'TND']);
        $this->get(route('tasks.edit', [$foreign, $mine]))->assertNotFound();
    }

    public function test_time_tracking_and_reminders_of_due_tasks(): void
    {
        $pm = $this->actingAsRole('project-manager');
        $project = Project::query()->create(['code' => 'PRJ-T-3', 'name' => 'Appli', 'company_id' => Company::query()->create(['name' => 'Epsilon'])->id, 'currency' => 'TND', 'status' => 'active', 'budget_hours' => 2]);
        $task = $project->tasks()->create(['title' => 'API', 'assignee_id' => $pm->id, 'due_date' => today()]);

        $this->post(route('time.store', $project), ['worked_on' => today()->toDateString(), 'hours' => '1,5', 'task_id' => $task->id])->assertSessionHasNoErrors();
        $this->post(route('time.store', $project), ['worked_on' => today()->toDateString(), 'hours' => '25'])->assertSessionHasErrors('hours');
        $this->post(route('time.store', $project), ['worked_on' => today()->addDay()->toDateString(), 'hours' => '1'])->assertSessionHasErrors('worked_on');
        $this->post(route('time.store', $project), ['worked_on' => today()->toDateString(), 'hours' => '1'])->assertSessionHasNoErrors();
        $this->get(route('projects.show', ['project' => $project, 'tab' => 'overview']))->assertSee(__('crm.projects.over_budget'));

        // Cloche et calendrier : tâche due aujourd'hui.
        $this->get(route('dashboard'))->assertSee(trans_choice('crm.notifications.tasks_due', 1, ['n' => 1]));
        $this->get(route('calendar.index'))->assertSee('☐ API', false);

        // Chacun supprime son temps ; un projet avec du temps ne se supprime pas.
        $finance = $this->actingAsRole('finance');
        $entry = TimeEntry::query()->firstOrFail();
        $this->delete(route('time.destroy', [$project, $entry]))->assertForbidden();
        $this->post(route('time.store', $project), ['worked_on' => today()->toDateString(), 'hours' => '2'])->assertSessionHasNoErrors();
        $own = TimeEntry::query()->where('user_id', $finance->id)->firstOrFail();
        $this->delete(route('time.destroy', [$project, $own]))->assertRedirect();

        $this->actingAsRole('admin');
        $this->delete(route('projects.destroy', $project))->assertSessionHasErrors('status');
        $this->assertNotNull($project->fresh());
    }

    public function test_projects_are_hidden_without_permission(): void
    {
        $this->actingAsRole('marketing');
        $this->get(route('projects.index'))->assertForbidden();
        $this->get(route('tasks.mine'))->assertForbidden();
        $this->get(route('dashboard'))->assertDontSee(route('projects.index'), false);

        $this->actingAsRole('project-manager');
        $this->get(route('projects.index'))->assertOk();
        $this->get(route('projects.create'))->assertOk();
        $this->post(route('projects.store'), ['name' => 'Interne', 'company_id' => Company::query()->create(['name' => 'Zeta'])->id, 'status' => 'planned', 'currency' => 'TND', 'budget_amount' => '1 200,5'])
            ->assertRedirect();
        $this->assertSame('1200.500', (string) Project::query()->firstOrFail()->budget_amount);
        $this->get(route('projects.index'))->assertSee('Interne');
    }
}
