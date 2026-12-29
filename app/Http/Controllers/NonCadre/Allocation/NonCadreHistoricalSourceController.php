<?php

namespace App\Http\Controllers\NonCadre\Allocation;

use App\Http\Controllers\Controller;
use App\Models\ChoiceOptimizationHistoricalSource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class NonCadreHistoricalSourceController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->is_active, 403);

        return view('non-cadre.allocation.historical-sources', [
            'sources' => ChoiceOptimizationHistoricalSource::query()->orderBy('previous_bcs_number')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()->is_active && ($request->user()->isAdmin() || $request->user()->role->value === 'operator'), 403);
        $data = $request->validate([
            'action' => ['required', 'in:include,exclude,only'],
            'source_ids' => ['nullable', 'array'],
            'source_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);
        $ids = array_map('intval', $data['source_ids'] ?? []);
        $action = $data['action'];

        if ($ids === [] && $action !== 'only') {
            throw ValidationException::withMessages(['source_ids' => 'Select at least one historical source.']);
        }

        $exam = DB::connection('exam');
        $exam->transaction(function () use ($ids, $action, $exam, $request): void {
            $sources = ChoiceOptimizationHistoricalSource::query()->orderBy('id')->lockForUpdate()->get();
            if (array_diff($ids, $sources->pluck('id')->all()) !== []) {
                throw ValidationException::withMessages(['source_ids' => 'A selected source is unavailable. Refresh the list and select again.']);
            }
            $before = $sources->where('included_in_non_cadre', true)->pluck('id')->map(fn ($id) => (int) $id)->all();
            $after = match ($action) {
                'include' => array_values(array_unique([...$before, ...$ids])),
                'exclude' => array_values(array_diff($before, $ids)),
                'only' => $ids,
            };
            sort($after, SORT_NUMERIC);

            if ($before === $after) {
                return;
            }
            // Change only the NC4 flag. Pull data, review decisions and Cadre selection are shared or managed separately.
            $table = $exam->table('choice_optimization_historical_sources');
            (clone $table)->whereIn('id', array_diff($before, $after))->update(['included_in_non_cadre' => false]);
            (clone $table)->whereIn('id', array_diff($after, $before))->update(['included_in_non_cadre' => true]);

            $exam->table('non_cadre_processing_audits')->insert([
                'stage' => 'allocation', 'action' => 'historical_source_selection_changed',
                'entity_type' => 'allocation', 'entity_id' => null,
                'before_payload' => json_encode(['historical_source_ids' => $before], JSON_THROW_ON_ERROR),
                'after_payload' => json_encode(['historical_source_ids' => $after], JSON_THROW_ON_ERROR),
                'actor_id' => $request->user()->id, 'created_at' => now(),
            ]);
        });

        return back()->with('success', 'Non-Cadre historical sources saved. The selection applies from the next NC4 Input Freeze.');
    }
}
