<?php

namespace App\Livewire\Tenants\Students;

use App\Events\StudentsCreationTaskStartedEvent;
use App\Jobs\JobToCreateStudent;
use App\Models\ImportTask;
use Illuminate\Support\Facades\Bus;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use WireUi\Traits\WireUiActions;

#[Layout('livewire.layouts.tenant-auth-layout')]
#[Title("Tâches de migrations apprenants")]
class StudentsCreationMonitorComponent extends Component
{
    use WireUiActions;

    public ?string $batchId   = null;
    public string  $tenantId;

    public bool $showBatchModal = false;

    public ?string $selectedBatchId = null;

    public $selectedBatchTasks = [];

    public ?array $selectedBatchStats = null;

    // Compteur pour forcer le re-render — doit changer à chaque fois
    public int $renderKey = 0;

    public function mount(?string $batchId = null): void
    {
        
        $this->tenantId = tenant('id');

        $this->batchId = $batchId
            ?? session('current_batch_id')
            ?? ImportTask::whereNotNull('batch_id')->latest()->value('batch_id');
    }

    /**
     * Force un re-render propre — increment garanti différent
     */
    private function forceRefresh(): void
    {
        $this->renderKey++;
    }

    #[On('StudentsCreationsTasksStartedLiveEvent')]
    public function studentsTasksStarted(string $batchId, int $totalJobs): void
    {
        $this->batchId = $batchId;

        // session(['current_batch_id' => $this->batchId]);

        $this->notification()->send([
            'icon'        => 'success',
            'title'       => "CREATION D'APPRENANTS : File d'attente initialisée",
            'description' => "{$totalJobs} insertion(s) d'apprenants lancée(s) !",
        ]);

        $this->forceRefresh();
    }

    #[On('StudentsCreationProgressLiveEvent')]
    public function studentCreationProgress(string $batchId, string $tenantId, int $totalJobs, int $processed, int $failed, $percentage): void
    {
        $this->forceRefresh();
    }

    #[On('StudentCreatedSucessfullyLiveEvent')]
    public function studentCreated(string $studentName, ?string $message = 'Un nouvelle apprenant inséré avec succès'): void
    {
        $this->notification()->send([
            'icon'        => 'success',
            'title'       => "CREATION APPRENANT REUSSIE!" ,
            'description' => "L'apprenant " . $studentName . " a été créé avec succès!",
        ]);

        $this->forceRefresh();
    }

    #[On('AStudentCreationFailedLiveEvent')]
    public function studentCreationFailed(string $studentName, ?string $error = 'Une erreur est survenue'): void
    {
        $this->notification()->send([
            'icon'        => 'error',
            'title'       => "La création de l'apprenant " . $studentName . " a échoué!" ,
            'description' => "Erreurs : " . $error,
        ]);

        $this->forceRefresh();
    }

  
    #[On('ProcessToCreateStudentsCompletedSuccesfullyLiveEvent')]
    public function tasksCompleted(string $batchId, string $tenantId, int $totalJobs, int $processed, int $failed, $percentage): void
    {
        $this->notification()->send([
            'icon'        => $failed > 0 ? 'warning' : 'success',
            'title'       => "PROCESSUS DE CREATION APPRENANTS TERMINES",
            'timeout'     => 0,
            'description' => "Total : {$totalJobs} — Réussis : {$processed} — Échecs : {$failed} — Progression : {$percentage}% ",
        ]);

        $this->forceRefresh();
    }

    public function render()
    {

        session()->forget('current_batch_id');

        $batchIds = ImportTask::query()
            ->selectRaw('batch_id, MAX(created_at) as last_created')
            ->whereNotNull('batch_id')
            ->where('task_name', 'students-creation')
            ->groupBy('batch_id')
            ->orderByDesc('last_created')
            ->get();

        $batches = $batchIds->map(function ($item) {

            $tasks = ImportTask::where(
                'batch_id',
                $item->batch_id
            )->get();

            $batch = Bus::findBatch(
                $item->batch_id
            );

            $title = count($tasks) > 0 ? $tasks->first()?->title : '';

            return [

                'id' => $item->batch_id,

                'batch' => $batch,

                'total' => $tasks->count(),

                'success' => $tasks->where('status', 'success')->count(),

                'failed' => $tasks->where('status', 'failed')->count(),

                'pending' => $tasks->where('status', 'pending')->count(),

                'last_created' => $item->last_created,

                'title' => $title,
            ];
        });

        return view('livewire.tenants.students.students-creation-monitor-component',
            compact('batches')
        );
    }

    public function showBatch(string $batchId): void
    {
        $tasks = ImportTask::where('batch_id', $batchId)
            ->latest()
            ->get();

        $this->selectedBatchId = $batchId;

        $this->selectedBatchTasks = $tasks;

        $this->selectedBatchStats = [
            'total' => $tasks->count(),
            'success' => $tasks->where('status', 'success')->count(),
            'failed' => $tasks->where('status', 'failed')->count(),
            'pending' => $tasks->where('status', 'pending')->count(),
        ];

        $this->showBatchModal = true;
    }

    public function closeBatchModal(): void
    {
        $this->showBatchModal = false;
    }

    public function retryBatchFailures(?string $batchId = null): void
    {
        $targetBatchId = null;

        if($batchId){

            $targetBatchId = $batchId;

        }
        elseif($this->selectedBatchId){

            $targetBatchId = $this->selectedBatchId;

        }

        if($targetBatchId){

            $tasks = ImportTask::where('batch_id', $targetBatchId)
            ->where('status', 'failed')
            ->get();

            if ($tasks->isEmpty()) {
                return;
            }

            $domain = request()->getSchemeAndHttpHost();

            $jobs = $tasks->map(fn($t) => new JobToCreateStudent(tenant('id'), $t->id, $domain));

            $newBatch = Bus::batch([])->allowFailures()->dispatch();

            $tasks->each->update([
                'batch_id' => $newBatch->id,
                'status'   => 'pending',
            ]);

            StudentsCreationTaskStartedEvent::dispatch(
                tenantId:  tenant('id'),
                batchId:   $newBatch->id,
                totalJobs: $jobs->count(),
            );

            $newBatch->add($jobs);
            $this->forceRefresh();
        }
        else{

            $this->notification()->send([
                'icon'        => 'error',
                'title'       => "Erreur",
                'description' => "Veuillez sélectionner le cible de tâches à relancer!",
            ]);
        }

    }


    
    #[On('HandleAnyLiveEvent')]
    public function reloadForAny(array $data): void
    {
        $this->forceRefresh();
    }

    public function deleteBatchFailures(?string $batchId = null): void
    {
        return ;
        $batchIds = ImportTask::query()
        ->selectRaw('batch_id, MAX(created_at) as last_created')
        ->whereNotNull('batch_id')
        ->where('task_name', 'students-creation')
        ->orderByDesc('last_created')
        ->pluck('batch_id')->toArray();

        foreach($batchIds as $batch_id){

            $this->deleteBatch($batch_id);

        }
    }

    public function deleteBatchSuccess(?string $batchId = null): void
    {
        return;
        
        $batchIds = ImportTask::query()
        ->selectRaw('batch_id, MAX(created_at) as last_created')
        ->whereNotNull('batch_id')
        ->where('task_name', 'students-creation')
        ->orderByDesc('last_created')
        ->pluck('batch_id')->toArray();

        foreach($batchIds as $batch_id){

            $this->deleteBatch($batch_id);

        }
    }

    public function deleteBatch(?string $batchId = null): void
    {
        $batch = Bus::findBatch($batchId);

        ImportTask::where('batch_id', $batchId)
        ->delete();

        $batch?->delete();

        $this->forceRefresh();
    }

    public function retryAll(): void
    {
        
    }

    public function retryOne(int $taskId): void
    {
        $task = ImportTask::findOrFail($taskId);

        $task->update(['status' => 'pending', 'error' => null]);

        $domain = request()->getSchemeAndHttpHost();

        dispatch(new JobToCreateStudent(tenant('id'), $task->id, $domain));

        $this->forceRefresh();
    }

    public function deleteOne(int $taskId): void
    {
        ImportTask::find($taskId)?->delete();

        $this->forceRefresh();
    }
}