<?php

use App\Models\Sstudent;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CwsnController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\GeneralController;
use App\Http\Controllers\FillDartController;
use App\Http\Controllers\ViewTrainerController;
use App\Http\Controllers\AssessorAppController;
use App\Http\Controllers\SchoolRecordController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\StudentRecordController;
use App\Http\Controllers\StudentDashboardController;
use App\Http\Controllers\ParentDashoboardController;
use App\Http\Controllers\FitnessCampController;
use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\Auth\PasswordRecoveryControlller;
use App\Http\Controllers\AnalyticsDashboardController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\NotificationController;


use App\Services\EmailVerification\EmailVerificationService;
use App\Services\EmailVerification\DisposableChecker;
use App\Services\EmailVerification\RiskAnalyzer;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/


/* Handle Dashboard And Home page For Various Users */
Route::get('/', function (Request $request) {
    if(Auth::guard('admin')->check()) {
    		return redirect()->intended('/admin');
        // return app(\App\Http\Controllers\Admin\HomeController::class)->index($request);
    }

    if(Auth::guard('sstudent')->check()) {
        return redirect()->route('student.dashboard');
    }

    return app(\App\Http\Controllers\GeneralController::class)->index($request); //Ok
})->name('index');


Auth::routes([ 'login' => false, 'reset' => false]);
//Route::get('/login', [LoginController::class, 'newLoginForm'])->name('login'); //Ok
//Route::post('/login-test', [LoginController::class, 'authenticate'])->name('auth.login.new'); 
// Route::get('/login-test', [LoginController::class, 'newLoginForm'])->name('login.test');

Route::get('/login', [App\Http\Controllers\Auth\LoginPreviewController::class, 'showForm'])->middleware('guest')->name('login');
Route::post('/login', [App\Http\Controllers\Auth\LoginPreviewController::class, 'authenticate'])->middleware(['guest', 'throttle:30,1,login'])->name('login.submit');
Route::post('/login-test', fn () => redirect()->route('login'))->name('auth.login.new');

/* Forget Passsword Route */
Route::post('password/reset', [App\Http\Controllers\Auth\ResetPasswordController::class, 'reset'])->name('password.update');
Route::get('password/reset/{token}', [App\Http\Controllers\Auth\ResetPasswordController::class, 'showResetForm'])->name('password.reset');
Route::get('password/reset', [App\Http\Controllers\Auth\ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('password/email', [App\Http\Controllers\Auth\ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
Route::post('password-reset/check-email-exists', [PasswordRecoveryControlller::class, 'checkEmailExists'])->name('check.email.existance');
Route::post('/password-reset/verify-backup-code', [PasswordRecoveryControlller::class, 'verifySecurityCode'])->name('verify.security-code');
Route::post('/password/recovery/get-questions', [PasswordRecoveryControlller::class, 'getUserSecurityQuestions'])->name('security.get-questions');
Route::post('/password-reset/verify-security-questions', [PasswordRecoveryControlller::class, 'verifySecurityQuestions'])->name('security.verify-questions');

/* Self Registration */
/*Route::get('school-registration', [App\Http\Controllers\Auth\RegisterController::class, 'SchoolSelfRegistration'])->name('school.registration');
Route::post('register-school', [App\Http\Controllers\Auth\RegisterController::class, 'RegisterSchool'])->name('register.school');
Route::get('trainer-registration', [App\Http\Controllers\Auth\RegisterController::class, 'TrainerSelfRegistration'])->name('trainer.registration');
Route::post('register-trainer', [App\Http\Controllers\Auth\RegisterController::class, 'RegisterTrainer'])->name('register.trainer');
Route::post('get-cities', [App\Http\Controllers\Auth\RegisterController::class, 'getDistrictList'])->name('getDistrict');
*/



/**
 * 21-06-2024
 * Principal/School Dashboard
 * */
Route::get('filldart-dashboard', [FillDartController::class, 'dashboard'])->middleware(['auth', 'trainerschool', 'switch.analytics'])->name('filldart.dashboard');

/* Analytic-Dashboard */
Route::middleware(['auth', 'trainerschool', 'can:view-analytics-dashboard'])->group(function (): void {
    Route::get('analytic-dashboard', [AnalyticsDashboardController::class, 'index'])
        ->name('filldart.analytic-dashboard.preview');

    Route::get('analytic-dashboard/{section}', [AnalyticsDashboardController::class, 'show'])
        ->where('section', 'health|fitness|trends|cwsn|rankings|geography')
        ->name('filldart.analytic-dashboard.section');

    Route::get('activity-dashboard', [AnalyticsDashboardController::class, 'activityIndex'])
        ->name('filldart.activity-dashboard');
    
    Route::get('activity-dashboard/{section}', [AnalyticsDashboardController::class, 'activityShow'])
        ->where('section', 'classes|trainers|recent')
        ->name('filldart.activity-dashboard.section');

    /* Fitenss data */        
    Route::get('analytic-dashboard/national-fitness', [AnalyticsDashboardController::class, 'nationalFitness'])
        ->name('filldart.analytic-dashboard.national-fitness');
    /* CWSN Fitenss data */
    Route::get('analytic-dashboard/national-cwsn-fitness', [AnalyticsDashboardController::class, 'nationalCwsnFitness'])
        ->name('filldart.analytic-dashboard.national-cwsn-fitness');
    /* National Ranking data */
    Route::get('analytic-dashboard/national-comparison', [AnalyticsDashboardController::class, 'nationalComparison'])
        ->name('filldart.analytic-dashboard.national-comparison');
});
Route::redirect('analytic-dashboard-preview', '/analytic-dashboard');

Route::prefix('school')->group(function(){  
	
	/* Module-1 : School Dashboard */
	Route::get('dashboard', [SchoolRecordController::class,'SchoolDashboard'])->name('schoolDashboard')->middleware('module_access:schoolDashboard'); //Ok
	
	/* Module-2 : Manage Students */
	Route::get('manage-student', [SchoolRecordController::class,'ManageStudents'])->name('managestudent')
	->middleware('module_access:managestudent'); //Ok
	Route::get('download-template', [SchoolRecordController::class, 'downloadTemplate'])->name('download-template');  //Ok
	Route::get('sample-data', [SchoolRecordController::class, 'sampleData'])->name('sample-data'); //Ok
	Route::post('download-student-profile', [SchoolRecordController::class, 'downloadStudentProfile'])->name('download.student.profile'); //Ok
	Route::post('import-student-data', [SchoolRecordController::class, 'importStudentData'])->name('import-student-data'); //Ok
	Route::get('import/download-duplicates', [SchoolRecordController::class, 'downloadDuplicates'])->name('downloadDuplicates'); //Ok
	Route::get('invalid-file-data', [SchoolRecordController::class, 'downloadInvalidData'])->name('downloadInvalidData'); //Ok
	Route::get('uploaded-file/{logId}', [SchoolRecordController::class, 'downloadUploadedFile'])->name('download.uploadedfile'); //Ok
	Route::get('fetch-promotion-ids-status',[SchoolRecordController::class, 'PromotionIdsStatus'])->name('fetch.promotionIds.status'); //Ok
	Route::post('promote-student-ids',[SchoolRecordController::class, 'PromoteStudentIds'])->name('promote.student.ids'); //Ok
	Route::post('login-as-student', [SchoolRecordController::class, 'loginAsStudent'])->name('school.loginAsStudent'); //Ok
    Route::post('leave-student', [SchoolRecordController::class, 'leaveStudent'])->name('school.leaveStudent');  //Ok

	//Generate I-Card
	Route::post('generate-card', [SchoolRecordController::class, 'generateIdCard'])->name('generatecard'); //Ok
    Route::post('generate-credentials', [SchoolRecordController::class, 'generateCredentials'])->name('generatecredentials');
	Route::post('/get-class-section-summary', [SchoolRecordController::class, 'getClassSectionSummary'])->name('get.class.section.summary');//Ok
	Route::post('/generate-class-section-credentials', [SchoolRecordController::class, 'generateClassSectionCredentials'])->name('generate.class.section.credentials'); // Ok

	//Add Students
	Route::post('getclasssection', [SchoolRecordController::class, 'getClassSection'])->name('getclasssection'); //Ok
	Route::post('addnewsection', [SchoolRecordController::class, 'AddSection'])->name('add.new.section'); //Ok
	Route::post('addstudent',[SchoolRecordController::class, 'addStudent'])->name('addstudent'); //Ok
	Route::post('edit-student-details', [SchoolRecordController::class, 'EditStudentDetails'])->name('edit.student.details');  //OK
	Route::post('update-email',[SchoolRecordController::class, 'updateEmailId'])->name('update.email'); //Ok
	Route::post('changestatus',[SchoolRecordController::class, 'changeStatus'])->name('changestatus'); //Ok

	Route::post('save-class-nomenclature', [SchoolRecordController::class, 'addClassNomenclature'])->name('saveclassnomenclature'); //OK
	Route::post('delete-class', [SchoolRecordController::class, 'deleteSelectedClass'])->name('class.delete'); //Ok
    Route::post('reset-selected-classes', [SchoolRecordController::class, 'resetSelectedClass'])->name('classes.reset'); //Ok
	Route::post('del-student',[SchoolRecordController::class, 'DeleteStudent'])->name('del-student');//OK
	Route::post('update-rollno',[SchoolRecordController::class, 'updateRollno'])->name('update.rollno'); //Ok

	/*
	Route::post('rollNoSuggestion', [SchoolRecordController::class,'rollNoSuggestion'])->name('rollNoSuggestion');
	Route::post('updatedob', [SchoolRecordController::class,'updatedob'])->name('updatedob');
	Route::post('updatesection', [SchoolRecordController::class,'UpdateSection'])->name('updatesection');
	Route::post('changegender',[SchoolRecordController::class, 'changeGender'])->name('changegender');
	Route::post('promote-student',[SchoolRecordController::class, 'PromoteStudent'])->name('promote-student');
	Route::get('fetchStudents',[SchoolRecordController::class, 'fetchStudents'])->name('fetchStudents');
	Route::get('import/existing-students', [SchoolRecordController::class, 'ExistingStudents'])->name('existingStudents');
	Route::get('import/downloadErrorList', [SchoolRecordController::class, 'downloadErrorList'])->name('downloadErrorList');
	*/

	/* Module-3 : Handle Trainers */ 
	Route::get('map-trainer',[SchoolRecordController::class,'MapTrainer'])->name('mapping.trainer')->middleware('module_access:mapping.trainer'); //Ok
	Route::post('export-users', [SchoolRecordController::class, 'exportSchoolUsers'])->name('export.school.users'); //Ok
	Route::get('autocomplete-trainer', [SchoolRecordController::class, 'autocomplete'])->name('autocomplete.trainer'); //Ok
	Route::post('trainer-map', [SchoolRecordController::class, 'MapTrainer'])->name('trainer.map'); //Ok
	Route::post('trainer-unmap', [SchoolRecordController::class, 'UnMapTrainer'])->name('trainer.unmap'); //Ok
	Route::post('remove-trainer', [SchoolRecordController::class, 'RemoveTrainer'])->name('remove.trainer'); //Ok

	/* Module-4 : Sports Mapping */ 
	Route::get('mapping-sports',[SchoolRecordController::class,'MapSports'])->name('mapping.sports')->middleware('module_access:mapping.sports');
	Route::put('mapping-sports/{id}', [SchoolRecordController::class,'SaveMappedSports'])->name('mapping.sports.update'); //Ok

	/* Module-5 : Students Sports Mapping */ 
	Route::get('students-sports', [SchoolRecordController::class, 'StudentsSportsMapping'])->name('students-sports-mapping')->middleware('module_access:managestudent'); //Ok
	Route::post('students-sports/export', [SchoolRecordController::class, 'ExportStudentsSportsMapping'])->name('expoort.students-sports-mapping'); //Ok
	
	/* Module-6 : Delegate Portal Access */
	Route::get('view-school-admin', [SchoolRecordController::class, 'viewSchoolAdmin'])->name('view.school.admin')->middleware('module_access:view.school.admin'); //Ok
	Route::post('store-admin', [SchoolRecordController::class, 'storeSchoolAdmin'])->name('store.admin'); //Ok
	Route::post('admin-action', [SchoolRecordController::class, 'handleAdminAction'])->name('admin.action'); //Ok
	Route::post('export-admin', [SchoolRecordController::class, 'exportAdminCredentials'])->name('export.school.admin'); //Ok
	Route::post('update-admin-details', [SchoolRecordController::class, 'updateAdminDetails'])->name('update.admin.details'); //Ok

	/* Module-7 : Assessment Report */
	Route::get('fitness-report', [ReportController::class, 'FitnessReports'])->name('fitness.report')->middleware('module_access:fitness.report'); //Ok
	Route::get('reports/{id?}/{term_id?}', [ReportController::class, 'ViewFitnessReport'])->name('reports.view'); //Ok
	Route::post('generate-reportcards', [ReportController::class, 'queueBulkReportCards'])->name('generate.reportcards'); //Ok
	Route::get('fitness-report/available', [ReportController::class, 'CheckReportAvailablity'])->name('fitness.report.available'); //OK
	Route::get('report/download/{batchId}', [ReportController::class, 'requestDownload'])->name('report.download.permanent'); //Ok
	Route::get('report/download/{batchId}/signed', [ReportController::class, 'downloadSigned'])->name('report.download.signed'); //Ok
	Route::get('reports-cbse/{id}', [ReportController::class, 'ViewCbseReport'])->name('reports.cbse'); //Ok (currently inactive)

	/* Module-8 : Upload Test Data */
	Route::get('/upload-test-data', [AssessorAppController::class, 'uploadTestData'])->name('upload.test.data'); //Ok
	Route::post('/test-templete', [AssessorAppController::class, 'downloadTestTemplete'])->name('test.templete'); //Ok
	Route::get('/sample-score', [AssessorAppController::class, 'testScoreSample'])->name('test.sample'); //OK
	Route::post('import-test-data', [AssessorAppController::class, 'importTestData'])->name('import.test.data'); //Ok
	Route::get('download-test-file/{logId}', [AssessorAppController::class, 'downloadTestUploadedFile'])->name('download.testuploadedfile'); //Ok
	Route::get('uploaded-error-file/{logId}', [AssessorAppController::class, 'downloadTestErrorFile'])->name('download.testerrorfile'); //Ok

	/* Module-9 : Profile and Password Settings  */
	Route::get('profile', [SchoolRecordController::class, 'viewProfile'])->name('update.profile'); //Ok
    Route::put('profile/{id}', [SchoolRecordController::class,'updateProfile'])->name('school.profile.update'); //OK
    Route::get('password/change', [ChangePasswordController::class, 'showChangeForm'])->name('password.change'); //Ok
    Route::post('security-settings/questions', [ChangePasswordController::class, 'updateQuestions'])->name('security.update-questions'); //Ok
    Route::post('security-settings/password', [ChangePasswordController::class, 'updatePassword'])->name('security.update-password')
    ->middleware(['auth', 'check.questions']); //OK
    
	/* Module-10 : FMS Development Report Cards */
	Route::get('fms-report', [SchoolRecordController::class, 'FMSReport'])->name('fms.report'); //Ok
	Route::get('test-relay-auth', [SchoolRecordController::class,'DOTNETREPORT'])->name('test.relay.auth');
	Route::get('get-student-according-class', [SchoolRecordController::class, 'getStudentAccordingToClass'])->name('get.student.according.class'); //Ok
	Route::get('school-fms-skills-report', [SchoolRecordController::class,'SchoolFMSskillReport'])->name('school.fms.skills.reports'); //OK
	Route::get('school-fms-skills-report-pdf', [SchoolRecordController::class,'SchoolFMSskillReportPDF'])->name('school.fms.skills.reports.pdf'); //Ok
    Route::get('school-fms-skills-multiple-pdf-download', [SchoolRecordController::class,'multiplePDFDOwnload'])->name('school.fms.skills.multiple.pdf.download'); //Ok
	
	/*Activity Gallary */  
	Route::get('activity-gallary', [FillDartController::class,'ActivityGallary'])->name('activity.gallary'); //Ok
	Route::post('upload-media',[FillDartController::class, 'uploadMedia'])->name('upload.media'); //Ok
});


Route::group(['middleware' => 'auth'], function () {

	/* Module-1 : Map Students */
	Route::get('map-sports', [App\Http\Controllers\MapStudentController::class, 'index'])->name('map.sports'); //Ok
	Route::get('get-students-according-class',[App\Http\Controllers\MapStudentController::class, 'getStudentsAccordingToClass'])->name('get.students.according.to.class'); //Ok
	Route::get('get-sports', [App\Http\Controllers\MapStudentController::class, 'getSports'])->name('get.sports'); //Ok
	Route::post('student-map-students', [App\Http\Controllers\MapStudentController::class, 'UpdateStudentSports'])->name('student.map.students'); //Ok

	/* Module-2 : Fill DART */
	Route::get('fill-dart',[FillDartController::class, 'index'])->name('fill.dart');
	Route::get('get_activity',[FillDartController::class, 'getActivity'])->name('get_activity'); //OK
	Route::get('get_students',[FillDartController::class, 'getStudents'])->name('get_students'); //OK
	Route::post('fill_dart_data_submit',[FillDartController::class, 'SubmitFillDart'])->name('fill.dart.data.submit'); //Ok
	Route::post('fill_dart_data_submit_ncs',[FillDartController::class, 'SubmitFillDartNCS'])->name('fill.dart.data.submit.ncs'); //Ok
	Route::get('get_skillsports', [App\Http\Controllers\Admin\Academy::class, 'getSports'])->name('get_skillsports'); //Ok
	Route::get('get_technique', [App\Http\Controllers\Admin\Academy::class, 'getTechnique'])->name('get_technique'); //OK
	Route::post('submit-other-duty',[FillDartController::class, 'SubmitOtherDuty'])->name('submit.other.duty'); //Ok
	Route::post('trainer-activity',[FillDartController::class, 'TrainerActivity'])->name('fill.trainer.activity'); //Ok

	/* Module-3 : View Dart */
	Route::get('modify-trainer-record',[ViewTrainerController::class, 'modifyTrainerRecord'])->name('modify.trainer.record'); //Ok
	Route::post('modify-trainer-record-submit',[ViewTrainerController::class, 'modifyTrainerRecordSubmit'])->name('modify.trainer.record.submit');//Ok

	/* Module-4 : Take Fitness Assessment */
	Route::prefix('assessor')->group(function(){
		Route::get('app-alltests', [AssessorAppController::class, 'alltests'])->name('all-test'); //Ok
		Route::get('app-test/{TestcategoryId}', [AssessorAppController::class, 'locomotorSkills'])->name('assessor-app-test'); //OK
		Route::get('app-fms-skills/{TestTypeId}', [AssessorAppController::class, 'FMSTypes'])->name('fms-types'); //Ok
		Route::post('app-fms-types-submit',[AssessorAppController::class, 'SubmitFMSType'])->name('fms.types.submit'); //OK
		Route::get('app-physical-test/{TestcategoryId}',[AssessorAppController::class, 'PhysicalSkills'])->name('assessor.app.physical.test');
		Route::post('app-flamingo-record-submit',[AssessorAppController::class, 'SubmitFlamingoRecord'])->name('flamingo.record.submit');
		Route::post('app-plate-tapping-record-submit',[AssessorAppController::class, 'SubmitPlateTappingRecord'])->name('plate.tapping.record.submit'); //Ok
		Route::post('app-bmi-record-submit',[AssessorAppController::class, 'SubmitBMIRecord'])->name('bmi.record.submit'); //Ok
		Route::post('app-speed-record-submit',[AssessorAppController::class, 'SubmitSpeedRecord'])->name('speed.record.submit'); //Ok
		Route::post('app-partial-curl-up-record-submit',[AssessorAppController::class, 'SubmitPartialCurlUpRecord'])->name('partial.curl.up.record.submit'); //Ok
		Route::post('app-modified-curl-up-record-submit',[AssessorAppController::class, 'SubmitModifiedCurlUpRecord'])->name('modified.curl.up.record.submit'); //Ok
		Route::post('app-sit-and-reach-record-submit',[AssessorAppController::class, 'SubmitSitAndReachRecord'])->name('sit.and.reach.record.submit'); //OK
		Route::post('app-modified-push-up-record-submit',[AssessorAppController::class, 'SubmitModifiedPushUpRecord'])->name('modified.push.up.record.submit'); //OK
		Route::post('app-push-up-record-submit',[AssessorAppController::class, 'SubmitPushUpRecord'])->name('push.up.record.submit'); //OK
		Route::get('app-physical-senior-test/{TestcategoryId}/{SeniorBMI}', [AssessorAppController::class, 'PhysicalSkills'])->name('assessor.app.physical.senior.test'); //OK
		Route::get('app-fms-skills-senior/{TestTypeId}/{SeniorBMI}', [AssessorAppController::class, 'FMSTypes'])->name('fms-types-senior');//ok
		Route::post('app-wingspan-record-submit',[AssessorAppController::class, 'SubmitWingSpanRecord'])->name('wingspan.record.submit'); //Ok
		Route::post('app-alternative-hand-toss-submit',[AssessorAppController::class, 'AlternativeHandTossRecord'])->name('alternative.hand.toss'); //Ok
		Route::post('app-vertical-jump-submit',[AssessorAppController::class, 'SubmitVerticalJump'])->name('vertical.jump.submit'); //Ok
		Route::post('app-flexed-bent-arm-hang-submit',[AssessorAppController::class, 'SubmitFlexedBentArmHang'])->name('flexed.bent.arm.hang.submit'); //Ok
		Route::post('app-shuttle-run-submit',[AssessorAppController::class, 'SubmitShuttleRun'])->name('shuttle.run.submit'); //Ok
		Route::get('app-bmi', [AssessorAppController::class, 'bmi'])->name('assessor.app.bmi');
	});
	
	Route::get('get_students_roll', [AssessorAppController::class, 'getStudentsRoll'])->name('studentRollNo.autocomplete'); //Ok
	Route::get('fetch-student', [AssessorAppController::class, 'fetchStudentDetail'])->name('fetch.student.detail'); //Ok
	Route::post('delete-student-test', [AssessorAppController::class, 'clearExistingRecords'])->name('delete-student-test'); //Ok
	/**
	* Date : 01-12-2026
	* Updated Trainers profile
	* */
	Route::get('editprofile', [App\Http\Controllers\ViewTrainerController::class, 'trainerProfile'])->name('editprofile');
	Route::post('update-profile',[App\Http\Controllers\ViewTrainerController::class, 'trainerUpdate'])->name('update-profile');
	Route::post('/clear-selected-school', [App\Http\Controllers\ViewTrainerController::class, 'clearSelectedSchool'])->name('clear.selected.school'); //Ok


	/**
	* Date : 15-10-2026
	* Updated Route For Handling TestSummaryResult 
	* */

	Route::get('lowerclass/summary', [ReportController::class, 'LowerClassTestSummary'])->name('lowerclasstestsummary'); //Ok
	Route::get('higherclass/summary', [ReportController::class, 'HigherClassTestSummary'])->name('higherclasstestsummary');
	Route::get('cwsn/summary', [ReportController::class, 'cwsnTestSummary'])->name('trainer.cwsn.status'); //Ok
	Route::get('report/{id}', [AssessorAppController::class, 'ViewFitnessReport'])->name('trainer.reports.view');

	/**
	 * Date : 09-07-2026
	 * Routes for CWSN Tests.
	 * */
	Route::prefix('cwsn')->group(function(){
		Route::get('{TestcategoryId}', [CwsnController::class, 'showCWSNCategory'])->name('assessor.cwsn.category'); //Ok
		Route::get('{pwd_category_id}/test/{TestTypeId}', [CwsnController::class, 'CwsnTestTypes'])->name('cwsn.test.types'); //Ok
		Route::post('cwsn.types.submit',[CwsnController::class, 'SubmitCwsnTest'])->name('cwsn.types.submit'); //Ok
		Route::get('pdf/{testTypeId}', [CwsnController::class, 'CwsnAdminManual'])->name('cwsn_admin_manual'); //Ok
	});
});


/*
Route::group(['middleware'=>'auth.auth_student'], function() {
    Route::get('/parent-dashboard', [ParentDashoboardController::class, 'index'])->name('parent-dashboard');
    Route::post('/update-profile', [ParentDashoboardController::class, 'updateProfile'])->name('updateProfile');
    Route::post('/recordcalories', [ParentDashoboardController::class, 'foodstore'])->name('record.calories');
    Route::post('/set-calorie-target', [ParentDashoboardController::class, 'setCalorieTarget'])->name('setCalorieTarget');
    Route::delete('/delete-meal/{id}', [ParentDashoboardController::class, 'deleteMeal'])->name('delete-meal');
    Route::post('/water-intake', [ParentDashoboardController::class, 'waterstore'])->name('water-intake.store');
    Route::get('/water-intake-by-date', [ParentDashoboardController::class, 'showByDate'])->name('water-intake.by-date');
    Route::post('/day-sleep/store', [ParentDashoboardController::class, 'storeDaySleep'])->name('day.sleep.store');
    Route::post('/night-sleep/store', [ParentDashoboardController::class, 'storeNightSleep'])->name('night.sleep.store');
    Route::get('/sleep-history', [ParentDashoboardController::class, 'showHistory'])->name('sleep.history');
});
*/

/**
 * 21-06-2024
 * Students/Parent Dashboard
 * */
Route::middleware('auth.auth_student')->prefix('student')->group(function () {
	
	/* Main Dashboard */
	Route::get('/', [StudentRecordController::class, 'index'])->name('student.dashboard'); //Ok

	/* Module-1 : Student Dashboard */
	Route::get('dashboard', [StudentDashboardController::class, 'dashboard'])->name('student.test.dashboard'); //Ok
	Route::get('view-dashboard', [StudentDashboardController::class,'dashboard'])->name('students.view.dashboard'); //Ok
	
	/* Module-2 : Daily Tracker */
	Route::get('daily-tracker', [StudentRecordController::class,'dailyreport'])->name('skill.dailyreport');

	/* Module-3 : Skill Report */
	Route::get('skill-report', [StudentRecordController::class,'skillReport'])->name('skill.report'); //Ok

	/* Module-4 : Profile Settings */
	Route::get('student-profile', [StudentRecordController::class,'viewProfile'])->name('student.profile'); //Ok
	Route::put('student-profile-update', [StudentRecordController::class,'updateProfile'])->name('profile.update'); //Ok

	/* Need to be verified whether following route are in use or not */
	Route::get('viewReport' , [StudentRecordController::class, 'ViewFitnessReport'])->name('student.report');
	Route::get('fms-skills-report', [StudentRecordController::class,'FMSskillReport'])->name('fms.skills.reports');
	Route::get('fms-skills-report-pdf', [StudentRecordController::class,'FMSskillReportPDF'])->name('fms.skills.reports.pdf');
	Route::get('parent-fitness-assessment-report', [StudentRecordController::class,'FitnessAssessment'])->name('parent.fitness.assessment.report');
});

/* Module - Common Modules-1: learn-sports */
Route::get('learn-sports', [App\Http\Controllers\PEActivityController::class, 'LearnSports'])->name('learn.sports'); //Ok
Route::get('sports/{sport_id}', [App\Http\Controllers\PEActivityController::class, 'SportsVideos'])->name('sports.videos'); //Ok
Route::get('sports/{sport_id}/{topic_id}', [App\Http\Controllers\PEActivityController::class, 'SportsTopicVideos'])->name('topics.videos');

/* Module - Common Modules-2: Activity Planner */
Route::get('activity-according-to-class', [App\Http\Controllers\MapStudentController::class, 'activityAccordingToClass'])->name('activity.according.to.class'); //Ok
Route::get('fetch-students-according-class',[App\Http\Controllers\MapStudentController::class, 'fetchactivityAccordingToClass'])->name('fetch.students.according.to.class'); //Ok
Route::get('lession-plan-details',[App\Http\Controllers\MapStudentController::class, 'lessionPlanDetails'])->name('lession.plan.details');

/* Module - Common Modules-3: Battery of Tests Video and Demo */
Route::get('battery-of-test', [App\Http\Controllers\GeneralController::class, 'TestVideos'])->name('test.videos'); //ok

/* Module - Common Modules-4: Admin Manual */
Route::get('admin-manual', [App\Http\Controllers\GeneralController::class, 'AdminManual'])->name('admin.manual'); //OK

/* Module - Common Modules-6: Get Active (schools, trainers and school users) */
Route::get('getactive', [App\Http\Controllers\PEActivityController::class, 'getactive'])->name('getactive'); //Ok

/* Module - Common Modules-5: View Dart (schools, trainers and school users) */
Route::get('viewdart', [FillDartController::class,'viewSchoolDart'])->name('viewschooldart');
Route::post('view-trainer',[App\Http\Controllers\ViewTrainerController::class, 'getTrainerReport'])->name('getTrainerReport'); //Ok
Route::get('view-trainer',[App\Http\Controllers\ViewTrainerController::class, 'index'])->name('view-trainer');

/*  Module - Common Modules-7 : Assessment Reports */
Route::get('reports/{id?}/{term_id?}', [ReportController::class, 'ViewFitnessReport'])->name('reports.view.test'); //Ok
Route::get('cwsn-reports/{id?}/{term_id?}', [ReportController::class, 'ViewCWSNFitnessReport'])->name('cwsn.reports.view'); //Ok
Route::get('downloadReport/{id?}/{term_id?}', [ReportController::class, 'downloadFitnessReport'])->name('reports.download'); //Ok

/* Handling all Type of Report Cards  */
Route::get('skill-reports', [ReportController::class,'SkillReports'])->name('skill.reports'); //ok
Route::get('view-skills-report', [ReportController::class,'ViewSkillReport'])->name('view.skill.report');
Route::post('generate-skillreportcards', [ReportController::class, 'queueBulkSkillReportCards'])->name('generate.skillreportcards');
Route::get('/skill-report/available', [ReportController::class, 'CheckSkillReportAvailablity'])->name('skill.report.available');
Route::get('skill-reports-download/{id}', [ReportController::class, 'SkillReportsDownload'])->name('skill.reports.download');

// view/download cwsn students report card 
Route::get('cwsn-downloadReport/{id?}/{term_id?}', [ReportController::class, 'downloadCWSNFitnessReport'])->name('cwsn.reports.download');
Route::get('reports-download/{id?}/{term_id?}', [ReportController::class, 'downloadFitnessReport'])->name('download.fitness.reports');

Route::get('/assessor-app-scan', [AssessorAppController::class, 'scan'])->name('scan');
Route::get('/assessor-app-enter-test', [AssessorAppController::class, 'enterTest']);
Route::get('/reports-senior', [AssessorAppController::class, 'TestPageS']);
Route::get('primary-class', [AssessorAppController::class, 'PrimaryCLassReport']);
Route::get('primary-class-report', [AssessorAppController::class, 'PrimaryCLassReportHtml']);



Route::get('terms-exam',[FillDartController::class, 'termsExam'])->name('terms.exam');
Route::post('terms-exam-import',[FillDartController::class, 'termsExamImportData'])->name('terms.exam.import.data');
Route::get('testdata',[FillDartController::class, 'testdata'])->name('testdata');
Route::get('student-report',[FillDartController::class, 'StudentReport'])->name('students.report');
Route::get('view-dart',[FillDartController::class, 'ViewDart'])->name('view.dart');
Route::get('view-dart-by-class',[FillDartController::class, 'ViewDartByClass'])->name('view.dart.class');
Route::get('getFillDARTSkillArea', [FillDartController::class, 'getFillDARTSkillArea'])->name('getFillDARTSkillArea'); //Ok



Route::get('school-registration', [App\Http\Controllers\Auth\RegisterController::class, 'SchoolSelfRegistration'])->name('school.registration');
Route::post('register-school', [App\Http\Controllers\Auth\RegisterController::class, 'RegisterSchool'])->name('register.school');
Route::get('trainer-registration', [SchoolRecordController::class, 'TrainerSelfRegistration'])->name('school.trainer.registration');
Route::post('register-trainer', [SchoolRecordController::class, 'RegisterTrainer'])->name('school.register.trainer'); //Ok

Route::post('get-district', [RegisterController::class,'getDistrict'])->name('getdistrict');
Route::post('get-cities', [SchoolRecordController::class, 'getDistrictList'])->name('school.getDistrict'); //Ok


Route::get('clearcache', function(){
	Artisan::call('cache:clear');
    Artisan::call('optimize:clear');
    Artisan::call('route:cache');
    Artisan::call('route:clear');
    Artisan::call('config:clear'); 
    echo "cache clear"; exit();
});



// save term in session 
Route::post('/save-term-session', function (Illuminate\Http\Request $request) {
    session(['term_id' => $request->term_id]);
    return response()->json(['success' => true]);
})->name('save.term.session');


/*
 * Routes for fitness camp: 01/12/20206 by Ashish
*/
Route::prefix('fitness-camp')->group(function () {
    Route::get('/', [FitnessCampController::class, 'index'])->name('fitness.camp');
    Route::post('register-camp', [FitnessCampController::class, 'campRegistration'])->name('register.camp');
    Route::get('student-registeration/{token}', [FitnessCampController::class, 'studentRegistration'])->name('student.camp.registration');

    Route::get('search-schools', [FitnessCampController::class, 'searchSchools'])->name('fitness.camp.search-schools');
    Route::get('search-students', [FitnessCampController::class, 'searchCampStudents'])->name('fitness.camp.search-students');
    Route::get('student/{studentId}', [FitnessCampController::class, 'getCampStudent'])->name('fitness.camp.student');
    Route::post('register-student', [FitnessCampController::class, 'registerCampStudent'])->name('fitness.camp.register-student');
    Route::post('add-school', [FitnessCampController::class, 'addSchool'])->name('fitness.camp.add-school');
    Route::get('school-classes/{schoolId}', [FitnessCampController::class, 'getSchoolClasses'])->name('fitness.camp.school-classes');
    Route::get('school-sections/{schoolId}/{customClassId}', [FitnessCampController::class, 'getSchoolSections'])->name('fitness.camp.school-sections');

});


/* Route for handling API's */
Route::get('checkapi', [CwsnController::class, 'getAppVersion']);

Route::get('/webview-auth-bridge', function (Request $request) {
    $bridgeToken = $request->query('token');
    $targetPath = $request->query('redirect');
    $student = Sstudent::where('remember_token', $bridgeToken)->first();
    if ($student) {
        Auth::guard('sstudent')->login($student);
        return redirect('/' . ltrim($targetPath, '/'));
    }
    return abort(401, "Invalid Bridge Session");
});

Route::get('/test-email-verification', function (EmailVerificationService $service) {
    return response()->json(
        $service->verify('npsasraway@gmail.com')
    );
});

Route::get('/test-risk-analyzer', function (RiskAnalyzer $riskAnalyzer) {

    return $riskAnalyzer->analyze([
        'syntax_valid' => true,
        'domain_valid' => true,
        'mx_valid' => true,
        'disposable' => false,

        'smtp' => [
		    'status' => 'unknown',
		    'code' => 452,
		    'message' => '452 Recipient inbox is out of storage space',
		],
		
        'catch_all' => [
		   'catch_all' => null,
		],
    ]);
});


/*
* Google authentication: By Ashish
* 14-Dec-2026
*/

Route::get('/auth/google/redirect', [LoginController::class, 'redirectToGoogle'])->name('google.redirect');
Route::get('/auth/google/callback', [LoginController::class, 'handleGoogleCallback'])->name('google.callback');
Route::get('/auth/google/confirm', [LoginController::class, 'confirmGoogleRegistration'])->name('google.confirm');
Route::post('/auth/google/register', [LoginController::class, 'registerGoogleParent'])->name('google.register');

Route::get('/guest-home',[GuestController::class, 'home'])->name('guest.home');
Route::post('/guest-health/manual-entry', [GuestController::class, 'storeManualHealthData'])->name('guest.health.manual-entry');
Route::get('/members-details',[GuestController::class, 'membersDetails'])->name('members.details');
Route::post('/guest/student-search', [GuestController::class, 'searchStudent'])->name('guest.student.search');
Route::post('/guest/student-mapping', [GuestController::class, 'guestStudentMapping'])->name('guest.student.mapping');
Route::delete('/guest/student-mapping/{studentId}', [GuestController::class, 'removeGuestStudentMapping'])->whereNumber('studentId')->name('guest.student.mapping.remove');
Route::post('/guest/trainer/check-data', [GuestController::class, 'checkTrainerData'])->name('guest.trainer.check-data');
Route::post('/guest/trainer-school-mapping', [GuestController::class, 'requestTrainerSchoolMapping'])->name('guest.trainer.school-mapping');
Route::get('/guest/trainer-school-mapping/requests', [GuestController::class, 'trainerSchoolMappingRequests'])->name('guest.trainer.school-mapping.requests');
Route::get('/notifications/unread', [NotificationController::class, 'index'])->name('notifications.unread');
Route::patch('/notifications/{notificationId}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
