<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\Parent\AttendanceController as ParentAttendanceController;
use App\Http\Controllers\Api\parent\kelas\ParentClassAssignmentController;
use App\Http\Controllers\Api\parent\kelas\ParentClassContentController;
use App\Http\Controllers\Api\parent\kelas\ParentClassQuizController;
use App\Http\Controllers\Api\parent\ParentHomeController;
use App\Http\Controllers\Api\PasswordController;
use App\Http\Controllers\Api\Student\AttendanceController as StudentAttendanceController;
use App\Http\Controllers\Api\student\kelas\StudentClassAssignmentController;
use App\Http\Controllers\Api\student\kelas\StudentClassContentController;
use App\Http\Controllers\Api\student\kelas\StudentClassMaterialController;
use App\Http\Controllers\Api\student\kelas\StudentClassQuizController;
use App\Http\Controllers\Api\student\StudentHomeController;
use App\Http\Controllers\Api\Teacher\AttendanceController as TeacherAttendanceController;
use App\Http\Controllers\Api\teacher\TeacherClassAssignmentController;
use App\Http\Controllers\Api\teacher\TeacherClassContentController;
use App\Http\Controllers\Api\teacher\TeacherClassController;
use App\Http\Controllers\Api\teacher\TeacherClassMaterialController;
use App\Http\Controllers\Api\teacher\TeacherClassQuizController;
use App\Http\Controllers\Api\teacher\TeacherClassTopicController;
use App\Http\Controllers\Api\teacher\TeacherHomeController;
use Illuminate\Support\Facades\Route;

Route::get('welcome', function(){
    return response()->json([
        'success' => true,
        'message' => 'Welcome to API v1 Monisa'
    ]);
});

Route::prefix('auth')->group(function(){
    // Core Authentication
    Route::post('signup', [AuthController::class, 'signUp'])->name('signup');
    Route::post('signin', [AuthController::class, 'signIn'])->name('signin');
    Route::post('signout', [AuthController::class, 'signout'])->middleware('auth:sanctum')->name('signout');
    Route::get('profile', [AuthController::class, 'profile'])->middleware('auth:sanctum')->name('profile');
});

Route::prefix('student')->group(function(){
    // Core Authentication
    Route::get('attendances',[StudentAttendanceController::class, 'index'])->middleware('auth:sanctum')->name('attendance.index');
    Route::post('attendances',[StudentAttendanceController::class, 'store'])->middleware('auth:sanctum')->name('attendance.store');
    Route::get('home',[StudentHomeController::class, 'index'])->middleware('auth:sanctum')->name('home.index');
    Route::get('classes',[StudentClassContentController::class, 'classes'])->middleware('auth:sanctum');
    Route::get('classes/{classId}/contents',[StudentClassContentController::class, 'index'])->middleware('auth:sanctum');
    Route::get('tasks', [StudentClassContentController::class, 'tasks'])->middleware('auth:sanctum');

    // Material
    Route::get('materials/{materialId}',[StudentClassMaterialController::class, 'show'])->middleware('auth:sanctum');

    // Assignment
    Route::get('classes/{classId}/assignments',[StudentClassAssignmentController::class, 'index'])->middleware('auth:sanctum');
    Route::get('classes/{classId}/assignments/{assignmentId}',[StudentClassAssignmentController::class, 'show'])->middleware('auth:sanctum');
    Route::post('classes/{classId}/assignments/{assignmentId}/submit',[StudentClassAssignmentController::class, 'submit'])->middleware('auth:sanctum');
    Route::get('classes/{classId}/assignments/{assignmentId}/result',[StudentClassAssignmentController::class, 'result'])->middleware('auth:sanctum');

    // Quiz
    Route::get('classes/{classId}/quizzes',[StudentClassQuizController::class, 'index'])->middleware('auth:sanctum');
    Route::get('classes/{classId}/quizzes/{quizId}',[StudentClassQuizController::class, 'show'])->middleware('auth:sanctum');
    Route::post('classes/{classId}/quizzes/{quizId}/start',[StudentClassQuizController::class, 'start'])->middleware('auth:sanctum');
    Route::post('classes/{classId}/quizzes/{quizId}/submit',[StudentClassQuizController::class, 'submit'])->middleware('auth:sanctum');
    Route::get('classes/{classId}/quizzes/{quizId}/result',[StudentClassQuizController::class, 'result'])->middleware('auth:sanctum');
});

Route::prefix('teacher')->group(function(){
    // Core Authentication
    Route::get('home',[TeacherHomeController::class, 'index'])->middleware('auth:sanctum')->name('home.index');
    Route::get('attendances',[TeacherAttendanceController::class, 'index'])->middleware('auth:sanctum')->name('attendance.index');
    Route::get('classes/options',[TeacherClassController::class, 'option'])->middleware('auth:sanctum')->name('class.options');
    Route::get('classes/mapel_options',[TeacherClassController::class, 'mapelOptions'])->middleware('auth:sanctum')->name('mapel.options');
    Route::apiResource('classes', TeacherClassController::class)->middleware('auth:sanctum')->whereNumber('class');
    Route::get('classes/{classId}/contents', [TeacherClassContentController::class, 'index'])->middleware('auth:sanctum')->whereNumber('classId');
    Route::get('classes/{classId}/about',[TeacherClassContentController::class, 'show'])->middleware('auth:sanctum')->whereNumber('classId');
    Route::get('classes/{classId}/members',[TeacherClassContentController::class, 'students'])->middleware('auth:sanctum')->whereNumber('classId');
    Route::get('classes/{classId}/students/{studentId}/detail',[TeacherClassContentController::class, 'studentDetail'])->middleware('auth:sanctum')->whereNumber('classId')->whereNumber('studentId');

    // Topic
    Route::apiResource('classes/{classId}/topics', TeacherClassTopicController::class)->middleware('auth:sanctum')->whereNumber('classId')->whereNumber('topicId');

    // Material
    Route::apiResource('classes/{classId}/materials', TeacherClassMaterialController::class)->middleware('auth:sanctum')->whereNumber('classId');
    Route::post('classes/{classId}/materials/{materialId}/publish', [TeacherClassMaterialController::class, 'publish'])->middleware('auth:sanctum')->whereNumber('classId')->whereNumber('materialId');
    Route::delete('classes/{classId}/materials/{materialId}/files/{fileId}', [TeacherClassMaterialController::class, 'destroyFile'])->middleware('auth:sanctum')->whereNumber('classId')->whereNumber('materialId')->whereNumber('fileId');

    // Assignment
    Route::apiResource('classes/{classId}/assignments', TeacherClassAssignmentController::class)->middleware('auth:sanctum')->whereNumber('classId');
    Route::post('classes/{classId}/assignments/{assignmentId}/publish', [TeacherClassAssignmentController::class, 'publish'])->middleware('auth:sanctum')->whereNumber('classId')->whereNumber('assignmentId');
    Route::delete('classes/{classId}/assignments/{assignmentId}/files/{fileId}', [TeacherClassAssignmentController::class, 'destroyFile'])->middleware('auth:sanctum')->whereNumber('classId')->whereNumber('assignmentId')->whereNumber('fileId');
    Route::get('classes/{classId}/assignments/{assignmentId}/submissions', [TeacherClassAssignmentController::class, 'submissions'])->middleware('auth:sanctum')->whereNumber('classId')->whereNumber('assignmentId')->name('teacher.assignment.submissions');
    Route::post('classes/{classId}/assignments/{assignmentId}/submissions/{submissionId}/grade', [TeacherClassAssignmentController::class, 'grade'])->middleware('auth:sanctum')->whereNumber('classId')->whereNumber('assignmentId')->whereNumber('submissionId')->name('teacher.assignment.submissions.grade');
    Route::get('classes/{classId}/students', [TeacherClassAssignmentController::class, 'getStudents'])->middleware('auth:sanctum')->whereNumber('classId')->name('teacher.class.students');

    // Quiz
    Route::apiResource('classes/{classId}/quizzes', TeacherClassQuizController::class)->middleware('auth:sanctum')->whereNumber('classId');
    Route::post('classes/{classId}/quizzes/{quizId}/publish', [TeacherClassQuizController::class, 'publish'])->middleware('auth:sanctum')->whereNumber('classId')->whereNumber('quizId');
    Route::get('classes/{classId}/quizzes/{quizId}/attempts', [TeacherClassQuizController::class, 'attempts'])->middleware('auth:sanctum')->whereNumber('classId')->whereNumber('quizId');
    Route::get('classes/{classId}/quizzes/{quizId}/attempts/{attemptId}', [TeacherClassQuizController::class, 'showAttempt'])->middleware('auth:sanctum')->whereNumber('classId')->whereNumber('quizId')->whereNumber('attemptId');
    Route::post('classes/{classId}/quizzes/{quizId}/attempts/{attemptId}/answers/{answerId}/grade', [TeacherClassQuizController::class, 'gradeAnswer'])->middleware('auth:sanctum')->whereNumber('classId')->whereNumber('quizId')->whereNumber('attemptId')->whereNumber('answerId');

    

});

Route::prefix('parent')->group(function(){
    // Core Authentication
    Route::get('attendances',[ParentAttendanceController::class, 'index'])->middleware('auth:sanctum')->name('attendance.index');
    Route::get('attendances/latest',[ParentAttendanceController::class, 'latest'])->middleware('auth:sanctum')->name('attendance.latest');
    Route::get('home',[ParentHomeController::class, 'index'])->middleware('auth:sanctum')->name('home.index');
    Route::get('children/{studentId}/contents',[ParentClassContentController::class, 'index'])->middleware('auth:sanctum');
    Route::get('contents',[ParentClassContentController::class, 'index'])->middleware('auth:sanctum');

    //Assignment
    Route::get('children/{studentId}/assignments/{assignmentId}',[ParentClassAssignmentController::class, 'show'])->middleware('auth:sanctum');

    //Quiz
    Route::get('children/{studentId}/classes/{classId}/quizzes',[ParentClassQuizController::class, 'index'])->middleware('auth:sanctum');
    Route::get('children/{studentId}/classes/{classId}/quizzes/{quizId}',[ParentClassQuizController::class, 'show'])->middleware('auth:sanctum');

    
});

// Notification (student, teacher, parent)
Route::prefix('{role}/notifications')->where(['role'=> 'student|teacher|parent'])->middleware('auth:sanctum')->group(function () {
    Route::get('/', [NotificationController::class, 'index']);
    Route::get('unread-count', [NotificationController::class, 'unreadCount']);
    Route::post('read-all', [NotificationController::class, 'markAllAsRead']);
    Route::post('{id}/read', [NotificationController::class, 'markAsRead']);
});

// Password
Route::post('/password/forgot', [PasswordController::class, 'forgotPassword'])->middleware('throttle:3,1');
Route::post('/password/verify-otp', [PasswordController::class, 'verifyOtp'])->middleware('throttle:10,1');
Route::post('/password/reset', [PasswordController::class, 'resetPassword'])->middleware('throttle:5,1');
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/password/change', [PasswordController::class, 'changePassword']);
});