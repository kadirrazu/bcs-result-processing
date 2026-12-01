@extends('layouts.app')

@section('title', 'Code / Decode Result')

@section('content')
<div class="page-header"><div class="container-xl d-flex justify-content-between align-items-center">
    <div>
        <h2 class="page-title">{{ $module->label() }}</h2>
        <div class="text-secondary">{{ $examination->name }}</div>
    </div>
    <a class="btn btn-outline-secondary" href="{{ route($module->workspaceRoute()) }}">Back to Workspace</a>
</div></div>
<div class="page-body"><div class="container-xl">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <form class="card mb-4" id="result-visibility" data-credential-combinations="{{ json_encode($combinations, JSON_THROW_ON_ERROR) }}" method="POST" action="{{ route('result-visibility.update', [$examination, $module->value]) }}">
        @csrf @method('PUT')
        <input type="hidden" name="decoded" value="{{ (int) $decoded }}">
        <div class="card-header {{ $decoded ? 'bg-success-lt' : 'bg-warning-lt' }}">
            <h3 class="card-title text-body d-flex align-items-center gap-2">Current status @include('decode.status', ['decoded' => $decoded])</h3>
        </div>
        <div class="card-body">
            <label class="form-label required" for="combination">Combination</label>
            <input class="form-control w-auto" id="combination" name="combination" inputmode="numeric" maxlength="3" autocomplete="off" aria-describedby="combination-hint" required>
            <div class="form-hint" id="combination-hint">Enter 1 for two Member credentials plus IT, or 2 for one Member credential plus IT. Chairman can fill a Member slot.</div>
            <div class="row g-3 mt-2" id="decode-credential-fields" hidden>
                @foreach(['member_one' => 'Member 1', 'member_two' => 'Member 2', 'it' => 'IT Representative'] as $slot => $label)
                    <fieldset class="col-md-4" data-credential-slot="{{ $slot }}" hidden disabled>
                        <legend class="form-label">{{ $label }}</legend>
                        <label class="form-label" for="{{ $slot }}-username">Username</label>
                        <input class="form-control mb-2" name="credentials[{{ $slot }}][username]" id="{{ $slot }}-username" maxlength="100" autocomplete="off" required>
                        <label class="form-label" for="{{ $slot }}-password">Password</label>
                        <div class="input-group input-group-flat">
                            <input class="form-control" type="password" name="credentials[{{ $slot }}][password]" id="{{ $slot }}-password" autocomplete="new-password" maxlength="72" required>
                            @include('decode.password-toggle', ['target' => $slot.'-password', 'label' => $label.' password'])
                        </div>
                    </fieldset>
                @endforeach
            </div>
        </div>
        <div class="card-footer"><button class="btn btn-primary" id="result-visibility-submit" disabled>{{ $decoded ? 'Code Result' : 'Decode Result' }}</button></div>
    </form>
    <div class="card">
        <div class="card-header"><h3 class="card-title">Code / Decode History</h3></div>
        <div class="table-responsive"><table class="table table-vcenter card-table">
            <thead><tr><th>Time</th><th>Change</th><th>Administrator</th><th>Combination</th><th>Decode Accounts</th></tr></thead>
            <tbody>
            @forelse($audits as $audit)
                <tr>
                    <td>{{ $audit->created_at->format('d-m-Y h:i A') }}</td>
                    <td class="text-nowrap">
                        @include('decode.status', ['decoded' => $audit->from_decoded])
                        <span aria-hidden="true">→</span>
                        @include('decode.status', ['decoded' => $audit->to_decoded])
                    </td>
                    <td>{{ $audit->actor?->name ?? '#'.$audit->actor_id }}</td>
                    <td>{{ match($audit->combination) { '1' => 'Two Members + IT', '2' => 'One Member + IT', default => '—' } }}</td>
                    <td>@foreach($audit->credential_accounts as $account)<div>{{ $account['name'] }} ({{ $account['username'] }}, {{ $account['role'] }})</div>@endforeach</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-secondary">No history entries to display.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        @if($audits->hasPages())<div class="card-footer">{{ $audits->links() }}</div>@endif
    </div>
</div></div>
@endsection

@push('scripts')
    <script>
        (() => {
            const form = document.getElementById('result-visibility');
            const combination = document.getElementById('combination');
            const fields = document.getElementById('decode-credential-fields');
            const submit = document.getElementById('result-visibility-submit');
            const combinations = JSON.parse(form.dataset.credentialCombinations);
            const fieldsets = fields.querySelectorAll('[data-credential-slot]');

            const renderFields = () => {
                const value = combination.value.trim();
                const slots = Object.hasOwn(combinations, value) ? combinations[value] : [];

                fieldsets.forEach((fieldset) => {
                    const active = slots.includes(fieldset.dataset.credentialSlot);
                    if (!active && !fieldset.disabled) {
                        const toggle = fieldset.querySelector('[data-password-toggle]');
                        const password = document.getElementById(toggle.dataset.passwordToggle);
                        if (password.type === 'text') toggle.click();

                        fieldset.querySelectorAll('input').forEach((input) => { input.value = ''; });
                    }
                    fieldset.hidden = !active;
                    fieldset.disabled = !active;
                });

                fields.hidden = slots.length === 0;
                submit.disabled = slots.length === 0;
            };

            combination.addEventListener('input', renderFields);
            window.addEventListener('pageshow', renderFields);
            renderFields();
        })();
    </script>
@endpush
