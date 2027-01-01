<?php

namespace App\Http\Controllers;

use App\Models\PreliminaryResult;
use App\Services\SpecialBcs\MentalAbilityResults;
use App\Services\SpecialBcs\SpecialBcs;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class SpecialBcsMentalAbilityController extends Controller
{
    public function show(): View
    {
        $this->authorize('viewAny', PreliminaryResult::class);
        $rules = SpecialBcs::rules();
        abort_unless($rules['mental_ability_enabled'] ?? false, 404);
        $preliminaryId = MentalAbilityResults::currentPreliminaryId();
        $snapshot = MentalAbilityResults::sourceSnapshot($preliminaryId);

        return view('special-bcs.mental-ability', compact('rules', 'preliminaryId', 'snapshot'));
    }

    public function template(): StreamedResponse
    {
        $this->authorize('process', PreliminaryResult::class);
        abort_unless(SpecialBcs::rules()['mental_ability_enabled'] ?? false, 404);
        $preliminaryId = MentalAbilityResults::currentPreliminaryId();
        abort_if($preliminaryId === null, 409, 'Finalize Preliminary first.');

        return response()->streamDownload(function () use ($preliminaryId): void {
            abort_unless(MentalAbilityResults::currentPreliminaryId() === $preliminaryId, 409);
            $output = fopen('php://output', 'w');
            fputcsv($output, ['user', 'reg', 'mark'], escape: '');
            foreach (SpecialBcs::preliminaryPassed()->orderBy('reg')->cursor() as $candidate) {
                fputcsv($output, [$candidate->user_id, $candidate->reg, ''], escape: '');
            }
            fclose($output);
        }, 'special-bcs-mental-ability.csv', ['Content-Type' => 'text/csv']);
    }

    public function store(Request $request, MentalAbilityResults $results): RedirectResponse
    {
        $this->authorize('process', PreliminaryResult::class);
        $validated = $request->validate(['file' => ['required', 'file', 'extensions:csv', 'max:10240'], 'preliminary_id' => ['required', 'integer']]);
        $results->import($request->file('file')->getRealPath(), (int) $validated['preliminary_id'], (int) $request->user()->id);

        return to_route('special-bcs.mental-ability')->with('success', 'Mental Ability marks saved for the current finalized Preliminary.');
    }
}
