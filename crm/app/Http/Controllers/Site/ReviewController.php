<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Site\Testimonial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Avis clients déposés depuis l'espace client : relecture, publication sur le site, ordre d'affichage.
 * Le texte et la note du client ne se modifient pas ; seule la présentation (nom, fonction, société) peut être ajustée.
 */
class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $filter = in_array($request->query('status'), ['pending', 'published'], true) ? (string) $request->query('status') : null;
        $reviews = Testimonial::query()
            ->when($filter === 'pending', fn ($q) => $q->where('is_published', false))
            ->when($filter === 'published', fn ($q) => $q->where('is_published', true))
            ->orderBy('is_published')->orderBy('sort_order')->orderByDesc('created_at')->get();
        $pending = Testimonial::query()->where('is_published', false)->count();
        return view('site.reviews.index', ['reviews' => $reviews, 'filter' => $filter, 'pending' => $pending, 'total' => Testimonial::query()->count()]);
    }

    public function edit(Testimonial $review): View
    {
        return view('site.reviews.edit', ['review' => $review, 'project' => $review->crmProject()]);
    }

    public function update(Request $request, Testimonial $review): RedirectResponse
    {
        $data = $request->validate([
            'author_name' => ['required', 'string', 'max:120'],
            'author_role' => ['nullable', 'string', 'max:120'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'sort_order' => ['nullable', 'integer', 'min:-1000', 'max:1000'],
        ]);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $old = $review->only(array_keys($data));
        $review->update($data);
        AuditLog::record('site.review.updated', null, $old + ['id' => $review->id], $data);
        return redirect()->route('site.reviews.index')->with('status', __('crm.saved'));
    }

    public function toggle(Testimonial $review): RedirectResponse
    {
        $publish = !$review->is_published;
        $review->update(['is_published' => $publish, 'published_at' => $publish ? ($review->published_at ?? now()) : $review->published_at]);
        AuditLog::record($publish ? 'site.review.published' : 'site.review.unpublished', null, [], ['id' => $review->id]);
        return back()->with('status', __($publish ? 'site.reviews.published_ok' : 'site.reviews.unpublished_ok'));
    }

    public function destroy(Testimonial $review): RedirectResponse
    {
        AuditLog::record('site.review.deleted', null, ['id' => $review->id, 'author_name' => $review->author_name, 'crm_project_id' => $review->crm_project_id]);
        $review->delete();
        return redirect()->route('site.reviews.index')->with('status', __('site.reviews.deleted'));
    }
}
