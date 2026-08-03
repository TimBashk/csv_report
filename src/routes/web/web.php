<?php

declare(strict_types=1);

use App\Http\Controllers\ReportProcessController;
use Illuminate\Support\Facades\Route;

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

Route::redirect('/', '/processes');

Route::get('/processes', [ReportProcessController::class, 'index'])
    ->name('processes.index');

Route::get('/processes/{reportProcess}/download', [ReportProcessController::class, 'download'])
    ->whereNumber('reportProcess')
    ->name('processes.download');
