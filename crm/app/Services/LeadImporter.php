<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\PipelineStage;
use App\Models\Site\Submission;
use Illuminate\Support\Str;

/**
 * Transforme les demandes du formulaire de contact du site en prospects.
 * Lecture seule côté site : la table contact_submissions n'est jamais modifiée.
 * Sont importées les demandes « nouvelles » ou « en cours » (pas le spam ni celles déjà traitées sur le site),
 * une seule fois chacune (submission_id unique).
 */
class LeadImporter
{
    /** @return int nombre de prospects créés */
    public function import(): int
    {
        $already = Lead::query()->whereNotNull('submission_id')->pluck('submission_id')->all();
        $stage = PipelineStage::firstOpen();
        $created = 0;
        Submission::query()
            ->whereIn('status', ['new', 'in_progress'])
            ->when($already !== [], fn ($q) => $q->whereNotIn('id', $already))
            ->orderBy('id')
            ->each(function (Submission $s) use ($stage, &$created): void {
                $email = mb_strtolower(trim((string) $s->email));
                $contact = $email !== '' ? Contact::query()->where('email', $email)->first() : null;
                $subject = trim((string) $s->subject);
                $lead = new Lead([
                    'title' => Str::limit($subject !== '' ? $subject : __('crm.leads.website_title', ['name' => $s->name]), 200, ''),
                    'source' => 'website',
                    'submission_id' => $s->id,
                    'stage_id' => $stage->id,
                    'probability' => $stage->probability,
                    'contact_id' => $contact?->id,
                    'company_id' => $contact?->company_id,
                    'company_name' => trim((string) $s->company) ?: null,
                    'contact_name' => trim((string) $s->name) ?: null,
                    'email' => $email ?: null,
                    'locale' => in_array($s->locale, ['fr', 'en', 'ar'], true) ? $s->locale : 'fr',
                    'need' => (string) $s->message,
                ]);
                $lead->created_at = $s->created_at; // date de la demande sur le site
                $lead->save();
                $created++;
            });
        if ($created > 0) {
            AuditLog::record('leads.imported', null, [], ['count' => $created]);
        }
        return $created;
    }
}
