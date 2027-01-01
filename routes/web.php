<?php

use App\Http\Controllers\AnggaranController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\BagianController;
use App\Http\Controllers\JabatanController;
use App\Http\Controllers\KegiatanController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LaporanPegawaiController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\PegawaiSptController;
use App\Http\Controllers\PejabatTtdController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SptController;
use App\Http\Controllers\SptPegawaiController;
use App\Http\Controllers\SptRealisasiController;
use App\Http\Controllers\TarifHotelController;
use App\Http\Controllers\TarifLainController;
use App\Http\Controllers\TarifTransportController;
use App\Http\Controllers\TarifUhController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function (Request $request) {
    return redirect(match ((int) $request->user()->role_id) {
        1 => '/admin/dashboard',
        2 => '/pimpinan/dashboard',
        3 => '/keuangan/dashboard',
        4 => '/pegawai/dashboard',
        default => abort(403),
    });
})->middleware('auth')->name('dashboard');

Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    Route::view('/dashboard', 'dashboard.admin')->name('admin.dashboard');
});

Route::middleware(['auth', 'role:pimpinan'])->prefix('pimpinan')->group(function () {
    Route::view('/dashboard', 'dashboard.pimpinan')->name('pimpinan.dashboard');
});

Route::middleware(['auth', 'role:keuangan'])->prefix('keuangan')->group(function () {
    Route::view('/dashboard', 'dashboard.keuangan')->name('keuangan.dashboard');
});

Route::middleware(['auth', 'role:pegawai'])->prefix('pegawai')->group(function () {
    Route::view('/dashboard', 'dashboard.pegawai')->name('pegawai.dashboard');
    Route::get('/spt', [PegawaiSptController::class, 'index'])->name('pegawai.spt.index');
    Route::get('/spt/{sptPegawai}/laporan.docx', [PegawaiSptController::class, 'downloadDocx'])
        ->name('pegawai.spt.laporan.docx');
    Route::post('/spt/{sptPegawai}/bukti', [AttachmentController::class, 'store'])
        ->name('pegawai.spt.bukti.store');
    Route::delete('/bukti/{attachment}', [AttachmentController::class, 'destroy'])
        ->name('pegawai.bukti.destroy');
    Route::post('/spt/{sptPegawai}/laporan', [LaporanPegawaiController::class, 'store'])
        ->name('pegawai.spt.laporan.store');
    Route::get('/spt/{sptPegawai}/generate-laporan-docx', [LaporanPegawaiController::class, 'generateLaporanDocx'])
        ->name('pegawai.spt.generate-laporan-docx');
    Route::post('/laporan/generate-ai', [LaporanPegawaiController::class, 'generateAi'])
        ->name('pegawai.laporan.generate-ai');
    Route::get('/spt/{sptPegawai}', [PegawaiSptController::class, 'show'])->name('pegawai.spt.show');
    Route::post('/spt/{sptPegawai}/realisasi', [SptRealisasiController::class, 'storeForPegawai'])
        ->name('pegawai.spt.realisasi');
});

Route::middleware(['auth', 'can:kelola_master'])->prefix('master')->name('master.')->group(function () {
    Route::resource('bagian', BagianController::class)->except('show');
    Route::resource('jabatan', JabatanController::class)->except('show');
    Route::resource('pegawai', PegawaiController::class)->except('show');
    Route::resource('pejabat-ttd', PejabatTtdController::class)->except('show');
});

Route::middleware(['auth', 'role:admin'])->prefix('master')->name('master.')->group(function () {
    Route::resource('kegiatan', KegiatanController::class);
    Route::resource('anggaran', AnggaranController::class);
    Route::resource('tarif-hotel', TarifHotelController::class);
    Route::resource('tarif-transport', TarifTransportController::class);
    Route::resource('tarif-uh', TarifUhController::class);
    Route::resource('tarif-lain', TarifLainController::class);
});

Route::middleware(['auth', 'role:admin|pimpinan|keuangan'])->group(function () {
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/export-pdf', [LaporanController::class, 'exportPdf'])->name('laporan.pdf');
    Route::get('/laporan/export-xls', [LaporanController::class, 'exportXls'])->name('laporan.xls');

    Route::get('/spt/{spt}/generate-spt-docx', [SptController::class, 'generateSptDocx'])
        ->name('spt.generate-spt-docx');
    Route::resource('spt', SptController::class);
    Route::post('spt/{spt}/status', [SptController::class, 'setStatus'])->name('spt.set-status');
    Route::resource('spt-pegawai', SptPegawaiController::class)
        ->only(['store', 'update', 'destroy'])
        ->parameters(['spt-pegawai' => 'sptPegawai']);
});

Route::middleware(['auth', 'role:admin|pimpinan|keuangan|pegawai'])->group(function () {
    Route::resource('spt-realisasi', SptRealisasiController::class)
        ->only(['index', 'create', 'store', 'show'])
        ->parameters(['spt-realisasi' => 'sptRealisasi']);
});

Route::middleware(['auth', 'role:keuangan'])->prefix('spt-realisasi')->name('spt-realisasi.')->group(function () {
    Route::post('{sptRealisasi}/approve', [ApprovalController::class, 'approve'])->name('approve');
    Route::post('{sptRealisasi}/reject', [ApprovalController::class, 'reject'])->name('reject');
});

Route::middleware(['auth', 'role:keuangan'])->prefix('approval')->name('approval.')->group(function () {
    Route::get('/', [ApprovalController::class, 'index'])->name('index');
    Route::get('/riwayat', [ApprovalController::class, 'riwayat'])->name('riwayat');
    Route::get('/{sptRealisasi}', [ApprovalController::class, 'show'])->name('show');
    Route::post('/{sptRealisasi}/approve', [ApprovalController::class, 'approve'])->name('approve');
    Route::post('/{sptRealisasi}/reject', [ApprovalController::class, 'reject'])->name('reject');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
