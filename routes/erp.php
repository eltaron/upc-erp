<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Erp\BillingController;
use App\Http\Controllers\Erp\CrmController;
use App\Http\Controllers\Erp\HrController;
use App\Http\Controllers\Erp\InsightController;
use App\Http\Controllers\Erp\LedgerController;
use App\Http\Controllers\Erp\FinanceReportController;
use App\Http\Controllers\Erp\RealEstateController;
use App\Http\Controllers\Erp\ResourceApiController;
use App\Http\Controllers\Erp\FileController;
use App\Http\Controllers\Erp\SystemController;
use App\Http\Controllers\Erp\WorkforceController;
use App\Http\Controllers\Erp\PwaSyncController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

/*
| Staff ERP — prefix /erp, names erp.*, guard `web`.
|
| Every module in config('upc.erp_nav') is served by ONE page route:
|   GET /erp/{page}                → resources/views/erp/pages/{page}.blade.php (role-checked)
| and ONE generic JSON API driven by App\Erp\Registry:
|   GET|POST /erp/api/{resource}   PUT|DELETE /erp/api/{resource}/{id}
*/

Route::middleware('guest:web')->controller(AuthController::class)->group(function () {
    Route::get('/login', 'show')->defaults('area', 'erp')->name('login');
    Route::post('/login', 'login')->defaults('area', 'erp')->middleware('throttle:10,1');
});
Route::redirect('/login.html', '/erp/login');

Route::middleware('guest:web')->controller(\App\Http\Controllers\TwoFactorController::class)->group(function () {
    Route::get('/2fa/challenge', 'challenge')->name('2fa.challenge');
    Route::post('/2fa/challenge', 'verify')->name('2fa.verify')->middleware('throttle:10,1');
});
Route::middleware('auth:web')->group(function () {
    Route::controller(\App\Http\Controllers\TwoFactorController::class)->group(function () {
        Route::get('/2fa', 'setup')->name('2fa.setup');
        Route::post('/2fa/confirm', 'confirm')->name('2fa.confirm');
        Route::post('/2fa/disable', 'disable')->name('2fa.disable');
    });
    Route::post('/logout', [AuthController::class, 'logout'])->defaults('area', 'erp')->name('logout');

    // Sprint 23: tenant control panel — own public site/theme/services
    Route::prefix('site-panel')->name('site-panel.')->controller(\App\Http\Controllers\Erp\SitePanelController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'update')->name('update');
        Route::post('/services', 'storeService')->name('services.store');
        Route::put('/services/{id}', 'updateService')->name('services.update');
        Route::delete('/services/{id}', 'destroyService')->name('services.destroy');
        Route::post('/packages', 'storePackage')->name('packages.store');
        Route::put('/packages/{id}', 'updatePackage')->name('packages.update');
        Route::delete('/packages/{id}', 'destroyPackage')->name('packages.destroy');
    });

    // Tenant subscription billing + usage + numbering (before generic API)
    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing/branding', [BillingController::class, 'updateBranding'])->name('billing.branding');
    Route::post('/billing/numbering', [BillingController::class, 'updateNumbering'])->name('billing.numbering.update');
    Route::post('/billing/seats', [BillingController::class, 'updateSeats'])->name('billing.seats.update');
    Route::post('/billing/company-profile', [BillingController::class, 'updateCompanyProfile'])->name('billing.company-profile.update');
    Route::prefix('api')->name('api.')->controller(BillingController::class)->group(function () {
        Route::get('/billing/usage', 'usage')->name('billing.usage');
        Route::get('/billing/invoices', 'invoices')->name('billing.invoices');
        Route::get('/numbering', 'numbering')->name('numbering');
        Route::put('/numbering', 'updateNumbering')->name('numbering.update');
    });

    // Finance reports + goods receipt (before the generic resource API)
    Route::prefix('api')->name('api.')->controller(FinanceReportController::class)->group(function () {
        Route::get('/reports/aging', 'aging')->name('reports.aging');
        Route::get('/reports/payables', 'payables')->name('reports.payables');
        Route::get('/reports/project-cost-control', 'projectCostControl')->name('reports.cost-control');
        Route::get('/reports/vat-summary', 'vatSummary')->name('reports.vat');
        Route::post('/purchase-orders/{id}/receive', 'receivePurchaseOrder')->name('po.receive');
    });

    // Real estate actions + reports (before the generic resource API)
    Route::prefix('api/real-estate')->name('api.real-estate.')->controller(RealEstateController::class)->group(function () {
        Route::post('/reservations/{id}/convert', 'convertReservation')->name('convert');
        Route::post('/reservations/expire-due', 'expireReservations')->name('expire');
        Route::post('/reservations/{id}/deposit-paid', 'confirmDeposit')->name('deposit-paid');
        Route::get('/sales/{id}/statement', 'statement')->name('statement');
        Route::get('/reports/inventory', 'inventory')->name('reports.inventory');
        Route::get('/reports/pipeline', 'pipeline')->name('reports.pipeline');
        Route::get('/reports/collections', 'collections')->name('reports.collections');
        Route::get('/reports/commissions', 'commissions')->name('reports.commissions');
        Route::get('/reports/rent-due', 'rentDue')->name('reports.rent-due');
    });

    // Sprint 6: CRM depth, ledgers, HR, insights (before generic API)
    Route::prefix('api')->name('api.')->group(function () {
        Route::controller(CrmController::class)->group(function () {
            Route::post('/crm/leads/{id}/convert', 'convertLead')->name('crm.lead.convert');
            Route::get('/crm/deals/{id}/history', 'dealHistory')->name('crm.deal.history');
            Route::post('/crm/deals/{id}/quotation', 'dealQuotation')->name('crm.deal.quotation');
            Route::post('/crm/quotations/{id}/convert-invoice', 'convertQuotation')->name('crm.quotation.convert');
            Route::get('/crm/activities/due', 'activitiesDue')->name('crm.activities.due');
            Route::post('/crm/activities/{id}/complete', 'completeActivity')->name('crm.activity.complete');
            Route::get('/clients/{id}/360', 'client360')->name('clients.360');
        });
        Route::controller(LedgerController::class)->group(function () {
            Route::post('/supplier-payments', 'storeSupplierPayment')->name('supplier-payments.store');
            Route::get('/reports/payables-ledger', 'payablesLedger')->name('reports.payables-ledger');
            Route::get('/real-estate/rent-ledger', 'rentLedger')->name('rent.ledger');
            Route::post('/real-estate/leases/{id}/rent-schedule', 'generateRentSchedule')->name('rent.schedule');
            Route::post('/real-estate/rent-payments/{id}/pay', 'recordRentPayment')->name('rent.pay');
            Route::get('/real-estate/late-fee-settings', 'lateFeeSettings')->name('late-fees.settings');
            Route::put('/real-estate/late-fee-settings', 'updateLateFeeSettings')->name('late-fees.settings.update');
            Route::post('/real-estate/late-fees/assess', 'assessLateFees')->name('late-fees.assess');
            Route::post('/real-estate/late-fees/{id}/waive', 'waiveLateFee')->name('late-fees.waive');
            Route::post('/real-estate/late-fees/{id}/pay', 'payLateFee')->name('late-fees.pay');
        });
        Route::controller(HrController::class)->group(function () {
            Route::get('/hr/payslip/{id}', 'payslip')->name('hr.payslip');
            Route::get('/hr/payslip/run/{runId}/employee/{employeeId}', 'payslipByRun')->name('hr.payslip.run');
            Route::get('/hr/attendance-summary', 'attendanceSummary')->name('hr.attendance-summary');
            Route::get('/hr/leave-balances', 'leaveBalances')->name('hr.leave-balances');
            Route::get('/hr/expiry-alerts', 'expiryAlerts')->name('hr.expiry-alerts');
        });
        Route::controller(InsightController::class)->group(function () {
            Route::get('/dashboard/kpis', 'dashboardKpis')->name('dashboard.kpis');
            Route::get('/search', 'search')->name('search');
            Route::get('/notifications-center', 'notifications')->name('notifications.center');
            Route::post('/notifications-center/{id}/read', 'markNotificationRead')->name('notifications.read');
            Route::post('/notifications-center/read-all', 'markAllNotificationsRead')->name('notifications.read-all');
            Route::get('/exports/{report}', 'export')->name('exports');
        });
    });

    // Sprint 8: workforce (engineers/workers/technicians) + self-service
    Route::prefix('api/workforce')->name('api.workforce.')->controller(WorkforceController::class)->group(function () {
        Route::get('/dashboard', 'dashboard')->name('dashboard');
        Route::get('/employees', 'employees')->name('employees');
        Route::get('/expiry-alerts', 'expiryAlerts')->name('expiry-alerts');
        Route::get('/my-crew', 'myCrew')->name('my-crew');
        Route::post('/attendance/bulk', 'bulkAttendance')->name('attendance.bulk');
        Route::post('/attendance/{id}/approve', 'approveAttendance')->name('attendance.approve');
        Route::post('/attendance/{id}/lock', 'lockAttendance')->name('attendance.lock');
        Route::post('/timesheets/{id}/approve', 'approveTimesheet')->name('timesheets.approve');
        Route::post('/timesheets/{id}/lock', 'lockTimesheet')->name('timesheets.lock');
        Route::post('/leaves/{id}/decide', 'decideLeave')->name('leaves.decide');
        Route::post('/tasks/{id}/complete', 'completeTask')->name('tasks.complete');
        Route::get('/custody/overdue', 'overdueCustody')->name('custody.overdue');
        Route::post('/custody/{id}/return', 'returnCustody')->name('custody.return');
        Route::get('/payroll-feed', 'payrollFeed')->name('payroll-feed');
        Route::post('/payroll-feed/apply', 'applyPayrollFeed')->name('payroll-feed.apply');
        Route::get('/me', 'me')->name('me');
        Route::get('/me/tasks', 'myTasks')->name('me.tasks');
        Route::get('/me/attendance', 'myAttendance')->name('me.attendance');
        Route::post('/me/check-in', 'checkIn')->name('me.check-in');
        Route::post('/me/check-out', 'checkOut')->name('me.check-out');
        Route::get('/me/timesheets', 'myTimesheets')->name('me.timesheets');
        Route::get('/me/payslips', 'myPayslips')->name('me.payslips');
        Route::get('/me/leaves', 'myLeaves')->name('me.leaves');
        Route::post('/me/leaves', 'storeMyLeave')->name('me.leaves.store');
        Route::get('/me/custody', 'myCustody')->name('me.custody');
        Route::get('/me/documents', 'myDocuments')->name('me.documents');
    });

    // Sprint 19: profiles/CV + service packages (staff)
    Route::prefix('api')->name('api.')->controller(\App\Http\Controllers\Erp\ProfilePackageController::class)->group(function () {
        Route::get('/profiles', 'profiles')->name('profiles.index');
        Route::post('/profiles', 'storeProfile')->name('profiles.store');
        Route::get('/service-packages', 'packages')->name('service-packages.index');
        Route::post('/service-packages', 'storePackage')->name('service-packages.store');
        Route::get('/package-orders', 'orders')->name('package-orders.index');
        Route::post('/package-orders/{id}/confirm-paid', 'confirmOrderPaid')->name('package-orders.confirm-paid');
    });

    // Sprint 18: WhatsApp + Telegram messaging
    Route::prefix('api/messaging')->name('api.messaging.')->controller(\App\Http\Controllers\Erp\MessagingController::class)->group(function () {
        Route::get('/status', 'status')->name('status');
        Route::post('/send', 'send')->name('send');
        Route::get('/deliveries', 'deliveries')->name('deliveries');
        Route::get('/contacts', 'contacts')->name('contacts');
        Route::post('/contacts/{id}/opt-in', 'setOptIn')->name('contacts.opt-in');
        Route::post('/installment-reminders', 'installmentReminders')->name('installment-reminders');
    });

    // Sprint 17: Arabic AI assistant
    Route::prefix('api/ai')->name('api.ai.')->controller(\App\Http\Controllers\Erp\AiAssistantController::class)->group(function () {
        Route::post('/ask', 'ask')->middleware('throttle:30,1')->name('ask');
        Route::get('/history', 'history')->name('history');
    });

    // Sprint 16: double-entry accounting
    Route::prefix('api/accounting')->name('api.accounting.')->controller(\App\Http\Controllers\Erp\AccountingController::class)->group(function () {
        Route::get('/accounts', 'accounts')->name('accounts');
        Route::post('/accounts', 'storeAccount')->name('accounts.store');
        Route::get('/entries', 'entries')->name('entries');
        Route::post('/entries', 'storeEntry')->name('entries.store');
        Route::post('/entries/{id}/reverse', 'reverseEntry')->name('entries.reverse');
        Route::post('/sync', 'sync')->name('sync');
        Route::get('/reports/trial-balance', 'trialBalance')->name('trial-balance');
        Route::get('/reports/profit-and-loss', 'profitAndLoss')->name('profit-and-loss');
        Route::get('/reports/balance-sheet', 'balanceSheet')->name('balance-sheet');
        Route::get('/ledger/{accountId}', 'ledger')->name('ledger');
    });

    // Sprint 15: e-invoicing ZATCA/ETA
    Route::prefix('api/e-invoices')->name('api.e-invoices.')->controller(\App\Http\Controllers\Erp\EInvoiceController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/{invoiceId}/generate', 'generate')->name('generate');
        Route::post('/{id}/submit', 'submit')->name('submit');
        Route::get('/{id}/download', 'download')->name('download');
    });

    // Sprint 14: OCR intake + e-signature (staff)
    Route::prefix('api')->name('api.')->group(function () {
        Route::controller(\App\Http\Controllers\Erp\OcrController::class)->group(function () {
            Route::get('/ocr/documents', 'index')->name('ocr.index');
            Route::post('/ocr/documents', 'store')->name('ocr.store');
        });
        Route::controller(\App\Http\Controllers\Erp\SignatureController::class)->group(function () {
            Route::get('/signatures', 'index')->name('signatures.index');
            Route::post('/signatures', 'store')->name('signatures.store');
            Route::get('/signatures/{id}/record', 'record')->name('signatures.record');
        });
    });

    // Sprint 13: equipment GPS + preventive maintenance
    Route::prefix('api/equipment')->name('api.equipment.')->controller(\App\Http\Controllers\Erp\EquipmentTrackingController::class)->group(function () {
        Route::get('/map-data', 'mapData')->name('map-data');
        Route::get('/alerts', 'alerts')->name('alerts');
        Route::post('/{id}/ping', 'ping')->name('ping');
        Route::get('/{id}/history', 'history')->name('history');
        Route::post('/schedules', 'storeSchedule')->name('schedules.store');
        Route::post('/work-orders', 'storeWorkOrder')->name('work-orders.store');
        Route::post('/work-orders/{id}/complete', 'completeWorkOrder')->name('work-orders.complete');
    });

    // Sprint 12: after-sales maintenance (staff)
    Route::prefix('api/maintenance')->name('api.maintenance.')->controller(\App\Http\Controllers\Erp\MaintenanceController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/{id}/assign', 'assign')->name('assign');
        Route::post('/{id}/status', 'updateStatus')->name('status');
        Route::post('/warranties', 'storeWarranty')->name('warranties.store');
    });

    // Sprint 10: worker PWA offline sync (idempotent operation queue)
    Route::prefix('api/pwa')->name('api.pwa.')->controller(PwaSyncController::class)->group(function () {
        Route::get('/bootstrap', 'bootstrap')->name('bootstrap');
        Route::post('/sync', 'sync')->middleware('throttle:60,1')->name('sync');
    });

    Route::prefix('api')->name('api.')->controller(ResourceApiController::class)->group(function () {
        Route::get('/{resource}', 'index')->name('index');
        Route::post('/{resource}', 'store')->name('store');
        Route::post('/{resource}/bulk-delete', 'bulkDestroy')->name('bulk');
        Route::post('/{resource}/order', 'order')->name('order');
        Route::put('/{resource}/{id}', 'update')->name('update');      // id = numeric id or slug; settings objects use /{key}/value
        Route::delete('/{resource}/{id}', 'destroy')->name('destroy');
    });

    // Private upload downloads (authenticated, tenant-scoped)
    Route::get('/files/{path}', [FileController::class, 'download'])->where('path', '.*')->name('files.download');

    // System tools: platform-admin only, POST + re-auth + confirmation (Sprint 7)
    Route::prefix('system')->name('system.')->middleware('platform.admin')->controller(SystemController::class)->group(function () {
        Route::get('/stats', 'stats')->name('stats');
        Route::post('/backup', 'backup')->name('backup');
        Route::post('/reset-site', 'resetSite')->name('reset-site');
        Route::post('/clear-cache', 'clearCache')->name('clear-cache');
    });
    Route::post('/impersonate/{client}', [SystemController::class, 'impersonate'])->middleware('platform.admin')->name('impersonate');
    Route::post('/impersonate-stop', [SystemController::class, 'stopImpersonation'])->name('impersonate.stop');

    // home = /erp/dashboard (a bare /erp would break relative links inside the pages)
    Route::redirect('/', '/erp/dashboard');
    Route::get('/dashboard', PageController::class)->defaults('area', 'erp')->defaults('page', 'dashboard')->name('dashboard');
    Route::get('/{page}', PageController::class)->defaults('area', 'erp')->where('page', '[a-z0-9\-]+(\.html)?')->name('page');
});
