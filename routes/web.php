<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\ProcurementController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Providers\RouteServiceProvider;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ReportController;
use App\Models\Company;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\RequisitionController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/test-sage', function () {
    try {
        DB::connection()->getPdo();
        return "Connected!";
    } catch (\Exception $e) {
        return $e->getMessage();
    }
});

Route::get('/test-sage', function () {
    try {
        DB::connection('sage')->getPdo();
        return "Connected to Sage!";
    } catch (\Exception $e) {
        return $e->getMessage();
    }
});

Route::get('/', function () {
    if (Auth::check()) {
        return redirect(RouteServiceProvider::HOME);
    }

    $companies = Company::all();

    return view('auth.figma', compact('companies'));
});


Route::get('/req', function () {
    return view('welcome');
});

Route::get('/stark', function () {
    return view('stark');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

     Route::post('/check-executive', [CompanyController::class, 'checkExecutive'])->name('check-executive');
     Route::middleware('auth')->group(function () {
     Route::get('/profile/{id}', [ProfileController::class, 'edit'])->name('profile.edit');
     Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
     Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
     Route::get('/home', [UserController::class, 'home'])->name('home');
     Route::post('/executivehome/store', [UserController::class, 'executivehome'])->name('executivehome.store');

     //Users Routes
     Route::get('/users/parameters', [UserController::class, 'parameters'])->name('users.parameters');
     Route::get('/users/index', [UserController::class, 'index'])->name('users.index');
     Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
     Route::post('/users/store', [UserController::class, 'store'])->name('users.store');
     Route::get('/users/show', [UserController::class, 'show'])->name('users.show');
     Route::get('/users/fetchData', [UserController::class, 'fetchData'])->name('users.fetchData');
     Route::post('/users/userRole', [UserController::class, 'userRole'])->name('users.userRole');
     Route::post('/users/{id}/impersonate', [UserController::class, 'impersonate'])->name('users.impersonate');
     Route::post('/users/stop-impersonating', [UserController::class, 'stopImpersonating'])->name('users.stopImpersonating');
     Route::get('/users/{id}/delete', [UserController::class, 'userdelete'])->name('user.delete');
     Route::get('/users/{id}/edit', [UserController::class, 'useredit'])->name('edit.delete');
     Route::get('/users/{id}/unlock', [UserController::class, 'userunlock'])->name('edit.unlock');
     Route::put('/users/{id}/update', [UserController::class, 'update'])->name('user.update');

     //Company
     Route::get('/companies/index', [CompanyController::class, 'companyindex'])->name('companies.index');
     Route::get('/companies/create', [UserController::class, 'companycreate'])->name('companies.create');
     Route::post('/companies/store', [CompanyController::class, 'store'])->name('companies.store');
     Route::get('/company/{id}/delete', [CompanyController::class, 'companydelete'])->name('company.delete');
     Route::get('/company/{id}/edit', [CompanyController::class, 'companyedit'])->name('company.edit');
     Route::get('/company/{id}/configure', [CompanyController::class, 'configure'])->name('company.configure');
     Route::get('/company/{id}/manageReports', [CompanyController::class, 'manageReports'])->name('company.manageReports');
     Route::put('/company/{id}/update', [CompanyController::class, 'companyUpdate'])->name('company.update');

     Route::get('/users/index', [UserController::class, 'index'])->name('users.index');
     Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
     Route::post('/users/store', [UserController::class, 'store'])->name('users.store');
       
     //Executive
     Route::get('/executives/index', [CompanyController::class, 'executivesindex'])->name('executives.index');
     Route::get('/executives/create', [CompanyController::class, 'executivescreate'])->name('executives.create');
     Route::post('/executives/store', [CompanyController::class, 'executivesstore'])->name('executives.store');
     Route::get('/executives/{id}/delete', [CompanyController::class, 'executivedelete'])->name('executives.delete');
     Route::get('/executives/{id}/edit', [CompanyController::class, 'executiveedit'])->name('executives.edit');
     Route::put('/executives/{id}/update', [CompanyController::class, 'update'])->name('executives.update');
     


     //Master Pages
     Route::get('/master/manageRole', [MasterController::class, 'manageRole'])->name('master.manageRole');
     Route::get('/master/manageRole', [MasterController::class, 'manageRole'])->name('master.manageRole');
     Route::post('/userrole/store', [UserController::class, 'userrolestore'])->name('userrole.store');
     Route::get('/manageRole/{id}/editrole', [MasterController::class, 'editrole'])->name('editrole');
     Route::get('/manageRole/{id}/delete', [MasterController::class, 'delete'])->name('delete');
     Route::get('/bankaccount/{id}/delete', [MasterController::class, 'bankaccountdelete'])->name('bankaccount.delete');
     Route::get('/department/{id}/delete', [MasterController::class, 'departmentdelete'])->name('department.delete');
     Route::get('/department/{id}/edit', [MasterController::class, 'departmentedit'])->name('department.edit');
     Route::get('/bankaccount/{id}/edit', [MasterController::class, 'bankaccountedit'])->name('bankaccount.edit');
     Route::put('/bankaccount/{id}/update', [MasterController::class, 'bankaccountupdate'])->name('bankaccount.update');
     Route::put('/role/update/{id}', [MasterController::class, 'update'])->name('roleUpdate');
     Route::get('/master/banks', [MasterController::class, 'banks'])->name('master.banks');
     Route::get('/master/bankAccount', [MasterController::class, 'bankAccount'])->name('master.bankAccount');
     Route::post('/banks/store', [MasterController::class, 'banksStore'])->name('banks.store');
     Route::post('/department/store', [MasterController::class, 'departmentStore'])->name('department.store');
     Route::put('/department/{id}/update', [MasterController::class, 'departmentUpdate'])->name('department.update');
     Route::post('/bankaccount/store', [MasterController::class, 'bankaccountStore'])->name('bankaccount.store');
     Route::get('/master/departments', [MasterController::class, 'department'])->name('master.department');
     Route::get('/master/gls', [MasterController::class, 'gls'])->name('master.gls.index');
     Route::post('/master/gls', [MasterController::class, 'glStore'])->name('master.gls.store');
     Route::put('/master/gls/{id}', [MasterController::class, 'glUpdate'])->name('master.gls.update');
     Route::delete('/master/gls/{id}', [MasterController::class, 'glDestroy'])->name('master.gls.destroy');


     //Procurement
     Route::get('/procurement/createrequisition', [ProcurementController::class, 'createrequisition'])->name('procurement.createrequisition');
     Route::get('/procurement/indexrequisition', [ProcurementController::class, 'indexrequisition'])->name('procurement.indexrequisition');
     Route::get('/procurement/myrequisition', [ProcurementController::class, 'myrequisition'])->name('procurement.myrequisition');
     Route::post('/requisition/store', [ProcurementController::class, 'requisitionstore'])->name('procurement.requisitionstore');
     Route::put('/procurement/{id}/approve', [ProcurementController::class, 'requisitionapproval'])->name('procurement.requisitionapproval');
     Route::get('/procurement/{id}/logs', [ProcurementController::class, 'logs'])->name('procurement.logs');
     Route::put('/procurement/{id}/rejection', [ProcurementController::class, 'requisitionrejection'])->name('procurement.rejection');
     Route::put('/procurement/{id}/sendbackrequistion', [ProcurementController::class, 'sendbackrequistion'])->name('procurement.sendbackrequistion');
     Route::get('/procurement/indexpurchaseorder', [ProcurementController::class, 'indexpurchaseorder'])->name('procurement.indexpurchaseorder');
     Route::get('/procurement/mypurchaseorder', [ProcurementController::class, 'mypurchaseorder'])->name('procurement.mypurchaseorder');
     Route::get('/procurement/managepurchaseorder', [ProcurementController::class, 'managepurchaseorder'])->name('procurement.managepurchaseorder');
     Route::get('/procurement/{id}/purchaseorder', [ProcurementController::class, 'purchaseorder'])->name('procurement.purchaseorder');
     Route::post('/procurement/purchaseorderrelease', [ProcurementController::class, 'purchaseorderrelease'])->name('purchaseorder.release');
     Route::post('/procurement/downloadrequisitions', [ProcurementController::class, 'downloadrequisitions'])->name('procurement.downloadrequisitions');
     Route::post('/procurement/downloadpurchaseorder', [ProcurementController::class, 'downloadpurchaseorder'])->name('procurement.downloadpurchaseorder');
     Route::get('/procurement/{id}/viewrequisition', [ProcurementController::class, 'viewrequisition'])->name('procurement.viewrequisition');
     Route::get('/procurement/{id}/download', [ProcurementController::class, 'generateAndMergePDFs'])->name('procurement.download');
     Route::get('/procurement/{id}/editrequisition', [ProcurementController::class, 'editrequisition'])->name('procurement.editrequisition');
       Route::get('/frequisition/{id}/void', [ProcurementController::class, 'void'])->name('procurement.void');
        Route::get('/frequisition/{id}/removeDocument', [ProcurementController::class, 'removeDocument'])->name('procurement.removeDocument');
     Route::put('/procurement/{id}/updaterequisition', [ProcurementController::class, 'updaterequisition'])->name('procurement.updaterequisition');
     Route::put('/purchaseorder/update/{id}', [ProcurementController::class, 'updatepurchaseorder'])->name('procurement.updatepurchaseorder');
     Route::get('/procurement/{id}/viewpurchaseorder', [ProcurementController::class, 'viewpurchaseorder'])->name('procurement.viewpurchaseorder');
     Route::get('/procurement/{id}/accept', [ProcurementController::class, 'approvepurchaseorder'])->name('procurement.approvepurchaseorder');
     Route::put('/procurement/{id}/bankAccount', [ProcurementController::class, 'approvepurchaseorderbankAccount'])->name('procurement.bankAccount');
     Route::put('/procurement/{id}/reject', [ProcurementController::class, 'rejectpurchaseorder'])->name('procurement.rejectpurchaseorder');
     Route::put('/procurement/{id}/pop', [ProcurementController::class, 'pop'])->name('procurement.pop');
      Route::put('/procurement/{id}/reqPop', [ProcurementController::class, 'reqPop'])->name('procurement.reqPop');
     Route::get('/procurement/{id}/paymentRelease', [ProcurementController::class, 'paymentRelease'])->name('procurement.paymentRelease');
      Route::get('/procurement/{id}/view', [ProcurementController::class, 'view'])->name('procurement.view');
     Route::put('/procurement/{id}/sendback', [ProcurementController::class, 'sendbackpurchaseorder'])->name('procurement.sendbackpurchaseorder');
     Route::get('/procurement/createVendor', [ProcurementController::class, 'createVendor'])->name('procurement.createVendor');
     Route::get('/procureprorequisition/{id}/view', [ReportController::class, 'procureprorequisition'])->name('procurement.procureprorequisition');
     Route::get('/procurepropurchaseorder/{id}/view', [ReportController::class, 'procurepropurchaseorder'])->name('procurement.procurepropurchaseorder');



     //Reports
     Route::get('/reports/requisitionreport', [ReportController::class, 'requisitionreport'])->name('reports.requisitionreport');
     Route::get('/reports/requisitionreport/{id}/download', [ReportController::class, 'downloadRequisitionPdf'])->name('reports.requisitionreport.download');
     Route::get('/reports/filteredrequisitionreport', [ReportController::class, 'requisitionfiltered'])->name('requisition.filtered');
     Route::get('/reports/filteredrequisitionsummaryreport', [ReportController::class, 'requisitionsummaryfiltered'])->name('requisitionsummary.filtered');
     Route::post('/procurement/filter', [ProcurementController::class, 'requisitionfilter'])->name('requisition.filter');
     Route::post('/procurement/purhcasefilter', [ProcurementController::class, 'purchaseorderfilter'])->name('purchaseorder.filter');
     Route::post('/reports/filteredpurchaseorderreport', [ReportController::class, 'purchaseorderfiltered'])->name('purchaseorder.filtered');
     Route::get('/reports/filteredpurchaseordsummaryerreport', [ReportController::class, 'purchaseordersummaryfiltered'])->name('purchaseordersummary.filtered');
     Route::get('/reports/purchaseorderreport', [ReportController::class, 'purchaseorderreport'])->name('reports.purchaseorderreport');
     Route::get('/reports/purchaseorderreport/{id}/download', [ReportController::class, 'downloadPurchaseOrderPdf'])->name('reports.purchaseorderreport.download');
     Route::get('/reports/albarak', [ReportController::class, 'albarak'])->name('reports.albarak');
     Route::get('/reports/fnb', [ReportController::class, 'fnb'])->name('reports.fnb');
     Route::get('/reports/standardbank', [ReportController::class, 'standardbank'])->name('reports.standardbank');
     Route::get('/reports/requisitions/fnb', [ReportController::class, 'fnbRequisitions'])->name('reports.requisitions.fnb');
     Route::get('/reports/requisitions/albaraka', [ReportController::class, 'albarakaRequisitions'])->name('reports.requisitions.albaraka');
     Route::get('/reports/requisitions/standardbank', [ReportController::class, 'standardBankRequisitions'])->name('reports.requisitions.standardbank');
     Route::post('/reports/bank/{type}/{bank}/clear', [ReportController::class, 'clearBankReport'])->name('reports.bank.clear');
     Route::get('/reports/waitingpurchaseorder', [ReportController::class, 'waitingpurchaseorder'])->name('reports.waitingpurchaseorder');


     Route::prefix('vendors')->group(function () {
        Route::get('/create', [VendorController::class, 'create']);
        Route::post('/store', [VendorController::class, 'store']);
        Route::get('/banking', [VendorController::class, 'bankingForm']);
        Route::post('/store-banking', [VendorController::class, 'storeBanking']);
        Route::get('/index', [VendorController::class, 'index']);
           Route::get('/myrequest', [VendorController::class, 'myrequest'])->name('vendors.myrequest');
    });
    
    Route::get('/vendors/view/{id}', [VendorController::class, 'show']);
    Route::get('/vendors/delete/{id}', [VendorController::class, 'delete']);
    Route::get('/vendors/edit/{id}', [VendorController::class, 'edit']);
    Route::put('/vendors/update/{id}', [VendorController::class, 'update']);

    Route::get('/vendors/approval', [VendorController::class, 'showApprovalPage'])->name('vendors.approval');
    Route::post('/vendors/approval/{id}', [VendorController::class, 'handleApprovalAction'])->name('vendors.approvalAction');
    Route::get('/vendors/approval/details/{id}', [VendorController::class, 'showApprovalDetails'])->name('vendors.approval.details');
    Route::get('/vendors/approval/view/{id}', [VendorController::class, 'viewApprovalDetails'])->name('vendors.approval.view');
    Route::post('/vendors/approval/{id}', [VendorController::class, 'handleApprovalAction'])->name('vendors.approvalAction');



// Vendor Types
Route::prefix('vendor-types')->name('vendor-types.')->group(function () {
    Route::get('/', [VendorController::class, 'vendorTypeIndex'])->name('index');
    Route::post('/store', [VendorController::class, 'vendorTypeStore'])->name('store');
    Route::get('/{id}/edit', [VendorController::class, 'vendorTypeEdit'])->name('edit');
   
});

    Route::get('vendor-types/delete/{id}', [VendorController::class, 'vendorTypeDestroy'])->name('destroy');
    Route::put('vendortype/update/{id}', [VendorController::class, 'vendorTypeUpdate'])->name('update');
    Route::prefix('classifications')->group(function () {
    Route::get('/create', [VendorController::class, 'createClassification'])->name('classifications.create');
    Route::post('/store', [VendorController::class, 'storeClassification'])->name('classifications.store');
    Route::get('/{id}/edit', [VendorController::class, 'editClassification'])->name('classifications.edit');
    Route::put('/{id}/update', [VendorController::class, 'updateClassification'])->name('classifications.update');
    Route::delete('/{id}', [VendorController::class, 'deleteClassification'])->name('classifications.destroy');

});


    Route::get('banks/{id}/edit', [MasterController::class, 'bankEdit'])->name('bank.edit');
    Route::put('banks/{id}/update', [MasterController::class, 'bankUpdate'])->name('bank.update');
    Route::get('banks/{id}/delete', [MasterController::class, 'bankDelete'])->name('bank.delete');


Route::get('/form/configure', [RequisitionController::class, 'configureForm'])->name('form.configure');
Route::post('/form/configure', [RequisitionController::class, 'storeFormConfiguration'])->name('form.configure.store');


Route::get('/reports/create', [ReportController::class, 'create'])->name('reports.create');
// Route::get('/reports/spendoverview', [ReportController::class, 'spendoverview'])->name('reports.spendoverviewreport');
Route::get('/reports/procureprorequisition', [ReportController::class, 'procurepro_requisition'])->name('reports.procureprorequisition');
Route::get('/reports/procurepropurchaseorder', [ReportController::class, 'procurepro_purchaseorder'])->name('reports.procurepropurchaseorder');
Route::post('/reports', [ReportController::class, 'store'])->name('reports.store');
Route::post('/filter', [ReportController::class, 'filter'])->name('filter.route');
Route::post('/custom_report/remove', [ReportController::class, 'custom_report_remove'])->name('custom_report.remove');
Route::get('/reports/{id}', [ReportController::class, 'show'])->name('reports.show');
Route::get('/itemizedreports/{id}', [ReportController::class, 'showitemized'])->name('reports.showitemized');
Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
Route::get('/itemizedreports', [ReportController::class, 'itemizedindex'])->name('itemizedreports.index');


Route::get('/dashboard/procurement', [ReportController::class, 'spendoverview'])
->name('procurement.dashboard');


Route::get('/api/dashboard/procurement', [ReportController::class, 'batchedData'])
->name('api.procurement.dashboard');

Route::delete('/reports/destroy/{id}', [ReportController::class, 'destroy'])->name('reports.destroy');

//Route::get('/requisition/create', [RequisitionController::class, 'createRequisition'])->name('requisition.create');
//Route::post('/requisition/store', [RequisitionController::class, 'storeRequisition'])->name('requisition.store');

});

require __DIR__.'/auth.php';
