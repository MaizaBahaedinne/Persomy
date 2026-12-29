<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Lead;
use App\Models\PipelineStage;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $data = [
            'fiscalValidated' => Setting::get('fiscal.validated') === '1',
            'companyMissing' => Setting::get('company.name') === null || Setting::get('company.tax_id') === null,
            'newLeads' => collect(),
            'dueLeads' => collect(),
            'events' => collect(),
            'openCount' => 0,
        ];
        if ($user->can('leads.view')) {
            $first = PipelineStage::query()->where('kind', 'open')->orderBy('sort_order')->value('id');
            $data['newLeads'] = Lead::query()->where('stage_id', $first)->latest()->limit(8)->get();
            $data['dueLeads'] = Lead::query()->whereNull('closed_at')->whereNotNull('next_action_on')
                ->where('next_action_on', '<=', now()->addDays(7)->toDateString())->orderBy('next_action_on')->limit(8)->get();
            $data['openCount'] = Lead::query()->whereNull('closed_at')->count();
        }
        if ($user->can('calendar.use')) {
            $data['events'] = Event::query()->where('user_id', $user->id)->where('ends_at', '>=', now())
                ->where('starts_at', '<=', now()->addDays(7))->orderBy('starts_at')->limit(8)->get();
        }
        return view('dashboard', $data);
    }
}
