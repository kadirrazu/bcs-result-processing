@php
    $editing = isset($examination);
@endphp

<div class="row g-3">
    <div class="col-md-3">
        <label for="bcs_number" class="form-label required">BCS Number</label>
        <input id="bcs_number" name="bcs_number" type="number" min="1" max="999"
               value="{{ old('bcs_number', $examination->bcs_number ?? '') }}"
               class="form-control @error('bcs_number') is-invalid @enderror" required>
        @error('bcs_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-9">
        <label for="name" class="form-label required">Name</label>
        <input id="name" name="name" type="text"
               value="{{ old('name', $examination->name ?? '') }}"
               class="form-control @error('name') is-invalid @enderror" required>
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="slug" class="form-label required">Slug</label>
        <input id="slug" name="slug" type="text"
               value="{{ old('slug', $examination->slug ?? '') }}"
               class="form-control @error('slug') is-invalid @enderror" placeholder="bcs-47" required>
        @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="database_name" class="form-label required">Physical Database Name</label>
        <input id="database_name" name="database_name" type="text"
               value="{{ old('database_name', $examination->database_name ?? '') }}"
               class="form-control @error('database_name') is-invalid @enderror" placeholder="bcs_exam_47" required>
        <div class="form-hint">Registry only. This milestone does not create or drop the database.</div>
        @error('database_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="status" class="form-label required">Status</label>
        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(old('status', $examination->status->value ?? 'draft') === $status->value)>
                    {{ $status->label() }}
                </option>
            @endforeach
        </select>
        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6 d-flex align-items-end">
        <label class="form-check form-switch mb-2">
            <input type="hidden" name="is_enabled" value="0">
            <input class="form-check-input" type="checkbox" name="is_enabled" value="1"
                   @checked((bool) old('is_enabled', $examination->is_enabled ?? true))>
            <span class="form-check-label">Enabled for selection</span>
        </label>
    </div>

    <div class="col-12"><hr class="my-1"><div class="text-secondary small">Optional examination metadata</div></div>

    <div class="col-md-4">
        <label for="bcs_type" class="form-label">BCS Type</label>
        <select id="bcs_type" name="bcs_type" class="form-select @error('bcs_type') is-invalid @enderror">
            <option value="">Not specified</option>
            @foreach ($types as $type)
                <option value="{{ $type->value }}" @selected(old('bcs_type', $examination->bcs_type?->value ?? '') === $type->value)>{{ $type->label() }}</option>
            @endforeach
        </select>
        @error('bcs_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="advertisement_date" class="form-label">Advertisement Date</label>
        <input id="advertisement_date" name="advertisement_date" type="date"
               value="{{ old('advertisement_date', isset($examination) && $examination->advertisement_date ? $examination->advertisement_date->format('Y-m-d') : '') }}"
               class="form-control @error('advertisement_date') is-invalid @enderror">
        <div class="form-hint">Official BCS circular / advertisement publication date.</div>
        @error('advertisement_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="age_calculation_date" class="form-label">Age Calculation Date</label>
        <input id="age_calculation_date" name="age_calculation_date" type="date"
               value="{{ old('age_calculation_date', isset($examination) && $examination->age_calculation_date ? $examination->age_calculation_date->format('Y-m-d') : '') }}"
               class="form-control @error('age_calculation_date') is-invalid @enderror">
        <div class="form-hint">Authoritative reference date for age-based Research &amp; Statistics reports.</div>
        @error('age_calculation_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    @php($specialSettings = \App\Services\SpecialBcs\SpecialBcs::settings($examination ?? null))
    <fieldset id="special-bcs-settings" class="col-12" @if(old('bcs_type', $examination->bcs_type?->value ?? '') !== 'SPECIAL') hidden disabled @endif>
        <legend class="h4">Special BCS Marks</legend>
        <div class="row g-3">
            @foreach([
                'preliminary_full_mark' => 'Preliminary / MCQ Full Mark',
                'viva_full_mark' => 'Viva Full Mark',
                'viva_pass_percent' => 'Viva Pass %',
                'mental_ability_full_mark' => 'Mental Ability Full Mark',
                'mental_ability_pass_percent' => 'Mental Ability Pass %',
            ] as $key => $label)
                <div class="col-md-4">
                    <label for="special-{{ $key }}" class="form-label">{{ $label }}</label>
                    <input id="special-{{ $key }}" class="form-control" type="number" step="0.01"
                           name="special_bcs_settings[{{ $key }}]" value="{{ old('special_bcs_settings.'.$key, $specialSettings[$key]) }}"
                           min="{{ str_ends_with($key, '_percent') ? 0 : 0.01 }}" max="{{ str_ends_with($key, '_percent') ? 100 : 1000 }}">
                    @error('special_bcs_settings.'.$key)<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
            @endforeach
            <div class="col-md-4">
                <label class="form-check">
                    <input type="hidden" name="special_bcs_settings[mental_ability_enabled]" value="0">
                    <input class="form-check-input" id="special-mental-enabled" type="checkbox" name="special_bcs_settings[mental_ability_enabled]" value="1"
                           @checked(old('special_bcs_settings.mental_ability_enabled', $specialSettings['mental_ability_enabled']))>
                    <span class="form-check-label">Mental Ability Test</span>
                </label>
                <div>Total Full Mark <output id="special-total">{{ $specialSettings['total_full_mark'] }}</output></div>
            </div>
        </div>
    </fieldset>

    <div class="col-12">
        <label class="form-check form-switch mt-2">
            <input type="hidden" name="non_cadre_enabled" value="0">
            <input id="non_cadre_enabled" class="form-check-input" type="checkbox" name="non_cadre_enabled" value="1"
                   @checked(old('non_cadre_enabled', $editing ? $examination->hasNonCadreProcessing() : true))>
            <span class="form-check-label fw-semibold">Enable Non-Cadre Processing</span>
        </label>
        <div class="form-hint">Show Non-Cadre Processing for this examination.</div>
        @error('non_cadre_enabled')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <label class="form-check form-switch mt-2">
            <input type="hidden" name="is_completed" value="0">
            <input id="is_completed" class="form-check-input" type="checkbox" name="is_completed" value="1"
                   @checked((bool) old('is_completed', $examination->is_completed ?? false))>
            <span class="form-check-label fw-semibold">Mark as Completed</span>
        </label>
        <div class="form-hint">Administrative lock only. Completed examinations remain available for read-only lookup, reporting and export. Unlock this before any re-processing or processing-data mutation.</div>
        @error('is_completed')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const bcsType = document.getElementById('bcs_type');
    const specialFields = document.getElementById('special-bcs-settings');
    const mentalEnabled = document.getElementById('special-mental-enabled');
    const marks = key => Number(document.getElementById('special-' + key).value || 0);
    const refreshSpecial = () => {
        specialFields.hidden = specialFields.disabled = bcsType.value !== 'SPECIAL';
        document.getElementById('special-total').value = (
            marks('preliminary_full_mark') + marks('viva_full_mark') + (mentalEnabled.checked ? marks('mental_ability_full_mark') : 0)
        ).toFixed(2).replace(/\.00$/, '');
    };
    bcsType.addEventListener('change', refreshSpecial);
    specialFields.addEventListener('input', refreshSpecial);
    refreshSpecial();

    const completed = document.getElementById('is_completed');
    if (!completed) return;

    let initial = completed.checked;
    completed.addEventListener('change', function () {
        if (completed.checked && !initial) {
            const ok = window.confirm('Mark this BCS as Completed? Processing mutations will be locked. Reporting and exports will remain available. You can unlock the examination later if re-processing is required.');
            if (!ok) completed.checked = false;
        }
    });
});
</script>
@endpush
