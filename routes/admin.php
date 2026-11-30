<?php

use App\Http\Controllers\Admin\ImportData;
use App\Http\Controllers\Admin\HomeController;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\Auth\TagController;
use App\Http\Controllers\Admin\Auth\UserController;
use App\Http\Controllers\Admin\Auth\ClassController;
use App\Http\Controllers\Admin\Auth\SkillController;
use App\Http\Controllers\Admin\Auth\SchollController;
use App\Http\Controllers\Admin\Auth\SportsController;
use App\Http\Controllers\Admin\Auth\ImportController;
use App\Http\Controllers\Admin\Auth\ConceptController;
use App\Http\Controllers\Admin\Auth\TeacherController;
use App\Http\Controllers\Admin\Auth\SubjectController;
use App\Http\Controllers\Admin\Auth\ChapterController;
use App\Http\Controllers\Admin\Auth\StudentController;
use App\Http\Controllers\Admin\Auth\ActivityController;
use App\Http\Controllers\Admin\Auth\TechniqueController;
use App\Http\Controllers\Admin\Auth\SportskillController;
use App\Http\Controllers\Admin\Auth\BulkconceptController;
use App\Http\Controllers\Admin\Auth\SchoolimportController;
use App\Http\Controllers\Admin\Auth\ActivityWeaknessController;



Route::middleware('guest:admin')->group(function () {
	Route::get('/login', [LoginController::class, 'showLoginForm'])->name('admin.login');
	Route::post('/login', [LoginController::class, 'login'])->name('admin.postlogin');
});

Route::middleware('auth:admin')->group(function () {

	Route::get('/', [HomeController::class, 'index'])->name('admin.dashboard');
	Route::get('/dashboard', [HomeController::class, 'index'])->name('admin.admin.dashboard');	
	Route::post('/logout', [LoginController::class, 'logout'])->name('admin.logout');

	Route::name('admin.')->group(function(){
		Route::resource('users', UserController::class); 
		Route::resource('sports', SportsController::class);
		Route::resource('skills', SkillController::class);
		Route::resource('techniques', TechniqueController::class);
		Route::resource('sportskills', SportskillController::class);
		Route::resource('activities', ActivityController::class);	
		Route::resource('classes', ClassController::class);    
		Route::resource('subjects', SubjectController::class);    
		Route::resource('chapters', ChapterController::class);    
		Route::resource('concepts', ConceptController::class);  
		Route::resource('bulkconcepts', BulkconceptController::class);  
		Route::resource('tags', TagController::class);  
		Route::resource('actweakness', ActivityWeaknessController::class);
		Route::resource('schools' , SchollController::class);
		Route::resource('teachers' , TeacherController::class);
		Route::resource('students' , StudentController::class);

		Route::post('userrole', [UserController::class,'userRole'])->name('userrole');
		Route::get('userdetails',[UserController::class,'Userdetails'])->name('userdetails');
		Route::post('user-district', [UserController::class,'getDistrict'])->name('userdistrict');
		Route::get('status/{type}/{id}',[UserController::class,'status']);

		Route::post('school-district', [SchollController::class,'getschoolDistrict'])->name('school-district');
		Route::get('clsskill',[SkillController::class,'clsSkill'])->name('clsskill');
		Route::post('storeclsskill',[SkillController::class,'storeclsSkill'])->name('storeclsskill');
		Route::post('teacher-district', [TeacherController::class,'getteacherDistrict'])->name('teacher-district');
		Route::get('importactivity', [ImportController::class, 'importActivity'])->name('importActivity');	

		/* Manage Activity */
		Route::get('manage-activity', [ImportController::class, 'manageActivity'])->name('manage-activity');
		Route::post('import-activity', [ImportController::class, 'importActivities'])->name('import-activity');
		Route::get('import/errorlist', [ImportController::class, 'downloadErrorList'])->name('errorlist');
		Route::get('download/{val}', [ImportController::class, 'downloadTemplate'])->name('download-template');
		Route::get('duplicate-activities', [ImportController::class, 'duplicateActivities'])->name('duplicateactivities');
		Route::post('import', [ImportController::class, 'import'])->name('import');
		Route::get('importchapter', [ImportController::class, 'importChapter'])->name('importChapter');
		Route::post('chapimport', [ImportController::class, 'chapimport'])->name('chapimport');	
		Route::post('import', [ImportController::class, 'import'])->name('import');
		Route::get('importchapter', [ImportController::class, 'importChapter'])->name('importChapter');
		Route::post('chapimport', [ImportController::class, 'chapimport'])->name('chapimport');		
		Route::get('importconcept', [ImportController::class, 'importConcept'])->name('importconcept');
		Route::post('conceptimport', [ImportController::class, 'conceptImport'])->name('conceptimport');		
		Route::get('clssport',[SportsController::class,'clsSports'])->name('clssport');
		Route::post('storeclssports',[SportsController::class,'storeclsSports'])->name('storeclssports');
		Route::get('clstech',[TechniqueController::class,'clsTech'])->name('clstech');
		Route::post('storeclstech',[TechniqueController::class,'storeclsTech'])->name('storeclstech');		
		Route::get('upload',[SchoolimportController::class,'schoolDetail'])->name('upload');
		Route::post('schoolimport',[SchoolimportController::class,'schoolImport'])->name('schoolimport');		
		Route::get('teacherupload',[SchoolimportController::class,'teacherDetail'])->name('teacherupload');
		Route::post('submitteacher',[SchoolimportController::class,'teacherImport'])->name('submitteacher');		
		Route::get('import-teachers',[ImportData::class,'importteachers'])->name('importteachers');
		Route::post('import-teachers',[ImportData::class,'uploadteachers'])->name('uploadteachers');
		Route::get('concept_export',[ConceptController::class,'conceptExport'])->name('concept_export');
		Route::post('updateconcept', [ImportController::class, 'updateImportConcept'])->name('updateconcept');
		Route::get('chapter_export',[ChapterController::class,'chapterExport'])->name('chapter_expor');
		Route::post('updatechapter', [ImportController::class, 'updateImportChapter'])->name('updatechapter');
	});	
});
		


// 23-09 trainer profile update 
Route::get('editprofile', [App\Http\Controllers\ViewTrainerController::class, 'trainerProfile'])->name('editprofile');
Route::post('update-profile',[App\Http\Controllers\ViewTrainerController::class, 'trainerUpdate'])->name('update-profile');
Route::post('getReport',[App\Http\Controllers\ViewTrainerController::class, 'getReport'])->name('getReport');
Route::get('showlist',[App\Http\Controllers\ViewTrainerController::class, 'showlist'])->name('showlist');

Route::get('/academyhome', [App\Http\Controllers\HomeController::class, 'academyHome'])->name('academyhome');
Route::get('/sport', [App\Http\Controllers\HomeController::class, 'index'])->name('sport');
Route::get('/chapter', [App\Http\Controllers\HomeController::class, 'chapter'])->name('chapter');
Route::get('/contact', [App\Http\Controllers\HomeController::class, 'contact'])->name('contact');
Route::get('/chapter_details/{id}',[App\Http\Controllers\HomeController::class, 'chapter_details'])->name('chapter_details');
Route::get('/activity_details/{id}',[App\Http\Controllers\HomeController::class, 'activity_details'])->name('activity_details');
Route::get('importchapter', [ImportController::class, 'importChapter'])->name('importChapter');
Route::post('activityconcept',[App\Http\Controllers\Admin\Auth\ActivityController::class,'saveactivityconcept'])->name('activityconcept');
Route::post('activitytechnique',[App\Http\Controllers\Admin\Auth\ActivityController::class,'activitytechnique'])->name('activitytechnique');
Route::get('/copy/{id}',[App\Http\Controllers\Admin\Auth\ActivityController::class, 'activity_copy'])->name('activity_copy');
Route::post('conceptsdelete',[App\Http\Controllers\Admin\Auth\ActivityController::class, 'conceptsdelete'])->name('conceptsdelete');
Route::post('techniquedelete',[App\Http\Controllers\Admin\Auth\ActivityController::class, 'techniquedelete'])->name('techniquedelete');
Route::post('/savesports',[App\Http\Controllers\Admin\Auth\PostController::class, 'savesports'])->name('savesports');
Route::post('/class_delete',[App\Http\Controllers\Admin\Auth\PostController::class, 'class_delete'])->name('class_delete');
Route::post('/sportdelete',[App\Http\Controllers\Admin\Auth\PostController::class, 'sportdelete'])->name('sportdelete');
Route::post('/skldelete',[App\Http\Controllers\Admin\Auth\PostController::class, 'skldelete'])->name('skldelete');
Route::post('/saveskills',[App\Http\Controllers\Admin\Auth\PostController::class, 'saveskills'])->name('saveskills');
Route::post('/getclssubject',[App\Http\Controllers\Admin\Auth\PostController::class, 'getclssubject'])->name('getclssubject');
Route::post('/saveclass', [App\Http\Controllers\Admin\Auth\PostController::class, 'saveclass'])->name('saveclass');
Route::post('/savesubject', [App\Http\Controllers\Admin\Auth\PostController::class, 'savesubject'])->name('savesubject');
Route::post('/savechapter', [App\Http\Controllers\Admin\Auth\PostController::class, 'savechapter'])->name('savechapter');
Route::post('/saveconcept', [App\Http\Controllers\Admin\Auth\PostController::class, 'saveconcept'])->name('saveconcept');

Route::get('gets_subject', [App\Http\Controllers\Admin\Academy::class, 'gets_subject'])->name('gets_subject'); //Ok
Route::get('get_chapters', [App\Http\Controllers\Admin\Academy::class, 'get_chapters'])->name('get_chapters'); //Ok
Route::get('get_concepts', [App\Http\Controllers\Admin\Academy::class, 'get_concepts'])->name('get_concepts'); //Ok
Route::get('get_skillarea', [App\Http\Controllers\Admin\Academy::class, 'getSkillarea'])->name('get_skillarea');
Route::get('check_clone_data', [App\Http\Controllers\Admin\Academy::class, 'CheckCloneData'])->name('check_clone_data');


//Route::get('/sport', [App\Http\Controllers\HomeController::class, 'index'])->name('sport');
Route::get('/contact', [App\Http\Controllers\HomeController::class, 'contact'])->name('contact');
Route::get('/academic', [App\Http\Controllers\HomeController::class, 'academic'])->name('academic');

Route::get('/actconcepts/{id}',[App\Http\Controllers\HomeController::class, 'actconcepts'])->name('actconcepts');
Route::get('/chpactconcepts/{id}/{cid}',[App\Http\Controllers\HomeController::class, 'chpactconcepts'])->name('chpactconcepts');
Route::get('/academic_details/{id}',[App\Http\Controllers\HomeController::class, 'academic_details'])->name('academic_details');
Route::get('/activity_details/{id}',[App\Http\Controllers\HomeController::class, 'activity_details'])->name('activity_details');
Route::view('academyhome1','academyhome1');
Route::get('cl6hindi', [App\Http\Controllers\HomeController::class, 'class6Hindi'])->name('cl6hindi');
Route::get('cl6eng', [App\Http\Controllers\HomeController::class, 'class6Eng'])->name('cl6eng');
Route::get('cl6math', [App\Http\Controllers\HomeController::class, 'class6Math'])->name('cl6math');
Route::get('cl6sc', [App\Http\Controllers\HomeController::class, 'class6Science'])->name('cl6sc');
Route::get('cl6sst', [App\Http\Controllers\HomeController::class, 'class6Social'])->name('cl6sst');
Route::get('cl7hindi', [App\Http\Controllers\HomeController::class, 'class7Hindi'])->name('cl7hindi');
Route::get('cl7eng', [App\Http\Controllers\HomeController::class, 'class7Eng'])->name('cl7eng');
Route::get('cl7math', [App\Http\Controllers\HomeController::class, 'class7Math'])->name('cl7math');
Route::get('cl7sc', [App\Http\Controllers\HomeController::class, 'class7Science'])->name('cl7sc');
Route::get('cl7sst', [App\Http\Controllers\HomeController::class, 'class7Social'])->name('cl7sst');
Route::get('cl8hindi', [App\Http\Controllers\HomeController::class, 'class8Hindi'])->name('cl8hindi');
Route::get('cl8eng', [App\Http\Controllers\HomeController::class, 'class8Eng'])->name('cl8eng');
Route::get('cl8math', [App\Http\Controllers\HomeController::class, 'class8Math'])->name('cl8math');
Route::get('cl8sc', [App\Http\Controllers\HomeController::class, 'class8Science'])->name('cl8sc');
Route::get('cl8sst', [App\Http\Controllers\HomeController::class, 'class8Social'])->name('cl8sst');
Route::get('academics', [App\Http\Controllers\HomeController::class, 'academyHome'])->name('academics');
Route::get('chapters/{class}/{subject}/{book?}', [App\Http\Controllers\Academy::class, 'chapters'])->name('chapters');
Route::get('concepts/{chapter}', [App\Http\Controllers\Academy::class, 'concepts'])->name('concepts'); 

//Route::get('sports',[App\Http\Controllers\SportsController::class, 'index'])->name('sports');

Route::get('read-excel-demo',[App\Http\Controllers\DATController::class, 'ReadExcelDemo'])->name('read.excel.demo');
Route::get('pe-activities', [App\Http\Controllers\PEActivityController::class, 'index'])->name('pe-activities.index');
Route::get('add-activity/{concept?}', [App\Http\Controllers\Academy::class, 'addactivity'])->name('addactivity');
Route::post('add-activity', [App\Http\Controllers\Academy::class, 'activitystore'])->name('activity.store'); 

// Route::get('activities', [App\Http\Controllers\Academy::class, 'activities'])->name('activities');
Route::get('my-activities', [App\Http\Controllers\Academy::class, 'myactivities'])->name('myactivities');

Route::get('reloadcaptcha',[App\Http\Controllers\CaptchaController::class, 'reloadCaptcha'])->name('reloadCaptcha');
Route::get('edit-activity/{id}', [App\Http\Controllers\Academy::class, 'editActivity'])->name('edit-activity');
Route::post('update-activity/{id}', [App\Http\Controllers\Academy::class, 'updateActivity'])->name('update-activity');
Route::get('userstatus', [App\Http\Controllers\GeneralController::class, 'userStatus'])->name('userstatus');
Route::get('activitysummary', [App\Http\Controllers\GeneralController::class, 'activityDetails'])->name('activitysummary');
Route::post('storecomment', [App\Http\Controllers\GeneralController::class, 'storeComment'])->name('storecomment');
Route::delete('/commentedelte/{id}', [App\Http\Controllers\GeneralController::class, 'deleteComment'])->name('commentedelte');
Route::get('/editcomment/{id}', [App\Http\Controllers\GeneralController::class, 'editComment'])->name('editcomment');
Route::put('updatecomment/{id}', [App\Http\Controllers\GeneralController::class, 'updateComment'])->name('updatecomment');
Route::get('generatepdf', [App\Http\Controllers\GeneratePDF::class, 'generateActivityPDFshow'])->name('generateactivitypdfview');
Route::post('generatepdf', [App\Http\Controllers\GeneratePDF::class, 'generateActivityPDF'])->name('generateactivitypdf');
