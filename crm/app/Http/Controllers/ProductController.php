<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Product;
use App\Models\Site\Service;
use App\Models\TaxRate;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $tree = Service::tree(app()->getLocale());
        $service = (int) $request->query('service', 0);
        $service = in_array($service, array_column($tree, 'id'), true) ? $service : 0;
        // Recherche aussi dans les titres des services du site repris par les articles.
        $siteIds = $q === '' ? [] : array_keys(array_filter(Service::all(), fn ($byLocale) => collect($byLocale)->contains(fn ($t) => mb_stripos($t['title'], $q) !== false)));
        $products = Product::query()->with('taxRate')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('sku', 'like', "%{$q}%")->orWhere('name_fr', 'like', "%{$q}%")->orWhere('name_en', 'like', "%{$q}%")->orWhere('name_ar', 'like', "%{$q}%")->orWhereIn('site_service_id', $siteIds)))
            ->when($service > 0, fn ($query) => $query->whereIn('site_service_id', Service::withChildren($service)))
            ->orderByDesc('is_active')->orderBy('name_fr')->get();
        return view('products.index', ['groups' => $this->asTree($products, $tree), 'count' => $products->count(), 'q' => $q, 'tree' => $tree, 'service' => $service]);
    }

    /**
     * Catalogue en arbre : chaque service du site (son article, puis les articles de ses sous-services, dans l'ordre
     * du site), puis les articles sans service.
     *
     * @param list<array{id:int,title:string,children:list<array{id:int,title:string}>}> $tree
     * @return list<array{title:?string,rows:list<array{product:Product,depth:int,label:?string}>}>
     */
    private function asTree(\Illuminate\Support\Collection $products, array $tree): array
    {
        $bySite = $products->whereNotNull('site_service_id')->groupBy('site_service_id');
        $used = [];
        $groups = [];
        foreach ($tree as $s) {
            $rows = [];
            foreach ($bySite->get($s['id'], []) as $p) {
                $rows[] = ['product' => $p, 'depth' => 0, 'label' => null];
                $used[$p->id] = true;
            }
            foreach ($s['children'] as $c) {
                foreach ($bySite->get($c['id'], []) as $p) {
                    $rows[] = ['product' => $p, 'depth' => 1, 'label' => $c['title']];
                    $used[$p->id] = true;
                }
            }
            if ($rows !== []) {
                // Titre de groupe seulement si le service lui-même n'a pas d'article.
                $groups[] = ['title' => $rows[0]['depth'] === 0 ? null : $s['title'], 'rows' => $rows];
            }
        }
        $others = $products->reject(fn ($p) => isset($used[$p->id]))->values();
        if ($others->isNotEmpty()) {
            $groups[] = ['title' => __('crm.products.without_service'), 'rows' => $others->map(fn ($p) => ['product' => $p, 'depth' => 0, 'label' => null])->all()];
        }
        return $groups;
    }

    public function create(): View
    {
        return view('products.form', $this->formData(new Product(['type' => 'service', 'unit' => 'unit', 'is_active' => true, 'tax_rate_id' => TaxRate::query()->where('is_default', true)->value('id')])));
    }

    public function store(Request $request): RedirectResponse
    {
        Product::query()->create($this->validated($request, null));
        return redirect()->route('products.index')->with('status', __('crm.saved'));
    }

    public function edit(Product $product): View
    {
        return view('products.form', $this->formData($product));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $product->update($this->validated($request, $product));
        return redirect()->route('products.index')->with('status', __('crm.saved'));
    }

    /** Crée un article pour chaque service du site qui n'en a pas encore (prix à compléter). */
    public function importFromSite(): RedirectResponse
    {
        // Services et sous-services actifs ; un sous-service d'un service inactif n'est pas repris.
        $rows = Service::rows();
        $ids = array_keys(array_filter($rows, fn ($r) => $r->is_active && ($r->parent_id === null || ($rows[$r->parent_id]->is_active ?? false))));
        $existing = Product::query()->whereNotNull('site_service_id')->pluck('site_service_id')->all();
        $default = TaxRate::query()->where('is_default', true)->value('id');
        $n = 0;
        foreach ($ids as $id) {
            if (in_array((int) $id, $existing, true)) {
                continue;
            }
            Product::query()->create(['type' => 'service', 'site_service_id' => (int) $id, 'unit' => 'flat', 'price' => 0, 'tax_rate_id' => $default, 'is_active' => true]);
            $n++;
        }
        if ($n > 0) {
            AuditLog::record('products.imported_from_site', null, [], ['count' => $n]);
        }
        return back()->with('status', trans_choice('crm.products.imported', $n, ['n' => $n]));
    }

    /** @return array<string,mixed> */
    private function formData(Product $product): array
    {
        return [
            'product' => $product,
            'taxRates' => TaxRate::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'siteServices' => Service::tree(app()->getLocale()),
        ];
    }

    /** @return array<string,mixed> */
    private function validated(Request $request, ?Product $product): array
    {
        $request->merge(['price' => Money::parse($request->input('price')), 'purchase_price' => Money::parse($request->input('purchase_price')),
            'market_min' => Money::parse($request->input('market_min')), 'market_max' => Money::parse($request->input('market_max'))]);
        $data = $request->validate([
            'sku' => ['nullable', 'string', 'max:40', Rule::unique('products', 'sku')->ignore($product?->id)],
            'type' => ['required', Rule::in(Product::TYPES)],
            'site_service_id' => ['nullable', 'integer', Rule::in(array_keys(Service::rows())), Rule::unique('products', 'site_service_id')->ignore($product?->id)],
            'name_fr' => ['nullable', 'required_without_all:site_service_id,name_en,name_ar', 'string', 'max:200'],
            'name_en' => ['nullable', 'string', 'max:200'],
            'name_ar' => ['nullable', 'string', 'max:200'],
            'description_fr' => ['nullable', 'string', 'max:5000'],
            'description_en' => ['nullable', 'string', 'max:5000'],
            'description_ar' => ['nullable', 'string', 'max:5000'],
            'unit' => ['required', Rule::in(Product::UNITS)],
            'price' => ['required', 'decimal:0,3', 'min:0', 'max:999999999'],
            'purchase_price' => ['nullable', 'decimal:0,3', 'min:0', 'max:999999999'],
            'market_min' => ['nullable', 'decimal:0,3', 'min:0', 'max:999999999'],
            'market_max' => ['nullable', 'decimal:0,3', 'min:0', 'max:999999999', 'gte:market_min'],
            'price_basis' => ['nullable', Rule::in(Product::PRICE_BASES)],
            'internal_notes' => ['nullable', 'string', 'max:2000'],
            'tax_rate_id' => ['nullable', 'integer', Rule::exists('tax_rates', 'id')],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        return $data;
    }
}
