@php
    $laneCodes = array_values((array) ($codes ?? []));
    $hasCodes = false;
@endphp
<div class="d-flex flex-wrap gap-2 pb-1">
    @foreach($laneCodes as $i => $code)
        @continue(trim((string) $code) === '')
        @php
            $hasCodes = true;
        @endphp
        <span class="badge {{ $badgeClass ?? 'bg-secondary-lt' }} d-inline-flex flex-column align-items-center justify-content-center px-2 py-1 text-center"
              style="min-width:56px;line-height:1.2">
            <span class="small text-secondary">#{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
            <span class="fw-bold">{{ $code }}</span>
        </span>
    @endforeach
    @unless($hasCodes)
        <span class="text-secondary">{{ $emptyText ?? '—' }}</span>
    @endunless
</div>
