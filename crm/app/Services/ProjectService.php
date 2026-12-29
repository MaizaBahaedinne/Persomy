<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\NumberSequence;
use App\Models\Project;
use App\Models\Quote;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Projets : création (directe ou depuis un devis accepté), déplacement des tâches, suivi budgétaire. */
class ProjectService
{
    /** @param array<string,mixed> $data */
    public function create(array $data, User $by): Project
    {
        return DB::transaction(fn () => Project::query()->create($data + ['code' => NumberSequence::next('project'), 'created_by' => $by->id]));
    }

    /**
     * Projet depuis un devis accepté : budget = montant HT du devis, titres de section → jalons, articles → tâches
     * (l'estimation reprend la quantité quand l'unité est l'heure). Un seul projet par devis.
     */
    public function fromQuote(Quote $quote, User $by): Project
    {
        if ($quote->status !== 'accepted') {
            throw ValidationException::withMessages(['status' => __('crm.projects.quote_not_accepted')]);
        }
        if ($existing = Project::query()->where('quote_id', $quote->id)->first()) {
            return $existing;
        }
        return DB::transaction(function () use ($quote, $by): Project {
            $quote->loadMissing('lines', 'company');
            $hours = $quote->lines->where('kind', 'item')->where('unit', 'hour')->sum(fn ($l) => (float) $l->quantity);
            $project = $this->create([
                'name' => $quote->title ?: $quote->company->name, 'company_id' => $quote->company_id, 'quote_id' => $quote->id,
                'manager_id' => $by->id, 'status' => 'planned', 'start_date' => today(), 'budget_amount' => $quote->net_total,
                'currency' => $quote->currency, 'budget_hours' => $hours > 0 ? $hours : null,
            ], $by);
            $milestone = null;
            $position = 0;
            foreach ($quote->lines as $line) {
                if ($line->kind === 'section') {
                    $milestone = $project->milestones()->create(['title' => Str::limit($line->description, 200, ''), 'position' => $position++]);
                    continue;
                }
                $text = trim((string) $line->description);
                $title = Str::limit(strtok($text, "\n") ?: $text, 200, '');
                $project->tasks()->create([
                    'milestone_id' => $milestone?->id, 'title' => $title, 'description' => trim(substr($text, strlen(strtok($text, "\n") ?: ''))) ?: null,
                    'estimate_hours' => $line->unit === 'hour' ? $line->quantity : null, 'position' => $position++, 'created_by' => $by->id,
                ]);
            }
            AuditLog::record('projects.created_from_quote', $project, [], ['quote' => $quote->id]);
            return $project;
        });
    }

    /** Changement de colonne : la tâche passe en fin de colonne. */
    public function moveTask(Task $task, string $status): void
    {
        if (!in_array($status, Task::STATUSES, true)) {
            throw ValidationException::withMessages(['status' => __('crm.projects.wrong_status')]);
        }
        if ($task->status === $status) {
            return;
        }
        $task->status = $status;
        $task->position = (int) Task::query()->where('project_id', $task->project_id)->where('status', $status)->max('position') + 1;
        $task->save();
        if ($task->project->status === 'planned') {
            $task->project->update(['status' => 'active']); // le travail a commencé
        }
    }

    /**
     * Suivi : montant facturé HT (pièces émises du devis, avoirs déduits), heures passées.
     * @return array{invoiced:float,hours:float,estimate:float}
     */
    public function figures(Project $project): array
    {
        $invoiced = 0.0;
        if ($project->quote_id) {
            $invoiced = (float) Invoice::query()->where('quote_id', $project->quote_id)->whereNotNull('number')->get()
                ->sum(fn (Invoice $i) => ($i->isCreditNote() ? -1 : 1) * (float) $i->net_total);
        }
        // Coûts : factures fournisseurs imputées au projet (hors « à vérifier »), HT, en devise du projet.
        $costs = (float) \App\Models\SupplierInvoice::query()->where('project_id', $project->id)->where('status', '!=', 'draft')
            ->where('currency', $project->currency)->sum('net_total');
        $committed = (float) \App\Models\PurchaseOrder::query()->where('project_id', $project->id)->whereIn('status', ['approved', 'sent', 'received'])
            ->where('currency', $project->currency)->whereDoesntHave('invoices')->sum('net_total');
        return [
            'invoiced' => round($invoiced, 3),
            'costs' => round($costs, 3),
            'committed' => round($committed, 3),
            'margin' => round($invoiced - $costs, 3),
            'hours' => round((float) $project->timeEntries()->sum('hours'), 2),
            'estimate' => round((float) $project->tasks()->sum('estimate_hours'), 2),
        ];
    }
}
