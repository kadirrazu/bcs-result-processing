<?php

namespace App\Http\Controllers\NonCadre\Choice;

use App\Http\Controllers\Controller;
use App\Models\BachelorSubject;
use App\Services\NonCadre\Choice\NonCadreChoiceService;
use App\Support\Examinations\ExaminationContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class NonCadreChoiceController extends Controller
{
    public function index(NonCadreChoiceService $service):View
    {
        $imports=DB::connection('exam')->table('non_cadre_choice_imports')->orderByDesc('version')->get();
        $summaries=[];
        foreach($imports as$i)$summaries[$i->id]=$service->summary((int) $i->id);

        return view('non-cadre.choice.index', ['imports'=>$imports, 'summaries'=>$summaries, 'maxChoices'=>$service->maxChoices(), 'headers'=>$service->headers()]);
    }
    public function template(NonCadreChoiceService $service):BinaryFileResponse
    {
        $path=$service->templatePath();

        return response()->download($path, 'non-cadre-choice-template-'.$service->maxChoices().'-options.xlsx')->deleteFileAfterSend(true);
    }
    public function upload(Request $request, NonCadreChoiceService $service, ExaminationContext $context):RedirectResponse
    {
        $request->validate(['file'=>['required', 'file', 'mimes:xlsx,xls', 'max:20480']]);
        $exam=$context->current();
        abort_if(! $exam, 409);
        $v=$service->enqueue($request->file('file'), $request->user()?->id, (int) $exam->id);

        return redirect()->route('non-cadre.choice.version', $v->id)->with('success', "NC3 Choice import v{$v->version} queued. You may leave this page while it processes.");
    }
    public function progress(int $version):JsonResponse
    {
        $r=DB::connection('exam')->table('non_cadre_choice_imports')->find($version);
        abort_if(! $r, 404);

        return response()->json(['id'=>$r->id, 'version'=>$r->version, 'status'=>$r->status, 'total_rows'=>(int) $r->total_rows, 'processed_rows'=>(int) ($r->processed_rows??0), 'valid_rows'=>(int) $r->valid_rows, 'invalid_rows'=>(int) $r->invalid_rows, 'progress_percent'=>(int) ($r->progress_percent??0), 'failure_message'=>$r->failure_message??null]);
    }
    public function version(int $version, Request $request, NonCadreChoiceService $service):View
    {
        $record=DB::connection('exam')->table('non_cadre_choice_imports')->find($version);
        abort_if(! $record, 404);
        $search=trim((string) $request->query('search', ''));
        $filter=(string) $request->query('filter', 'all');
        $items=$service->paginatedItems($version, $search, $filter);
        $historyByItem = DB::connection('exam')->table('non_cadre_choice_adjustments')
            ->whereIn('choice_item_id', $items->pluck('id'))->latest('id')->get()->groupBy('choice_item_id');
        $summary=$service->summary($version);
        $postMap=$service->postMap((int) $record->circular_version_id);

        return view('non-cadre.choice.version', compact('record', 'items', 'summary', 'postMap', 'search', 'filter', 'historyByItem'));
    }
    public function adjust(int $version, Request $request, NonCadreChoiceService $service): View
    {
        $this->authorizeAdjustment($request);
        $record = $service->adjustmentVersion($version);
        $posts = $service->postMap((int) $record->circular_version_id);
        $subjects = BachelorSubject::query()->orderBy('subject_code')->pluck('subject_name', 'subject_code');
        $filters = ['mode' => 'candidate', 'reg' => $request->query('candidate', ''), 'posts' => [], 'subjects' => []];
        $preview = null;
        if ($request->boolean('preview')) {
            $filters = $this->adjustmentFilters($request);
            $preview = $service->exclusionPreview($record, $filters);
        }

        return view('non-cadre.choice.adjust', compact('record', 'posts', 'subjects', 'filters', 'preview'));
    }

    public function applyAdjustment(int $version, Request $request, NonCadreChoiceService $service): RedirectResponse
    {
        $this->authorizeAdjustment($request);
        $filters = $this->adjustmentFilters($request);
        $data = $request->validate([
            'revision' => ['required', 'regex:/^[a-f0-9]{64}$/'],
            'scope' => ['required', 'in:selected,all'],
            'selected' => ['required_if:scope,selected', 'array', 'max:50'],
            'selected.*' => ['integer', 'distinct', 'min:1'],
            'reason' => ['required', 'string', 'min:3', 'max:2000'],
            'confirm' => ['accepted'],
        ]);
        $count = $service->excludeChoices(
            $version,
            $filters,
            $data['revision'],
            $data['scope'] === 'selected' ? array_map('intval', $data['selected']) : null,
            $data['reason'],
            $request->user()->id,
        );

        return redirect()->route('non-cadre.choice.version', $version)
            ->with('success', number_format($count).' candidate choice lists updated. Run a new NC4 Input Freeze to use these choices.');
    }

    private function authorizeAdjustment(Request $request): void
    {
        $user = $request->user();
        abort_unless($user?->is_active && ($user->isAdmin() || $user->role->value === 'operator'), 403);
    }

    private function adjustmentFilters(Request $request): array
    {
        $filters = $request->validate([
            'mode' => ['required', 'in:candidate,holders,subjects,except_subjects'],
            'reg' => ['nullable', 'required_if:mode,candidate', 'string', 'max:20'],
            'posts' => ['required', 'array', 'min:1', $request->input('mode') === 'candidate' ? 'max:100' : 'max:1'],
            'posts.*' => ['required', 'string', 'distinct', 'max:50'],
            'subjects' => ['required_if:mode,subjects,except_subjects', 'array', 'max:250'],
            'subjects.*' => ['required', 'string', 'distinct', 'max:50'],
        ]);

        return [
            'mode' => $filters['mode'],
            'reg' => $filters['mode'] === 'candidate' ? trim($filters['reg']) : '',
            'posts' => array_values($filters['posts']),
            'subjects' => in_array($filters['mode'], ['subjects', 'except_subjects'], true)
                ? array_values($filters['subjects']) : [],
        ];
    }

    public function showItem(int $item, NonCadreChoiceService $service):View
    {
        return view('non-cadre.choice.show', $service->itemDetails($item));
    }
    public function finalize(int $version, Request $request, NonCadreChoiceService $service): RedirectResponse
    {
        $data = $request->validate(['valid_only' => ['sometimes', 'boolean']]);
        $validOnly = (bool) ($data['valid_only'] ?? false);
        if ($validOnly) {
            $request->validate(['confirm_exclusion' => ['accepted']]);
        }
        $dataset = $service->finalize($version, $request->user()?->id, $validOnly);

        $message = "NC3 Choice dataset v{$dataset->version} finalized.";
        if ($validOnly) {
            $message .= " {$dataset->valid_rows} valid rows accepted and {$dataset->invalid_rows} invalid rows excluded.";
        }

        return back()->with('success', $message);
    }
    public function toggle(int $item, string $code, Request $request, NonCadreChoiceService $service):RedirectResponse
    {
        $data=$request->validate(['action'=>['required', 'in:exclude,restore'], 'reason'=>['required', 'string', 'min:3', 'max:2000']]);
        $service->toggleChoice($item, $code, $data['action'], $data['reason'], $request->user()?->id);

        return back()->with('success',$data['action']==='exclude' ? "Choice {$code} excluded." : "Choice {$code} restored.");
    }
}
