<?php

namespace App\Jobs;

use App\Events\DataUpdatedEvent;
use App\Exceptions\ModelCouldNotBeDeleteBecauseHasActivesAssignmentsException;
use App\Models\Classe;
use App\Models\SchoolYear;
use App\Models\StudentTutorRelation;
use App\Models\TeacherYearlyAccess;
use App\Models\TeacherYearlySubject;
use App\Models\User;
use App\Models\YearlyFiliarChief;
use App\Models\YearlySubjectChief;
use App\Notifications\RealTimeNotification;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Throwable;

#[Timeout(300)]
class JobToDeleteUserAccount implements ShouldQueue
{
    use Queueable, Batchable, Dispatchable, InteractsWithQueue, SerializesModels;


    public $deleteWhenMissingModels = true;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $tenantId,
        public int $userId,
        public ?array $data = [],
    )
    {
        //
    }

    /**
     * Execute the job.
     */
     public function handle(): void
    {
        try {
            tenancy()->initialize($this->tenantId);

            if ($this->batch()?->cancelled()) {
                return;
            }

            DB::transaction(function () {

                $done = false;

                $payload = $this->data;

                $userName = $payload['full_name'];

                $email = $payload['email'];

                $tenant = tenancy()->tenant;

                $director = User::first();

                if (! $director) {

                    $this->fail("COMPTE DIRECTEUR INEXISTANT : IMPOSSIBLE DE FAIRE UNE QUELCONQUE ACTION SUR LA BASE DE DONNEES AVANT LE COMPTE DIRECTEUR");

                    return;
                }

                $schoolYear = null;

                $user = User::withTrashed()->whereId($this->userId)->first();

                $schoolYearId = $payload['schoolYearId'] ?? null;

                if($schoolYearId){

                    $schoolYear = SchoolYear::firstWhere('id', $this->data['schoolYearId']);
                    
                }

                if(!$schoolYearId || !$schoolYear){

                    $schoolYear = SchoolYear::current()->first();
                }
                

                if (!$user) {

                    $error_message = "Echec de la suppression du compte {$email} de " . $userName . " . Compte introuvable";

                    $director?->notify(new RealTimeNotification(
                        userEmail: $director?->email,
                        tenantId:  $this->tenantId,
                        title:     "Erreur de la suppression du compte {$email} de " . $userName,
                        message:   $error_message,
                        type:      'error',
                    ));

                    $this->fail($error_message);

                    return;
                }

                try {

                    if($user->hasRole('tuteur')){

                        $parent = $user->parent;

                        if($parent){

                            StudentTutorRelation::where('tutor_id', $parent->id)->delete();

                            $parent->forceDelete();
                        }

                        $user->removeRole(str()->lower('tuteur'));

                    }
                    if($user->hasRole('enseignant')){

                        $teacher = $user->teacher;

                        if($teacher && !$teacher->ensureThatTeacherDoesntHaveClasse()){

                            $message = $userName . " enseigne dans au moins une classe. Pour supprimer l'enseignant {$userName}, vous devez d'abord lui retirer toutes ses classes !";

                            if($director){

                                $director->notify(new RealTimeNotification(
                                    userEmail: $director?->email,
                                    tenantId: $this->tenantId,
                                    title:             "Vous ne pouvez pas supprimer le rôle enseignant à cet enseignant, car il est tient des classes!",
                                    message:           $message,
                                    type:              'error',
                                ));
                            }

                            throw new ModelCouldNotBeDeleteBecauseHasActivesAssignmentsException(
                                $message
                            );

                        }

                        if($teacher){


                            try {
                            
                                TeacherYearlyAccess::where('teacher_id', $teacher->id)->delete();

                                YearlySubjectChief::where('teacher_id', $teacher->id)->delete();

                                YearlyFiliarChief::where('teacher_id', $teacher->id)->delete();
                                
                                TeacherYearlySubject::where('teacher_id', $teacher->id)->delete();

                                if($schoolYear){

                                    Classe::where('school_year_id', $schoolYear->id)->where('principal_id', $teacher->id)?->update(['principal_id'=> null]);
                                }

                                $user->removeRole(str()->lower('enseignant'));

                                $done = true;

                            } catch (Throwable $e) {

                                $error_message = "Echec de la suppression du compte {$email} de " . $userName . ". erreur : " . cutter($e->getMessage(), 1500);

                                $this->fail($error_message);

                                throw $e;

                            }
                        }

                    }

                    $done = $user->forceDelete();

                } catch (Throwable $th) {

                    DB::rollBack();

                    $error_message = "Echec de la suppression du compte {$email} de " . $userName ;

                    $director?->notify(new RealTimeNotification(
                        userEmail: $director?->email,
                        tenantId:  $this->tenantId,
                        title:     $error_message,
                        message:   cutter($th->getMessage(), 2000),
                        type:      'error',
                    ));

                    $this->fail(cutter($th->getMessage(), 2000));
                    return;
                }

                if ($done) {

                    $error_message = "Le compte {$email} de " . $userName . " a été supprimé!";

                    $director?->notify(new RealTimeNotification(
                        userEmail: $director?->email,
                        tenantId:  $this->tenantId,
                        title:     "COMPTE SUPPRIME AVEC SUCCES",
                        message:   $error_message,
                        type:      'success',
                    ));
                }
            });


        } 
        catch (Throwable $th){

            $this->fail(cutter($th->getMessage(), 2000));

            return;
        }
        
        finally {
            
            broadcast(new DataUpdatedEvent(($this->tenantId)));

            tenancy()->end();
        }
    }

    
}
