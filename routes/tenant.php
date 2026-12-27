<?php

declare(strict_types=1);

use App\Livewire\Auth\LogoutComponent;
use App\Livewire\Auth\PasswordForgotPage;
use App\Livewire\Auth\PasswordUpdatePage;
use App\Livewire\Auth\ResetPasswordPage;
use App\Livewire\Auth\TenantLogin;
use App\Livewire\Tenants\Classes\ClasseProfil;
use App\Livewire\Tenants\Classes\ClassesPortal;
use App\Livewire\Tenants\Classes\ClassesPrintableDocumentsPage;
use App\Livewire\Tenants\Classes\ClassesPrintableListComponent;
use App\Livewire\Tenants\Classes\ClassesPrintsManagerComponent;
use App\Livewire\Tenants\Classes\CreateClasseComponent;
use App\Livewire\Tenants\Classes\EditClasseComponent;
use App\Livewire\Tenants\Classes\InsertStudentsMarksIntoDBComponent;
use App\Livewire\Tenants\Classes\ManageClasseModulesPeriods;
use App\Livewire\Tenants\Classes\ManageClasseYearlyResponsiblesComponent;
use App\Livewire\Tenants\Classes\ManageYearlyClasseSubjectsTeacherComponent;
use App\Livewire\Tenants\Classes\MarkRankingPrintableListComponent;
use App\Livewire\Tenants\Classes\MarkRankingPrintsManagerComponent;
use App\Livewire\Tenants\Classes\MarksRankingPrintableDocumentsPage;
use App\Livewire\Tenants\Classes\MigrateStudentsToClassesComponent;
use App\Livewire\Tenants\Classes\StudentsMarksManagerComponent;
use App\Livewire\Tenants\Components\MaintenancePage;
use App\Livewire\Tenants\Epreuves\ManageEpreuves;
use App\Livewire\Tenants\Filiars\CreateFiliarComponent;
use App\Livewire\Tenants\Filiars\FiliarProfil;
use App\Livewire\Tenants\Filiars\FiliarsPortal;
use App\Livewire\Tenants\Filiars\FiliarStudentsListComponent;
use App\Livewire\Tenants\Filiars\FiliarTeachersListComponent;
use App\Livewire\Tenants\Filiars\ManageFiliarChiefsComponent;
use App\Livewire\Tenants\Filiars\ManageFiliarComponent;
use App\Livewire\Tenants\Galleries\CreateGalleryComponent;
use App\Livewire\Tenants\Galleries\ManageGalleriesComponent;
use App\Livewire\Tenants\HelpGuideComponent;
use App\Livewire\Tenants\HomePage;
use App\Livewire\Tenants\Modules\ManageModuleClasseValidationsComponent;
use App\Livewire\Tenants\Modules\ManageModuleSkillsComponent;
use App\Livewire\Tenants\MyProfilPage;
use App\Livewire\Tenants\Parents\CreateTutors;
use App\Livewire\Tenants\Parents\ManageParentsStudentsRelationComponent;
use App\Livewire\Tenants\Parents\ParentProfil;
use App\Livewire\Tenants\Parents\ParentsPortal;
use App\Livewire\Tenants\Parents\TutorsCreationMonitorComponent;
use App\Livewire\Tenants\Personnels\CreatePersonnels;
use App\Livewire\Tenants\Personnels\EditPersonnel;
use App\Livewire\Tenants\Personnels\ManagePersonnelProfilPhotoComponent;
use App\Livewire\Tenants\Personnels\PersonnelsPage;
use App\Livewire\Tenants\ProfilPhotoManagerByDirectorComponent;
use App\Livewire\Tenants\Promotions\CreatePromotionComponent;
use App\Livewire\Tenants\Promotions\ManagePromotionComponent;
use App\Livewire\Tenants\Promotions\PromotionProfil;
use App\Livewire\Tenants\Promotions\PromotionsPortal;
use App\Livewire\Tenants\Promotions\PromotionStudentsComponent;
use App\Livewire\Tenants\Promotions\PromotionTeachersComponent;
use App\Livewire\Tenants\Reports\BulletinsPrintableDocumentsPage;
use App\Livewire\Tenants\Reports\BulletinsPrintableListComponent;
use App\Livewire\Tenants\Reports\BulletinsPrintsManagerComponent;
use App\Livewire\Tenants\Reports\MarksDiagnosticForTeachersPrintableDocumentsPage;
use App\Livewire\Tenants\Reports\MarksDiagnosticManagerComponent;
use App\Livewire\Tenants\Reports\MarksDiagnosticPrintableListComponent;
use App\Livewire\Tenants\Schoolyears\CreateSchoolYear;
use App\Livewire\Tenants\Schoolyears\ManageSchoolYearComponent;
use App\Livewire\Tenants\Schoolyears\SchoolYearProfil;
use App\Livewire\Tenants\Schoolyears\SchoolYearsPortal;
use App\Livewire\Tenants\SendEpreuvesComponent;
use App\Livewire\Tenants\Serials\CreateSerialComponent;
use App\Livewire\Tenants\Serials\ManageSerialComponent;
use App\Livewire\Tenants\Serials\SerialProfil;
use App\Livewire\Tenants\Serials\SerialsPortal;
use App\Livewire\Tenants\Serials\SerialStudentsListComponent;
use App\Livewire\Tenants\Serials\SerialTeachersListComponent;
use App\Livewire\Tenants\SettingsComponent;
use App\Livewire\Tenants\Skills\ManageSkillsComponent;
use App\Livewire\Tenants\Stats\MoyenneIntervalStatsManagerComponent;
use App\Livewire\Tenants\Stats\MoyenneIntervalStatsPrintableDocumentPage;
use App\Livewire\Tenants\Stats\MoyenneIntervalStatsPrintableListComponent;
use App\Livewire\Tenants\Stats\PeriodicalStatistiqueComponent;
use App\Livewire\Tenants\StudentDataManagerByDirectorComponent;
use App\Livewire\Tenants\Students\CreateStudents;
use App\Livewire\Tenants\Students\ManageStudentClassroomComponent;
use App\Livewire\Tenants\Students\ManageStudentParentsRelationComponent;
use App\Livewire\Tenants\Students\MarksPrintableDocumentsPage;
use App\Livewire\Tenants\Students\MarksPrintableListComponent;
use App\Livewire\Tenants\Students\MarksPrintsManagerComponent;
use App\Livewire\Tenants\Students\StudentMarksComponent;
use App\Livewire\Tenants\Students\StudentProfilPage;
use App\Livewire\Tenants\Students\StudentsCreationMonitorComponent;
use App\Livewire\Tenants\Students\StudentsPortal;
use App\Livewire\Tenants\Students\StudentsPrintableDocumentsPage;
use App\Livewire\Tenants\Students\StudentsPrintableListComponent;
use App\Livewire\Tenants\Students\StudentsPrintsManagerComponent;
use App\Livewire\Tenants\Subjects\CreateSubjectComponent;
use App\Livewire\Tenants\Subjects\ManagePromotionSpecialityCoefComponent;
use App\Livewire\Tenants\Subjects\ManageSubjectAPTimeComponent;
use App\Livewire\Tenants\Subjects\ManageSubjectChiefsComponent;
use App\Livewire\Tenants\Subjects\ManageSubjectComponent;
use App\Livewire\Tenants\Subjects\SubjectProfil;
use App\Livewire\Tenants\Subjects\SubjectsPortal;
use App\Livewire\Tenants\Subscription\RequestSubscriptionComponent;
use App\Livewire\Tenants\Teachers\CreateTeachers;
use App\Livewire\Tenants\Teachers\ManageTeacherSubjectsComponent;
use App\Livewire\Tenants\Teachers\ManageTeacherYearlyClassesAssignmentComponent;
use App\Livewire\Tenants\Teachers\TeacherProfilPage;
use App\Livewire\Tenants\Teachers\TeachersCreationMonitorComponent;
use App\Livewire\Tenants\Teachers\TeachersPortal;
use App\Livewire\Tenants\Teachers\TeachersPrintableDocumentsPage;
use App\Livewire\Tenants\Teachers\TeachersPrintableListComponent;
use App\Livewire\Tenants\Teachers\TeachersPrintsManagerComponent;
use App\Livewire\Tenants\TenantDashboard;
use App\Livewire\Tenants\Testimonials\CreateTestimonialComponent;
use App\Livewire\Tenants\Testimonials\ManageTestimonialsComponent;
use App\Livewire\Tenants\Timeplans\TimePlanDashboard;
use App\Livewire\Tenants\TimePlans\TimePlanPrintableDocumentsPage;
use App\Livewire\Tenants\TimePlans\TimePlanPrintableListComponent;
use App\Livewire\Tenants\TimePlans\TimePlanPrintsManagerComponent;
use App\Livewire\Tenants\UpdateProfilePhoto;
use App\Livewire\Tenants\UpdateUserProfilePage;
use App\Livewire\Tenants\UserDownloadableDocumentsPage;
use App\Livewire\Tenants\Users\AccountsDashboard;
use App\Livewire\Tenants\Users\MyEpreuvesComponent;
use App\Livewire\Tenants\Users\NotificationsPage;
use App\Livewire\Tenants\Users\Parent\ParentDashboard;
use App\Livewire\Tenants\Users\Parent\ParentStudentsBulletinViewer;
use App\Livewire\Tenants\Users\Parent\ParentStudentsMarksViewer;
use App\Livewire\Tenants\Users\Parent\ParentStudentTimePlanViewer;
use App\Livewire\Tenants\Users\Pp\PrincipalClasseStudentsMarksComponent;
use App\Livewire\Tenants\Users\Pp\PrincipalClasseTeachersComponent;
use App\Livewire\Tenants\Users\Pp\PrincipalClasseTutorsComponent;
use App\Livewire\Tenants\Users\Teacher\TeacherClasseMarksManagerComponent;
use App\Livewire\Tenants\Users\Teacher\TeacherClasseMarksViewer;
use App\Livewire\Tenants\Users\Teacher\TeacherClasseStudentsViewer;
use App\Livewire\Tenants\Users\Teacher\TeacherClasseTimePlan;
use App\Livewire\Tenants\Users\Teacher\TeacherDashboard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

Route::middleware([
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
    'web',
])->group(function () {

    Route::post('/broadcasting/auth', function () {
        return Broadcast::auth(request());
    });

    // ─── Auth ─────────────────────────────────────────────────────────
    Route::get('/login', TenantLogin::class)->name('login')->middleware('guest:tenant');

    Route::get('/mot-de-passe-oublie/{token?}/{email?}', PasswordForgotPage::class)->middleware('guest:tenant')->name('tenant.password.forgot');

    Route::get('/password-reset/{token?}/{email?}', ResetPasswordPage::class)->middleware('guest:tenant')->name('tenant.password.reset');

    Route::get('/', HomePage::class)->name('tenants.home');

    Route::get('/deconnexion-force', LogoutComponent::class)->name('tenant.logout.force')->middleware('web');

    Route::post('/logout', function () {

        Auth::guard('tenant')->logout();
        Session::invalidate();
        Session::regenerateToken();

        return redirect()->route('login');
    })->name('logout')->middleware('auth:tenant');

    Route::get('/plateforme-en-maintenance', MaintenancePage::class)->name('tenant.maintenance')->middleware(['tenant.maintaining']);

    // ─── Pages authentifiées ──────────────────────────────────────────
    Route::middleware(['auth:tenant', 'tenant.domain.open', 'tenant.domain.not.deleted.at', 'logout.when.inactivity.too.long'])->group(function () {

        Route::get('/changer-mot-de-passe', PasswordUpdatePage::class)->name('tenant.update.password');

        // ── Directeur ─────────────────────────────────────────────────
        Route::middleware(['role:directeur'])->prefix('administration')->name('tenant.')->group(function () {
            
            // ANNEES SCOLAIRES
            Route::get('/annees-scolaires/portail', SchoolYearsPortal::class)->name('schoolyears.portal');

            Route::get('/abonnement', RequestSubscriptionComponent::class)->name('subscription.request');

            Route::get('/opinions', ManageTestimonialsComponent::class)->name('testimonials.index')->middleware(['tenant.has.active.schoolYear', 'tenant.has.active.subscription']);

            Route::get('/annees-scolaires/details-annee-scolaire/{school_year}', SchoolYearProfil::class)->name('schoolyear.profil');

            Route::get('/annees-scolaires/creation-nouvelle-annee', CreateSchoolYear::class)->name('schoolYears.create');

            
            Route::get('/annees-scolaires/{school_year}/edition', ManageSchoolYearComponent::class)->name('schoolYears.edit')->middleware(['tenant.has.active.subscription']);

            //GALLERY
            Route::get('/galleries/ajout', CreateGalleryComponent::class)->name('galleries.create')->middleware(['tenant.has.active.subscription']);
            
            Route::get('/galleries', ManageGalleriesComponent::class)->name('galleries.index')->middleware(['tenant.has.active.subscription']);

            Route::get('/guide-prise-en-mains', HelpGuideComponent::class)->name('guide.help');

        });

        Route::middleware(['role:directeur', 'tenant.has.active.schoolYear', 'tenant.has.active.subscription'])->prefix('administration')->name('tenant.')->group(function () {
            
            // TABLEAU DE BORD DIRECTEUR
            Route::get('/', TenantDashboard::class)->name('dashboard');

            Route::get('/settings', SettingsComponent::class)->name('settings');

            //PERSONNELS
            Route::get('/personnels/ajout', CreatePersonnels::class)->name('personnels.create');

            Route::get('/personnels/{personnel}/edition', EditPersonnel::class)->name('personnels.edit');

            Route::get('/personnels/page', PersonnelsPage::class)->name('personnels.page');

            Route::get('/personnels/edition-photo-profil/{personnel}', ManagePersonnelProfilPhotoComponent::class)->name('personnels.manage.profil.photo');

            // LES COMPTES
            Route::get('/enseignants/les-comptes', AccountsDashboard::class)->name('accounts');

            // PROMOTIONS
            Route::get('/promotions', PromotionsPortal::class)->name('promotions.portal');

            Route::get('/promotions/details-promotion/{promotion_slug}', PromotionProfil::class)->name('promotion.profil');

            Route::get('/promotions/details-promotion/{promotion_slug}/les-apprenenats', PromotionStudentsComponent::class)->name('promotion.students');
            Route::get('/promotions/details-promotion/{promotion_slug}/les-enseignants', PromotionTeachersComponent::class)->name('promotion.teachers');


            Route::get('/promotions/{promotion_slug}/edition', ManagePromotionComponent::class)->name('promotion.edit');

            Route::get('/promotions/nouvelle-promotion', CreatePromotionComponent::class)->name('promotion.create');

            // LES MATIERES
            Route::get('/matieres/portail-des-matieres', SubjectsPortal::class)->name('subjects.portal');

            Route::get('/matieres/details-matiere/{subject_slug}', SubjectProfil::class)->name('subject.profil');

            Route::get('/gestion-modules/plannification-periodique', ManageClasseModulesPeriods::class)->name('modules.periods.manager');

            Route::get('/modules-competences', ManageModuleSkillsComponent::class)
                ->name('modules.skills.manage');

            Route::get('/competences', ManageSkillsComponent::class)
                ->name('skills.manage');

            Route::get('/modules-seuils-validation', ManageModuleClasseValidationsComponent::class)->name('modules.validations.manage');


            Route::get('/matieres/nouvelle-matiere', CreateSubjectComponent::class)->name('subject.create');
            Route::get('/matieres/{subject_slug}/edition', ManageSubjectComponent::class)->name('subject.edit');
            Route::get('/matieres/{subject_slug}/AE/edition', ManageSubjectChiefsComponent::class)->name('subject.edit.ae');
            Route::get('/matieres/les-heures-ap/{subject_slug?}', ManageSubjectAPTimeComponent::class)->name('subject.manage.aptime');

            // FILIERES
            Route::get('/filiars/portail-des-filiars', FiliarsPortal::class)->name('filiars.portal');

            Route::get('/filieres/details-filiere/{filiar_slug}', FiliarProfil::class)->name('filiar.profil');
            
            Route::get('/filieres/details-filiere/{filiar_slug}/les-apprenenats', FiliarStudentsListComponent::class)->name('filiar.students');
            Route::get('/filieres/details-filiere/{filiar_slug}/les-enseignants', FiliarTeachersListComponent::class)->name('filiar.teachers');

            Route::get('/filieres/nouvelle-filiere', CreateFiliarComponent::class)->name('filiar.create');
            Route::get('/filieres/{filiar_slug}/edition', ManageFiliarComponent::class)->name('filiar.edit');
            
            Route::get('/filieres/{filiar_slug?}/AE/edition', ManageFiliarChiefsComponent::class)->name('filiar.edit.ca');
            
            // SERIES
            Route::get('/series/portail-des-series', SerialsPortal::class)->name('serials.portal');

            Route::get('/series/details-serie/{serial_slug}', SerialProfil::class)->name('serial.profil');

            Route::get('/series/details-serie/{serial_slug}/les-apprenenats', SerialStudentsListComponent::class)->name('serial.students');
            Route::get('/series/details-serie/{serial_slug}/les-enseignants', SerialTeachersListComponent::class)->name('serial.teachers');


            Route::get('/series/nouvelle-serie', CreateSerialComponent::class)->name('serial.create');

            Route::get('/series/{serial_slug}/edition', ManageSerialComponent::class)->name('serial.edit');


            // LES CLASSES
            Route::get('/classes/portail-classses', ClassesPortal::class)->name('classes.portal');

            Route::get('/classes/details-classe/{classe_slug}', ClasseProfil::class)->name('classe.profil');

            Route::get('/classes/nouvelle-classe', CreateClasseComponent::class)->name('classes.create');

            Route::get('/classes/{classe_slug}/edition', EditClasseComponent::class)->name('classe.edit');

            Route::get('/classes/{classe_slug}/insertion-notes/{subject_slug?}', InsertStudentsMarksIntoDBComponent::class)->name('classe.students.marks.insertion');

            Route::get('/classes/{classe_slug}/gestion-notes/{subject_slug?}', StudentsMarksManagerComponent::class)->name('classe.students.marks.manager');

            Route::get('/classes/migration-des-apprenants/{classe_slug?}', MigrateStudentsToClassesComponent::class)->name('classe.migrate.students');

            Route::get('/classes/{classe_slug}/gestion-pp-responsables', ManageClasseYearlyResponsiblesComponent::class)->name('classe.respos');

            Route::get('/classes/{classe_slug}/gestion-enseignant-par-matiere', ManageYearlyClasseSubjectsTeacherComponent::class)->name('classe.manage.subjects.teacher');

            // Classes — impressions / docs (modules documents)
            Route::middleware('tenant.module:custom_prints')->group(function () {
                Route::get('/classes/impression', ClassesPrintableListComponent::class)->name('classes.print.list');
                Route::get('/classes/gestion-impression/configuration', ClassesPrintsManagerComponent::class)->name('classes.print.configuration');
            });

            Route::middleware('tenant.module:printable_docs')->group(function () {
                Route::get('/classes/documents/imprimable/{filiar_slug?}', ClassesPrintableDocumentsPage::class)->name('classes.docs');
            });

            // NOTES (marks_management + impressions)
            Route::middleware('tenant.module:marks_management')->group(function () {
                Route::middleware('tenant.module:custom_prints')->group(function () {
                    Route::get('/notes/gestion-impression/configuration/{classe_slug?}', MarksPrintsManagerComponent::class)->name('notes.print.configuration');
                });

                Route::middleware('tenant.module:printable_docs')->group(function () {
                    Route::get('/notes/impression/previsualisation', MarksPrintableListComponent::class)->name('notes.print.preview');
                    Route::get('/notes/documents/imprimable/{classe_slug?}', MarksPrintableDocumentsPage::class)->name('notes.docs');
                });
            });

            // LES MEILLEURS - FAIBLES APPRENANTS
            Route::middleware('tenant.module:rankings')->group(function () {
                Route::middleware('tenant.module:custom_prints')->group(function () {
                    Route::get('/apprenants-remarquables/gestion-impression/configuration/{classe_slug?}', MarkRankingPrintsManagerComponent::class)->name('students.bests.weaks.print.configuration');
                });

                Route::middleware('tenant.module:printable_docs')->group(function () {
                    Route::get('/apprenants-remarquables/impression/previsualisation', MarkRankingPrintableListComponent::class)->name('students.bests.weaks.print.preview');
                    Route::get('/apprenants-remarquables/documents/imprimable/{classe_slug?}', MarksRankingPrintableDocumentsPage::class)->name('students.bests.weaks.docs');
                });
            });

            // RAPPORTS NOTES EFFECTUEES PAR ENSEIGNANTS
            Route::middleware('tenant.module:marks_reports')->group(function () {
                Route::get('/rapport-notes/gestion-impression/configuration/{classe_slug?}', MarksDiagnosticManagerComponent::class)->name('marks.reports.print.configuration');
                Route::get('/rapport-notes/impression/previsualisation', MarksDiagnosticPrintableListComponent::class)->name('marks.reports.print.preview');
                Route::get('/rapport-notes/documents/imprimable/{classe_slug?}', MarksDiagnosticForTeachersPrintableDocumentsPage::class)->name('marks.reports.docs');
            });

            // GESTION DES BULLETINS
            Route::middleware('tenant.module:pdf_bulletins')->group(function () {
                Route::get('/bulletins/gestion-impression/configuration/{classe_slug?}', BulletinsPrintsManagerComponent::class)->name('bulletins.print.configuration');
                Route::get('/bulletins/impression/previsualisation', BulletinsPrintableListComponent::class)->name('bulletins.print.preview');
                Route::get('/bulletins/documents/imprimable/{classe_slug?}', BulletinsPrintableDocumentsPage::class)->name('bulletins.docs');
            });

            // GESTION DES STATS (semestrielles OU annuelles)
            Route::middleware('tenant.module:semester_statistics,annual_statistics')->group(function () {
                Route::get('/statistiques/gestion-impression/configuration/{classe_slug?}', MoyenneIntervalStatsManagerComponent::class)->name('stats.print.configuration');
                Route::get('/statistiques/impression/previsualisation', MoyenneIntervalStatsPrintableListComponent::class)->name('stats.print.preview');
                Route::get('/statistiques/documents/imprimable/{classe_slug?}', MoyenneIntervalStatsPrintableDocumentPage::class)->name('stats.docs');
                Route::get('/statistiques-semestrielles', PeriodicalStatistiqueComponent::class)->name('stats.general');
            });


            // LES EMPLOIS
            Route::get('/emplois-du-temps/gestion', TimePlanDashboard::class)->name('timeplans.dashboard');

            Route::get('emplois-du-temps/impression', TimePlanPrintsManagerComponent::class)
                ->name('timeplans.print.manager');

            Route::get('emplois-du-temps/impression-apercu', TimePlanPrintableListComponent::class)
                ->name('timeplans.print.preview');

            Route::get('emplois-du-temps/documents-disponibles-telechargement', TimePlanPrintableDocumentsPage::class)
                ->name('timeplans.docs');

            // LES ENSEIGNANTS
            Route::get('/enseignants/portail-enseignants', TeachersPortal::class)->name('teachers.portal');

            Route::get('/enseignants/ajout', CreateTeachers::class)->name('teachers.create');

            Route::get('/enseignants/status-des-ajouts', TeachersCreationMonitorComponent::class)->name('teachers.crud.tasks');

            Route::get('/details/enseignant/profil/{teacher_uuid}', TeacherProfilPage::class)->name('teacher.profil');

            Route::get('/enseignants/gestion-des-matieres/{teacher_uuid?}', ManageTeacherSubjectsComponent::class)->name('teacher.manage.subjects');

            Route::get('/enseignants/{teacher_uuid}/gestion-classes', ManageTeacherYearlyClassesAssignmentComponent::class)->name('teacher.manage.classes');

            Route::middleware('tenant.module:custom_prints')->group(function () {
                Route::get('/enseignants/impression', TeachersPrintableListComponent::class)->name('teachers.print.list');
                Route::get('/enseignants/gestion-impression/configuration/{classe_slug?}', TeachersPrintsManagerComponent::class)->name('teachers.print.configuration');
            });

            Route::middleware('tenant.module:printable_docs')->group(function () {
                Route::get('/enseignants/documents/imprimable/{classe_slug?}', TeachersPrintableDocumentsPage::class)->name('teachers.docs');
            });

            // LES ELEVES
            Route::get('/apprenants/portail-apprenants', StudentsPortal::class)->name('students.portal');

            Route::get('/apprenants/ajout', CreateStudents::class)->name('students.create');

            Route::get('/apprenants/status-des-ajouts', StudentsCreationMonitorComponent::class)->name('students.crud.tasks');

            Route::middleware('tenant.module:custom_prints')->group(function () {
                Route::get('/apprenants/vue-page-impression', StudentsPrintableListComponent::class)->name('students.print.list');
                Route::get('/apprenants/gestion-impression/configuration/{classe_slug?}', StudentsPrintsManagerComponent::class)->name('students.print.configuration');
            });

            Route::middleware('tenant.module:printable_docs')->group(function () {
                Route::get('/apprenants/documents/imprimable/{classe_slug?}', StudentsPrintableDocumentsPage::class)->name('students.docs');
            });

            Route::get('/apprenant/gestion-de-classe-actuelle/{student_uuid}', ManageStudentClassroomComponent::class)->name('student.manage.classe');

            Route::get('/apprenant/profil/{student_uuid}', StudentProfilPage::class)->name('student.profil');

            Route::get('/apprenant/editions-des-relations-parents-apprenants/{student_uuid}', ManageStudentParentsRelationComponent::class)->name('student.manage.relations');

            Route::middleware('tenant.module:marks_management')->group(function () {
                Route::get('/details/apprenant/les-notes/{student_uuid}', StudentMarksComponent::class)->name('student.marks');
            });

            // LES PARENTS
            Route::get('/parents-tuteurs/portail-parents-des-apprenants', ParentsPortal::class)->name('parents.portal');

            Route::get('/parents-tuteurs/ajout', CreateTutors::class)->name('parents.create');

            Route::get('/parents-tuteurs/status-des-ajouts', TutorsCreationMonitorComponent::class)->name('parents.crud.tasks');

            Route::get('/parents-tuteurs/editions-des-relations-parents-apprenants/{parent_uuid}', ManageParentsStudentsRelationComponent::class)->name('parents.manage.relations');

            Route::get('/details/parent-des-apprenants/profil/{parent_uuid}', ParentProfil::class)->name('parent.profil');

            Route::get('/mise-a-jour-photo-de-profil-utilisateur/{target}/{modelUuid}', ProfilPhotoManagerByDirectorComponent::class)->name('director.manage.profil.photo');
            
            Route::get('/mise-a-jour-informations/apprenant/{studentUuid}', StudentDataManagerByDirectorComponent::class)->name('director.manage.student.data');

            Route::get('/les-epreuves/gestion', ManageEpreuves::class)->name('director.manage.epreuves');

        });

        Route::get('/centre-de-notifications', NotificationsPage::class)->name('tenant.notifications.center');

        Route::get('/profil/mise-a-jour-donnees', UpdateUserProfilePage::class)->name('tenant.update.user.data');
        
        Route::get('/envoie-des-epreuves', SendEpreuvesComponent::class)->name('tenant.send.epreuves')->middleware('roles.director.and.teachers');

        //TESTIMONIALS
        Route::get('/opinions/ajout', CreateTestimonialComponent::class)->name('tenant.testimonials.create')->middleware(['tenant.has.active.subscription']);

        Route::middleware(['tenant.has.active.subscription', 'tenant.domain.open.for.others.too', 'user.not.blocked'])->group(function () {

            Route::get('/mon-profil', MyProfilPage::class)->name('tenant.my.profil');

            Route::get('/documents/telechargeable', UserDownloadableDocumentsPage::class)->name('tenant.documents.page')->middleware('roles.director.and.teachers');

            Route::get('/mon-profil/editer-photo-profil', UpdateProfilePhoto::class)->name('tenant.update.profil.photo');

            Route::get('/mon-espace-mes-epreuves', MyEpreuvesComponent::class)->name('tenant.my.epreuves')->middleware('roles.director.and.teachers');
            
            // ESPACE ENSEIGNANT
            Route::middleware([
                'role:enseignant',
                'teacher.not.blocked',
                'has.valid.access',
                'tenant.module:teacher_portal',
            ])->name('tenant.teacher.')->group(function () {
                
                Route::get('/mon-espace-enseignant', TeacherDashboard::class)->name('my.dashboard');

                Route::get('/mon-espace-enseignant/{classe_slug}/{subject_slug}/les-notes', TeacherClasseMarksViewer::class)
                    ->name('classe.marks')
                    ->middleware('tenant.module:marks_management');
                
                Route::get('/mon-espace-enseignant/{classe_slug}/{subject_slug}/insertion-notes', TeacherClasseMarksManagerComponent::class)
                    ->name('classe.marks.manager')
                    ->middleware(['tenant.classe.is.active.and.not.locked', 'tenant.module:marks_management']);
                
                Route::get('/mon-espace-enseignant/{classe_slug}/{subject_slug}/liste-apprenants', TeacherClasseStudentsViewer::class)->name('classe.students');

                Route::get('/mon-espace-enseignant/{classe_slug}/{subject_slug}/emploi-du-temps', TeacherClasseTimePlan::class)->name('classe.timeplan');

                // ── ESPACE PP ─────────────────────────────────────────────────────
                Route::middleware('teacher.is.classe.principal')->prefix('espace-pp')->group(function () {
                    
                    Route::get('/{classe_slug}/les-notes-de-classes', PrincipalClasseStudentsMarksComponent::class)
                        ->name('pp.students.marks')
                        ->middleware('tenant.module:marks_management');
                    
                    Route::get('/{classe_slug}/liste-des-profs-de-la-classe', PrincipalClasseTeachersComponent::class)->name('pp.classe.teachers.list');
                    
                    Route::get('/{classe_slug}/liste-des-parents-de-la-classe', PrincipalClasseTutorsComponent::class)->name('pp.classe.tutors.list');
                });
            });

            Route::get('configurations/matieres/gestion-des-coefiscients/{subject_slug?}/{uuid?}', ManagePromotionSpecialityCoefComponent::class)
                ->name('tenant.subjects.coefs.manage')
                ->middleware(['role:directeur|enseignant']);

            // ── Tuteur ────────────────────────────────────────────────────
            Route::middleware(['role:tuteur', 'parent.is.active', 'tenant.module:parent_portal'])->group(function () {
                Route::get('/mon-espace-parent', ParentDashboard::class)->name('tenant.parent.space');

                Route::get('/mon-espace-parent/{student_uuid}/notes-enfant', ParentStudentsMarksViewer::class)
                    ->name('tenant.parent.space.marks')
                    ->middleware('tenant.module:marks_management');

                Route::get('/mon-espace-parent/{student_uuid}/bulletin-de-notes-enfant', ParentStudentsBulletinViewer::class)
                    ->name('tenant.parent.space.bulletin')
                    ->middleware('tenant.module:pdf_bulletins');

                Route::get('/mon-espace-parent/{student_uuid}/emploi-du-temps-enfant',
                ParentStudentTimePlanViewer::class)
                    ->name('tenant.parent.space.timeplan')
                    ->middleware('tenant.module:timetable');
            });

            // ── Élève ─────────────────────────────────────────────────────
            Route::middleware(['role:eleve', 'tenant.module:student_portal'])->prefix('student')->name('student.')->group(function () {
                // sera rempli au fur et à mesure
            });

        });
        
    });

});
