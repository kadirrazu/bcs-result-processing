<?php

namespace App\Jobs;

use App\Models\Examination;
use App\Models\TabulationProcessingRun;
use App\Services\Tabulation\TabulationGenerationService;
use App\Support\Examinations\ExaminationConnectionManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

final class ProcessTabulation implements ShouldQueue
{
    use Dispatchable,InteractsWithQueue,Queueable,SerializesModels;
    public int $tries=1;
    public int $timeout=0;
    public function __construct(public readonly int $examinationId, public readonly int $runId, public readonly ?int $specialMeritActor = null)
    {
        $this->onQueue((string) config('tabulation.queue', 'imports'));
    }
    public function handle(ExaminationConnectionManager $connections, TabulationGenerationService $service):void
    {
        $exam=Examination::query()->findOrFail($this->examinationId);
        $connections->configure($exam);
        try {
            $run = $service->process($this->runId);
            if ($this->specialMeritActor !== null && (int) $run->error_rows === 0
                && isset($run->source_snapshot['special_bcs'])) {
                $actor = \App\Models\User::query()->findOrFail($this->specialMeritActor);
                app(\App\Services\Tabulation\TabulationFinalizationService::class)->finalize($actor, 'FINALIZE', 'Prepared as part of Special BCS Merit Generation.');
                $merit = app(\App\Services\Merit\MeritRunService::class)->create($actor);
                $run->update(['current_step' => 'Generating Special BCS Common and post-wise Merit']);
                app(\App\Services\Merit\MeritGenerationService::class)->process($merit->id);
                $run->update(['current_step' => 'SPECIAL_MERIT_COMPLETED']);
            }
        } catch(Throwable $e) {
            TabulationProcessingRun::query()->whereKey($this->runId)->update(['status'=>'failed', 'failure_message'=>mb_substr($e->getMessage(), 0, 65000), 'finished_at'=>now()]);
            throw $e;
        } finally {
            $connections->disconnect();
        }
    }
}
