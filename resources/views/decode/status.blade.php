<span class="badge {{ $decoded ? 'bg-success-lt' : 'bg-warning-lt' }} result-visibility-badge" data-result-state="{{ $decoded ? 'decoded' : 'coded' }}">{{ $decoded ? 'Decoded' : 'Coded' }}</span>
@once
    @push('styles')
        <style>
            .result-visibility-badge[data-result-state="coded"] { --result-visibility-accent: var(--tblr-warning); }
            .result-visibility-badge[data-result-state="decoded"] { --result-visibility-accent: var(--tblr-success); }
            .result-visibility-badge[data-result-state] {
                color: color-mix(in srgb, var(--result-visibility-accent) 55%, var(--tblr-body-color)) !important;
            }
        </style>
    @endpush
@endonce
