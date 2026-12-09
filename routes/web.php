<?php

use App\Http\Controllers\ClockController;
use App\Http\Controllers\HintController;
use App\Http\Controllers\Instructor\ProgressController;
use App\Http\Controllers\LabController;
use App\Http\Controllers\LabInstanceController;
use App\Http\Controllers\Panels\CertificateController;
use App\Http\Controllers\Panels\DnsRecordController;
use App\Http\Controllers\Panels\DomainController;
use App\Http\Controllers\Panels\FirewallRuleController;
use App\Http\Controllers\Panels\ServerController;
use App\Http\Controllers\Panels\ServiceController;
use App\Http\Controllers\Panels\VirtualHostController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TerminalController;
use App\Http\Controllers\VisitController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', fn () => redirect()->route(
        request()->user()->isInstructor() ? 'instructor.index' : 'labs.index'
    ))->name('dashboard');

    Route::get('/labs', [LabController::class, 'index'])->name('labs.index');
    Route::post('/labs/{lab}/start', [LabController::class, 'start'])->name('labs.start');

    // scopeBindings: every nested id must belong to its parent, otherwise 404.
    Route::prefix('instances/{labInstance}')->name('instances.')->scopeBindings()->group(function () {
        Route::get('/', [LabInstanceController::class, 'show'])->name('show');
        Route::post('/visit', [VisitController::class, 'store'])->name('visit');
        Route::post('/clock', [ClockController::class, 'store'])->name('clock');
        Route::post('/reset', [LabInstanceController::class, 'reset'])->name('reset');
        Route::post('/hints', [HintController::class, 'store'])->name('hints');
        Route::post('/terminal', [TerminalController::class, 'store'])->middleware('throttle:120,1')->name('terminal');
        Route::delete('/terminal', [TerminalController::class, 'destroy'])->name('terminal.clear');

        Route::patch('/domains/{domain}', [DomainController::class, 'update'])->name('domains.update');
        Route::post('/domains/{domain}/renew', [DomainController::class, 'renew'])->name('domains.renew');
        Route::post('/domains/{domain}/zone', [DomainController::class, 'createZone'])->name('domains.zone');
        Route::post('/domains/{domain}/records', [DnsRecordController::class, 'store'])->name('records.store');
        Route::put('/domains/{domain}/records/{record}', [DnsRecordController::class, 'update'])->name('records.update');
        Route::delete('/domains/{domain}/records/{record}', [DnsRecordController::class, 'destroy'])->name('records.destroy');

        Route::patch('/servers/{server}', [ServerController::class, 'update'])->name('servers.update');
        Route::post('/servers/{server}/services', [ServiceController::class, 'store'])->name('services.store');
        Route::patch('/servers/{server}/services/{service}', [ServiceController::class, 'update'])->name('services.update');
        Route::post('/servers/{server}/rules', [FirewallRuleController::class, 'store'])->name('rules.store');
        Route::delete('/servers/{server}/rules/{rule}', [FirewallRuleController::class, 'destroy'])->name('rules.destroy');
        Route::post('/servers/{server}/virtual-hosts', [VirtualHostController::class, 'store'])->name('vhosts.store');
        Route::put('/servers/{server}/virtual-hosts/{virtualHost}', [VirtualHostController::class, 'update'])->name('vhosts.update');
        Route::delete('/servers/{server}/virtual-hosts/{virtualHost}', [VirtualHostController::class, 'destroy'])->name('vhosts.destroy');
        Route::post('/servers/{server}/certificates', [CertificateController::class, 'store'])->name('certificates.store');
        Route::delete('/servers/{server}/certificates/{certificate}', [CertificateController::class, 'destroy'])->name('certificates.destroy');
    });

    Route::middleware('can:view-progress')->prefix('instructor')->name('instructor.')->group(function () {
        Route::get('/', [ProgressController::class, 'index'])->name('index');
        Route::get('/students/{student}', [ProgressController::class, 'show'])->name('student');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
