@props([
    'livewire' => null,
])

@php
    $companyName = \App\Providers\Filament\AdminPanelProvider::companyName();
    $heading = $livewire?->getHeading();
    $subheading = $livewire?->getSubheading();
@endphp

<x-filament-panels::layout.base :livewire="$livewire">
    <div class="octa-auth octa-auth--login">
        @include('filament.partials.auth-brand-panel', ['companyName' => $companyName])

        <main id="fi-main-content" tabindex="-1" class="octa-auth-main">
            <div class="octa-auth-main-deco" aria-hidden="true">
                <span class="octa-auth-deco octa-auth-deco--one"></span>
                <span class="octa-auth-deco octa-auth-deco--two"></span>
            </div>

            <div class="octa-auth-card">
                <span class="octa-auth-card-glow" aria-hidden="true"></span>

                <div class="octa-auth-card-top">
                    <span class="octa-auth-eyebrow">
                        <span class="octa-auth-eyebrow-dot" aria-hidden="true"></span>
                        Panel Admin
                    </span>
                </div>

                <header class="octa-auth-head">
                    <h1 class="octa-auth-title">{{ $heading }}</h1>
                    @if (filled($subheading))
                        <p class="octa-auth-subtitle">{{ $subheading }}</p>
                    @endif
                </header>

                <div class="octa-auth-form">
                    {{ $slot }}
                </div>

                <footer class="octa-auth-foot">
                    &copy; {{ date('Y') }} {{ $companyName }} &middot; Panel CMS internal
                </footer>
            </div>
        </main>
    </div>

    <script>
        (function () {
            const root = document.querySelector('.octa-auth');

            if (!root) {
                return;
            }

            const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const card = root.querySelector('.octa-auth-card');
            const form = root.querySelector('.octa-auth-form form');

            if (!prefersReduced) {
                let frame = null;

                root.addEventListener('pointermove', function (event) {
                    const rect = root.getBoundingClientRect();
                    const x = ((event.clientX - rect.left) / rect.width - 0.5) * 2;
                    const y = ((event.clientY - rect.top) / rect.height - 0.5) * 2;

                    if (frame) {
                        cancelAnimationFrame(frame);
                    }

                    frame = requestAnimationFrame(function () {
                        root.style.setProperty('--oa-mx', x.toFixed(3));
                        root.style.setProperty('--oa-my', y.toFixed(3));
                    });
                });

                root.addEventListener('pointerleave', function () {
                    root.style.setProperty('--oa-mx', '0');
                    root.style.setProperty('--oa-my', '0');
                });

                if (card) {
                    card.addEventListener('pointermove', function (event) {
                        const rect = card.getBoundingClientRect();
                        const x = ((event.clientX - rect.left) / rect.width) * 100;
                        const y = ((event.clientY - rect.top) / rect.height) * 100;

                        card.style.setProperty('--oa-cx', x.toFixed(1) + '%');
                        card.style.setProperty('--oa-cy', y.toFixed(1) + '%');
                    });
                }
            }

            function shakeCard() {
                if (!card || prefersReduced || typeof card.animate !== 'function') {
                    return;
                }

                card.animate([
                    { transform: 'translateX(0) rotate(0deg)' },
                    { transform: 'translateX(-8px) rotate(-0.45deg)' },
                    { transform: 'translateX(7px) rotate(0.4deg)' },
                    { transform: 'translateX(-5px) rotate(-0.25deg)' },
                    { transform: 'translateX(4px) rotate(0.15deg)' },
                    { transform: 'translateX(-2px) rotate(0deg)' },
                    { transform: 'translateX(0) rotate(0deg)' },
                ], {
                    duration: 500,
                    easing: 'cubic-bezier(0.36, 0.07, 0.19, 0.97)',
                });
            }

            // Peringatan Caps Lock pada kolom kata sandi.
            const password = document.querySelector('#form\\.password') || root.querySelector('.fi-revealable');

            if (password) {
                const caps = document.createElement('p');
                caps.className = 'octa-auth-caps';
                caps.setAttribute('role', 'status');
                caps.hidden = true;
                caps.innerHTML = '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4.5 5 11.5h4v4h6v-4h4L12 4.5Z"/><path stroke-linecap="round" stroke-width="1.8" d="M8.5 19.5h7"/></svg><span>Caps Lock sedang aktif</span>';

                const attachCaps = function () {
                    const field = password.closest('[data-field-wrapper]') || password.closest('.fi-fo-field');

                    if (field && !field.contains(caps)) {
                        field.appendChild(caps);
                    }
                };

                const updateCaps = function (event) {
                    if (typeof event.getModifierState !== 'function') {
                        return;
                    }

                    const isOn = event.getModifierState('CapsLock');

                    if (isOn) {
                        attachCaps();
                    }

                    caps.hidden = !isOn;
                };

                password.addEventListener('keydown', updateCaps);
                password.addEventListener('keyup', updateCaps);
                password.addEventListener('blur', function () {
                    caps.hidden = true;
                });
            }

            // Status memeriksa saat tombol Masuk dikirim.
            let submitTimer = null;

            if (form && card) {
                form.addEventListener('submit', function () {
                    if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
                        return;
                    }

                    card.classList.add('is-submitting');
                    clearTimeout(submitTimer);
                    submitTimer = setTimeout(function () {
                        card.classList.remove('is-submitting');
                    }, 15000);
                });
            }

            function finishSubmitting() {
                if (!card || !card.classList.contains('is-submitting')) {
                    return;
                }

                card.classList.remove('is-submitting');
                clearTimeout(submitTimer);
                shakeCard();
            }

            function hookLivewire() {
                if (!window.Livewire || hookLivewire.done) {
                    return;
                }

                hookLivewire.done = true;

                window.Livewire.hook('morphed', function () {
                    let attempt = 0;

                    const checkForError = function () {
                        if (!card || !card.classList.contains('is-submitting')) {
                            return;
                        }

                        const hasError = Array.from(document.querySelectorAll('.fi-fo-field-wrp-error-message, .fi-invalid, .fi-no-notification'))
                            .some(function (element) {
                                return element.textContent.trim() !== '';
                            });

                        if (hasError) {
                            finishSubmitting();
                            return;
                        }

                        attempt++;

                        if (attempt < 8) {
                            setTimeout(checkForError, 90);
                        }
                    };

                    setTimeout(checkForError, 60);
                });

                window.Livewire.hook('commit', function ({ fail }) {
                    fail(function () {
                        if (!card) {
                            return;
                        }

                        card.classList.remove('is-submitting');
                        clearTimeout(submitTimer);
                    });
                });
            }

            hookLivewire();
            document.addEventListener('livewire:init', hookLivewire);
            window.addEventListener('form-validation-error', finishSubmitting);
        })();
    </script>
</x-filament-panels::layout.base>
