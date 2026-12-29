<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NumberSequence;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Numérotation : préfixe, nombre de chiffres et prochain numéro de l'année en cours.
 * Le prochain numéro ne peut jamais redescendre (sinon doublons) ; il ne peut monter qu'à la mise en service.
 */
class SequenceController extends Controller
{
    public function index(): View
    {
        $year = (int) now()->format('Y');
        $sequences = collect(NumberSequence::TYPES)->map(fn ($prefix, $type) => NumberSequence::query()->firstOrNew(
            ['type' => $type, 'year' => $year],
            ['prefix' => $prefix, 'padding' => 4, 'next_number' => 1]
        ));
        return view('admin.sequences', ['sequences' => $sequences, 'year' => $year]);
    }

    public function update(Request $request): RedirectResponse
    {
        $types = array_keys(NumberSequence::TYPES);
        $rules = [];
        foreach ($types as $t) {
            $rules["seq.$t.prefix"] = ['required', 'string', 'max:20', 'regex:/^[A-Z0-9]+$/'];
            $rules["seq.$t.padding"] = ['required', 'integer', 'min:3', 'max:8'];
            $rules["seq.$t.next_number"] = ['required', 'integer', 'min:1', 'max:99999999'];
        }
        $data = $request->validate($rules);
        $year = (int) now()->format('Y');
        $errors = [];
        DB::transaction(function () use ($data, $types, $year, &$errors): void {
            foreach ($types as $t) {
                $seq = NumberSequence::query()->where('type', $t)->where('year', $year)->lockForUpdate()->first()
                    ?? new NumberSequence(['type' => $t, 'year' => $year, 'next_number' => 1]);
                $next = (int) $data['seq'][$t]['next_number'];
                if ($seq->exists && $next < $seq->next_number) {
                    $errors["seq.$t.next_number"] = __('crm.sequences.no_decrease', ['n' => $seq->next_number]);
                    continue;
                }
                $seq->fill(['prefix' => $data['seq'][$t]['prefix'], 'padding' => (int) $data['seq'][$t]['padding'], 'next_number' => $next])->save();
            }
        });
        return $errors ? back()->withErrors($errors)->withInput() : back()->with('status', __('crm.saved'));
    }
}
