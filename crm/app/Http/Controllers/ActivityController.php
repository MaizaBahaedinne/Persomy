<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Journal des échanges : le droit requis est celui de modifier l'élément concerné. */
class ActivityController extends Controller
{
    private const PERMISSION = ['company' => 'companies.edit', 'contact' => 'companies.edit', 'lead' => 'leads.edit'];

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'related_type' => ['required', Rule::in(array_keys(self::PERMISSION))],
            'related_id' => ['required', 'integer'],
            'type' => ['required', Rule::in(Activity::TYPES)],
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:10000'],
            'happened_at' => ['nullable', 'date'],
        ]);
        abort_unless($request->user()->can(self::PERMISSION[$data['related_type']]), 403);
        $class = Relation::getMorphedModel($data['related_type']);
        abort_unless($class::query()->whereKey($data['related_id'])->exists(), 404);
        Activity::query()->create($data + ['happened_at' => $data['happened_at'] ?? now(), 'user_id' => $request->user()->id]);
        return back()->with('status', __('crm.saved'));
    }

    public function destroy(Request $request, Activity $activity): RedirectResponse
    {
        // Chacun supprime ses propres notes ; un administrateur peut tout supprimer.
        abort_unless($activity->user_id === $request->user()->id || $request->user()->hasAnyRole(['super-admin', 'admin']), 403);
        $activity->delete();
        return back()->with('status', __('crm.deleted'));
    }
}
