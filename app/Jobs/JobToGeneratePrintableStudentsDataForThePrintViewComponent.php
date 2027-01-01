<?php

namespace App\Jobs;

use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use App\Notifications\RealTimeNotification;
use App\Services\PDFFactory;
use App\Services\StudentsServices\StudentPrintColumns;
use App\Services\StudentsServices\StudentPrintQuery;
use App\Services\StudentsServices\StudentPrintSessionConfig;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

#[Timeout(300)]
class JobToGeneratePrintableStudentsDataForThePrintViewComponent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, Batchable;

    public array $defaultConfigs = [
        'classe_id' => null,
        'serial_id' => null,
        'filiar_id' => null,
        'promotion_id' => null,
        
        'promotionsInGroup' => null,

        'onlyTrashed' => false,
        'withoutTrashed' => true,
        'withTrashed' => false,

        'withLeaves' => false,
        'onlyLeaves' => false,
        'onlyActives' => true,

        'onlyHasClasse' => true,
        'onlyHasntClasse' => false,
        'withHasntClasse' => false,

        'gender' => null,
        'observationColumn' => true,
        
    ];

    public array $studentsTypesActivesOrNot = [
        'onlyActives' => "Seulement apprenants actifs",
        'onlyLeaves' => "Seulement apprenants déclarés abandons",
        'withLeaves' => "Tous les apprenants abandons inclus",
    ];

    public array $studentsWithOrWithoutClasses = [
        'onlyHasClasse' => "Seulement apprenants ayant de classes",
        'onlyHasntClasse' => "Seulement apprenants n'ayant pas de classe",
        'withHasntClasse' => "Tous les apprenants ayant ou pas pas de classe",
    ];

    public ?SchoolYear $schoolYear;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string     $tenantId,
        public int        $notifiableId,
        public string     $docTitle = 'liste apprenants',
        public ?int     $school_year_id = null,
        public array      $config = [
            "trashedConfig" => 'withoutTrashed',
            "leavesConfig" => 'onlyActives',
            "hasClasseConfig" => 'onlyHasClasse',
            "classe_id" => null,
            "filiar_id" => null,
            "serial_id" => null,
            "promotion_id" => null,
            "promotionInGroups" => null,
            "gender" => null,
            "city" => null,
            "department" => null,
            'tableColumns' => [],
        ],


    )
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        if ($this->tenantId) tenancy()->initialize($this->tenantId);

        try {
            
            self::checkSchoolYear();

            self::factoryBuilder();


        } catch (\Throwable $th) {

            $director = User::firstWhere('tenant_id', $this->tenantId);

            $director?->notify(new RealTimeNotification(
                userEmail: $director->email,
                tenantId:  $this->tenantId,
                title:     "ECHEC DE LA GENERATION DU DOCUMENT",
                message:   cutter($th->getMessage(), 20000),
                type:      'error',
            ));


        }
        finally{

            if ($this->tenantId) tenancy()->end();
        }
    }

    public function checkSchoolYear()
    {
        if(!$this->school_year_id){

            $schoolYear = SchoolYear::current()->first();

            if($schoolYear){

                $this->schoolYear = $schoolYear;

                $this->school_year_id = $schoolYear->id;
            }
        }
        else{

            $schoolYear = SchoolYear::firstWhere('id', $this->school_year_id);

            if($schoolYear && $schoolYear->is_active){

                $this->schoolYear = $schoolYear;

                $this->school_year_id = $schoolYear->id;
            }
            else{

                $director = User::firstWhere('tenant_id', $this->tenantId);

                $director?->notify(new RealTimeNotification(
                    userEmail: $director->email,
                    tenantId:  $this->tenantId,
                    title:     "ECHEC DE LA GENERATION DU DOCUMENT",
                    message:   "Année scolaire non définie ou introuvable",
                    type:      'error',
                ));

                $this->fail("Année scolaire non définie ou introuvable");

                return;
            }
        }
    }

    public function getStudents() : \Illuminate\Support\Collection
    {
        return StudentPrintQuery::get($this->config, $this->school_year_id);
    }


    public function factoryBuilder()
    {
        $tableColumns = StudentPrintColumns::resolve($this->config['tableColumns'] ?? null);

        $totalCount = StudentPrintQuery::count($this->config, $this->school_year_id);

        $threshold = config('app.pdf_large_dataset_warning', 5000);

        if ($totalCount > $threshold) {
            logger()->warning('Génération PDF sur un volume important', [
                'tenant_id' => $this->tenantId,
                'count'     => $totalCount,
                'doc_title' => $this->docTitle,
            ]);
        }

        $rows = StudentPrintQuery::getFormattedRows($this->config, $this->school_year_id, $tableColumns);

        $schoolYear = $this->schoolYear;

        $printed_at = now()->isoFormat('dddd D MMMM YYYY [à] HH:mm');

        $pdf_title = StudentPrintQuery::resolveDocTitle($this->config ? $this->config :  StudentPrintSessionConfig::filterConfig());

        $viewData = [
            'rows'            => $rows,
            'printed_at'      => $printed_at,
            'allStudents'     => $totalCount,
            'totalActifs'     => $totalCount, // à ajuster si tu veux un compte distinct des actifs
            'pdf_title'       => $pdf_title,
            'target'          => 'students',
            'eventName'       => 'StudentsPDFCompletedSuccessfullyLiveEvent',
            'tableColumns'    => $tableColumns,
            'isPdf'           => true,
            'repeatHeader'    => false,
            'schoolYear'      => $schoolYear
        ];

        PDFFactory::dispatch(
            view:           'livewire.tenants.students.Students-printable-list-component',
            data:            $viewData,
            filename:        Str::slug($this->docTitle),
            category:        'students',
            overrides:       ['landscape' => true],
            documentType:    'student_list',
            tenantId:        $this->tenantId,
            notifiableId:    $this->notifiableId,
            docDBInfos:      [
                'classe_id'                 => isset($this->config['classe_id']) ? 
                                               $this->config['classe_id'] : null, 
                'filiar_id'                 => isset($this->config['filiar_id']) ? 
                                               $this->config['filiar_id'] : null,
                'promotion_id'              => isset($this->config['promotion_id']) ? 
                                               $this->config['promotion_id'] : null,
                'serial_id'                 => isset($this->config['serial_id']) ? 
                                               $this->config['serial_id'] : null,
                'promotionsGrouped'         => isset($this->config['promotionInGroups']) ? 
                                               $this->config['promotionInGroups'] : null,
            ],
            repeatHeader: false,
        );
    }
}
  