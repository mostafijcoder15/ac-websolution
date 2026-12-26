<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ClientRegistrationController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\ServiceCategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PurchaseVoucherController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\BankBranchController;
use App\Http\Controllers\BankController;
use App\Http\Controllers\SalesController;
use App\Http\Controllers\ChartOfAccountController;
use App\Http\Controllers\JournalEntryController;
use App\Http\Controllers\ContraVoucherController;
use App\Http\Controllers\LedgerReportController;
use App\Http\Controllers\TrialBalanceController;
use App\Http\Controllers\ProfitLossController;
use App\Http\Controllers\BalanceSheetController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\InvestorController;
use App\Http\Controllers\MicrofinanceInstituteController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ClientStatementController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DesignationController;
use App\Http\Controllers\SalaryGradeController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PfPolicyController;
use App\Http\Controllers\PayrollReportController;
use App\Http\Controllers\InvoiceServiceReportController;
use App\Http\Controllers\ServiceReportController;
use App\Http\Controllers\RemittanceReportController;
use App\Http\Controllers\DomainHostingManagementController;
use App\Http\Controllers\FreelancerController;


Route::middleware(['auth', 'verified'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    //Client

    Route::get('/client-list', [ClientRegistrationController::class, 'index'])->name('client');
    Route::get('/client/create', [ClientRegistrationController::class, 'create'])->name('client.create');
    Route::post('/client/store', [ClientRegistrationController::class, 'store'])->name('client.store');
    Route::get('/client/edit/{id}', [ClientRegistrationController::class, 'edit'])->name('client.edit');
    Route::match(['put', 'post'],'/client/update/{id}', [ClientRegistrationController::class, 'update'])->name('client.update');
    Route::delete('/client/delete/{id}', [ClientRegistrationController::class, 'destroy'])->name('client.delete');

    // Service category

    Route::get('/category', [ServiceCategoryController::class, 'index'])->name('service_category');
    Route::get('/category/create', [ServiceCategoryController::class, 'create'])->name('service_category.create');
    Route::post('/category/store', [ServiceCategoryController::class, 'store'])->name('service_category.store');
    Route::match(['put', 'post'],'/category/update/{id}', [ServiceCategoryController::class, 'update'])->name('sservice_category.update');
    Route::delete('/category/delete/{id}', [ServiceCategoryController::class, 'destroy'])->name('service_category.delete');
    Route::post('/category/toggle-status/{id}', [ServiceCategoryController::class, 'serviceStatus'])
    ->name('service_category.toggle-status');


    // Service

    Route::get('/items', [ServiceController::class, 'index'])->name('services');
    Route::get('/items/create', [ServiceController::class, 'create'])->name('services.create');
    Route::post('/items/store', [ServiceController::class, 'store'])->name('services.store');
    Route::match(['put', 'post'],'/items/update/{id}', [ServiceController::class, 'update'])->name('services.update');
    Route::delete('/items/delete/{id}', [ServiceController::class, 'destroy'])->name('services.delete');

    //vendor
    Route::get('/vendor', [VendorController::class, 'index'])->name('vendor');
    Route::get('/vendor/create', [VendorController::class, 'create'])->name('vendor.create');
    Route::post('/vendor/store', [VendorController::class, 'store'])->name('vendor.store');
    Route::match(['put', 'post'],'/vendor/update/{id}', [VendorController::class, 'update'])->name('vendor.update');
    Route::delete('/vendor/delete/{id}', [VendorController::class, 'destroy'])->name('vendor.delete');
    Route::post('/vendor/toggle-status/{id}', [VendorController::class, 'vendorStatus'])
    ->name('vendor.toggle-status');

    // Purchase
    Route::prefix('purchase')->group(function() {
        Route::get('/', [PurchaseVoucherController::class, 'index'])->name('purchase');
        Route::get('/list-pdf', [PurchaseVoucherController::class, 'downloadListPdf'])->name('purchase.list-pdf');
        Route::get('/create', [PurchaseVoucherController::class, 'create'])->name('purchase.create');
        Route::get('/edit/{id}', [PurchaseVoucherController::class, 'edit'])->name('purchase.edit');
        Route::get('/show/{id}', [PurchaseVoucherController::class, 'show'])->name('purchase.show');
        Route::get('/details-pdf/{id}', [PurchaseVoucherController::class, 'downloadDetailsPdf'])->name('purchase.details-pdf');
        Route::post('/store', [PurchaseVoucherController::class, 'store'])->name('purchase.store');
        Route::match(['put', 'post'],'/update/{id}', [PurchaseVoucherController::class, 'update'])->name('purchase.update');
        Route::delete('/delete/{id}', [PurchaseVoucherController::class, 'destroy'])->name('purchase.delete');
        Route::post('/vendor-store', [PurchaseVoucherController::class, 'vendorStore'])->name('purchase-vendor.store');
    });


    // Sales
    Route::prefix('sales')->group(function() {
        Route::get('/', [SalesController::class, 'index'])->name('sales');
        Route::get('/create', [SalesController::class, 'create'])->name('sales.create');
        Route::post('/store', [SalesController::class, 'store'])->name('sales.store');
        Route::get('/edit/{id}', [SalesController::class, 'edit'])->name('sales.edit');
        Route::get('/show/{id}', [SalesController::class, 'show'])->name('sales.show');
        Route::match(['put', 'post'],'/update/{id}', [SalesController::class, 'update'])->name('sales.update');
        Route::delete('/delete/{id}', [SalesController::class, 'destroy'])->name('sales.delete');

    });

    // Sales Invoice
    Route::prefix('invoice')->group(function() {
       Route::get('/', [InvoiceController::class, 'index'])->name('invoice');
       Route::get('/list-pdf', [InvoiceController::class, 'downloadListPdf'])->name('invoice.list-pdf');
       Route::get('/create', [InvoiceController::class, 'create'])->name('invoice.create');
       Route::post('/store', [InvoiceController::class, 'store'])->name('invoice.store');
       Route::get('/edit/{id}', [InvoiceController::class, 'edit'])->name('invoice.edit');
       Route::get('/show/{id}', [InvoiceController::class, 'show'])->name('invoice.show');
       Route::match(['put', 'post'],'/update/{id}', [InvoiceController::class, 'update'])->name('invoice.update');
       Route::delete('/delete/{id}', [InvoiceController::class, 'destroy'])->name('invoice.delete');
       Route::get('/approve/{id}', [InvoiceController::class, 'approvePage'])->name('invoice.approve-page');
       Route::post('/approve/{id}', [InvoiceController::class, 'approveStore'])->name('invoice.approve');
       Route::get('/pdf/{id}', [InvoiceController::class, 'downloadPdf']);

    });

    // Invoice Wise Service Item Report (outside invoice prefix)
    Route::get('/invoice-wise-service-report', [InvoiceServiceReportController::class, 'index'])->name('invoice-wise-service-report');
    Route::get('/invoice-wise-service-report/pdf', [InvoiceServiceReportController::class, 'downloadPdf'])->name('invoice-wise-service-report.pdf');

    Route::prefix('payment')->group(function () {
        Route::get('/', [PaymentController::class, 'index'])->name('index');
        Route::get('/create/{invoiceId}', [PaymentController::class, 'createPayment'])->name('create');
        Route::post('/store', [PaymentController::class, 'store'])->name('store');
        Route::get('/show/{id}', [PaymentController::class, 'show'])->name('show');
        Route::get('/edit/{id}', [PaymentController::class, 'editPayment'])->name('edit');
        Route::put('/update/{id}', [PaymentController::class, 'update'])->name('update');
        Route::delete('/delete/{id}', [PaymentController::class, 'destroy'])->name('destroy');
    });



    Route::get('/client-outstanding', [ClientStatementController::class, 'index'])->name('clientOutstanding');
    Route::get('/client-outstanding/pdf', [ClientStatementController::class, 'downloadPdf'])->name('client-outstanding.pdf');
    Route::get('/client-statement/{client}', [ClientStatementController::class, 'show'])->name('clientStatement');
    Route::match(['put', 'post'],'/client-statement/update/{id}', [ClientStatementController::class, 'updateClient'])->name('client-statement.update');
    Route::put('/client-statement/{client}/update-note', [ClientStatementController::class, 'updateNote'])
    ->name('client-statement.update-note');
    Route::get('/client-statement/{client}/invoices-pdf', [ClientStatementController::class, 'downloadInvoicesPdf'])
    ->name('client-statement.invoices-pdf');
    //Route::get('/pdf/{id}', [ClientStatementController::class, 'downloadPdf']);

    // Service Report (category / item sales summary — outside invoice)
    Route::get('/service-report', [ServiceReportController::class, 'index'])->name('service-report');
    Route::get('/service-report/pdf', [ServiceReportController::class, 'downloadPdf'])->name('service-report.pdf');

    // Remittance Report (Remittance receipts: Bank vs Mobile Wallet channel)
    Route::get('/remittance-report', [RemittanceReportController::class, 'index'])->name('remittance-report');
    Route::get('/remittance-report/pdf', [RemittanceReportController::class, 'downloadPdf'])->name('remittance-report.pdf');

    // Domain & Hosting Management
    Route::prefix('domain-hosting')->name('domain-hosting.')->group(function () {
        Route::get('/', [DomainHostingManagementController::class, 'index'])->name('index');
        Route::get('/pdf', [DomainHostingManagementController::class, 'downloadPdf'])->name('pdf');
        Route::get('/create', [DomainHostingManagementController::class, 'create'])->name('create');
        Route::post('/', [DomainHostingManagementController::class, 'store'])->name('store');
        Route::post('/{domainHostingManagement}/email', [DomainHostingManagementController::class, 'sendEmail'])->name('email');
        Route::get('/{domainHostingManagement}/email-logs', [DomainHostingManagementController::class, 'emailLogs'])->name('email-logs');
        Route::get('/{domainHostingManagement}/edit', [DomainHostingManagementController::class, 'edit'])->name('edit');
        Route::put('/{domainHostingManagement}', [DomainHostingManagementController::class, 'update'])->name('update');
        Route::delete('/{domainHostingManagement}', [DomainHostingManagementController::class, 'destroy'])->name('destroy');
    });






    //Branch
    Route::get('/bank-branch', [BankBranchController::class, 'index'])->name('branch');
    Route::get('/bank-branch/create', [BankBranchController::class, 'create'])->name('branch.create');
    Route::post('/bank-branch/store', [BankBranchController::class, 'store'])->name('branch.store');
    Route::match(['put', 'post'],'/bank-branch/update/{id}', [BankBranchController::class, 'update'])->name('branch.update');
    Route::delete('/bank-branch/delete/{id}', [BankBranchController::class, 'destroy'])->name('branch.delete');
    Route::post('/bank-branch/toggle-status/{id}', [BankBranchController::class, 'branchSetupStatus'])
    ->name('branch.toggle-status');

    //Bank
    Route::get('/bank', [BankController::class, 'index'])->name('bank');
    Route::post('/bank/store', [BankController::class, 'store'])->name('bank.store');
    Route::match(['put', 'post'],'/bank/update/{id}', [BankController::class, 'update'])->name('bank.update');
    Route::delete('/bank/delete/{id}', [BankController::class, 'destroy'])->name('bank.delete');
    Route::post('/bank/toggle-status/{id}', [BankController::class, 'bankSetupStatus'])
    ->name('bankp.toggle-status');

    // Mobile Banking
    Route::post('/mobile-bank/store', [BankController::class, 'mobileBankStore'])->name('mbank.store');
    Route::match(['put', 'post'],'/mobile-bank/update/{id}', [BankController::class, 'mobileBankUpdate'])->name('mbank.update');

    // Mobile Accounting
    Route::post('/mobile-account/store', [BankBranchController::class, 'mobileAccountStore'])->name('mbranch.store');
    Route::match(['put', 'post'],'/mobile-account/update/{id}', [BankBranchController::class, 'mobileAccountUpdate'])->name('mbranch.update');


    // Loan Setup
    Route::get('/loan', [LoanController::class, 'index'])->name('loan');
    Route::post('/loan/store', [LoanController::class, 'store'])->name('loan.store');
    Route::match(['put', 'post'],'/loan/update/{id}', [LoanController::class, 'update'])->name('loan.update');
    Route::delete('/loan/delete/{id}', [LoanController::class, 'destroy'])->name('loan.delete');
    Route::post('/loan/toggle-status/{id}', [LoanController::class, 'loanSetupStatus'])
    ->name('loan.toggle-status');

    //Inventor
    Route::get('/investor', [InvestorController::class, 'index'])->name('investor');
    Route::post('/investor/store', [InvestorController::class, 'store'])->name('investor.store');
    Route::match(['put', 'post'],'/investor/update/{id}', [InvestorController::class, 'update'])->name('investor.update');
    Route::delete('/investor/delete/{id}', [InvestorController::class, 'destroy'])->name('investor.delete');
    Route::post('/investor/toggle-status/{id}', [InvestorController::class, 'investorSetupStatus'])
    ->name('investor.toggle-status');

    //Inventor
    Route::get('/microfinance-institute', [MicrofinanceInstituteController::class, 'index'])->name('microfinance');
    Route::post('/microfinance-institute/store', [MicrofinanceInstituteController::class, 'store'])->name('microfinance.store');
    Route::match(['put', 'post'],'/microfinance-institute/update/{id}', [MicrofinanceInstituteController::class, 'update'])->name('microfinance.update');
    Route::delete('/microfinance-institute/delete/{id}', [MicrofinanceInstituteController::class, 'destroy'])->name('microfinance.delete');
    Route::post('/microfinance-institute/toggle-status/{id}', [MicrofinanceInstituteController::class, 'microfinanceSetupStatus'])
    ->name('microfinance.toggle-status');



    Route::get('/membership', [MembershipController::class, 'index'])->name('membership');
    Route::get('/membership/profile/{slug}', [MembershipController::class, 'show'])->name('membership.profile');
    Route::get('/membership/edit/{id}', [MembershipController::class, 'edit'])->name('membership.edit');
    // web.php
    Route::match(['put', 'post'], '/membership/update/{id}', [MembershipController::class, 'update'])
    ->name('membership.update');
    Route::delete('/membership/delete/{id}', [MembershipController::class, 'destroy'])->name('membership.delete');

    Route::get('/districts/{division}', [MembershipController::class, 'getDistricts'])->name('districts.byDivision');
    Route::get('/thanas/{district}', [MembershipController::class, 'getThanas'])->name('thanas.byDistrict');
    Route::post('/membership/toggle-status/{id}', [MembershipController::class, 'toggleStatus'])
    ->name('membership.toggle-status');

    //User

    Route::get('/users', [UserController::class, 'index'])->name('users');
    Route::get('/user/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/user/store', [UserController::class, 'store'])->name('users.store');
    Route::get('/user/edit/{id}', [UserController::class, 'edit'])->name('users.edit');
    Route::match(['put', 'post'],'/user/update/{id}', [UserController::class, 'update'])->name('users.edit');
    Route::delete('/user/delete/{id}', [UserController::class, 'destroy'])->name('users.delete');
    Route::post('/users/toggle-status/{id}', [UserController::class, 'toggleStatus'])
    ->name('users.toggle-status');

    // change password
    Route::get('/change-password', [UserController::class, 'changePassword'])->name('change_password');
    Route::post('/update-password', [UserController::class, 'updatePassword'])
    ->name('updatePassword');


    // Account Section

    // Chart of Account entries

    Route::prefix('chart-of-accounts')->group(function() {
        // View all accounts
        Route::get('/', [ChartOfAccountController::class, 'index'])->name('chart_of_accounts');
        // Store new account
        Route::post('/store', [ChartOfAccountController::class, 'store'])->name('chart_of_accounts.store');
        // Update account
        Route::match(['put', 'post'],'/update/{id}', [ChartOfAccountController::class, 'update'])->name('chart_of_accounts.update');
        // Delete account
        Route::delete('/delete/{id}', [ChartOfAccountController::class, 'destroy'])->name('chart_of_accounts.destroy');
        // Toggle Change
        Route::post('/toggle-status/{id}', [ChartOfAccountController::class, 'toggleStatus'])->name('chart_of_accounts.toggle-status');

    });



    // Journal Entries
    // View all journal entries
    Route::get('/journal-entries', [JournalEntryController::class, 'index'])->name('journal_entries');

    Route::get('/journal-entries/pdf', [JournalEntryController::class, 'downloadPdf'])->name('journal_entries.pdf');
    Route::get('/journal-entries/details-pdf/{id}', [JournalEntryController::class, 'downloadDetailsPdf'])->name('journal_entries.details-pdf');
    // Show create form
    Route::get('journal-entries/create', [JournalEntryController::class, 'create'])->name('journal_entries.create');
    // Store entry (POST)
    Route::post('journal-entries/store', [JournalEntryController::class, 'store'])->name('journal_entries.store');
    // Show single entry
    Route::get('/journal-entries/show/{id}', [JournalEntryController::class, 'show'])->name('journal_entries.show');
    // Edit journal entry
    Route::get('/journal-entries/edit/{id}', [JournalEntryController::class, 'edit'])->name('journal_entries.edit');
    // Update entry (PUT)
    Route::match(['put', 'post'],'/journal-entries/update/{id}', [JournalEntryController::class, 'update'])->name('journal_entries.update');
    // Delete entry
    Route::delete('journal-entries/delete/{id}', [JournalEntryController::class, 'destroy'])->name('journal_entries.destroy');


    // Contra Vouchers
    Route::get('/contra', [ContraVoucherController::class, 'index'])->name('contra');
    Route::get('/contra/pdf', [ContraVoucherController::class, 'downloadPdf'])->name('contra.pdf');
    Route::get('/contra/details-pdf/{id}', [ContraVoucherController::class, 'downloadDetailsPdf'])->name('contra.details-pdf');
    Route::get('/contra/create', [ContraVoucherController::class, 'create'])->name('contra.create');
    Route::post('/contra/store', [ContraVoucherController::class, 'store'])->name('contra.store');
    Route::get('/contra/show/{id}', [ContraVoucherController::class, 'show'])->name('contra.show');
    Route::get('/contra/edit/{id}', [ContraVoucherController::class, 'edit'])->name('contra.edit');
    Route::match(['put', 'post'], '/contra/update/{id}', [ContraVoucherController::class, 'update'])->name('contra.update');
    Route::delete('/contra/delete/{id}', [ContraVoucherController::class, 'destroy'])->name('contra.delete');


    // Account Reports
    Route::get('/reports/ledger', [LedgerReportController::class, 'index'])->name('ledger_report');
    Route::get('/reports/ledger/pdf', [LedgerReportController::class, 'downloadPdf'])->name('ledger_report.pdf');
    Route::get('/reports/trial-balance', [TrialBalanceController::class, 'index'])->name('trail_balance');
    Route::get('/reports/trial-balance/pdf', [TrialBalanceController::class, 'downloadPdf'])->name('trail_balance.pdf');
    Route::get('/reports/profit-loss', [ProfitLossController::class, 'index'])->name('profit_loss');
    Route::get('/reports/profit-loss/pdf', [ProfitLossController::class, 'downloadPdf'])->name('profit_loss.pdf');
    Route::get('/reports/balance-sheet', [BalanceSheetController::class, 'index'])->name('balance_sheet');


    Route::prefix('hr/department')
    ->name('hr.department.')
    ->group(function () {
        Route::get('/', [DepartmentController::class, 'index'])->name('index');
        Route::post('/store', [DepartmentController::class, 'store'])->name('store');
        Route::match(['put', 'post'], '/update/{id}', [DepartmentController::class, 'update'])->name('update');
        Route::delete('/delete/{id}', [DepartmentController::class, 'destroy'])->name('destroy');
        Route::post('/toggle-status/{id}', [DepartmentController::class, 'toggleStatus'])->name('toggle-status');
    });

    Route::prefix('hr/designation')
    ->name('hr.designation.')
    ->group(function () {
        Route::get('/', [DesignationController::class, 'index'])->name('index');
        Route::post('/store', [DesignationController::class, 'store'])->name('store');
        Route::match(['put', 'post'], '/update/{id}', [DesignationController::class, 'update'])->name('update');
        Route::delete('/delete/{id}', [DesignationController::class, 'destroy'])->name('destroy');
        Route::post('/toggle-status/{id}', [DesignationController::class, 'toggleStatus'])->name('toggle-status');
    });

    Route::prefix('hr/salary-grade')
    ->name('hr.salary-grade.')
    ->group(function () {
        Route::get('/', [SalaryGradeController::class, 'index'])->name('index');
        Route::post('/store', [SalaryGradeController::class, 'store'])->name('store');
        Route::match(['put', 'post'], '/update/{id}', [SalaryGradeController::class, 'update'])->name('update');
        Route::delete('/delete/{id}', [SalaryGradeController::class, 'destroy'])->name('destroy');
        Route::post('/toggle-status/{id}', [SalaryGradeController::class, 'toggleStatus'])->name('toggle-status');
    });

    Route::prefix('hr/employee')
    ->name('hr.employee.')
    ->group(function () {
        Route::get('/', [EmployeeController::class, 'index'])->name('index');
        Route::get('/create', [EmployeeController::class, 'create'])->name('create');
        Route::get('/edit/{id}', [EmployeeController::class, 'edit'])->name('edit');
        Route::get('/show/{id}', [EmployeeController::class, 'show'])->name('show');
        Route::post('/store', [EmployeeController::class, 'store'])->name('store');
        Route::match(['put', 'post'], '/update/{id}', [EmployeeController::class, 'update'])->name('update');
        Route::delete('/delete/{id}', [EmployeeController::class, 'destroy'])->name('destroy');
        Route::post('/toggle-status/{id}', [EmployeeController::class, 'toggleStatus'])->name('toggle-status');
    });

    // Provident Fund Policies
    Route::prefix('pf-policies')->name('pf-policies.')->group(function () {
        Route::get('/', [PfPolicyController::class, 'index'])->name('index');
        Route::post('/',[PfPolicyController::class, 'store'])->name('store');
        Route::put('/{id}',[PfPolicyController::class, 'update'])->name('update');
        Route::delete('/delete/{id}',[PfPolicyController::class, 'destroy'])->name('destroy');
        Route::post('/toggle-status/{id}',[PfPolicyController::class, 'toggleStatus'])->name('toggle-status');
    });


    Route::prefix('payroll')
    ->name('payroll.')
    ->group(function () {
        Route::get('/create', [PayrollController::class, 'create'])->name('create');
        Route::post('/generate',[PayrollController::class, 'generate'])->name('generate');
        Route::get('/detail/{detail}/payslip',[PayrollController::class, 'payslip'])->name('payslip');
        Route::get('/details/{detail}/pdf-payslip', [PayrollController::class, 'downloadPayslip'])
        ->name('payslip_pdf');
        Route::post('/detail/{detail}/pay',[PayrollController::class, 'pay'])->name('pay');

        // Dynamic routes
        Route::get('/',[PayrollController::class, 'index'])->name('index');
        Route::get('/{payroll}',[PayrollController::class, 'show'])->name('show');
        Route::get('/{payroll}/pdf',[PayrollController::class, 'downloadPayrollPdf'])->name('pdf');
        Route::post('/{payroll}/approve',[PayrollController::class, 'approve'])->name('approve');
        Route::post('/{payroll}/bulk-pay',[PayrollController::class, 'bulkPay'])->name('bulk-pay');

        Route::delete('/delete/{id}', [PayrollController::class, 'destroy'])->name('destroy');

        // Payroll Report

    });

    Route::get('/payroll-report', [PayrollReportController::class, 'index'])->name('payroll-report.report');
    Route::get('/payroll-report/tax-pdf', [PayrollReportController::class, 'downloadTaxPdf'])->name('payroll-report.tax-pdf');
    Route::get('/payroll-report/employee/{employeeId}/tax-pdf', [PayrollReportController::class, 'downloadEmployeeTaxPdf'])->name('payroll-report.employee-tax-pdf');
    Route::get('/payroll-report/pf-pdf', [PayrollReportController::class, 'downloadPfPdf'])->name('payroll-report.pf-pdf');
    Route::get('/payroll-report/employee/{employeeId}/pf-pdf', [PayrollReportController::class, 'downloadEmployeePfPdf'])->name('payroll-report.employee-pf-pdf');

    // Freelancer & Outsourcing Management
    Route::prefix('freelancer')->name('freelancer.')->group(function () {
        Route::get('/', [FreelancerController::class, 'index'])->name('index');
        Route::get('/payment', [FreelancerController::class, 'payment'])->name('payment');
        Route::post('/payment', [FreelancerController::class, 'paymentStore'])->name('payment.store');
        Route::get('/payment-report', [FreelancerController::class, 'paymentReport'])->name('payment-report');
        Route::get('/payment-report/pdf', [FreelancerController::class, 'paymentReportPdf'])->name('payment-report.pdf');
        Route::get('/payment/{id}', [FreelancerController::class, 'paymentShow'])->name('payment.show');
        Route::get('/payment/{id}/pdf', [FreelancerController::class, 'paymentDetailsPdf'])->name('payment.pdf');
        Route::get('/payment/{id}/edit', [FreelancerController::class, 'editPayment'])->name('payment.edit');
        Route::match(['put', 'post'], '/payment/{id}', [FreelancerController::class, 'updatePayment'])->name('payment.update');
        Route::delete('/payment/{id}', [FreelancerController::class, 'destroyPayment'])->name('payment.delete');
        Route::get('/{id}/payments', [FreelancerController::class, 'payments'])->name('payments');
        Route::get('/{id}/payments/pdf', [FreelancerController::class, 'paymentsPdf'])->name('payments.pdf');
        Route::post('/store', [FreelancerController::class, 'store'])->name('store');
        Route::match(['put', 'post'], '/update/{id}', [FreelancerController::class, 'update'])->name('update');
        Route::delete('/delete/{id}', [FreelancerController::class, 'destroy'])->name('delete');
        Route::post('/toggle-status/{id}', [FreelancerController::class, 'toggleStatus'])->name('toggle-status');
    });

});




require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
