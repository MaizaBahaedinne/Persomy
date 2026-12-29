<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\PipelineStage;
use Illuminate\Support\Facades\DB;

/**
 * Conversion d'un prospect gagné en client : société (existante ou créée), contact (existant ou créé),
 * prospect passé à l'étape « gagné ».
 */
class LeadConverter
{
    public function convert(Lead $lead, ?int $companyId = null): Company
    {
        return DB::transaction(function () use ($lead, $companyId): Company {
            $company = $companyId ? Company::query()->findOrFail($companyId) : $lead->company;
            if ($company === null) {
                $name = $lead->company_name ?: $lead->contact_name ?: $lead->title;
                $company = Company::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first()
                    ?? Company::query()->create([
                        'name' => $name,
                        'type' => $lead->company_name ? 'company' : 'individual',
                        'email' => $lead->company_name ? null : $lead->email,
                        'phone' => $lead->company_name ? null : $lead->phone,
                        'locale' => $lead->locale,
                        'currency' => $lead->currency,
                        'source' => $lead->source,
                        'owner_id' => $lead->owner_id,
                    ]);
            }
            if ($company->status !== 'client') {
                $company->update(['status' => 'client']);
            }

            $contact = $lead->contact;
            if ($contact === null && ($lead->contact_name || $lead->email)) {
                $contact = ($lead->email ? Contact::query()->where('email', $lead->email)->first() : null)
                    ?? Contact::query()->create([
                        'company_id' => $company->id,
                        'last_name' => $lead->contact_name ?: $lead->email,
                        'email' => $lead->email,
                        'phone' => $lead->phone,
                        'locale' => $lead->locale,
                        'is_primary' => !$company->contacts()->exists(),
                    ]);
            }
            if ($contact !== null && $contact->company_id === null) {
                $contact->update(['company_id' => $company->id]);
            }

            $won = PipelineStage::query()->where('kind', 'won')->orderBy('sort_order')->firstOrFail();
            $lead->update([
                'company_id' => $company->id,
                'contact_id' => $contact?->id,
                'stage_id' => $won->id,
                'probability' => 100,
                'closed_at' => now(),
            ]);
            AuditLog::record('leads.converted', $lead, [], ['company_id' => $company->id]);
            return $company;
        });
    }
}
