<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\PipelineStage;
use App\Models\Quote;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Éléments « à traiter » de la cloche de la barre du haut, calculés à chaque page selon les droits de
 * l'utilisateur (pas de table : rien à marquer comme lu, l'élément disparaît une fois traité).
 */
final class Notifications
{
    /** @return list<array{icon:string,text:string,url:string,tone:string,at:?Carbon}> */
    public static function for(User $user): array
    {
        $items = [];

        if ($user->can('leads.view') && ($first = PipelineStage::firstOpen())) {
            $n = Lead::query()->where('stage_id', $first->id)->count();
            if ($n > 0) {
                $items[] = ['icon' => 'leads', 'text' => trans_choice('crm.notifications.new_leads', $n, ['n' => $n]), 'url' => route('leads.index'), 'tone' => 'info', 'at' => null];
            }
        }
        if ($user->can('quotes.approve')) {
            $n = Quote::query()->where('status', 'pending')->count();
            if ($n > 0) {
                $items[] = ['icon' => 'quotes', 'text' => trans_choice('crm.notifications.quotes_pending', $n, ['n' => $n]), 'url' => route('quotes.index', ['status' => 'pending']), 'tone' => 'warn', 'at' => null];
            }
        }
        if ($user->can('quotes.view')) {
            $decided = Quote::query()->with('company:id,name')->whereIn('status', ['accepted', 'refused'])
                ->where('decided_at', '>=', now()->subDays(7))->latest('decided_at')->limit(5)->get();
            foreach ($decided as $q) {
                $items[] = [
                    'icon' => $q->status === 'accepted' ? 'check' : 'alert',
                    'text' => __('crm.notifications.quote_' . $q->status, ['ref' => $q->reference(), 'client' => $q->company?->name]),
                    'url' => route('quotes.show', $q), 'tone' => $q->status === 'accepted' ? 'ok' : 'err', 'at' => $q->decided_at,
                ];
            }
        }
        if ($user->can('invoices.view')) {
            $n = Invoice::query()->whereIn('status', ['issued', 'partial'])->where('type', '!=', 'credit_note')
                ->where('due_date', '<', today()->toDateString())->count();
            if ($n > 0) {
                $items[] = ['icon' => 'invoices', 'text' => trans_choice('crm.notifications.invoices_overdue', $n, ['n' => $n]), 'url' => route('invoices.index', ['status' => 'overdue']), 'tone' => 'err', 'at' => null];
            }
        }
        if ($user->can('invoices.approve')) {
            $n = Invoice::query()->where('status', 'draft')->whereNotNull('recurring_invoice_id')->count();
            if ($n > 0) {
                $items[] = ['icon' => 'repeat', 'text' => trans_choice('crm.notifications.recurring_drafts', $n, ['n' => $n]), 'url' => route('invoices.index', ['status' => 'draft']), 'tone' => 'warn', 'at' => null];
            }
        }
        if ($user->can('invoices.edit')) {
            $n = \App\Models\Reminder::query()->where('status', 'pending')->count();
            if ($n > 0) {
                $items[] = ['icon' => 'mail', 'text' => trans_choice('crm.notifications.reminders_pending', $n, ['n' => $n]), 'url' => route('reminders.index'), 'tone' => 'warn', 'at' => null];
            }
        }
        if ($user->can('projects.view')) {
            $mine = \App\Models\Task::query()->where('assignee_id', $user->id)->where('status', '!=', 'done')->whereNotNull('due_date')
                ->whereDate('due_date', '<=', today())->whereHas('project', fn ($q) => $q->whereIn('status', \App\Models\Project::OPEN))->count();
            if ($mine > 0) {
                $items[] = ['icon' => 'tasks', 'text' => trans_choice('crm.notifications.tasks_due', $mine, ['n' => $mine]), 'url' => route('tasks.mine'), 'tone' => 'warn', 'at' => null];
            }
        }
        if ($user->can('hosting.manage')) {
            $sites = \App\Models\HostedSite::query()->with('recurringInvoice')->whereNull('missing_since')->get();
            $ssl = $sites->filter(fn ($s) => in_array($s->sslState(), ['warn', 'expired'], true))->count();
            if ($ssl > 0) {
                $items[] = ['icon' => 'server', 'text' => trans_choice('crm.notifications.ssl_expiring', $ssl, ['n' => $ssl]), 'url' => route('hosting.index'), 'tone' => 'err', 'at' => null];
            }
            $billing = $sites->filter(fn ($s) => $s->billingIssue() !== null)->count();
            if ($billing > 0) {
                $items[] = ['icon' => 'server', 'text' => trans_choice('crm.notifications.hosting_billing', $billing, ['n' => $billing]), 'url' => route('hosting.index'), 'tone' => 'warn', 'at' => null];
            }
        }
        if ($user->can('requests.manage')) {
            $n = \App\Models\ClientRequest::query()->where('status', 'open')->count();
            if ($n > 0) {
                $items[] = ['icon' => 'inbox', 'text' => trans_choice('crm.notifications.client_requests', $n, ['n' => $n]), 'url' => route('requests.index', ['status' => 'open']), 'tone' => 'warn', 'at' => null];
            }
        }
        if ($user->can('site.manage') && \Illuminate\Support\Facades\Schema::connection('site')->hasTable('testimonials')) {
            $n = \App\Models\Site\Testimonial::query()->where('is_published', false)->count();
            if ($n > 0) {
                $items[] = ['icon' => 'heart', 'text' => trans_choice('crm.notifications.reviews_pending', $n, ['n' => $n]), 'url' => route('site.reviews.index', ['status' => 'pending']), 'tone' => 'info', 'at' => null];
            }
        }
        if ($user->can('purchases.approve')) {
            $n = \App\Models\PurchaseOrder::query()->where('status', 'pending')->count();
            if ($n > 0) {
                $items[] = ['icon' => 'cart', 'text' => trans_choice('crm.notifications.purchases_pending', $n, ['n' => $n]), 'url' => route('purchase-orders.index', ['status' => 'pending']), 'tone' => 'warn', 'at' => null];
            }
        }
        if ($user->can('supplier-invoices.edit')) {
            $n = \App\Models\SupplierInvoice::query()->whereIn('status', ['to_pay', 'partial'])->whereNotNull('due_date')
                ->whereDate('due_date', '<=', today()->addDays(7))->count();
            if ($n > 0) {
                $items[] = ['icon' => 'receipt', 'text' => trans_choice('crm.notifications.supplier_invoices_due', $n, ['n' => $n]), 'url' => route('supplier-invoices.index', ['status' => 'open']), 'tone' => 'warn', 'at' => null];
            }
            $n = \App\Models\SupplierInvoice::query()->where('status', 'draft')->count();
            if ($n > 0) {
                $items[] = ['icon' => 'repeat', 'text' => trans_choice('crm.notifications.supplier_invoices_draft', $n, ['n' => $n]), 'url' => route('supplier-invoices.index', ['status' => 'draft']), 'tone' => 'info', 'at' => null];
            }
        }
        if ($user->can('calendar.use')) {
            $n = Event::query()->where('user_id', $user->id)->whereBetween('starts_at', [today(), today()->endOfDay()])->count();
            if ($n > 0) {
                $items[] = ['icon' => 'calendar', 'text' => trans_choice('crm.notifications.events_today', $n, ['n' => $n]), 'url' => route('calendar.index'), 'tone' => 'info', 'at' => null];
            }
        }
        if ($user->can('settings.manage') && Setting::get('fiscal.validated') !== '1') {
            $items[] = ['icon' => 'settings', 'text' => __('crm.notifications.fiscal'), 'url' => route('admin.settings.edit'), 'tone' => 'warn', 'at' => null];
        }

        return $items;
    }
}
