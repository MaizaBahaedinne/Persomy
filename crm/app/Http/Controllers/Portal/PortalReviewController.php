<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Site\Testimonial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Avis du client sur un projet terminé. Enregistré « en relecture » : il n'apparaît sur le site qu'après
 * publication par l'équipe (CRM > Site web > Avis clients), et seulement avec l'accord explicite du client.
 */
class PortalReviewController extends Controller
{
    public function store(Request $request, Project $project): RedirectResponse
    {
        $account = PortalAccess::account($request);
        abort_unless($project->client_visible && $project->company_id === $account->contact->company_id, 404);
        abort_unless($project->status === 'completed', 403);
        if (Testimonial::query()->where('crm_project_id', $project->id)->exists()) {
            return redirect()->route('portal.projects.show', $project)->with('status', __('crm.portal.review.already'));
        }
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => ['required', 'string', 'min:20', 'max:1000'],
            'author_name' => ['required', 'string', 'max:120'],
            'author_role' => ['nullable', 'string', 'max:120'],
            'consent' => ['accepted'],
        ]);
        Testimonial::query()->create([
            'project_id' => $project->site_project_id, 'crm_project_id' => $project->id, 'crm_company_id' => $project->company_id,
            'author_name' => trim($data['author_name']), 'author_role' => ($r = trim((string) ($data['author_role'] ?? ''))) !== '' ? $r : null,
            'company_name' => $account->contact->company?->name, 'rating' => (int) $data['rating'], 'body' => trim($data['body']),
            'locale' => app()->getLocale(), 'is_published' => false, 'consent_at' => now(),
        ]);
        return redirect()->route('portal.projects.show', $project)->with('status', __('crm.portal.review.thanks'));
    }
}
