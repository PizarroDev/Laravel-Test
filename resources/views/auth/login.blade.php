@extends('layouts.auth')

@section('title', 'Iniciar sesión')

@section('content')
    <a
        href="{{ route('hola') }}"
        class="absolute top-4 left-4 inline-flex items-center gap-2 rounded-md px-4 py-2 text-base text-foreground underline underline-offset-4 transition-colors duration-200 hover:bg-accent hover:text-accent-foreground"
    >
        <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-5">
            <path d="m12 19-7-7 7-7" />
            <path d="M19 12H5" />
        </svg>
        Volver
    </a>

    <div class="w-full max-w-sm pt-14">
        <div class="mb-8 flex flex-col items-center gap-2 text-center">
            <h1 class="text-xl font-medium">Inicia sesión en tu cuenta</h1>
            <p class="text-sm text-muted-foreground">Ingresa tu nombre de usuario y contraseña</p>
        </div>

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-6">
            @csrf

            @if ($lockoutSeconds = (int) session('lockout_seconds'))
                <div data-lockout-alert role="alert" class="flex items-start gap-2 rounded-md border border-amber-600/30 bg-amber-50 px-3 py-2 text-sm text-amber-800 dark:border-amber-500/40 dark:bg-amber-950 dark:text-amber-300">
                    <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mt-0.5 size-4 shrink-0">
                        <circle cx="12" cy="12" r="10" />
                        <polyline points="12 6 12 12 16 14" />
                    </svg>
                    <p>{!! __('auth.throttle', ['seconds' => '<span data-lockout-remaining>'.$lockoutSeconds.'</span>']) !!}</p>
                </div>
            @endif

            @error('credenciales')
                <div role="alert" class="flex items-start gap-2 rounded-md border border-red-600/30 bg-red-50 px-3 py-2 text-sm text-red-700 dark:border-red-500/40 dark:bg-red-950 dark:text-red-300">
                    <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mt-0.5 size-4 shrink-0">
                        <circle cx="12" cy="12" r="10" />
                        <line x1="12" x2="12" y1="8" y2="12" />
                        <line x1="12" x2="12.01" y1="16" y2="16" />
                    </svg>
                    <p>{{ $message }}</p>
                </div>
            @enderror

            @foreach ([
                ['field' => 'name', 'label' => 'Nombre de usuario', 'type' => 'text', 'autocomplete' => 'username', 'value' => old('name')],
                ['field' => 'password', 'label' => 'Contraseña', 'type' => 'password', 'autocomplete' => 'current-password', 'value' => null],
            ] as $input)
                <div data-field>
                    <label for="{{ $input['field'] }}" class="mb-1 inline-block text-sm font-medium">{{ $input['label'] }}</label>
                    <div class="relative">
                        <input
                            id="{{ $input['field'] }}"
                            type="{{ $input['type'] }}"
                            name="{{ $input['field'] }}"
                            value="{{ $input['value'] }}"
                            autocomplete="{{ $input['autocomplete'] }}"
                            placeholder="{{ $input['label'] }}"
                            @if ($loop->first) autofocus @endif
                            @error($input['field']) aria-invalid="true" @enderror
                            class="w-full rounded-md border border-neutral-300 bg-transparent px-3 py-2 aria-invalid:border-red-600 aria-invalid:pr-10 aria-invalid:outline-red-600 dark:border-neutral-700 dark:aria-invalid:border-red-500 dark:aria-invalid:outline-red-500"
                        >
                        @error($input['field'])
                            <svg data-error-icon aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 size-5 text-red-600 dark:text-red-500">
                                <circle cx="12" cy="12" r="10" />
                                <line x1="12" x2="12" y1="8" y2="12" />
                                <line x1="12" x2="12.01" y1="16" y2="16" />
                            </svg>
                        @enderror
                        @if ($input['field'] === 'password')
                            <button
                                type="button"
                                data-password-toggle
                                hidden
                                tabindex="-1"
                                aria-label="Mostrar contraseña"
                                class="absolute inset-y-0 right-0 flex items-center rounded-r-md px-3 text-muted-foreground hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring focus-visible:outline-none"
                            >
                                <svg data-eye aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4">
                                    <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                                <svg data-eye-off hidden aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4">
                                    <path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.8 10.8 0 0 1-1.444 2.49" />
                                    <path d="M14.084 14.158a3 3 0 0 1-4.242-4.242" />
                                    <path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143" />
                                    <path d="m2 2 20 20" />
                                </svg>
                            </button>
                        @endif
                    </div>
                    <x-input-error data-error-message class="mt-1" :messages="$errors->get($input['field'])" />
                    @if ($input['field'] === 'password')
                        <div @class([
                            'mt-2 text-right text-sm',
                            'text-muted-foreground' => ! $errors->has('credenciales'),
                            'font-medium text-foreground' => $errors->has('credenciales'),
                        ])>
                            @if (Route::has('password.request'))
                                <a href="{{ route('password.request') }}" class="underline underline-offset-4 hover:text-foreground">¿Olvidaste tu contraseña?</a>
                            @else
                                <span>¿Olvidaste tu contraseña? Contacta a un administrador.</span>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach

            <button
                type="submit"
                data-login-button
                data-label="Iniciar sesión"
                @if ($lockoutSeconds) data-lockout-seconds="{{ $lockoutSeconds }}" disabled @endif
                class="mt-4 inline-flex h-9 w-full items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground shadow-xs transition-colors hover:bg-primary/90 disabled:pointer-events-none disabled:opacity-50"
            >
                {{ $lockoutSeconds ? "Espera {$lockoutSeconds}s..." : 'Iniciar sesión' }}
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-muted-foreground">
            ¿No tienes una cuenta?
            <a href="{{ route('register') }}" class="text-foreground underline underline-offset-4">Regístrate</a>
        </p>
    </div>

    <script>
        document.querySelectorAll('[data-field]').forEach((field) => {
            field.querySelector('input').addEventListener('input', (event) => {
                event.target.removeAttribute('aria-invalid');
                field.querySelector('[data-error-icon]')?.remove();
                field.querySelector('[data-error-message]').hidden = true;
            });
        });

        document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
            const input = toggle.parentElement.querySelector('input');
            const eye = toggle.querySelector('[data-eye]');
            const eyeOff = toggle.querySelector('[data-eye-off]');

            const setVisible = (visible) => {
                input.type = visible ? 'text' : 'password';
                eye.hidden = visible;
                eyeOff.hidden = ! visible;
                toggle.setAttribute('aria-label', visible ? 'Ocultar contraseña' : 'Mostrar contraseña');
            };

            const sync = () => {
                const hasValue = input.value.length > 0;

                toggle.hidden = ! hasValue;
                input.classList.toggle('pr-10', hasValue);

                if (! hasValue) {
                    setVisible(false);
                }
            };

            toggle.addEventListener('click', () => setVisible(input.type === 'password'));
            input.addEventListener('input', sync);
            sync();
        });

        (() => {
            const button = document.querySelector('[data-login-button][data-lockout-seconds]');

            if (! button) {
                return;
            }

            const alert = document.querySelector('[data-lockout-alert]');
            const remainingLabel = alert?.querySelector('[data-lockout-remaining]');
            const endsAt = Date.now() + Number(button.dataset.lockoutSeconds) * 1000;

            const tick = () => {
                const remaining = Math.ceil((endsAt - Date.now()) / 1000);

                if (remaining <= 0) {
                    clearInterval(timer);
                    button.disabled = false;
                    button.textContent = button.dataset.label;
                    alert?.remove();
                    return;
                }

                button.textContent = `Espera ${remaining}s...`;

                if (remainingLabel) {
                    remainingLabel.textContent = remaining;
                }
            };

            const timer = setInterval(tick, 250);
            tick();
        })();
    </script>
@endsection
