@php
    $examination = app(\App\Support\Examinations\ExaminationContext::class)->current();
@endphp
@if($examination)
    @php($decoded = $examination->isDecoded($module))
    <div class="alert {{ $decoded ? 'alert-success' : 'alert-warning' }} d-print-none d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span class="text-body d-inline-flex gap-2 align-items-center">Result visibility @include('decode.status', ['decoded' => $decoded])</span>
        @can('viewAny', \App\Models\User::class)
            <a class="btn btn-sm btn-outline-primary" href="{{ route('result-visibility.show', [$examination, $module->value]) }}">Code / Decode</a>
        @endcan
    </div>
@endif
