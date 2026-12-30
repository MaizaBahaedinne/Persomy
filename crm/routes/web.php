<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CurrencyController;
use App\Http\Controllers\Admin\SequenceController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TaxRateController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\ClientAccountController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\Portal\PortalAuthController;
use App\Http\Controllers\Portal\PortalController;
use App\Http\Controllers\Portal\PortalQuoteController;
use App\Http\Controllers\Portal\PortalInvoiceController;
use App\Http\Controllers\Portal\PortalProjectController;
use App\Http\Controllers\Portal\PortalRequestController;
use App\Http\Controllers\Portal\PortalReviewController;
use App\Http\Controllers\Portal\PortalAccountController;
use App\Http\Controllers\ClientRequestController;
use App\Http\Controllers\Site\ReviewController as SiteReviewController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\BrandAssetController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\Prefs\SidebarController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\RecurringInvoiceController;
use App\Http\Controllers\ReminderController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\MilestoneController;
use App\Http\Controllers\MyTasksController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TimeEntryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Site\ContentController as SiteContentController;
use App\Http\Controllers\Site\MessageController as SiteMessageController;
use App\Http\Controllers\Site\SettingController as SiteSettingController;
use App\Site\ContentTypes;
use App\Http\Controllers\Purchasing\PurchaseOrderController;
use App\Http\Controllers\Purchasing\RecurringCostController;
use App\Http\Controllers\Purchasing\SupplierController;
use App\Http\Controllers\Purchasing\SupplierInvoiceController;
use Illuminate\Support\Facades\Route;

// --- Invités ---
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:20,1');
    Route::get('/forgot-password', [PasswordController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
});
Route::post('/locale', [ProfileController::class, 'guestLocale'])->name('locale.guest');
// Logos et polices de la marque (aussi utilisés par les écrans de connexion).
Route::get('/brand/assets/{file}', BrandAssetController::class)->where('file', '[A-Za-z0-9._-]+')->name('brand.asset');

// --- Connecté, avant la double authentification ---
Route::middleware(['auth:web', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/two-factor/challenge', [TwoFactorController::class, 'challenge'])->name('two-factor.challenge');
    Route::post('/two-factor/challenge', [TwoFactorController::class, 'verify'])->middleware('throttle:10,1');
    Route::get('/two-factor/setup', [TwoFactorController::class, 'setup'])->name('two-factor.setup');
    Route::post('/two-factor/setup', [TwoFactorController::class, 'confirm'])->middleware('throttle:10,1')->name('two-factor.confirm');
});

// --- Application ---
Route::middleware(['auth:web', 'active', '2fa'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/two-factor/recovery-codes', [TwoFactorController::class, 'recovery'])->name('two-factor.recovery');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::get('/brand', BrandController::class)->name('brand');
    Route::post('/prefs/sidebar', SidebarController::class)->name('prefs.sidebar');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');

    // Clients et contacts
    Route::middleware('permission:companies.view')->group(function () {
        Route::get('companies', [CompanyController::class, 'index'])->name('companies.index');
        Route::get('companies/{company}', [CompanyController::class, 'show'])->whereNumber('company')->name('companies.show');
    });
    Route::middleware('permission:companies.edit')->group(function () {
        Route::get('companies/create', [CompanyController::class, 'create'])->name('companies.create');
        Route::post('companies', [CompanyController::class, 'store'])->name('companies.store');
        Route::get('companies/{company}/edit', [CompanyController::class, 'edit'])->name('companies.edit');
        Route::put('companies/{company}', [CompanyController::class, 'update'])->name('companies.update');
        Route::post('companies/import-site', [CompanyController::class, 'importFromSite'])->name('companies.import-site');
        Route::get('companies/{company}/contacts/create', [ContactController::class, 'create'])->name('contacts.create');
        Route::post('companies/{company}/contacts', [ContactController::class, 'store'])->name('contacts.store');
        Route::get('contacts/{contact}/edit', [ContactController::class, 'edit'])->name('contacts.edit');
        Route::put('contacts/{contact}', [ContactController::class, 'update'])->name('contacts.update');
        Route::delete('contacts/{contact}', [ContactController::class, 'destroy'])->name('contacts.destroy');
    });
    Route::middleware('permission:portal.manage')->group(function () {
        Route::post('contacts/{contact}/portal', [ClientAccountController::class, 'invite'])->name('contacts.portal.invite');
        Route::post('contacts/{contact}/portal/toggle', [ClientAccountController::class, 'toggle'])->name('contacts.portal.toggle');
    });

    // Prospects et pipeline
    Route::middleware('permission:leads.view')->group(function () {
        Route::get('leads', [LeadController::class, 'index'])->name('leads.index');
        Route::get('leads/{lead}', [LeadController::class, 'show'])->whereNumber('lead')->name('leads.show');
    });
    Route::middleware('permission:leads.edit')->group(function () {
        Route::get('leads/create', [LeadController::class, 'create'])->name('leads.create');
        Route::post('leads', [LeadController::class, 'store'])->name('leads.store');
        Route::get('leads/{lead}/edit', [LeadController::class, 'edit'])->name('leads.edit');
        Route::put('leads/{lead}', [LeadController::class, 'update'])->name('leads.update');
        Route::patch('leads/{lead}/stage', [LeadController::class, 'move'])->name('leads.move');
        Route::post('leads/{lead}/convert', [LeadController::class, 'convert'])->name('leads.convert');
        Route::post('leads/import-site', [LeadController::class, 'importFromSite'])->name('leads.import-site');
    });

    // Catalogue
    Route::get('products', [ProductController::class, 'index'])->middleware('permission:products.view')->name('products.index');
    Route::middleware('permission:products.edit')->group(function () {
        Route::get('products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('products', [ProductController::class, 'store'])->name('products.store');
        Route::get('products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::post('products/import-site', [ProductController::class, 'importFromSite'])->name('products.import-site');
    });

    // Devis
    Route::middleware('permission:quotes.view')->group(function () {
        Route::get('quotes', [QuoteController::class, 'index'])->name('quotes.index');
        Route::get('quotes/{quote}', [QuoteController::class, 'show'])->whereNumber('quote')->name('quotes.show');
        Route::get('quotes/{quote}/pdf', [QuoteController::class, 'pdf'])->name('quotes.pdf');
    });
    Route::middleware('permission:quotes.edit')->group(function () {
        Route::get('quotes/create', [QuoteController::class, 'create'])->name('quotes.create');
        Route::post('quotes', [QuoteController::class, 'store'])->name('quotes.store');
        Route::get('quotes/{quote}/edit', [QuoteController::class, 'edit'])->name('quotes.edit');
        Route::put('quotes/{quote}', [QuoteController::class, 'update'])->name('quotes.update');
        Route::delete('quotes/{quote}', [QuoteController::class, 'destroy'])->name('quotes.destroy');
        Route::post('quotes/{quote}/finalize', [QuoteController::class, 'finalize'])->name('quotes.finalize');
        Route::post('quotes/{quote}/decide', [QuoteController::class, 'decide'])->name('quotes.decide');
        Route::post('quotes/{quote}/version', [QuoteController::class, 'newVersion'])->name('quotes.version');
        Route::post('quotes/{quote}/duplicate', [QuoteController::class, 'duplicate'])->name('quotes.duplicate');
    });
    Route::middleware('permission:quotes.approve')->group(function () {
        Route::post('quotes/{quote}/approve', [QuoteController::class, 'approve'])->name('quotes.approve');
        Route::post('quotes/{quote}/reject', [QuoteController::class, 'reject'])->name('quotes.reject');
    });

    // Factures, acomptes, avoirs, paiements
    Route::middleware('permission:invoices.view')->group(function () {
        Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->whereNumber('invoice')->name('invoices.show');
        Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
    });
    Route::middleware('permission:invoices.edit')->group(function () {
        Route::get('invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
        Route::post('invoices', [InvoiceController::class, 'store'])->name('invoices.store');
        Route::get('invoices/{invoice}/edit', [InvoiceController::class, 'edit'])->name('invoices.edit');
        Route::put('invoices/{invoice}', [InvoiceController::class, 'update'])->name('invoices.update');
        Route::delete('invoices/{invoice}', [InvoiceController::class, 'destroy'])->name('invoices.destroy');
        Route::post('invoices/{invoice}/credit-note', [InvoiceController::class, 'creditNote'])->name('invoices.credit-note');
        Route::post('invoices/{invoice}/payments', [InvoiceController::class, 'storePayment'])->name('invoices.payments.store');
        Route::delete('payments/{payment}', [InvoiceController::class, 'destroyPayment'])->name('payments.destroy');
        Route::post('quotes/{quote}/invoice', [InvoiceController::class, 'fromQuote'])->name('quotes.invoice');
    });
    Route::post('invoices/{invoice}/issue', [InvoiceController::class, 'issue'])->middleware('permission:invoices.approve')->name('invoices.issue');

    // Factures périodiques (phase 2c)
    Route::middleware('permission:hosting.manage')->group(function () {
        Route::get('hosting', [\App\Http\Controllers\HostingController::class, 'index'])->name('hosting.index');
        Route::post('hosting/sync', [\App\Http\Controllers\HostingController::class, 'sync'])->name('hosting.sync');
        Route::get('hosting/{site}/edit', [\App\Http\Controllers\HostingController::class, 'edit'])->whereNumber('site')->name('hosting.edit');
        Route::put('hosting/{site}', [\App\Http\Controllers\HostingController::class, 'update'])->whereNumber('site')->name('hosting.update');
    });

    Route::middleware('permission:recurring.manage')->group(function () {
        Route::get('recurring', [RecurringInvoiceController::class, 'index'])->name('recurring.index');
        Route::get('recurring/create', [RecurringInvoiceController::class, 'create'])->name('recurring.create');
        Route::post('recurring', [RecurringInvoiceController::class, 'store'])->name('recurring.store');
        Route::get('recurring/{recurring}', [RecurringInvoiceController::class, 'show'])->whereNumber('recurring')->name('recurring.show');
        Route::get('recurring/{recurring}/edit', [RecurringInvoiceController::class, 'edit'])->name('recurring.edit');
        Route::put('recurring/{recurring}', [RecurringInvoiceController::class, 'update'])->name('recurring.update');
        Route::delete('recurring/{recurring}', [RecurringInvoiceController::class, 'destroy'])->name('recurring.destroy');
        Route::post('recurring/{recurring}/toggle', [RecurringInvoiceController::class, 'toggle'])->name('recurring.toggle');
        Route::post('recurring/{recurring}/generate', [RecurringInvoiceController::class, 'generate'])->name('recurring.generate');
    });

    // Relances
    Route::middleware('permission:invoices.edit')->group(function () {
        Route::get('reminders', [ReminderController::class, 'index'])->name('reminders.index');
        Route::post('reminders/plan', [ReminderController::class, 'plan'])->name('reminders.plan');
        Route::get('reminders/{reminder}/pdf', [ReminderController::class, 'pdf'])->name('reminders.pdf');
        Route::post('reminders/{reminder}/send', [ReminderController::class, 'send'])->middleware('throttle:30,1')->name('reminders.send');
        Route::post('reminders/{reminder}/done', [ReminderController::class, 'done'])->name('reminders.done');
        Route::post('reminders/{reminder}/skip', [ReminderController::class, 'skip'])->name('reminders.skip');
    });

    // Projets (phase 3) : « projects.view » consulte, saisit son temps et avance ses tâches ; « projects.edit » gère le reste.
    Route::middleware('permission:projects.view')->group(function () {
        Route::get('projects', [ProjectController::class, 'index'])->name('projects.index');
        Route::get('projects/{project}', [ProjectController::class, 'show'])->whereNumber('project')->name('projects.show');
        Route::get('my-tasks', MyTasksController::class)->name('tasks.mine');
        Route::get('projects/{project}/tasks/{task}', [TaskController::class, 'edit'])->name('tasks.edit');
        Route::post('projects/{project}/tasks/{task}/move', [TaskController::class, 'move'])->name('tasks.move');
        Route::post('projects/{project}/time', [TimeEntryController::class, 'store'])->name('time.store');
        Route::delete('projects/{project}/time/{entry}', [TimeEntryController::class, 'destroy'])->name('time.destroy');
    });
    // Achats (phase 4) : « suppliers.view » consulte fournisseurs et commandes ; « suppliers.edit » les gère ;
    // « purchases.approve » valide les commandes au-delà du seuil ; « supplier-invoices.edit » saisit factures, règlements et coûts récurrents.
    Route::middleware('permission:suppliers.view')->group(function () {
        Route::get('suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
        Route::get('suppliers/{supplier}', [SupplierController::class, 'show'])->whereNumber('supplier')->name('suppliers.show');
        Route::get('purchase-orders', [PurchaseOrderController::class, 'index'])->name('purchase-orders.index');
        Route::get('purchase-orders/{order}', [PurchaseOrderController::class, 'show'])->whereNumber('order')->name('purchase-orders.show');
        Route::get('purchase-orders/{order}/pdf', [PurchaseOrderController::class, 'pdf'])->name('purchase-orders.pdf');
    });
    Route::middleware('permission:suppliers.edit')->group(function () {
        Route::get('suppliers/create', [SupplierController::class, 'create'])->name('suppliers.create');
        Route::post('suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::get('suppliers/{supplier}/edit', [SupplierController::class, 'edit'])->name('suppliers.edit');
        Route::put('suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
        Route::delete('suppliers/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');
        Route::get('purchase-orders/create', [PurchaseOrderController::class, 'create'])->name('purchase-orders.create');
        Route::post('purchase-orders', [PurchaseOrderController::class, 'store'])->name('purchase-orders.store');
        Route::get('purchase-orders/{order}/edit', [PurchaseOrderController::class, 'edit'])->name('purchase-orders.edit');
        Route::put('purchase-orders/{order}', [PurchaseOrderController::class, 'update'])->name('purchase-orders.update');
        Route::delete('purchase-orders/{order}', [PurchaseOrderController::class, 'destroy'])->name('purchase-orders.destroy');
        Route::post('purchase-orders/{order}/finalize', [PurchaseOrderController::class, 'finalize'])->name('purchase-orders.finalize');
        Route::post('purchase-orders/{order}/transition', [PurchaseOrderController::class, 'transition'])->name('purchase-orders.transition');
    });
    Route::middleware('permission:purchases.approve')->group(function () {
        Route::post('purchase-orders/{order}/approve', [PurchaseOrderController::class, 'approve'])->name('purchase-orders.approve');
        Route::post('purchase-orders/{order}/reject', [PurchaseOrderController::class, 'reject'])->name('purchase-orders.reject');
    });
    Route::middleware('permission:supplier-invoices.edit')->group(function () {
        Route::get('supplier-invoices', [SupplierInvoiceController::class, 'index'])->name('supplier-invoices.index');
        Route::get('supplier-invoices/create', [SupplierInvoiceController::class, 'create'])->name('supplier-invoices.create');
        Route::post('supplier-invoices', [SupplierInvoiceController::class, 'store'])->name('supplier-invoices.store');
        Route::get('supplier-invoices/{invoice}', [SupplierInvoiceController::class, 'show'])->whereNumber('invoice')->name('supplier-invoices.show');
        Route::get('supplier-invoices/{invoice}/edit', [SupplierInvoiceController::class, 'edit'])->name('supplier-invoices.edit');
        Route::put('supplier-invoices/{invoice}', [SupplierInvoiceController::class, 'update'])->name('supplier-invoices.update');
        Route::delete('supplier-invoices/{invoice}', [SupplierInvoiceController::class, 'destroy'])->name('supplier-invoices.destroy');
        Route::post('supplier-invoices/{invoice}/confirm', [SupplierInvoiceController::class, 'confirm'])->name('supplier-invoices.confirm');
        Route::get('supplier-invoices/{invoice}/file', [SupplierInvoiceController::class, 'file'])->name('supplier-invoices.file');
        Route::post('supplier-invoices/{invoice}/payments', [SupplierInvoiceController::class, 'storePayment'])->name('supplier-invoices.payments.store');
        Route::delete('supplier-payments/{payment}', [SupplierInvoiceController::class, 'destroyPayment'])->name('supplier-payments.destroy');
        Route::get('recurring-costs', [RecurringCostController::class, 'index'])->name('recurring-costs.index');
        Route::get('recurring-costs/create', [RecurringCostController::class, 'create'])->name('recurring-costs.create');
        Route::post('recurring-costs', [RecurringCostController::class, 'store'])->name('recurring-costs.store');
        Route::get('recurring-costs/{cost}/edit', [RecurringCostController::class, 'edit'])->name('recurring-costs.edit');
        Route::put('recurring-costs/{cost}', [RecurringCostController::class, 'update'])->name('recurring-costs.update');
        Route::delete('recurring-costs/{cost}', [RecurringCostController::class, 'destroy'])->name('recurring-costs.destroy');
        Route::post('recurring-costs/{cost}/toggle', [RecurringCostController::class, 'toggle'])->name('recurring-costs.toggle');
        Route::post('recurring-costs/{cost}/generate', [RecurringCostController::class, 'generate'])->name('recurring-costs.generate');
    });

    // Demandes des clients (espace client).
    Route::middleware('permission:requests.manage')->group(function () {
        Route::get('requests', [ClientRequestController::class, 'index'])->name('requests.index');
        Route::get('requests/{clientRequest}', [ClientRequestController::class, 'show'])->name('requests.show');
        Route::post('requests/{clientRequest}/reply', [ClientRequestController::class, 'reply'])->name('requests.reply');
        Route::post('requests/{clientRequest}/status', [ClientRequestController::class, 'status'])->name('requests.status');
    });

    // Site web : contenus du site vitrine, messages du formulaire, réglages (remplace l'ancien /admin du site).
    Route::middleware('permission:site.manage')->prefix('site')->name('site.')->group(function () {
        Route::get('messages', [SiteMessageController::class, 'index'])->name('messages.index');
        Route::post('messages/purge', [SiteMessageController::class, 'purge'])->name('messages.purge');
        Route::get('messages/{message}', [SiteMessageController::class, 'show'])->whereNumber('message')->name('messages.show');
        Route::post('messages/{message}/status', [SiteMessageController::class, 'status'])->name('messages.status');
        Route::delete('messages/{message}', [SiteMessageController::class, 'destroy'])->name('messages.destroy');
        Route::get('reviews', [SiteReviewController::class, 'index'])->name('reviews.index');
        Route::get('reviews/{review}/edit', [SiteReviewController::class, 'edit'])->whereNumber('review')->name('reviews.edit');
        Route::put('reviews/{review}', [SiteReviewController::class, 'update'])->whereNumber('review')->name('reviews.update');
        Route::post('reviews/{review}/toggle', [SiteReviewController::class, 'toggle'])->whereNumber('review')->name('reviews.toggle');
        Route::delete('reviews/{review}', [SiteReviewController::class, 'destroy'])->whereNumber('review')->name('reviews.destroy');
        Route::get('settings', [SiteSettingController::class, 'edit'])->name('settings');
        Route::put('settings', [SiteSettingController::class, 'update'])->name('settings.update');
        Route::get('uploads/{folder}/{file}', [SiteContentController::class, 'upload'])->where(['folder' => '[a-z]+', 'file' => '[a-f0-9]{32}\\.(jpg|png|webp)'])->name('upload');
        Route::post('realisations/import', [ProjectController::class, 'importFromSite'])->name('realisations.import');
        $types = ContentTypes::pattern();
        Route::get('{type}', [SiteContentController::class, 'index'])->where('type', $types)->name('index');
        Route::get('{type}/create', [SiteContentController::class, 'create'])->where('type', $types)->name('create');
        Route::post('{type}', [SiteContentController::class, 'store'])->where('type', $types)->name('store');
        Route::get('{type}/{id}/edit', [SiteContentController::class, 'edit'])->where('type', $types)->whereNumber('id')->name('edit');
        Route::put('{type}/{id}', [SiteContentController::class, 'update'])->where('type', $types)->whereNumber('id')->name('update');
        Route::post('{type}/{id}/toggle', [SiteContentController::class, 'toggle'])->where('type', $types)->whereNumber('id')->name('toggle');
        Route::delete('{type}/{id}', [SiteContentController::class, 'destroy'])->where('type', $types)->whereNumber('id')->name('destroy');
    });
    Route::post('projects/{project}/publish-site', [ProjectController::class, 'publishToSite'])->middleware(['permission:projects.edit', 'permission:site.manage'])->name('projects.publish-site');

    Route::middleware('permission:projects.edit')->group(function () {
        Route::get('projects/create', [ProjectController::class, 'create'])->name('projects.create');
        Route::post('projects', [ProjectController::class, 'store'])->name('projects.store');
        Route::get('projects/{project}/edit', [ProjectController::class, 'edit'])->name('projects.edit');
        Route::put('projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
        Route::delete('projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');
        Route::post('quotes/{quote}/project', [ProjectController::class, 'fromQuote'])->name('quotes.project');
        Route::post('projects/{project}/tasks', [TaskController::class, 'store'])->name('tasks.store');
        Route::put('projects/{project}/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
        Route::delete('projects/{project}/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');
        Route::post('projects/{project}/milestones', [MilestoneController::class, 'store'])->name('milestones.store');
        Route::put('projects/{project}/milestones/{milestone}', [MilestoneController::class, 'update'])->name('milestones.update');
        Route::post('projects/{project}/milestones/{milestone}/toggle', [MilestoneController::class, 'toggle'])->name('milestones.toggle');
        Route::delete('projects/{project}/milestones/{milestone}', [MilestoneController::class, 'destroy'])->name('milestones.destroy');
    });

    // Export comptable
    Route::middleware('permission:invoices.view')->group(function () {
        Route::get('exports', [ExportController::class, 'index'])->name('exports.index');
        Route::get('exports/{journal}.csv', [ExportController::class, 'download'])->name('exports.download');
    });

    // Activités (droit vérifié selon l'élément concerné)
    Route::post('activities', [ActivityController::class, 'store'])->name('activities.store');
    Route::delete('activities/{activity}', [ActivityController::class, 'destroy'])->name('activities.destroy');

    // Calendrier
    Route::middleware('permission:calendar.use')->group(function () {
        Route::get('calendar', [CalendarController::class, 'index'])->name('calendar.index');
        Route::get('calendar/create', [CalendarController::class, 'create'])->name('calendar.create');
        Route::post('calendar', [CalendarController::class, 'store'])->name('calendar.store');
        Route::get('calendar/{event}/edit', [CalendarController::class, 'edit'])->name('calendar.edit');
        Route::put('calendar/{event}', [CalendarController::class, 'update'])->name('calendar.update');
        Route::delete('calendar/{event}', [CalendarController::class, 'destroy'])->name('calendar.destroy');
        Route::post('calendar/ical-token', [CalendarController::class, 'regenerateToken'])->name('calendar.ical-token');
    });

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::middleware('permission:users.manage')->group(function () {
            Route::resource('users', UserController::class)->except(['show', 'destroy']);
            Route::post('users/{user}/reset-2fa', [UserController::class, 'resetTwoFactor'])->name('users.reset-2fa');
            Route::post('users/grant/{admin}', [UserController::class, 'grant'])->name('users.grant');
        });
        Route::middleware('permission:settings.manage')->group(function () {
            Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
            Route::resource('tax-rates', TaxRateController::class)->except(['show', 'destroy']);
            Route::get('currencies', [CurrencyController::class, 'index'])->name('currencies.index');
            Route::put('currencies', [CurrencyController::class, 'update'])->name('currencies.update');
            Route::get('sequences', [SequenceController::class, 'index'])->name('sequences.index');
            Route::put('sequences', [SequenceController::class, 'update'])->name('sequences.update');
        });
        Route::get('audit', AuditLogController::class)->middleware('permission:audit.view')->name('audit.index');
    });
});

// --- Flux iCal privé (lecture seule, jeton secret dans l'URL) ---
Route::get('/ical/{token}.ics', [CalendarController::class, 'feed'])->where('token', '[A-Za-z0-9]{40,64}')->middleware('throttle:60,1')->name('calendar.feed');

// --- Espace client (garde « client », séparée des comptes internes) ---
Route::prefix('portal')->name('portal.')->group(function () {
    Route::middleware('guest:client')->group(function () {
        Route::get('login', [PortalAuthController::class, 'show'])->name('login');
        Route::post('login', [PortalAuthController::class, 'login'])->middleware('throttle:20,1');
        Route::get('password/{token}', [PortalAuthController::class, 'passwordForm'])->name('password');
        Route::post('password', [PortalAuthController::class, 'setPassword'])->middleware('throttle:5,1')->name('password.store');
    });
    Route::middleware('auth:client')->group(function () {
        Route::get('/', [PortalController::class, 'home'])->name('home');
        Route::get('quotes', [PortalQuoteController::class, 'index'])->name('quotes');
        Route::get('quotes/{quote}', [PortalQuoteController::class, 'show'])->name('quotes.show');
        Route::get('quotes/{quote}/pdf', [PortalQuoteController::class, 'pdf'])->name('quotes.pdf');
        Route::post('quotes/{quote}/decide', [PortalQuoteController::class, 'decide'])->middleware('throttle:10,1')->name('quotes.decide');
        Route::get('invoices', [PortalInvoiceController::class, 'index'])->name('invoices');
        Route::get('invoices/{invoice}/pdf', [PortalInvoiceController::class, 'pdf'])->name('invoices.pdf');
        Route::get('projects', [PortalProjectController::class, 'index'])->name('projects');
        Route::get('projects/{project}', [PortalProjectController::class, 'show'])->name('projects.show');
        Route::post('projects/{project}/review', [PortalReviewController::class, 'store'])->middleware('throttle:5,1')->name('projects.review');
        Route::get('requests', [PortalRequestController::class, 'index'])->name('requests');
        Route::get('requests/new', [PortalRequestController::class, 'create'])->name('requests.create');
        Route::post('requests', [PortalRequestController::class, 'store'])->middleware('throttle:10,1')->name('requests.store');
        Route::get('requests/{clientRequest}', [PortalRequestController::class, 'show'])->whereNumber('clientRequest')->name('requests.show');
        Route::post('requests/{clientRequest}/reply', [PortalRequestController::class, 'reply'])->middleware('throttle:20,1')->name('requests.reply');
        Route::post('requests/{clientRequest}/close', [PortalRequestController::class, 'close'])->name('requests.close');
        Route::get('account', [PortalAccountController::class, 'show'])->name('account');
        Route::put('account/locale', [PortalAccountController::class, 'locale'])->name('account.locale');
        Route::put('account/password', [PortalAccountController::class, 'password'])->middleware('throttle:5,1')->name('account.password');
        Route::post('logout', [PortalAuthController::class, 'logout'])->name('logout');
    });
});
