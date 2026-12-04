<?php

use App\Http\Controllers as C;
use Illuminate\Support\Facades\Route;

// ---------- Public website ----------
Route::get('/', [C\PublicSiteController::class, 'home'])->name('public.home');
Route::get('/properties', [C\PublicSiteController::class, 'listings'])->name('public.listings');
Route::get('/property/{slug}', [C\PublicSiteController::class, 'property'])->name('public.property');
Route::get('/area/{sector}', [C\PublicSiteController::class, 'area'])->name('public.area');
Route::get('/for/{token}', [C\PublicSiteController::class, 'share'])->name('public.share');
Route::post('/enquiry', [C\PublicSiteController::class, 'enquiry'])->middleware('throttle:10,1')->name('public.enquiry');
Route::get('/about', [C\PublicSiteController::class, 'about'])->name('public.about');
Route::get('/privacy', [C\PublicSiteController::class, 'privacy'])->name('public.privacy');
Route::get('/sitemap.xml', [C\PublicSiteController::class, 'sitemap'])->name('public.sitemap');
Route::get('/robots.txt', [C\PublicSiteController::class, 'robots']);
Route::get('/lang/{locale}', [C\ProfileController::class, 'locale'])->whereIn('locale', ['en', 'hi'])->name('locale');
Route::get('/manifest.webmanifest', [C\PwaController::class, 'manifest'])->name('pwa.manifest');

// ---------- Webhooks and MCP (no session, no CSRF) ----------
Route::get('/webhooks/whatsapp/{tenant?}', [C\WebhookController::class, 'verify']);
Route::post('/webhooks/whatsapp/{tenant?}', [C\WebhookController::class, 'whatsapp'])->name('webhooks.whatsapp');
Route::get('/webhooks/meta/{tenant?}', [C\WebhookController::class, 'verify']);
Route::post('/webhooks/meta/{tenant?}', [C\WebhookController::class, 'meta'])->name('webhooks.meta');
Route::post('/mcp', [C\McpController::class, 'handle'])->middleware('throttle:120,1')->name('mcp');
Route::get('/mcp', [C\McpController::class, 'info']);

// ---------- Platform pages for new brokers ----------
Route::get('/pricing', [C\SignupController::class, 'pricing'])->name('pricing');
Route::get('/signup', [C\SignupController::class, 'show'])->middleware('guest')->name('signup');
Route::post('/signup', [C\SignupController::class, 'store'])->middleware(['guest', 'throttle:5,10']);
Route::post('/billing/razorpay/webhook', [C\BillingController::class, 'webhook'])->name('billing.webhook');

// ---------- Auth ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [C\AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [C\AuthController::class, 'login'])->middleware('throttle:8,1');
});
Route::post('/logout', [C\AuthController::class, 'logout'])->name('logout');

// "Sign in on the website" from the Chrome extension (returns a token to chrome.identity)
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/extension/start', [C\CaptureController::class, 'start'])->name('extension.start');
    Route::post('/extension/approve', [C\CaptureController::class, 'approve'])->name('extension.approve');
});

// ---------- CRM (logged in) ----------
Route::middleware(['auth', 'active', 'subscribed'])->prefix('app')->group(function () {
    Route::get('/', [C\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/search', [C\DashboardController::class, 'search'])->name('search');
    Route::get('/profile', [C\ProfileController::class, 'show'])->name('profile');
    Route::post('/profile', [C\ProfileController::class, 'update'])->name('profile.update');
    Route::get('/notifications', [C\NotificationController::class, 'index'])->name('notifications.index');

    // Billing (broker owner)
    Route::middleware('role:super_admin,owner')->group(function () {
        Route::get('/billing', [C\BillingController::class, 'index'])->name('billing.index');
        Route::post('/billing/checkout', [C\BillingController::class, 'checkout'])->name('billing.checkout');
        Route::post('/billing/verify', [C\BillingController::class, 'verify'])->name('billing.verify');
        Route::get('/billing/invoices/{payment}', [C\BillingController::class, 'invoice'])->name('billing.invoice');
    });

    // Branding & look (broker owner; super admin = platform defaults when no broker is open)
    Route::middleware('role:super_admin,owner')->group(function () {
        Route::get('/branding', [C\BrandingController::class, 'index'])->name('branding.index');
        Route::post('/branding', [C\BrandingController::class, 'save'])->name('branding.save');
        Route::post('/branding/reset', [C\BrandingController::class, 'reset'])->name('branding.reset');
    });

    // Website (WordPress / Divi connector)
    Route::middleware('role:super_admin,owner')->group(function () {
        Route::get('/website', [C\WebsiteController::class, 'index'])->name('website.index');
        Route::post('/website/keys', [C\WebsiteController::class, 'createKey'])->name('website.keys.create');
        Route::post('/website/keys/{key}/revoke', [C\WebsiteController::class, 'revoke'])->name('website.keys.revoke');
        Route::get('/website/plugin', [C\WebsiteController::class, 'download'])->name('website.plugin');
    });

    // Platform admin (super admin)
    Route::middleware('role:super_admin')->prefix('platform')->name('platform.')->group(function () {
        Route::get('/', [C\PlatformController::class, 'overview'])->name('overview');
        Route::get('/brokers', [C\PlatformController::class, 'tenants'])->name('tenants');
        Route::get('/brokers/new', [C\PlatformController::class, 'create'])->name('tenants.create');
        Route::post('/brokers', [C\PlatformController::class, 'store'])->name('tenants.store');
        Route::get('/brokers/{tenant}', [C\PlatformController::class, 'show'])->name('tenants.show');
        Route::put('/brokers/{tenant}', [C\PlatformController::class, 'update'])->name('tenants.update');
        Route::post('/brokers/{tenant}/extend', [C\PlatformController::class, 'extend'])->name('tenants.extend');
        Route::post('/brokers/{tenant}/open', [C\PlatformController::class, 'open'])->name('tenants.open');
        Route::post('/brokers/{tenant}/reset-owner', [C\PlatformController::class, 'resetOwner'])->name('tenants.reset');
        Route::post('/brokers/{tenant}/payments', [C\PlatformController::class, 'recordPayment'])->name('tenants.payment');
        Route::delete('/brokers/{tenant}', [C\PlatformController::class, 'destroy'])->name('tenants.destroy');
        Route::post('/leave', [C\PlatformController::class, 'leave'])->name('leave');
        Route::get('/plans', [C\PlatformController::class, 'plans'])->name('plans');
        Route::post('/plans', [C\PlatformController::class, 'savePlan'])->name('plans.store');
        Route::put('/plans/{plan}', [C\PlatformController::class, 'savePlan'])->name('plans.update');
        Route::get('/payments', [C\PlatformController::class, 'payments'])->name('payments');
        Route::get('/settings/{tab?}', [C\PlatformController::class, 'settings'])->name('settings');
        Route::post('/settings/{tab}', [C\PlatformController::class, 'saveSettings'])->name('settings.save');
    });
    Route::post('/notifications/read', [C\NotificationController::class, 'readAll'])->name('notifications.read');

    // Leads (partners see only their own)
    Route::get('/leads/export', [C\LeadController::class, 'export'])->middleware('role:super_admin,owner')->name('leads.export');
    Route::post('/leads/import', [C\LeadController::class, 'import'])->middleware('role:super_admin,owner')->name('leads.import');
    Route::post('/leads/parse', [C\LeadController::class, 'parse'])->name('leads.parse');
    Route::resource('leads', C\LeadController::class);
    Route::post('/leads/{lead}/stage', [C\LeadController::class, 'stage'])->name('leads.stage');
    Route::post('/leads/{lead}/activity', [C\LeadController::class, 'activity'])->name('leads.activity');
    Route::post('/leads/{lead}/share', [C\LeadController::class, 'share'])->name('leads.share');
    Route::get('/leads/{lead}/suggest', [C\LeadController::class, 'suggest'])->name('leads.suggest');

    Route::middleware('role:super_admin,owner,staff,telecaller')->group(function () {
        Route::get('/tasks', [C\TaskController::class, 'index'])->name('tasks.index');
        Route::post('/tasks', [C\TaskController::class, 'store'])->name('tasks.store');
        Route::post('/tasks/{task}/done', [C\TaskController::class, 'done'])->name('tasks.done');
        Route::delete('/tasks/{task}', [C\TaskController::class, 'destroy'])->name('tasks.destroy');

        Route::resource('visits', C\SiteVisitController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('contacts', C\ContactController::class)->except(['show']);

        Route::get('/calculators', [C\CalculatorController::class, 'index'])->name('calculators.index');
        Route::get('/assistant', [C\AssistantController::class, 'index'])->name('assistant.index');
        Route::post('/assistant', [C\AssistantController::class, 'ask'])->middleware('throttle:20,1')->name('assistant.ask');

        Route::get('/whatsapp', [C\WhatsAppController::class, 'index'])->name('whatsapp.index');
        Route::get('/whatsapp/{phone}', [C\WhatsAppController::class, 'thread'])->name('whatsapp.thread');
        Route::post('/whatsapp/{phone}', [C\WhatsAppController::class, 'send'])->name('whatsapp.send');
    });

    // Inventory: partners can view available stock only
    Route::resource('properties', C\PropertyController::class);
    Route::post('/properties/{property}/images', [C\PropertyController::class, 'upload'])->name('properties.images');
    Route::delete('/properties/{property}/images/{image}', [C\PropertyController::class, 'deleteImage'])->name('properties.images.delete');
    Route::post('/properties/{property}/ai', [C\PropertyController::class, 'ai'])->name('properties.ai');
    Route::post('/properties/{property}/status', [C\PropertyController::class, 'status'])->name('properties.status');

    Route::middleware('role:super_admin,owner,staff')->group(function () {
        // Property Capture (Chrome extension)
        Route::get('/capture', [C\CaptureController::class, 'index'])->name('capture.index');
        Route::post('/capture/bulk', [C\CaptureController::class, 'bulk'])->name('capture.bulk');
        Route::get('/capture/extension', [C\CaptureController::class, 'extension'])->name('capture.extension');
        Route::get('/capture/extension/download', [C\CaptureController::class, 'download'])->name('capture.download');
        Route::post('/capture/extension/keys', [C\CaptureController::class, 'createKey'])->name('capture.keys.create');
        Route::post('/capture/extension/keys/{token}/revoke', [C\CaptureController::class, 'revokeKey'])->name('capture.keys.revoke');
        Route::post('/capture/extension/settings', [C\CaptureController::class, 'saveSettings'])->name('capture.settings');
        Route::post('/capture/{listing}/import', [C\CaptureController::class, 'import'])->name('capture.import');
        Route::post('/capture/{listing}/contact', [C\CaptureController::class, 'saveContact'])->name('capture.contact');
        Route::post('/capture/{listing}/competitor', [C\CaptureController::class, 'competitor'])->name('capture.competitor');
        Route::post('/capture/{listing}/status', [C\CaptureController::class, 'status'])->name('capture.status');

        Route::resource('deals', C\DealController::class);
        Route::post('/deals/{deal}/payments', [C\DealController::class, 'addPayment'])->name('deals.payments');
        Route::post('/payments/{payment}/paid', [C\DealController::class, 'markPaid'])->name('payments.paid');
        Route::delete('/payments/{payment}', [C\DealController::class, 'deletePayment'])->name('payments.destroy');
        Route::post('/deals/{deal}/documents', [C\DealController::class, 'addDocument'])->name('deals.documents');
        Route::post('/documents/{document}/review', [C\DealController::class, 'reviewDocument'])->name('documents.review');
        Route::get('/documents/{document}/download', [C\DealController::class, 'downloadDocument'])->name('documents.download');

        Route::get('/campaigns', [C\CampaignController::class, 'index'])->name('campaigns.index');
        Route::get('/campaigns/create', [C\CampaignController::class, 'create'])->name('campaigns.create');
        Route::post('/campaigns', [C\CampaignController::class, 'store'])->name('campaigns.store');
        Route::get('/campaigns/{campaign}', [C\CampaignController::class, 'show'])->name('campaigns.show');
        Route::post('/campaigns/{campaign}/action', [C\CampaignController::class, 'action'])->name('campaigns.action');
        Route::post('/campaigns/ai-copy', [C\CampaignController::class, 'aiCopy'])->name('campaigns.aicopy');

        Route::get('/marketing', [C\MarketingController::class, 'index'])->name('marketing.index');
        Route::post('/marketing/creative', [C\MarketingController::class, 'creative'])->name('marketing.creative');
        Route::post('/marketing/posts/{post}', [C\MarketingController::class, 'action'])->name('marketing.post');
    });

    Route::middleware('role:super_admin,owner')->group(function () {
        Route::resource('automations', C\AutomationController::class)->except(['show']);
        Route::post('/automations/{automation}/toggle', [C\AutomationController::class, 'toggle'])->name('automations.toggle');

        Route::get('/partners', [C\PartnerController::class, 'index'])->name('partners.index');
        Route::post('/partners', [C\PartnerController::class, 'store'])->name('partners.store');
        Route::put('/partners/{user}', [C\PartnerController::class, 'update'])->name('partners.update');
        Route::post('/partners/deals/{deal}/paid', [C\PartnerController::class, 'markPaid'])->name('partners.paid');

        Route::get('/reports', [C\ReportController::class, 'index'])->name('reports.index');
        Route::get('/owner', [C\OwnerController::class, 'index'])->name('owner.index');
        Route::post('/owner/competitors', [C\OwnerController::class, 'storeCompetitor'])->name('owner.competitors.store');
        Route::delete('/owner/competitors/{competitor}', [C\OwnerController::class, 'deleteCompetitor'])->name('owner.competitors.destroy');
        Route::post('/owner/digest', [C\OwnerController::class, 'sendDigest'])->name('owner.digest');

        Route::get('/settings/{tab?}', [C\SettingsController::class, 'index'])->name('settings.index');
        Route::post('/settings/{tab}', [C\SettingsController::class, 'save'])->name('settings.save');
        Route::post('/settings/users/save', [C\SettingsController::class, 'saveUser'])->name('settings.users.save');
        Route::post('/settings/templates/save', [C\SettingsController::class, 'saveTemplate'])->name('settings.templates.save');
        Route::delete('/settings/templates/{template}', [C\SettingsController::class, 'deleteTemplate'])->name('settings.templates.delete');
        Route::post('/settings/rates/save', [C\SettingsController::class, 'saveRate'])->name('settings.rates.save');
        Route::delete('/settings/rates/{rate}', [C\SettingsController::class, 'deleteRate'])->name('settings.rates.delete');
    });

    Route::middleware('role:super_admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/{tab?}', [C\AdminController::class, 'index'])->name('index');
        Route::post('/integrations', [C\AdminController::class, 'saveIntegrations'])->name('integrations');
        Route::post('/features', [C\AdminController::class, 'saveFeatures'])->name('features');
        Route::post('/themes', [C\AdminController::class, 'saveThemes'])->name('themes');
        Route::post('/ai', [C\AdminController::class, 'saveAi'])->name('ai');
        Route::post('/mcp', [C\AdminController::class, 'createMcpToken'])->name('mcp.create');
        Route::post('/mcp/{token}/revoke', [C\AdminController::class, 'revokeMcpToken'])->name('mcp.revoke');
        Route::post('/updates/check', [C\AdminController::class, 'checkUpdate'])->name('updates.check');
        Route::post('/updates/apply', [C\AdminController::class, 'applyUpdate'])->name('updates.apply');
        Route::post('/backup', [C\AdminController::class, 'backup'])->name('backup');
        Route::post('/test/{service}', [C\AdminController::class, 'test'])->name('test');
    });
});
