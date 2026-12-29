<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Currency;
use App\Models\Lead;
use App\Models\PipelineStage;
use App\Models\User;
use App\Services\LeadConverter;
use App\Services\LeadImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LeadController extends Controller
{
    /** Pipeline en colonnes (Kanban) : étapes ouvertes complètes, étapes closes limitées aux 30 derniers jours. */
    public function index(Request $request): View
    {
        $mine = $request->boolean('mine');
        $stages = PipelineStage::ordered();
        $leads = Lead::query()->with(['company', 'contact', 'owner.admin'])
            ->when($mine, fn ($q) => $q->where('owner_id', $request->user()->id))
            ->where(fn ($q) => $q->whereNull('closed_at')->orWhere('closed_at', '>=', now()->subDays(30)))
            ->orderByRaw('next_action_on IS NULL')->orderBy('next_action_on')->latest('updated_at')
            ->get()->groupBy('stage_id');
        $open = Lead::query()->whereIn('stage_id', $stages->where('kind', 'open')->pluck('id'));
        return view('leads.index', [
            'stages' => $stages,
            'leads' => $leads,
            'mine' => $mine,
            'openCount' => (clone $open)->count(),
            'weighted' => (clone $open)->whereNotNull('budget')->where('currency', 'TND')->get()->sum(fn (Lead $l) => (float) $l->budget * $l->probability / 100),
        ]);
    }

    public function show(Lead $lead): View
    {
        $lead->load(['stage', 'company', 'contact', 'owner.admin']);
        return view('leads.show', [
            'lead' => $lead,
            'stages' => PipelineStage::ordered(),
            'activities' => $lead->activities()->with('user.admin')->limit(50)->get(),
            'companies' => Company::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function create(Request $request): View
    {
        $stage = PipelineStage::firstOpen();
        return view('leads.form', $this->formData(new Lead([
            'stage_id' => $stage->id, 'probability' => $stage->probability, 'currency' => 'TND', 'locale' => 'fr',
            'owner_id' => $request->user()->id, 'company_id' => $request->integer('company') ?: null,
        ])));
    }

    public function store(Request $request): RedirectResponse
    {
        $lead = Lead::query()->create($this->validated($request) + ['source' => 'manual']);
        return redirect()->route('leads.show', $lead)->with('status', __('crm.saved'));
    }

    public function edit(Lead $lead): View
    {
        return view('leads.form', $this->formData($lead));
    }

    public function update(Request $request, Lead $lead): RedirectResponse
    {
        // Un prospect gagné ou perdu garde son étape : elle ne change que par « gagné » / « perdu » / réouverture.
        if ($lead->closed_at !== null) {
            $request->merge(['stage_id' => $lead->stage_id]);
        }
        $lead->update($this->validated($request, $lead->closed_at !== null));
        return redirect()->route('leads.show', $lead)->with('status', __('crm.saved'));
    }

    /** Changement d'étape. « Gagné » convertit en client ; « Perdu » exige un motif. */
    public function move(Request $request, Lead $lead, LeadConverter $converter): RedirectResponse
    {
        $data = $request->validate([
            'stage_id' => ['required', 'integer', Rule::exists('pipeline_stages', 'id')],
            'lost_reason' => ['nullable', 'string', 'max:300'],
        ]);
        $stage = PipelineStage::query()->findOrFail($data['stage_id']);
        if ($stage->kind === 'won') {
            $company = $converter->convert($lead);
            return redirect()->route('companies.show', $company)->with('status', __('crm.leads.converted'));
        }
        if ($stage->kind === 'lost' && blank($data['lost_reason'] ?? null)) {
            throw ValidationException::withMessages(['lost_reason' => __('crm.leads.lost_reason_required')]);
        }
        $lead->update([
            'stage_id' => $stage->id,
            'probability' => $stage->probability,
            'lost_reason' => $stage->kind === 'lost' ? $data['lost_reason'] : null,
            'closed_at' => $stage->isClosed() ? now() : null,
        ]);
        return back()->with('status', __('crm.saved'));
    }

    /** Conversion explicite, éventuellement vers une société existante. */
    public function convert(Request $request, Lead $lead, LeadConverter $converter): RedirectResponse
    {
        $data = $request->validate(['company_id' => ['nullable', 'integer', Rule::exists('companies', 'id')]]);
        $company = $converter->convert($lead, $data['company_id'] ?? null);
        return redirect()->route('companies.show', $company)->with('status', __('crm.leads.converted'));
    }

    public function importFromSite(LeadImporter $importer): RedirectResponse
    {
        return back()->with('status', trans_choice('crm.leads.imported', $n = $importer->import(), ['n' => $n]));
    }

    /** @return array<string,mixed> */
    private function formData(Lead $lead): array
    {
        return [
            'lead' => $lead,
            'stages' => PipelineStage::ordered()->where('kind', 'open'),
            'companies' => Company::query()->orderBy('name')->pluck('name', 'id'),
            'currencies' => Currency::query()->where('is_active', true)->orderBy('code')->pluck('code'),
            'owners' => User::query()->with('admin')->where('is_active', true)->get()->mapWithKeys(fn (User $u) => [$u->id => $u->name]),
        ];
    }

    /** @return array<string,mixed> */
    private function validated(Request $request, bool $closed = false): array
    {
        $request->merge(['email' => $request->filled('email') ? mb_strtolower(trim((string) $request->input('email'))) : null]);
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'stage_id' => ['required', 'integer', $closed ? Rule::exists('pipeline_stages', 'id') : Rule::exists('pipeline_stages', 'id')->where('kind', 'open')],
            'company_id' => ['nullable', 'integer', Rule::exists('companies', 'id')],
            'company_name' => ['nullable', 'string', 'max:150'],
            'contact_name' => ['nullable', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'locale' => ['required', Rule::in(['fr', 'en', 'ar'])],
            'need' => ['nullable', 'string', 'max:10000'],
            'budget' => ['nullable', 'decimal:0,3', 'min:0', 'max:999999999'],
            'currency' => ['required', 'string', 'size:3', Rule::exists('currencies', 'code')],
            'probability' => ['required', 'integer', 'min:0', 'max:100'],
            'next_action_on' => ['nullable', 'date'],
            'owner_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
        ]);
    }
}
