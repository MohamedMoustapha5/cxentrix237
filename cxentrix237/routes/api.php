<?php

use App\Http\Controllers\Api\V1\ActionCorrectiveController;
use App\Http\Controllers\Api\V1\Admin\ClientAdminController;
use App\Http\Controllers\Api\V1\Admin\IndicateurController;
use App\Http\Controllers\Api\V1\Admin\ModuleController;
use App\Http\Controllers\Api\V1\Admin\PointContactController;
use App\Http\Controllers\Api\V1\Admin\ReponseClientController;
use App\Http\Controllers\Api\V1\Admin\SiteController;
use App\Http\Controllers\Api\V1\Admin\UtilisateurController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ClientController;
use App\Http\Controllers\Api\V1\EvaluationController;
use App\Http\Controllers\Api\V1\MesureController;
use App\Http\Controllers\Api\V1\ObservationController;
use App\Http\Controllers\Api\V1\PeriodeController;
use App\Http\Controllers\Api\V1\PilotageController;
use App\Http\Controllers\Api\V1\PlanActionController;
use App\Http\Controllers\Api\V1\QuestionnaireController;
use App\Http\Controllers\Api\V1\StatutController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::get('/statut', StatutController::class)->name('statut');

    Route::post('/auth/connexion', [AuthController::class, 'connexion'])
        ->middleware('throttle:connexion')
        ->name('auth.connexion');

    // Public : logo affiché sur le tableau de bord et le formulaire QR du client.
    Route::get('/clients/{client}/logo', [ClientAdminController::class, 'afficherLogo'])->name('clients.logo');

    // Public : questionnaire ouvert par le QR Code (UC04), sans compte, et image du QR Code.
    Route::prefix('questionnaires/{code}')->name('questionnaires.')->where(['code' => '[A-Za-z0-9_-]{1,40}'])->group(function () {
        Route::get('/', [QuestionnaireController::class, 'show'])->name('show');
        Route::post('/reponses', [QuestionnaireController::class, 'repondre'])->middleware('throttle:questionnaire')->name('reponses');
        Route::get('/qr', [QuestionnaireController::class, 'qr'])->name('qr');
    });

    Route::middleware(['auth:sanctum', 'compte.actif'])->group(function () {
        Route::get('/auth/moi', [AuthController::class, 'moi'])->name('auth.moi');
        Route::post('/auth/deconnexion', [AuthController::class, 'deconnexion'])->name('auth.deconnexion');

        Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
        Route::get('/clients/{client}', [ClientController::class, 'show'])->name('clients.show');
        Route::get('/periodes', [PeriodeController::class, 'index'])->name('periodes.index');

        // Plan d'action (UC10) : RTA, managers et responsables d'action (les leurs seulement).
        Route::middleware('can:voir_plan_action')->group(function () {
            Route::get('/clients/{client}/actions', [PlanActionController::class, 'index'])->name('plan-action.index');
            Route::post('/actions', [PlanActionController::class, 'store'])->name('plan-action.store');
            Route::get('/actions/{action}', [PlanActionController::class, 'show'])->name('plan-action.show');
            Route::put('/actions/{action}', [PlanActionController::class, 'update'])->name('plan-action.update');
            Route::post('/actions/{action}/statut', [PlanActionController::class, 'changerStatut'])->name('plan-action.statut');
        });

        // Tableaux de bord d'un site (F05, F06), une permission par écran.
        Route::prefix('sites/{site}')->name('pilotage.')->group(function () {
            Route::get('/tableau-de-bord', [PilotageController::class, 'accueil'])->middleware('can:voir_tableau_de_bord')->name('accueil');
            Route::get('/dimensions/{code}', [PilotageController::class, 'dimension'])->middleware('can:voir_dimensions')->where('code', 'D[1-9]')->name('dimension');
            Route::get('/satisfaction', [PilotageController::class, 'satisfaction'])->middleware('can:voir_satisfaction')->name('satisfaction');
            Route::get('/comparaisons', [PilotageController::class, 'comparaisons'])->middleware('can:voir_comparaisons')->name('comparaisons');
        });

        // Évaluations terrain (UC06) : saisie, observations, non-conformités et cycle de vie.
        Route::middleware('can:realiser_evaluations')->group(function () {
            Route::get('/clients/{client}/evaluations', [EvaluationController::class, 'index'])->name('evaluations.index');
            Route::post('/sites/{site}/evaluations', [EvaluationController::class, 'store'])->name('evaluations.store');
            Route::get('/evaluations/{evaluation}', [EvaluationController::class, 'show'])->name('evaluations.show');
            Route::delete('/evaluations/{evaluation}', [EvaluationController::class, 'destroy'])->name('evaluations.destroy');

            Route::post('/evaluations/{evaluation}/ouverture', [EvaluationController::class, 'ouvrir'])->name('evaluations.ouverture');
            Route::post('/evaluations/{evaluation}/calcul', [EvaluationController::class, 'recalculer'])->name('evaluations.calcul');
            Route::post('/evaluations/{evaluation}/revue', [EvaluationController::class, 'passerEnRevue'])->name('evaluations.revue');
            Route::post('/evaluations/{evaluation}/corrections', [EvaluationController::class, 'demanderCorrections'])->name('evaluations.corrections');
            Route::post('/evaluations/{evaluation}/cloture', [EvaluationController::class, 'cloturer'])->name('evaluations.cloture');

            Route::put('/evaluations/{evaluation}/mesures', [MesureController::class, 'saisir'])->name('evaluations.mesures');
            Route::post('/evaluations/{evaluation}/observations', [ObservationController::class, 'store'])->name('observations.store');
            Route::put('/observations/{observation}', [ObservationController::class, 'update'])->name('observations.update');
            Route::delete('/observations/{observation}', [ObservationController::class, 'destroy'])->name('observations.destroy');
            Route::post('/evaluations/{evaluation}/actions', [ActionCorrectiveController::class, 'store'])->name('actions.store');
        });

        // Administration des clients, sites, points de contact et utilisateurs.
        Route::middleware('can:administrer_clients')->group(function () {
            Route::post('/clients', [ClientAdminController::class, 'store'])->name('clients.store');
            Route::put('/clients/{client}', [ClientAdminController::class, 'update'])->name('clients.update');
            Route::post('/clients/{client}/logo', [ClientAdminController::class, 'logo'])->name('clients.logo.store');
            Route::put('/clients/{client}/modules', [ClientAdminController::class, 'modules'])->name('clients.modules');

            Route::post('/clients/{client}/sites', [SiteController::class, 'store'])->name('sites.store');
            Route::put('/sites/{site}', [SiteController::class, 'update'])->name('sites.update');
            Route::delete('/sites/{site}', [SiteController::class, 'destroy'])->name('sites.destroy');

            Route::post('/sites/{site}/points-contact', [PointContactController::class, 'store'])->name('points-contact.store');
            Route::put('/points-contact/{pointContact}', [PointContactController::class, 'update'])->name('points-contact.update');
            Route::delete('/points-contact/{pointContact}', [PointContactController::class, 'destroy'])->name('points-contact.destroy');

            Route::get('/utilisateurs', [UtilisateurController::class, 'index'])->name('utilisateurs.index');
            Route::post('/utilisateurs', [UtilisateurController::class, 'store'])->name('utilisateurs.store');
            Route::put('/utilisateurs/{utilisateur}', [UtilisateurController::class, 'update'])->name('utilisateurs.update');
            Route::post('/utilisateurs/{utilisateur}/deblocage', [UtilisateurController::class, 'debloquer'])->name('utilisateurs.deblocage');

            Route::get('/clients/{client}/reponses', [ReponseClientController::class, 'index'])->name('reponses.index');
            Route::post('/reponses/{reponse}/ecart', [ReponseClientController::class, 'ecarter'])->name('reponses.ecart');
            Route::post('/reponses/{reponse}/reintegration', [ReponseClientController::class, 'reintegrer'])->name('reponses.reintegration');
        });

        // Référentiel : modules, pondérations, indicateurs, objectifs et seuils.
        Route::middleware('can:administrer_referentiel')->group(function () {
            Route::get('/modules', [ModuleController::class, 'index'])->name('modules.index');
            Route::put('/modules/{module}/ponderations', [ModuleController::class, 'ponderations'])->name('modules.ponderations');
            Route::get('/modules/{module}/indicateurs', [IndicateurController::class, 'index'])->name('indicateurs.index');
            Route::post('/modules/{module}/indicateurs', [IndicateurController::class, 'store'])->name('indicateurs.store');
            Route::put('/indicateurs/{indicateur}', [IndicateurController::class, 'update'])->name('indicateurs.update');
        });
    });
});
