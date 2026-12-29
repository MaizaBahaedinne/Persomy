<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TaxRate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Taux de taxe : jamais supprimés (ils seront référencés par les documents) ; désactivables. */
class TaxRateController extends Controller
{
    public function index(): View
    {
        return view('admin.tax-rates.index', ['rates' => TaxRate::query()->orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function create(): View
    {
        return view('admin.tax-rates.form', ['rate' => new TaxRate(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->save($request, new TaxRate());
        return redirect()->route('admin.tax-rates.index')->with('status', __('crm.saved'));
    }

    public function edit(TaxRate $taxRate): View
    {
        return view('admin.tax-rates.form', ['rate' => $taxRate]);
    }

    public function update(Request $request, TaxRate $taxRate): RedirectResponse
    {
        $this->save($request, $taxRate);
        return redirect()->route('admin.tax-rates.index')->with('status', __('crm.saved'));
    }

    private function save(Request $request, TaxRate $rate): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'rate' => ['required', 'decimal:0,3', 'min:0', 'max:100'],
            'legal_mention' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:-9999', 'max:9999'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['is_default'] = $request->boolean('is_default') && $data['is_active'];
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        DB::transaction(function () use ($rate, $data): void {
            if ($data['is_default']) {
                TaxRate::query()->where('is_default', true)->whereKeyNot($rate->getKey() ?? 0)->get()->each->update(['is_default' => false]);
            }
            $rate->fill($data)->save();
        });
    }
}
