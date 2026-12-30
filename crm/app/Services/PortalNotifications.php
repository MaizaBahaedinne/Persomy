<?php

namespace App\Services;

use App\Models\ClientAccount;
use App\Models\ClientRequest;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Quote;
use App\Models\Site\Testimonial;
use Illuminate\Support\Facades\Schema;

/**
 * Cloche de l'espace client : ce qui attend le client (calculé à chaque page, rien à marquer comme lu,
 * sauf les réponses aux demandes, lues en ouvrant la demande).
 */
final class PortalNotifications
{
    /** @return list<array{icon:string,text:string,url:string,tone:string}> */
    public static function for(ClientAccount $account): array
    {
        $companyId = $account->contact?->company_id;
        if (!$companyId) {
            return [];
        }
        $items = [];

        $unread = ClientRequest::query()->where('company_id', $companyId)->get()->filter->hasUnreadReply();
        foreach ($unread->take(5) as $r) {
            $items[] = ['icon' => 'mail', 'text' => __('crm.portal.notif.reply', ['subject' => self::isolate($r->subject)]), 'url' => route('portal.requests.show', $r), 'tone' => 'info'];
        }
        $n = Quote::query()->where('company_id', $companyId)->where('status', 'sent')->count();
        if ($n > 0) {
            $items[] = ['icon' => 'quotes', 'text' => trans_choice('crm.portal.notif.quotes', $n, ['n' => $n]), 'url' => route('portal.quotes'), 'tone' => 'warn'];
        }
        $due = Invoice::query()->where('company_id', $companyId)->whereNotNull('number')->whereIn('status', ['issued', 'partial'])
            ->where('type', '!=', 'credit_note')->get();
        $overdue = $due->filter->isOverdue()->count();
        if ($overdue > 0) {
            $items[] = ['icon' => 'invoices', 'text' => trans_choice('crm.portal.notif.overdue', $overdue, ['n' => $overdue]), 'url' => route('portal.invoices'), 'tone' => 'err'];
        } elseif ($due->isNotEmpty()) {
            $items[] = ['icon' => 'invoices', 'text' => trans_choice('crm.portal.notif.to_pay', $due->count(), ['n' => $due->count()]), 'url' => route('portal.invoices'), 'tone' => 'warn'];
        }
        foreach (self::awaitingReview($companyId)->take(3) as $p) {
            $items[] = ['icon' => 'heart', 'text' => __('crm.portal.notif.review', ['name' => self::isolate($p->name)]), 'url' => route('portal.projects.show', $p) . '#review', 'tone' => 'ok'];
        }
        return $items;
    }

    /** Isole un nom saisi (latin dans une phrase arabe, ou l'inverse) pour que la ponctuation reste à sa place. */
    public static function isolate(string $text): string
    {
        return "\u{2068}" . $text . "\u{2069}";
    }

    /** Projets terminés et visibles du client, sans avis déposé. */
    public static function awaitingReview(int $companyId): \Illuminate\Support\Collection
    {
        $projects = Project::query()->where('company_id', $companyId)->where('client_visible', true)->where('status', 'completed')
            ->orderByDesc('completed_at')->get(['id', 'name', 'company_id']);
        if ($projects->isEmpty() || !Schema::connection('site')->hasTable('testimonials')) {
            return collect();
        }
        $done = Testimonial::query()->whereIn('crm_project_id', $projects->pluck('id'))->pluck('crm_project_id')->all();
        return $projects->reject(fn ($p) => in_array($p->id, $done));
    }
}
