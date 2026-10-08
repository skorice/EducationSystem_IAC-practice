<?php

use App\Http\Controllers\AdministrationController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\EducationController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\XlsxExportController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // Организации
    Route::get('/organizations/export/xlsx', [OrganizationController::class, 'exportXlsx']);
    Route::get('/organizations', [OrganizationController::class, 'index']);
    Route::post('/organizations', [OrganizationController::class, 'store']);
    Route::get('/organizations/{id}', [OrganizationController::class, 'show']);
    Route::put('/organizations/{id}', [OrganizationController::class, 'update']);
    Route::delete('/organizations/{id}', [OrganizationController::class, 'destroy']);
    Route::post('/organizations/{id}/restore', [OrganizationController::class, 'restore']);

    // Сотрудники
    Route::get('/people/export/xlsx', [XlsxExportController::class, 'people']);
    Route::get('/people', [PersonController::class, 'index']);
    Route::post('/people', [PersonController::class, 'store']);
    Route::get('/people/{id}', [PersonController::class, 'show']);
    Route::put('/people/{id}', [PersonController::class, 'update']);
    Route::delete('/people/{id}', [PersonController::class, 'destroy']);
    Route::get('/people-organizations', [PersonController::class, 'organizations']);

    // Программы
    Route::get('/programs', [ProgramController::class, 'index']);
    Route::post('/programs', [ProgramController::class, 'store']);
    Route::get('/programs/{id}', [ProgramController::class, 'show']);
    Route::put('/programs/{id}', [ProgramController::class, 'update']);
    Route::delete('/programs/{id}', [ProgramController::class, 'destroy']);

    // Группы
    Route::get('/groups/export/xlsx', [XlsxExportController::class, 'groups']);
    Route::get('/groups/{id}/people/export/xlsx', [XlsxExportController::class, 'groupPeople']);
    Route::get('/groups', [GroupController::class, 'index']);
    Route::post('/groups', [GroupController::class, 'store']);
    Route::get('/groups/{id}', [GroupController::class, 'show']);
    Route::put('/groups/{id}', [GroupController::class, 'update']);
    Route::get('/group-programs', [GroupController::class, 'programs']);
    Route::get('/groups/{id}/people', [GroupController::class, 'people']);
    Route::post('/groups/{id}/enroll', [GroupController::class, 'enroll']);
    Route::delete('/groups/{id}/enroll/{enrollmentId}', [GroupController::class, 'unenroll']);
    Route::get('/groups-people', [GroupController::class, 'people']);
    Route::patch('/groups/{id}/enroll/{enrollmentId}', [GroupController::class, 'updateEnrollment']);

    // Уведомления
    Route::get('/notifications/export/xlsx', [XlsxExportController::class, 'notifications']);
    Route::get('/notifications', [NotificationController::class, 'index']);

    // Договоры
    Route::get('/contracts', [ContractController::class, 'index']);
    Route::post('/contracts', [ContractController::class, 'store']);
    Route::get('/contracts/{id}', [ContractController::class, 'show']);
    Route::put('/contracts/{id}', [ContractController::class, 'update']);
    Route::get('/contract-organizations', [ContractController::class, 'organizations']);
    Route::get('/contract-people', [ContractController::class, 'people']);
    Route::get('/contract-programs', [ContractController::class, 'programs']);
    Route::get('/contract-groups', [ContractController::class, 'groups']);
    Route::post('/contracts/{id}/generate', [ContractController::class, 'generate']);
    Route::get('/contracts/{id}/docx', [ContractController::class, 'docx']);
    Route::get('/contracts/{id}/pdf', [ContractController::class, 'pdf']);

    // Администрирование
    Route::middleware('admin')->group(function () {
        Route::get('/administration', [AdministrationController::class, 'index']);
        Route::post('/administration/users', [AdministrationController::class, 'store']);
        Route::put('/administration/users/{id}', [AdministrationController::class, 'update']);
        Route::post('/administration/users/{id}/toggle-status', [AdministrationController::class, 'toggleStatus']);
        Route::get('/audit', [AuditController::class, 'index']);
    });

    // Глобальный поиск
    Route::get('/search', [SearchController::class, 'index']);

    // Образование
    Route::get('/people/{personId}/educations', [EducationController::class, 'index']);
    Route::post('/people/{personId}/educations', [EducationController::class, 'store']);
    Route::post('/educations/{id}', [EducationController::class, 'update']);
    Route::delete('/educations/{id}', [EducationController::class, 'destroy']);
});
