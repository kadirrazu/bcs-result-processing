<?php

namespace App\Http\Controllers;

use App\Enums\ResultVisibilityModule;
use App\Models\DecodeAudit;
use App\Models\Examination;
use App\Models\User;
use App\Services\ResultVisibility\ChangeResultVisibility;
use App\Support\Examinations\ExaminationContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class ResultVisibilityController extends Controller
{
    public function show(
        Examination $examination,
        ResultVisibilityModule $module,
        ExaminationContext $context,
        ChangeResultVisibility $change,
    ): View {
        $this->authorize('viewAny', User::class);
        abort_unless($context->is($examination), 409, 'The selected examination has changed.');

        return view('decode.result-visibility', [
            'examination' => $examination,
            'module' => $module,
            'decoded' => $examination->isDecoded($module),
            'combinations' => $change->combinations(),
            'audits' => DecodeAudit::query()->with('actor')
                ->where('examination_id', $examination->id)
                ->where('module', $module->value)
                ->where('combination', '!=', ChangeResultVisibility::IT_ONLY_COMBINATION)
                ->latest('id')->paginate(20),
        ]);
    }

    public function update(
        Request $request,
        Examination $examination,
        ResultVisibilityModule $module,
        ExaminationContext $context,
        ChangeResultVisibility $change,
    ): RedirectResponse {
        $this->authorize('viewAny', User::class);
        abort_unless($context->is($examination), 409, 'The selected examination has changed.');

        $rules = [
            'decoded' => ['required', 'boolean'],
            'combination' => ['required', 'string', Rule::in(array_keys($change->combinations()))],
        ];
        $combination = $request->input('combination');
        $slots = $change->slots(is_string($combination) ? $combination : '');
        foreach ($slots as $slot) {
            $rules["credentials.$slot.username"] = ['required', 'string', 'max:100'];
            $rules["credentials.$slot.password"] = ['required', 'string', 'max:72'];
        }

        $validator = Validator::make($request->only(['decoded', 'combination', 'credentials']), $rules);
        $destination = redirect()->route('result-visibility.show', [$examination, $module->value]);
        if ($validator->fails()) {
            return $destination->withErrors($validator);
        }

        $values = $validator->validated();
        $entries = [];
        foreach ($slots as $slot) {
            $entry = $values['credentials'][$slot];
            $entries[$slot] = ['username' => strtolower($entry['username']), 'password' => $entry['password']];
        }

        try {
            $change->execute($examination, $module, $request->user(), (bool) $values['decoded'], $values['combination'], $entries);
        } catch (ValidationException $exception) {
            return $destination->withErrors($exception->errors());
        }

        return $destination->with('success', 'Result visibility updated.');
    }
}
