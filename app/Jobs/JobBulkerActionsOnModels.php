<?php

namespace App\Jobs;

use App\Events\DataUpdatedEvent;
use App\Models\User;
use App\Notifications\RealTimeNotification;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

#[Timeout(300)]
class JobBulkerActionsOnModels implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, Batchable;

    public int $tries = 2;

    protected array $allowedsMethods = ['delete', 'forceDelete', 'update', 'restore'];

    public function __construct(
        public string  $tenantId,
        public string  $model,
        public array   $ids,
        public string  $method,
        public ?array  $options = [],
        public bool    $withTrashedDeleted = true,
        public ?string $taskTitle = "ACTION EN MASSE SUR LA BASE DE DONNEES",
        public bool    $force = false,
    ) {}

    public function handle(): void
    {
        $director = null;
        $done = 0;
        $errors = [];

        try {
            tenancy()->initialize($this->tenantId);

            $director = User::first();

            if (!$director) {
                $this->fail("COMPTE DIRECTEUR INEXISTANT : IMPOSSIBLE D'EXECUTER L'ACTION");
                return;
            }

            // Vérifié ici pour que handle() s'arrête vraiment
            if (!in_array($this->method, $this->allowedsMethods, true)) {
                $this->notifyDirector($director, "Méthode ou action invalide !", "Méthode ou action invalide !", 'error');
                $this->fail("Méthode ou action invalide !");
                return;
            }

            $query = $this->model::query();

            if ($this->withTrashedDeleted && in_array(SoftDeletes::class, class_uses_recursive($this->model), true)) {
                $query->withTrashed();
            }

            $query->whereIn('id', $this->ids)
                ->chunkById(200, function (Collection $models) use (&$done, &$errors) {
                    foreach ($models as $model) {
                        try {
                            if ($this->force && property_exists($model, 'forceDeletionRequested')) {
                                $model->forceDeletionRequested = true;
                            }

                            $result = empty($this->options)
                                ? $model->{$this->method}()
                                : $model->{$this->method}($this->options);

                            if ($result === false) {
                                $errors[] = "Action refusée pour l'ID {$model->getKey()}";
                                continue;
                            }

                            $done++;
                        } catch (\Throwable $th) {
                            report($th);
                            $errors[] = $th->getMessage();
                        }
                    }
                }, column: 'id');

            if ($done > 0) {
                broadcast(new DataUpdatedEvent($this->tenantId));
            }

            if (empty($errors)) {
                $this->notifyDirector($director, "{$this->taskTitle} TERMINEE", "{$done} élément(s) traité(s).", 'success');
            } else {
                $this->notifyDirector(
                    $director,
                    "{$this->taskTitle} TERMINEE AVEC DES REFUS | ERREURS",
                    cutter("{$done} traité(s), " . count($errors) . " en échec. " . $errors[0], 200),
                    'error'
                );
            }
        } catch (\Throwable $th) {
            if ($director) {
                $this->notifyDirector($director, "ECHEC DE L'EXECUTION {$this->taskTitle}", cutter($th->getMessage(), 200), 'error');
            }

            $this->fail($th);
        } finally {
            tenancy()->end();
        }
    }

    protected function notifyDirector(User $director, string $title, string $message, string $type): void
    {
        $director->notify(new RealTimeNotification(
            userEmail: $director->email,
            tenantId: $this->tenantId,
            title: $title,
            message: $message,
            type: $type,
        ));
    }
}