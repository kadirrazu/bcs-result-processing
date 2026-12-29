<?php

namespace App\Services\NonCadre\Choice;

use App\Enums\RegistrationStatus;
use App\Jobs\ProcessNonCadreChoiceImport;
use App\Models\AllocationA5CandidateResult;
use App\Models\AllocationA5Run;
use App\Models\MeritResult;
use App\Models\Registration;
use App\Services\Merit\MeritFinalizedDatasetService;
use App\Services\NonCadre\NonCadreReadinessService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use Throwable;

final class NonCadreChoiceService
{
    public function __construct(
        private readonly NonCadreReadinessService $readiness,
        private readonly MeritFinalizedDatasetService $merit,
    ) {
    }

    public function maxChoices(): int
    {
        return max(1, (int) config('non-cadre.choice.max_options', 20));
    }

    /** @return list<string> */
    public function headers(?int $max = null): array
    {
        $headers=['user', 'reg'];
        for($i=1;$i<=($max??$this->maxChoices());$i++) $headers[]='opt'.str_pad((string) $i, 2, '0', STR_PAD_LEFT);

        return $headers;
    }

    public function templatePath(): string
    {
        $sheet=new Spreadsheet();
        $ws=$sheet->getActiveSheet();
        foreach($this->headers() as $i=>$header) $ws->setCellValue([$i+1, 1], $header);
        $ws->setCellValue('A2', '0000000001');
        $ws->setCellValue('B2', '00000001');
        $ws->freezePane('C2');
        $ws->getStyle('A1:'.$ws->getHighestColumn().'1')->getFont()->setBold(true);
        foreach(range(1, count($this->headers())) as $c) $ws->getColumnDimensionByColumn($c)->setAutoSize(true);
        $path=storage_path('app/non-cadre-choice-template-'.bin2hex(random_bytes(5)).'.xlsx');
        (new Xlsx($sheet))->save($path);
        $sheet->disconnectWorksheets();

        return $path;
    }

    public function enqueue(UploadedFile $file, ?int $actorId, int $examinationId): object
    {
        $this->readiness->requireReady();
        $circular=$this->effectiveCircular();
        $this->effectiveSeatBreakup();
        $extension=strtolower($file->getClientOriginalExtension());
        $stored=sprintf('non-cadre/choice-imports/%s-%s.%s', now()->format('YmdHis'), bin2hex(random_bytes(8)), $extension);
        $file->storeAs(dirname($stored), basename($stored), 'local');
        $hash=hash_file('sha256', Storage::disk('local')->path($stored)) ?: null;
        $id=DB::connection('exam')->transaction(function () use ($file, $stored, $hash, $actorId, $circular) {
            $version=((int) DB::connection('exam')->table('non_cadre_choice_imports')->max('version'))+1;

            return DB::connection('exam')->table('non_cadre_choice_imports')->insertGetId([
                'version'=>$version, 'circular_version_id'=>$circular->id, 'status'=>'queued', 'source_filename'=>$file->getClientOriginalName(),
                'stored_filename'=>$stored, 'source_hash'=>$hash, 'max_choices'=>$this->maxChoices(), 'total_rows'=>0, 'processed_rows'=>0,
                'valid_rows'=>0, 'invalid_rows'=>0, 'progress_percent'=>0, 'uploaded_by'=>$actorId, 'queued_at'=>now(), 'created_at'=>now(), 'updated_at'=>now(),
            ]);
        });
        ProcessNonCadreChoiceImport::dispatch($examinationId, $id, $actorId);

        return DB::connection('exam')->table('non_cadre_choice_imports')->find($id);
    }

    public function processQueuedImport(int $importId, ?int $actorId): object
    {
        $import=DB::connection('exam')->table('non_cadre_choice_imports')->find($importId);
        if(! $import) throw new RuntimeException('Non-Cadre Choice import not found.');
        DB::connection('exam')->table('non_cadre_choice_imports')->where('id', $importId)->update(['status'=>'processing', 'started_at'=>now(), 'failure_message'=>null, 'progress_percent'=>1, 'updated_at'=>now()]);
        try {
            $this->readiness->requireReady();
            $circular=$this->effectiveCircular();
            $this->effectiveSeatBreakup();
            if((int) $import->circular_version_id!==(int) $circular->id) throw new RuntimeException('NC1 Circular changed before queued Choice validation started. Re-upload the Choice file.');
            $path=Storage::disk('local')->path((string) $import->stored_filename);
            if(! is_file($path)) throw new RuntimeException('Queued Non-Cadre Choice file is missing.');
            $merit=$this->merit->verifiedSummary();
            $max=(int) $import->max_choices;
            $book=IOFactory::load($path);
            $sheet=$book->getActiveSheet();
            $rows=$sheet->toArray(null, true, true, false);
            $header=array_map(static fn ($v) =>strtolower(trim((string) $v)), array_shift($rows)??[]);
            if($header!==$this->headers($max)) throw new RuntimeException('Choice header must be exactly: '.implode(', ', $this->headers($max)).'.');
            $rows=array_values(array_filter($rows, fn ($r) =>! collect($r)->every(fn ($v) =>$v===null||trim((string) $v)==='')));
            $duplicateRegs=[];
            $regFirst=[];
            foreach($rows as $offset=>$values) {
                $candidateReg=trim((string) ($values[1]??''));
                if($candidateReg==='')continue;
                $line=$offset+2;
                if(isset($regFirst[$candidateReg]))$duplicateRegs[]="reg={$candidateReg} at rows {$regFirst[$candidateReg]} and {$line}";
                else$regFirst[$candidateReg]=$line;
            }if($duplicateRegs!==[])throw new RuntimeException('Duplicate registration rows are not allowed: '.implode('; ', $duplicateRegs));
            DB::connection('exam')->table('non_cadre_choice_imports')->where('id', $importId)->update(['total_rows'=>count($rows), 'progress_percent'=>5, 'updated_at'=>now()]);
            $posts=DB::connection('exam')->table('non_cadre_circular_posts')->where('circular_version_id', $circular->id)->whereRaw('UPPER(status) = ?', ['ACTIVE'])->get()->keyBy(fn ($p) =>(string) $p->post_code);
            $a5=AllocationA5Run::query()->where('status', 'finalized')->where('is_stale', false)->latest('version')->firstOrFail();
            $allocatedIds=AllocationA5CandidateResult::query()->where('allocation_a5_run_id', $a5->id)->where('overall_status', 'PASS')->pluck('registration_id')->map(fn ($v) =>(int) $v)->flip();
            $valid=0;
            $invalid=0;
            $processed=0;
            $total=max(1, count($rows));
            DB::connection('exam')->table('non_cadre_choice_items')->where('choice_import_id', $importId)->delete();
            foreach($rows as $offset=>$values) {
                $line=$offset+2;
                $user=trim((string) ($values[0]??''));
                $reg=trim((string) ($values[1]??''));
                $raw=[];
                for($i=0;$i<$max;$i++)$raw[]=trim((string) ($values[$i+2]??''));
                $rowErrors=[];
                $rejections=[];
                $validated=[];
                $used=[];
                $registration=($user!==''&&$reg!=='') ? Registration::query()->where('user_id', $user)->where('reg', $reg)->first() : null;
                if(! $registration)$rowErrors[]='user + reg do not match the authoritative Registration data.';
                $meritRow=$registration ? MeritResult::query()->where('processing_run_id', (int) $merit['processing_run_id'])->where('registration_id', $registration->id)->where('common_merit_eligible', true)->first() : null;
                if($registration&&! $meritRow)$rowErrors[]='Candidate is not in the finalized Common Merit eligible population (Written/Viva qualified Cadre-allocation population).';
                if($registration&&$registration->status!==RegistrationStatus::Active)$rowErrors[]='Registration is not ACTIVE.';
                foreach($raw as $idx=>$code) {
                    if($code==='')continue;
                    $pos=$idx+1;
                    if(isset($used[$code])) {
                        $rejections[]=[$pos, $code, 'DUPLICATE_CHOICE', "Duplicate choice {$code}; first occurrence retained."];
                        continue;
                    }$used[$code]=true;
                    $post=$posts->get($code);
                    if(! $post) {
                        $rejections[]=[$pos, $code, 'INVALID_POST_CODE', "Post code {$code} is not ACTIVE in the current finalized Non-Cadre Circular."];
                        continue;
                    }$allowed=array_values(array_filter(array_map('trim', explode('|', (string) ($post->bachelor_subject_codes??'')))));
                    $subject=trim((string) ($registration?->bachelor_subject_code??''));
                    if($allowed!==[]&&! in_array($subject, $allowed, true)) {
                        $rejections[]=[$pos, $code, 'BACHELOR_SUBJECT_MISMATCH', "Post {$code} does not allow candidate Bachelor Subject {$subject}."];
                        continue;
                    }$validated[]=$code;
                }
                $historical=$registration ? isset($allocatedIds[(int) $registration->id]) : false;
                $empty=count(array_filter($raw, fn ($v) =>$v!==''))===0;
                $population=$rowErrors!==[] ? 'INVALID' : ($historical ? 'CADRE_ALLOCATED_HISTORICAL_ONLY' : ($empty ? 'EMPTY_CHOICE' : ($validated===[] ? 'NO_VALID_CHOICE' : 'ALLOCATION_ELIGIBLE')));
                $status=$rowErrors===[] ? 'valid' : 'invalid';
                $status==='valid' ? $valid++ : $invalid++;
                $itemId=DB::connection('exam')->table('non_cadre_choice_items')->insertGetId(['choice_import_id'=>$importId, 'registration_id'=>$registration?->id, 'user_id'=>$user, 'reg'=>$reg, 'original_choices'=>json_encode($raw, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES), 'validated_choices'=>json_encode($validated), 'effective_choices'=>json_encode($validated), 'validation_status'=>$status, 'validation_summary'=>json_encode(['row'=>$line, 'errors'=>$rowErrors, 'population_status'=>$population, 'cadre_allocated'=>$historical, 'empty_choice'=>$empty, 'common_merit_position'=>$meritRow?->common_merit_position, 'written_passed'=>(bool) $meritRow, 'viva_passed'=>(bool) $meritRow], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES), 'created_at'=>now(), 'updated_at'=>now()]);
                foreach($rejections as [$pos,$code,$reasonCode,$reason])DB::connection('exam')->table('non_cadre_choice_rejections')->insert(['choice_item_id'=>$itemId, 'choice_position'=>$pos, 'post_code'=>$code, 'reason_code'=>$reasonCode, 'reason'=>$reason, 'created_at'=>now()]);
                $processed++;
                if($processed%100===0||$processed===$total) {
                    $pct=min(99, 5+(int) floor(($processed/$total)*94));
                    DB::connection('exam')->table('non_cadre_choice_imports')->where('id', $importId)->update(['processed_rows'=>$processed, 'valid_rows'=>$valid, 'invalid_rows'=>$invalid, 'progress_percent'=>$pct, 'updated_at'=>now()]);
                }
            }
            $book->disconnectWorksheets();
            $finalStatus=$invalid>0 ? 'needs_review' : 'validated';
            DB::connection('exam')->table('non_cadre_choice_imports')->where('id', $importId)->update(['status'=>$finalStatus, 'processed_rows'=>$processed, 'valid_rows'=>$valid, 'invalid_rows'=>$invalid, 'progress_percent'=>100, 'finished_at'=>now(), 'updated_at'=>now()]);
            $this->audit('import_validated', $importId, null, ['rows'=>$processed, 'valid'=>$valid, 'invalid'=>$invalid, 'max_choices'=>$max, 'merit_run_id'=>$merit['processing_run_id'], 'cadre_a5_run_id'=>$a5->id], $actorId);

            return DB::connection('exam')->table('non_cadre_choice_imports')->find($importId);
        } catch(Throwable $e) {
            DB::connection('exam')->table('non_cadre_choice_imports')->where('id', $importId)->update(['status'=>'failed', 'failure_message'=>mb_substr($e->getMessage(), 0, 65000), 'finished_at'=>now(), 'updated_at'=>now()]);
            throw $e;
        }
    }

    public function finalize(int $importId, ?int $actorId, bool $validOnly = false): object
    {
        $this->readiness->requireReady();
        $circular = $this->effectiveCircular();
        $this->effectiveSeatBreakup();

        $exam = DB::connection('exam');

        return $exam->transaction(function () use ($exam, $importId, $actorId, $circular, $validOnly): object {
            // Serialize finalization across choice versions for the same examination.
            $exam->table('non_cadre_processing_states')->where('id', 1)->lockForUpdate()->first();
            $imports = $exam->table('non_cadre_choice_imports');
            $import = (clone $imports)->lockForUpdate()->find($importId);
            abort_if(! $import, 404);

            if ((int) $import->circular_version_id !== (int) $circular->id || $import->is_stale) {
                throw ValidationException::withMessages(['choice' => 'The choice import is out of date. Re-import using the current finalized Non-Cadre Circular.']);
            }

            if ($import->status === 'finalized') {
                return $import;
            }

            $expectedStatus = $validOnly ? 'needs_review' : 'validated';
            if ($import->status !== $expectedStatus) {
                throw ValidationException::withMessages(['choice' => 'This dataset is not ready for the selected finalization action.']);
            }

            $counts = $exam->table('non_cadre_choice_items')
                ->where('choice_import_id', $importId)
                ->selectRaw('validation_status, COUNT(*) AS row_count')
                ->groupBy('validation_status')
                ->pluck('row_count', 'validation_status');
            $accepted = (int) ($counts['valid'] ?? 0);
            $excluded = (int) ($counts['invalid'] ?? 0);

            if ($accepted === 0) {
                throw ValidationException::withMessages(['choice' => 'At least one valid candidate row is required to finalize the dataset.']);
            }
            if ($accepted !== (int) $import->valid_rows || $excluded !== (int) $import->invalid_rows
                || $accepted + $excluded !== (int) $import->total_rows
                || ($validOnly ? $excluded === 0 : $excluded > 0)) {
                throw ValidationException::withMessages(['choice' => 'The validation counts do not match this action. Re-import and review the dataset.']);
            }

            $hash = $this->hashItems($importId);
            $now = now();
            (clone $imports)->where('id', '<>', $importId)->where('status', 'finalized')->update([
                'status' => 'outdated',
                'is_stale' => true,
                'stale_reason' => 'A newer Non-Cadre Choice dataset was finalized.',
                'staled_at' => $now,
                'updated_at' => $now,
            ]);
            (clone $imports)->where('id', $importId)->update([
                'status' => 'finalized',
                'dataset_hash' => $hash,
                'is_stale' => false,
                'stale_reason' => null,
                'staled_at' => null,
                'finalized_by' => $actorId,
                'finalized_at' => $now,
                'updated_at' => $now,
            ]);
            $exam->table('non_cadre_allocation_runs')->where('is_stale', false)->update([
                'is_stale' => true,
                'stale_reason' => 'NC3 Choice dataset changed/finalized. Re-run NC4 Allocation before NC5 Reporting.',
                'staled_at' => $now,
                'updated_at' => $now,
            ]);
            $exam->table('non_cadre_processing_states')->where('id', 1)->update([
                'choice_status' => 'finalized',
                'allocation_status' => 'stale',
                'reporting_status' => 'stale',
                'updated_at' => $now,
            ]);
            $this->audit('dataset_finalized', $importId, ['status' => $import->status], [
                'status' => 'finalized',
                'dataset_hash' => $hash,
                'valid_only' => $validOnly,
                'accepted_rows' => $accepted,
                'excluded_invalid_rows' => $excluded,
            ], $actorId);

            return (clone $imports)->find($importId);
        });
    }

    public function toggleChoice(int $itemId, string $postCode, string $action, string $reason, ?int $actorId): void
    {
        abort_unless(in_array($action, ['exclude', 'restore'], true), 422);
        $reason = trim($reason);
        if (mb_strlen($reason) < 3) {
            throw ValidationException::withMessages(['reason' => 'Enter an adjustment reason of at least three characters.']);
        }
        $exam = DB::connection('exam');
        $exam->transaction(function () use ($exam, $itemId, $postCode, $action, $reason, $actorId): void {
            $exam->table('non_cadre_processing_states')->where('id', 1)->lockForUpdate()->first();
            $item = $exam->table('non_cadre_choice_items')->lockForUpdate()->find($itemId);
            abort_unless($item, 404);
            $import = $exam->table('non_cadre_choice_imports')->lockForUpdate()->find($item->choice_import_id);
            $this->assertAdjustable($import);
            if ($item->validation_status !== 'valid') {
                throw ValidationException::withMessages(['choice' => 'Only valid candidate rows can be manually adjusted.']);
            }

            $validated = $this->jsonList($item->validated_choices);
            if (! in_array($postCode, $validated, true)) {
                throw ValidationException::withMessages(['choice' => 'Only a validated existing choice may be excluded or restored.']);
            }

            $before = $this->jsonList($item->effective_choices);
            $selected = $action === 'exclude' ? array_diff($before, [$postCode]) : [...$before, $postCode];
            $after = array_values(array_intersect($validated, $selected));
            if ($after !== $before) {
                $this->recordAdjustment($itemId, $before, $after, $reason, $actorId, strtoupper($action), ['post_code' => $postCode]);
                $this->refreshAfterAdjustment((int) $import->id);
            }
        });
    }

    public function adjustmentVersion(int $version): object
    {
        $record = DB::connection('exam')->table('non_cadre_choice_imports')->find($version);
        abort_unless($record, 404);
        abort_if($record->status !== 'finalized' || $record->is_stale, 409, 'The current finalized NC3 dataset is required.');

        return $record;
    }

    public function exclusionPreview(object $record, array $filters): array
    {
        $query = $this->exclusionQuery((int) $record->id, $filters);
        $summary = $this->exclusionSummary($record, $query, $filters['posts']);
        $items = $query->orderBy('i.id')->paginate(50)->withQueryString();
        $items->through(function (object $item) use ($filters): object {
            $item->before = $this->jsonList($item->effective_choices);
            $item->after = array_values(array_diff($item->before, $filters['posts']));

            return $item;
        });

        return $summary + ['items' => $items];
    }

    public function excludeChoices(int $version, array $filters, string $revision, ?array $selected, string $reason, ?int $actorId): int
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 3) {
            throw ValidationException::withMessages(['reason' => 'Enter an adjustment reason of at least three characters.']);
        }
        $exam = DB::connection('exam');

        return $exam->transaction(function () use ($exam, $version, $filters, $revision, $selected, $reason, $actorId): int {
            $exam->table('non_cadre_processing_states')->where('id', 1)->lockForUpdate()->first();
            $record = $exam->table('non_cadre_choice_imports')->lockForUpdate()->find($version);
            $this->assertAdjustable($record);
            if ($exam->table('non_cadre_allocation_runs')->where('is_stale', false)
                ->whereIn('status', ['queued', 'processing'])->exists()) {
                throw ValidationException::withMessages(['choice' => 'Wait for the active NC4 stage before adjusting choices.']);
            }

            $query = $this->exclusionQuery($version, $filters);
            $summary = $this->exclusionSummary($record, $query, $filters['posts']);
            if (! hash_equals($summary['revision'], $revision)) {
                throw ValidationException::withMessages(['choice' => 'The matching rows changed. Refresh the preview and review again.']);
            }

            if ($selected !== null) {
                $query->whereIn('i.id', $selected);
                if ($query->count() !== count($selected)) {
                    throw ValidationException::withMessages(['choice' => 'Some selected rows are unavailable. Refresh the preview.']);
                }
            }

            $changed = 0;
            foreach ($query->lazyById(250, 'i.id', 'id') as $item) {
                $before = $this->jsonList($item->effective_choices);
                $after = array_values(array_diff($before, $filters['posts']));
                if ($before !== $after) {
                    $this->recordAdjustment((int) $item->id, $before, $after, $reason, $actorId, 'EXCLUDE', [
                        'post_codes' => array_values(array_diff($before, $after)),
                    ]);
                    $changed++;
                }
            }
            if ($changed > 0) {
                $this->refreshAfterAdjustment($version);
                $this->audit('BULK_EXCLUDE', $version, null, [
                    'filters' => $filters, 'affected_candidates' => $changed, 'reason' => $reason,
                    'scope' => $selected === null ? 'all_matches' : 'selected_rows',
                ], $actorId, 'choice_import');
            }

            return $changed;
        });
    }

    private function assertAdjustable(?object $import): void
    {
        if (! $import || $import->status !== 'finalized' || $import->is_stale) {
            throw ValidationException::withMessages(['choice' => 'Manual adjustment is allowed only on the current finalized NC3 dataset.']);
        }
    }

    private function exclusionQuery(int $version, array $filters): Builder
    {
        $query = DB::connection('exam')->table('non_cadre_choice_items as i')
            ->join('registrations as r', 'r.id', '=', 'i.registration_id')
            ->where('i.choice_import_id', $version)->where('i.validation_status', 'valid')
            ->where(function (Builder $choices) use ($filters): void {
                foreach ($filters['posts'] as $code) {
                    $choices->orWhereJsonContains('i.effective_choices', $code);
                }
            })
            ->select('i.id', 'i.reg', 'i.effective_choices', 'r.bachelor_subject_code');

        if ($filters['mode'] === 'candidate') {
            $query->where('i.reg', $filters['reg']);
        } elseif ($filters['mode'] === 'subjects') {
            $query->whereIn('r.bachelor_subject_code', $filters['subjects']);
        } elseif ($filters['mode'] === 'except_subjects') {
            $query->where(function (Builder $subjects) use ($filters): void {
                $subjects->whereNotIn('r.bachelor_subject_code', $filters['subjects'])
                    ->orWhereNull('r.bachelor_subject_code');
            });
        }

        return $query;
    }

    private function exclusionSummary(object $record, Builder $query, array $posts): array
    {
        // Bind confirmation to this dataset and the exact effective choices shown by the preview.
        $hash = hash_init('sha256');
        hash_update($hash, json_encode([$record->dataset_hash, $posts], JSON_THROW_ON_ERROR));
        $count = 0;
        $empty = 0;
        foreach ((clone $query)->lazyById(250, 'i.id', 'id') as $item) {
            $choices = $this->jsonList($item->effective_choices);
            $count++;
            $empty += array_diff($choices, $posts) === [] ? 1 : 0;
            hash_update($hash, json_encode([$item->id, $item->bachelor_subject_code, $choices], JSON_THROW_ON_ERROR));
        }

        return ['count' => $count, 'empty' => $empty, 'revision' => hash_final($hash)];
    }

    private function recordAdjustment(int $itemId, array $before, array $after, string $reason, ?int $actorId, string $action, array $details): void
    {
        $exam = DB::connection('exam');
        $exam->table('non_cadre_choice_adjustments')->insert([
            'choice_item_id' => $itemId, 'before_choices' => json_encode($before), 'after_choices' => json_encode($after),
            'reason' => $reason, 'actor_id' => $actorId, 'created_at' => now(),
        ]);
        $exam->table('non_cadre_choice_items')->where('id', $itemId)
            ->update(['effective_choices' => json_encode($after), 'updated_at' => now()]);
        $this->audit($action, $itemId, ['choices' => $before], [
            'choices' => $after, 'reason' => $reason, ...$details,
        ], $actorId);
    }

    private function refreshAfterAdjustment(int $version): void
    {
        $exam = DB::connection('exam');
        $exam->table('non_cadre_choice_imports')->where('id', $version)
            ->update(['dataset_hash' => $this->hashItems($version), 'updated_at' => now()]);
        $exam->table('non_cadre_allocation_runs')->where('is_stale', false)->update([
            'is_stale' => true, 'stale_reason' => 'NC3 effective choice was manually adjusted. Re-run NC4 Allocation.',
            'staled_at' => now(), 'updated_at' => now(),
        ]);
        $exam->table('non_cadre_processing_states')->where('id', 1)
            ->update(['allocation_status' => 'stale', 'reporting_status' => 'stale', 'updated_at' => now()]);
    }

    public function paginatedItems(int $importId, string $search='', string $filter='all'):LengthAwarePaginator
    {
        $q=DB::connection('exam')->table('non_cadre_choice_items as i')->where('i.choice_import_id', $importId)->select('i.*');
        if($search!=='')$q->where(fn ($x) =>$x->where('i.reg', 'like', '%'.$search.'%')->orWhere('i.user_id', 'like', '%'.$search.'%'));
        $map=['eligible'=>'ALLOCATION_ELIGIBLE', 'historical'=>'CADRE_ALLOCATED_HISTORICAL_ONLY', 'empty'=>'EMPTY_CHOICE', 'invalid'=>'INVALID'];
        if(isset($map[$filter]))$q->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(i.validation_summary, '$.population_status')) = ?", [$map[$filter]]);
        if ($filter === 'eligible') {
            $q->whereJsonLength('i.effective_choices', '>', 0);
        }
        if ($filter === 'not_eligible') {
            $q->where(function (Builder $query): void {
                $query->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(i.validation_summary, '$.population_status')) = ?", ['NO_VALID_CHOICE'])
                    ->orWhere(function (Builder $depleted): void {
                        $depleted->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(i.validation_summary, '$.population_status')) = ?", ['ALLOCATION_ELIGIBLE'])
                            ->whereJsonLength('i.effective_choices', 0);
                    });
            });
        }
        if($filter==='adjusted')$q->whereColumn('i.validated_choices', '<>', 'i.effective_choices');

        return $q->orderBy('i.reg')->paginate(20)->withQueryString();
    }

    public function itemDetails(int $itemId):array
    {
        $item=DB::connection('exam')->table('non_cadre_choice_items')->find($itemId);
        if(! $item)abort(404);
        $import=DB::connection('exam')->table('non_cadre_choice_imports')->find($item->choice_import_id);
        if(! $import)abort(404);
        $rejections=DB::connection('exam')->table('non_cadre_choice_rejections')->where('choice_item_id', $itemId)->orderBy('choice_position')->get();
        $history=DB::connection('exam')->table('non_cadre_choice_adjustments')->where('choice_item_id', $itemId)->orderByDesc('created_at')->orderByDesc('id')->get();
        $postMap=$this->postMap((int) $import->circular_version_id);
        $registration=$item->registration_id ? Registration::query()->find($item->registration_id) : null;

        return compact('item', 'import', 'rejections', 'history', 'postMap', 'registration');
    }

    public function postMap(int $circularVersionId):Collection
    {
        return DB::connection('exam')->table('non_cadre_circular_posts')->where('circular_version_id', $circularVersionId)->get()->keyBy(fn ($p) =>(string) $p->post_code);
    }
    public function summary(int $importId):array
    {
        $items=DB::connection('exam')->table('non_cadre_choice_items')->where('choice_import_id', $importId)->get();
        $c=['total'=>$items->count(), 'allocation_eligible'=>0, 'historical_only'=>0, 'empty'=>0, 'no_valid_choice'=>0, 'invalid'=>0, 'adjusted_candidates'=>0, 'excluded_choices'=>0];
        foreach($items as $i) {
            $s=json_decode((string) $i->validation_summary, true) ?: [];
            $p=$s['population_status']??'INVALID';
            $v=$this->jsonList($i->validated_choices);
            $e=$this->jsonList($i->effective_choices);
            if ($p === 'ALLOCATION_ELIGIBLE') {
                $c[$e === [] ? 'no_valid_choice' : 'allocation_eligible']++;
            }
            elseif($p==='CADRE_ALLOCATED_HISTORICAL_ONLY')$c['historical_only']++;
            elseif($p==='EMPTY_CHOICE')$c['empty']++;
            elseif($p==='NO_VALID_CHOICE')$c['no_valid_choice']++;
            else$c['invalid']++;
            if($v!==$e) {
                $c['adjusted_candidates']++;
                $c['excluded_choices']+=max(0, count($v)-count($e));
            }
        }

return$c;
    }

    private function effectiveCircular():object
    {
        $v=DB::connection('exam')->table('non_cadre_circular_versions')->where('status', 'finalized')->where('is_stale', false)->latest('version')->first();
        if(! $v)throw ValidationException::withMessages(['choice'=>'Finalize a current NC1 Circular first.']);

        return$v;
    }
    private function effectiveSeatBreakup():object
    {
        $v=DB::connection('exam')->table('non_cadre_seat_breakup_versions')->where('status', 'finalized')->where('is_stale', false)->latest('version')->first();
        if(! $v)throw ValidationException::withMessages(['choice'=>'Finalize a current NC2 Seat Breakup first.']);

        return$v;
    }
    private function hashItems(int $id):string
    {
        $rows = DB::connection('exam')->table('non_cadre_choice_items')
            ->where('choice_import_id', $id)->where('validation_status', 'valid')->orderBy('reg')
            ->lazy(500);
        $hash = hash_init('sha256');
        hash_update($hash, '[');
        $separator = '';
        foreach ($rows as $row) {
            hash_update($hash, $separator.json_encode([
                (string) $row->user_id, (string) $row->reg, $this->jsonList($row->original_choices),
                $this->jsonList($row->validated_choices), $this->jsonList($row->effective_choices), (string) $row->validation_status,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
            $separator = ',';
        }
        hash_update($hash, ']');

        return hash_final($hash);
    }

    /** @return list<string> */private function jsonList(mixed $v):array
    {
        $v=is_array($v) ? $v : json_decode((string) $v, true);

        return array_values(array_map('strval', is_array($v) ? $v : []));
    }
    private function audit(string $action, int $id, ?array $before, ?array $after, ?int $actor, string $entity = 'choice'): void
    {
        DB::connection('exam')->table('non_cadre_processing_audits')->insert(['stage'=>'choice', 'action'=>$action, 'entity_type'=>$entity, 'entity_id'=>$id, 'before_payload'=>$before ? json_encode($before) : null, 'after_payload'=>$after ? json_encode($after) : null, 'actor_id'=>$actor, 'created_at'=>now()]);
    }
}
