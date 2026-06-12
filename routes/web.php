<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SystemNotificationController;
use App\Http\Controllers\MemoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseRequisitionController;
use App\Http\Controllers\WorkflowActionController;
use App\Http\Controllers\ClaimScheduleController;
use App\Http\Controllers\ActingAssignmentController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\NavigationGroupController;
use App\Http\Controllers\EmployeeManagementController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\StoresController;
use App\Http\Controllers\AssetRegisterController;
use App\Http\Controllers\FuelLedgerController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('welcome');
});

/*
|--------------------------------------------------------------------------
| Dashboard
|--------------------------------------------------------------------------
*/

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'approved', 'panel:dashboard'])
    ->name('dashboard');

Route::get('/dashboard/requisitions/{purchaseRequisition}/documents', [DashboardController::class, 'documents'])
    ->middleware(['auth', 'approved', 'panel:dashboard'])
    ->name('dashboard.requisitions.documents');

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'approved'])->group(function () {


    /*
    |--------------------------------------------------------------------------
    | System Notification
    |--------------------------------------------------------------------------
    */

    Route::get('/notifications', [SystemNotificationController::class, 'index'])
         ->name('notifications.index');

    Route::post('/notifications/read-all', [SystemNotificationController::class, 'markAllAsRead'])
         ->name('notifications.read-all');

    Route::get('/notifications/status', [SystemNotificationController::class, 'status'])
         ->name('notifications.status');

    Route::post('/notifications/{notification}/read', [SystemNotificationController::class, 'markAsRead'])
         ->name('notifications.read');

    Route::get('/notifications/{notification}/open', [SystemNotificationController::class, 'open'])
         ->name('notifications.open');

    Route::middleware('system-admin')
        ->middleware('panel:user-administration')
        ->prefix('administration')
        ->name('admin.')
        ->group(function () {
            Route::get('/users', [UserManagementController::class, 'index'])
                ->name('users.index');
            Route::patch('/users/{user}', [UserManagementController::class, 'update'])
                ->name('users.update');
            Route::get('/employees', [EmployeeManagementController::class, 'index'])
                ->name('employees.index');
            Route::get('/employees/create', [EmployeeManagementController::class, 'create'])
                ->name('employees.create');
            Route::post('/employees', [EmployeeManagementController::class, 'store'])
                ->name('employees.store');
            Route::get('/employees/bulk', [EmployeeManagementController::class, 'bulkCreate'])
                ->name('employees.bulk');
            Route::post('/employees/bulk', [EmployeeManagementController::class, 'bulkStore'])
                ->name('employees.bulk.store');
            Route::get('/employees/template', [EmployeeManagementController::class, 'template'])
                ->name('employees.template');
            Route::get('/navigation-groups', [NavigationGroupController::class, 'index'])
                ->name('navigation-groups.index');
            Route::post('/navigation-groups', [NavigationGroupController::class, 'store'])
                ->name('navigation-groups.store');
            Route::patch('/navigation-groups/{navigationGroup}', [NavigationGroupController::class, 'update'])
                ->name('navigation-groups.update');
        });

    Route::prefix('administration')
        ->name('admin.')
        ->group(function () {
            Route::get('/acting-officers', [ActingAssignmentController::class, 'index'])
                ->middleware('panel:acting-officers')
                ->name('acting-assignments.index');
            Route::post('/acting-officers', [ActingAssignmentController::class, 'store'])
                ->middleware('panel:acting-officers')
                ->name('acting-assignments.store');
            Route::patch('/acting-officers/{actingAssignment}/deactivate', [ActingAssignmentController::class, 'deactivate'])
                ->middleware('panel:acting-officers')
                ->name('acting-assignments.deactivate');
        });

    /*
    |--------------------------------------------------------------------------
    | Profile
    |--------------------------------------------------------------------------
    */

    Route::controller(ProfileController::class)->group(function () {
        Route::get('/profile', 'edit')->name('profile.edit');
        Route::patch('/profile', 'update')->name('profile.update');
        Route::delete('/profile', 'destroy')->name('profile.destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | Purchase Requisitions
    |--------------------------------------------------------------------------
    */

    Route::prefix('purchase-requisitions')
        ->name('purchase-requisitions.')
        ->group(function () {

            Route::get('/', [PurchaseRequisitionController::class, 'index'])
                ->middleware('panel:purchase-requisitions')
                ->name('index');

            Route::get('/{id}', [PurchaseRequisitionController::class, 'show'])
                ->middleware('panel:purchase-requisitions')
                ->name('show');
        });

    Route::prefix('suppliers')
        ->name('suppliers.')
        ->middleware('panel:suppliers')
        ->group(function () {
            Route::get('/', [SupplierController::class, 'index'])
                ->name('index');
            Route::post('/', [SupplierController::class, 'store'])
                ->name('store');
            Route::post('/bulk', [SupplierController::class, 'bulkStore'])
                ->name('bulk.store');
            Route::get('/template', [SupplierController::class, 'template'])
                ->name('template');
            Route::get('/{supplier}', [SupplierController::class, 'show'])
                ->name('show');
            Route::patch('/{supplier}', [SupplierController::class, 'update'])
                ->name('update');
            Route::post('/{supplier}/documents', [SupplierController::class, 'storeDocument'])
                ->name('documents.store');
        });

    Route::prefix('stores')
        ->name('stores.')
        ->middleware('panel:stores')
        ->group(function () {
            Route::get('/', [StoresController::class, 'index'])
                ->name('index');
            Route::get('/purchase-orders/{purchaseOrder}', [StoresController::class, 'show'])
                ->name('show');
            Route::post('/purchase-orders/{purchaseOrder}/grn', [StoresController::class, 'storeGrn'])
                ->name('grn.store');
            Route::post('/purchase-orders/{purchaseOrder}/issue', [StoresController::class, 'storeIssue'])
                ->name('issue.store');
        });

    Route::prefix('asset-register')
        ->name('asset-register.')
        ->middleware('panel:asset-register')
        ->group(function () {
            Route::get('/', [AssetRegisterController::class, 'index'])
                ->name('index');
            Route::post('/', [AssetRegisterController::class, 'store'])
                ->name('store');
            Route::post('/purchase-orders/{purchaseOrder}/complete', [AssetRegisterController::class, 'complete'])
                ->name('complete');
            Route::patch('/{asset}/dispose', [AssetRegisterController::class, 'dispose'])
                ->name('dispose');
        });

    Route::prefix('fuel-ledger')
        ->name('fuel-ledger.')
        ->middleware('panel:fuel-ledger')
        ->group(function () {
            Route::get('/', [FuelLedgerController::class, 'index'])
                ->name('index');
            Route::post('/', [FuelLedgerController::class, 'store'])
                ->name('store');
        });

    /*
    |--------------------------------------------------------------------------
    | Memos
    |--------------------------------------------------------------------------
    */

    Route::prefix('memos')
        ->name('memos.')
        ->group(function () {

            Route::get('/', [MemoController::class, 'index'])
                ->middleware('panel:memos')
                ->name('index');

            Route::get('/create', [MemoController::class, 'create'])
                ->middleware('panel:memos')
                ->name('create');

            Route::post('/', [MemoController::class, 'store'])
                ->middleware('panel:memos')
                ->name('store');

            Route::post('/{memo}/submit-draft', [MemoController::class, 'submitDraft'])
                ->middleware('panel:memos')
                ->name('submit-draft');

            Route::delete('/{memo}', [MemoController::class, 'destroy'])
                ->middleware('panel:memos')
                ->name('destroy');

            Route::get('/{memo}/preview', [MemoController::class, 'preview'])
                ->middleware('panel:memos')
                ->name('preview');

            Route::get('/{memo}/print', [MemoController::class, 'print'])
                ->name('print');

            Route::get('/{memo}/download', [MemoController::class, 'download'])
                ->name('download');

            Route::get('/{memo}/approved-document', [MemoController::class, 'approvedDocument'])
                ->name('approved-document');

            Route::post('/{memo}/approve', [WorkflowActionController::class, 'approve'])
                ->middleware('panel:workflow')
                ->name('approve');

            Route::post('/{memo}/return', [WorkflowActionController::class, 'returnMemo'])
                ->middleware('panel:workflow')
                ->name('return');

            Route::post('/{memo}/reject', [WorkflowActionController::class, 'reject'])
                ->middleware('panel:workflow')
                ->name('reject');

            Route::post('/{memo}/pending-funds', [WorkflowActionController::class, 'pendingFunds'])
                ->middleware('panel:workflow')
                ->name('pending-funds');

            Route::post('/{memo}/delegate', [WorkflowActionController::class, 'delegate'])
                ->middleware('panel:workflow')
                ->name('delegate');

            Route::post('/{memo}/submit-processing', [WorkflowActionController::class, 'submitProcessing'])
                ->middleware('panel:memos')
                ->name('submit-processing');

            Route::post('/{memo}/resubmit', [WorkflowActionController::class, 'resubmit'])
                ->middleware('panel:memos')
                ->name('resubmit');

            Route::post('/{memo}/attachments', [AttachmentController::class, 'store'])
                ->name('attachments.store');

            Route::get('/claims/route-distance', [ClaimScheduleController::class, 'routeDistance'])
                ->middleware('panel:memos')
                ->name('claims.route-distance');

            Route::get('/{memo}/requisition', [PurchaseRequisitionController::class, 'showForMemo'])
                ->middleware('panel:memos')
                ->name('requisitions.show');

            Route::post('/{memo}/requisition/items', [PurchaseRequisitionController::class, 'storeItem'])
                ->middleware('panel:memos')
                ->name('requisitions.items.store');

            Route::delete('/{memo}/requisition/items/{item}', [PurchaseRequisitionController::class, 'destroyItem'])
                ->middleware('panel:memos')
                ->name('requisitions.items.destroy');

            Route::get('/{memo}/requisition/print', [PurchaseRequisitionController::class, 'print'])
                ->middleware('panel:memos')
                ->name('requisitions.print');

            Route::get('/{memo}/requisition/download', [PurchaseRequisitionController::class, 'download'])
                ->middleware('panel:memos')
                ->name('requisitions.download');

            Route::post('/{memo}/requisition/submit', [PurchaseRequisitionController::class, 'submit'])
                ->middleware('panel:memos')
                ->name('requisitions.submit');

            Route::post('/{memo}/requisition/classify', [PurchaseRequisitionController::class, 'classify'])
                ->middleware('panel:memos')
                ->name('requisitions.classify');

            Route::post('/{memo}/requisition/egp-complete', [PurchaseRequisitionController::class, 'completeEgpEvaluation'])
                ->middleware('panel:memos')
                ->name('requisitions.egp-complete');

            Route::post('/{memo}/requisition/documents', [PurchaseRequisitionController::class, 'storeDocument'])
                ->middleware('panel:memos')
                ->name('requisitions.documents.store');

            Route::post('/{memo}/requisition/purchase-order', [PurchaseRequisitionController::class, 'storePurchaseOrder'])
                ->middleware('panel:memos')
                ->name('requisitions.purchase-order.store');

            Route::get('/{memo}/requisition/purchase-order/print', [PurchaseRequisitionController::class, 'printPurchaseOrder'])
                ->middleware('panel:memos')
                ->name('requisitions.purchase-order.print');

            Route::get('/{memo}/requisition/purchase-order/download', [PurchaseRequisitionController::class, 'downloadPurchaseOrder'])
                ->middleware('panel:memos')
                ->name('requisitions.purchase-order.download');

            Route::get('/{memo}/claims', [ClaimScheduleController::class, 'show'])
                ->middleware('panel:memos')
                ->name('claims.show');

            Route::get('/{memo}/claims/print', [ClaimScheduleController::class, 'print'])
                ->middleware('panel:memos')
                ->name('claims.print');

            Route::get('/{memo}/claims/download', [ClaimScheduleController::class, 'download'])
                ->middleware('panel:memos')
                ->name('claims.download');

            Route::post('/{memo}/claims/submit', [ClaimScheduleController::class, 'submit'])
                ->middleware('panel:memos')
                ->name('claims.submit');

            Route::post('/{memo}/claims/items', [ClaimScheduleController::class, 'storeItem'])
                ->middleware('panel:memos')
                ->name('claims.items.store');

            Route::post('/{memo}/claims/employees', [ClaimScheduleController::class, 'storeEmployee'])
                ->middleware('panel:memos')
                ->name('claims.employees.store');

            Route::post('/{memo}/claims/beneficiaries', [ClaimScheduleController::class, 'storeBeneficiary'])
                ->middleware('panel:memos')
                ->name('claims.beneficiaries.store');

            Route::delete('/{memo}/claims/items/{item}', [ClaimScheduleController::class, 'destroyItem'])
                ->middleware('panel:memos')
                ->name('claims.items.destroy');

            Route::get('/{memo}/claims/export', [ClaimScheduleController::class, 'exportCsv'])
                ->middleware('panel:memos')
                ->name('claims.export');

            Route::get('/{memo}/claims/payment-schedule.csv', [ClaimScheduleController::class, 'downloadPaymentScheduleCsv'])
                ->middleware('panel:memos')
                ->name('claims.payment-schedule.csv');

            Route::get('/{id}', [MemoController::class, 'show'])
                ->middleware('panel:memos')
                ->name('show');
        });
    /*
    |--------------------------------------------------------------------------
    | Attachments
    |--------------------------------------------------------------------------
    */
    Route::prefix('attachments')
        ->name('attachments.')
        ->group(function () {

            Route::get('/{attachment}/view', [AttachmentController::class, 'view'])
                ->name('view');

            Route::get('/{attachment}/download', [AttachmentController::class, 'download'])
                ->name('download');

            Route::delete('/{attachment}', [AttachmentController::class, 'destroy'])
                ->name('destroy');
        });
});

require __DIR__ . '/auth.php';
