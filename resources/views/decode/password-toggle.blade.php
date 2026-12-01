<button class="input-group-text ps-1 pe-3" type="button" data-password-toggle="{{ $target }}" aria-controls="{{ $target }}" aria-label="Show {{ $label }}" title="Show {{ $label }}">
    <svg data-password-icon="show" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
        <path d="M2 12s3.6 -6 10 -6s10 6 10 6s-3.6 6 -10 6s-10 -6 -10 -6"/>
        <circle cx="12" cy="12" r="3"/>
    </svg>
    <svg data-password-icon="hide" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" class="d-none">
        <path d="M3 3l18 18"/>
        <path d="M10.5 6.1a11.7 11.7 0 0 1 1.5 -.1c6.4 0 10 6 10 6a16 16 0 0 1 -3 3.4m-2.8 1.9a11.2 11.2 0 0 1 -4.2 .7c-6.4 0 -10 -6 -10 -6a16 16 0 0 1 4 -4.2"/>
        <path d="M10 10a2.8 2.8 0 0 0 4 4"/>
    </svg>
</button>
@once
    @push('scripts')
        <script>
            document.querySelectorAll('[data-password-toggle]').forEach((button) => {
                const input = document.getElementById(button.dataset.passwordToggle);
                const showLabel = button.getAttribute('aria-label');
                const showIcon = button.querySelector('[data-password-icon="show"]');
                const hideIcon = button.querySelector('[data-password-icon="hide"]');

                button.addEventListener('click', () => {
                    const visible = input.type === 'password';
                    const label = visible ? showLabel.replace(/^Show/, 'Hide') : showLabel;
                    input.type = visible ? 'text' : 'password';
                    showIcon.classList.toggle('d-none', visible);
                    hideIcon.classList.toggle('d-none', !visible);
                    button.setAttribute('aria-label', label);
                    button.setAttribute('title', label);
                });
            });
        </script>
    @endpush
@endonce
