<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\CvController;
use App\Http\Controllers\DataExportController;

// الصفحة الرئيسية
Route::get('/', [HomeController::class, 'index'])->name('home');

// مسارات تسجيل وتسجيل الدخول للطالب
Route::get('/student/register', [StudentController::class, 'showRegisterForm'])->name('student.register');
Route::post('/student/register', [StudentController::class, 'register']);
Route::get('/student/login', [StudentController::class, 'showLoginForm'])->name('student.login');
Route::post('/student/login', [StudentController::class, 'login']);
Route::get('/student/home', [StudentController::class, 'home'])->middleware('auth:student')->name('student.home');
Route::get('/student/profile', [StudentController::class, 'showProfile'])->middleware('auth:student')->name('student.profile');
Route::patch('/student/profile', [StudentController::class, 'updateProfile'])->middleware('auth:student')->name('student.updateProfile');
Route::post('/student/logout', [StudentController::class, 'logout'])->middleware('auth:student')->name('student.logout');

// مسار جديد لعرض السيرة الذاتية للطالب
Route::get('/student/cv', [StudentController::class, 'showCv'])->middleware('auth:student')->name('student.cv.show');

// مسارات لمعالجة ردود الطالب
Route::post('/student/accept/{notification}', [StudentController::class, 'accept'])->name('student.accept')->middleware('auth:student');
Route::post('/student/reject/{notification}', [StudentController::class, 'reject'])->name('student.reject')->middleware('auth:student');
Route::delete('/student/delete/{notification}', [StudentController::class, 'delete'])->name('student.delete')->middleware('auth:student');

// مسارات تسجيل وتسجيل الدخول للشركة
Route::get('/company/register', [CompanyController::class, 'showRegisterForm'])->name('company.register');
Route::post('/company/register', [CompanyController::class, 'register']);
Route::get('/company/login', [CompanyController::class, 'showLoginForm'])->name('company.login');
Route::post('/company/login', [CompanyController::class, 'login']);
Route::post('/company/logout', [CompanyController::class, 'logout'])->name('company.logout');
Route::get('/company/home', [CompanyController::class, 'showCompanyHome'])->name('company.home')->middleware('auth:company');

// مسار عرض المتقدمين
Route::get('/company/employees', [CompanyController::class, 'showEmployees'])->name('company.employees')->middleware('auth:company');

// مسار إرسال الإشعار
Route::post('/company/notify-student/{student}', [CompanyController::class, 'notifyStudent'])->name('company.notifyStudent')->middleware('auth:company');

// مسار جديد لحذف طلب التوظيف
Route::delete('/company/job-applications/{jobApplicationId}', [CompanyController::class, 'deleteJobApplication'])->name('company.deleteJobApplication')->middleware('auth:company');

Route::middleware(['auth:company'])->group(function () {
    Route::get('/company/student-details/{studentId}', [CompanyController::class, 'showStudentDetails'])->name('company.student-details');
    Route::get('/cv/{id}', [CvController::class, 'show'])->name('cv.show');
});

// مسارات تسجيل وتسجيل الدخول للأدمن
Route::get('/admin/register', [AdminController::class, 'showRegisterForm'])->name('admin.register');
Route::post('/admin/register', [AdminController::class, 'register']);
Route::get('/admin/login', [AdminController::class, 'showLoginForm'])->name('admin.login');
Route::post('/admin/login', [AdminController::class, 'login']);

// مسارات إدارة الطلاب (للأدمن)
Route::prefix('admin')->middleware('auth:admin')->group(function () {
    Route::get('/students', [AdminController::class, 'index'])->name('admin.students');
    Route::get('/students/{student}/edit', [AdminController::class, 'edit'])->name('admin.student.edit');
    Route::put('/students/{student}', [AdminController::class, 'update'])->name('admin.student.update');
    Route::delete('/students/{student}', [AdminController::class, 'delete'])->name('admin.student.delete');
    Route::post('/logout', [AdminController::class, 'logout'])->name('admin.logout');
});

// المسارات الجديدة لتحليل المواقع
Route::get('/export-locations', [DataExportController::class, 'exportLocations'])->name('export.locations')->middleware('auth:company');
Route::get('/run-clustering', [CompanyController::class, 'runClustering'])->name('clusters.run')->middleware('auth:company');