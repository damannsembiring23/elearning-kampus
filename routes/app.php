<?php

use App\Http\Controllers\LearningFileController;
use App\Livewire\Learning\AssignmentShow;
use App\Livewire\Learning\ClassRoomPage;
use App\Livewire\Learning\MyClasses;
use App\Livewire\Learning\QuizEditor;
use App\Livewire\Learning\QuizTake;
use App\Livewire\Learning\ThreadShow;
use App\Livewire\Manage\ClassManager;
use App\Livewire\Manage\CourseManager;
use App\Livewire\Manage\PeopleManager;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/kelas', MyClasses::class)->middleware('permission:learn|teach')->name('classes.mine');
    Route::get('/kelas/{classroom}', ClassRoomPage::class)->name('classes.show');
    Route::get('/kelas/{classroom}/nilai.xlsx', [LearningFileController::class, 'gradebook'])->name('classes.export');
    Route::get('/tugas/{assignment}', AssignmentShow::class)->name('assignments.show');
    Route::get('/kuis/{quiz}/soal', QuizEditor::class)->name('quizzes.edit');
    Route::get('/kuis/{quiz}', QuizTake::class)->middleware('permission:learn')->name('quizzes.take');
    Route::get('/forum/{thread}', ThreadShow::class)->name('threads.show');
    Route::get('/materi/{material}/unduh', [LearningFileController::class, 'material'])->name('materials.download');
    Route::get('/pengumpulan/{submission}/unduh', [LearningFileController::class, 'submission'])->name('submissions.download');

    Route::prefix('kelola')->name('manage.')->middleware('permission:classes.manage')->group(function () {
        Route::get('/kelas', ClassManager::class)->name('classes');
        Route::get('/mata-kuliah', CourseManager::class)->name('courses');
        Route::get('/pengguna', PeopleManager::class)->name('people');
    });
});
