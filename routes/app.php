<?php

use App\Http\Controllers\ThesisDocumentController;
use App\Livewire\Head\ExamDesk;
use App\Livewire\Head\Lecturers;
use App\Livewire\Head\ThesisIndex;
use App\Livewire\Head\TitleReviews;
use App\Livewire\Lecturer\Examining;
use App\Livewire\Lecturer\Supervisees;
use App\Livewire\Student\MyThesis;
use App\Livewire\Thesis\ThesisShow;
use Illuminate\Support\Facades\Route;

Route::get('/jadwal-ujian', [ThesisDocumentController::class, 'schedule'])->name('public.schedule');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/tugas-akhir-saya', MyThesis::class)->middleware('permission:thesis.own')->name('theses.mine');
    Route::get('/tugas-akhir/{thesis}', ThesisShow::class)->name('theses.show');
    Route::get('/tugas-akhir/{thesis}/berkas/{kind}', [ThesisDocumentController::class, 'file'])->whereIn('kind', ['proposal', 'final'])->name('theses.file');
    Route::get('/tugas-akhir/{thesis}/kartu-bimbingan.pdf', [ThesisDocumentController::class, 'card'])->name('theses.card');
    Route::get('/bimbingan/{log}/berkas', [ThesisDocumentController::class, 'logFile'])->name('logs.file');
    Route::get('/ujian/{exam}/naskah', [ThesisDocumentController::class, 'draft'])->name('exams.draft');
    Route::get('/ujian/{exam}/berita-acara.pdf', [ThesisDocumentController::class, 'minutes'])->name('exams.minutes');

    Route::middleware('permission:thesis.supervise')->group(function () {
        Route::get('/mahasiswa-bimbingan', Supervisees::class)->name('lecturer.supervisees');
        Route::get('/jadwal-menguji', Examining::class)->name('lecturer.exams');
    });

    Route::middleware('permission:theses.review|theses.manage')->group(function () {
        Route::get('/pengajuan-judul', TitleReviews::class)->name('head.titles');
        Route::get('/seminar-sidang', ExamDesk::class)->name('head.exams');
        Route::get('/rekap-tugas-akhir', ThesisIndex::class)->name('head.theses');
        Route::get('/rekap-tugas-akhir.xlsx', [ThesisDocumentController::class, 'export'])->name('theses.export');
        Route::get('/beban-dosen', Lecturers::class)->name('head.lecturers');
    });
});
