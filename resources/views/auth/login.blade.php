@extends('layouts.app')

@section('title', __('auth.login'))

@section('content')
@php($captchaImageUrl = localized_route('auth.captcha.image', ['v' => \Illuminate\Support\Str::random(8)]))
<div class="auth-shell mx-auto w-full max-w-6xl" data-auth-shell data-auth-mode="login">
    <div class="auth-shell__grid">
        <aside class="auth-shell__showcase">
            <div class="auth-shell__showcase-content">
                <span class="auth-shell__eyebrow">{{ __('ui.app_name') }}</span>
                <h1 class="auth-shell__title">{{ __('auth.login') }}</h1>
                <p class="auth-shell__lead">{{ __('ui.welcome_back') }}</p>
                <div class="auth-shell__chips">
                    <span class="auth-shell__chip">{{ __('auth.identifier') }}</span>
                    <span class="auth-shell__chip">{{ __('auth.captcha') }}</span>
                    <span class="auth-shell__chip">{{ __('auth.remember_me') }}</span>
                </div>
            </div>

            <div class="auth-shell__showcase-footer auth-shell__footer">
                <p class="font-semibold text-white">{{ __('auth.identifier_hint') }}</p>
                <ul class="auth-shell__list mt-4">
                    <li>{{ __('auth.forgot_password') }}</li>
                    <li>Google / Facebook / Apple</li>
                    <li>{{ __('auth.create_account') }}</li>
                </ul>
            </div>
        </aside>

        <div class="ui-card auth-panel">
            <div class="auth-panel__header">
                <div class="auth-toggle" role="tablist" aria-label="{{ __('auth.login') }} and {{ __('auth.register') }}">
                    <a href="{{ localized_route('login') }}" class="auth-toggle__item is-active" role="tab" aria-selected="true" data-auth-switch>
                        {{ __('auth.login') }}
                    </a>
                    <a href="{{ localized_route('register') }}" class="auth-toggle__item" role="tab" aria-selected="false" data-auth-switch>
                        {{ __('auth.register') }}
                    </a>
                </div>

                <h1 class="text-xl font-extrabold tracking-tight">{{ __('auth.login') }}</h1>
                <p class="ui-muted mt-1">{{ __('ui.welcome_back') }}</p>
            </div>

            <div class="ui-card-body">
                @if (session('status') || session('success'))
                    <div class="auth-alert auth-alert--success mb-4" role="status" aria-live="polite">
                        <span class="auth-alert__icon" aria-hidden="true">
                            <svg viewBox="0 0 20 20" fill="currentColor" class="h-5 w-5">
                                <path fill-rule="evenodd" d="M16.704 5.29a1 1 0 0 1 .006 1.414l-7.2 7.26a1 1 0 0 1-1.42.003L3.3 9.18a1 1 0 0 1 1.4-1.428l4.078 4.001 6.5-6.456a1 1 0 0 1 1.426-.007Z" clip-rule="evenodd" />
                            </svg>
                        </span>
                        <div class="auth-alert__content">
                            <p class="font-semibold">{{ session('status') ?? session('success') }}</p>
                        </div>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="auth-alert auth-alert--error mb-4" role="alert" aria-live="assertive">
                        <span class="auth-alert__icon" aria-hidden="true">
                            <svg viewBox="0 0 20 20" fill="currentColor" class="h-5 w-5">
                                <path fill-rule="evenodd" d="M18 10A8 8 0 1 1 2 10a8 8 0 0 1 16 0Zm-8.75-3.25a.75.75 0 0 1 1.5 0v3.5a.75.75 0 0 1-1.5 0v-3.5Zm0 6.5a.75.75 0 0 1 1.5 0v.25a.75.75 0 0 1-1.5 0v-.25Z" clip-rule="evenodd" />
                            </svg>
                        </span>
                        <div class="auth-alert__content">
                            <ul class="list-disc space-y-1 ps-5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ localized_route('login') }}" class="auth-form" data-auth-form data-auth-mode="login">
                    @csrf

                    <div class="auth-field @error('login') auth-field--invalid @enderror" data-auth-field data-filled="{{ old('login', old('email')) ? 'true' : 'false' }}">
                        <input
                            id="login"
                            name="login"
                            type="text"
                            value="{{ old('login', old('email')) }}"
                            required
                            autocomplete="username"
                            placeholder=" "
                            class="ui-input auth-field__input"
                            data-auth-control
                            aria-invalid="{{ $errors->has('login') ? 'true' : 'false' }}"
                            @error('login') aria-describedby="login-error" @enderror
                        >
                        <label for="login" class="auth-field__label">{{ __('auth.identifier') }}</label>
                        <p class="auth-field__hint">{{ __('auth.identifier_hint') }}</p>
                        @error('login')
                            <div id="login-error" class="auth-field__error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="auth-field auth-field--password @error('password') auth-field--invalid @enderror" data-auth-field data-filled="false">
                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            autocomplete="current-password"
                            placeholder=" "
                            class="ui-input auth-field__input auth-field__input--with-toggle"
                            data-auth-control
                            data-auth-password-input
                            aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                            @error('password') aria-describedby="password-error" @enderror
                        >
                        <label for="password" class="auth-field__label">{{ __('auth.password_field') }}</label>
                        <button
                            type="button"
                            class="auth-field__toggle"
                            data-auth-password-toggle
                            data-show-label="{{ __('auth.show_password') }}"
                            data-hide-label="{{ __('auth.hide_password') }}"
                            aria-label="{{ __('auth.show_password') }}"
                            aria-pressed="false"
                        >
                            <span class="auth-sr-only">{{ __('auth.show_password') }}</span>
                            <span class="auth-field__toggle-icon auth-field__toggle-icon--show" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5">
                                    <path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6-10-6-10-6Z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                            </span>
                            <span class="auth-field__toggle-icon auth-field__toggle-icon--hide" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5">
                                    <path d="M3 3l18 18" />
                                    <path d="M10.6 10.7a3 3 0 0 0 4.24 4.24" />
                                    <path d="M9.88 5.09A10.94 10.94 0 0 1 12 5c6.4 0 10 7 10 7a18.77 18.77 0 0 1-3.06 3.69" />
                                    <path d="M6.61 6.62C4.08 8.33 2 12 2 12s3.6 7 10 7a9.7 9.7 0 0 0 5.39-1.62" />
                                </svg>
                            </span>
                        </button>
                        @error('password')
                            <div id="password-error" class="auth-field__error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="auth-inline auth-inline--captcha">
                        <div class="auth-field auth-inline__grow @error('captcha') auth-field--invalid @enderror" data-auth-field data-filled="{{ old('captcha') ? 'true' : 'false' }}">
                            <input
                                id="captcha"
                                name="captcha"
                                type="text"
                                value="{{ old('captcha') }}"
                                required
                                maxlength="5"
                                autocomplete="off"
                                placeholder=" "
                                class="ui-input auth-field__input uppercase tracking-[0.25em]"
                                data-auth-control
                                aria-invalid="{{ $errors->has('captcha') ? 'true' : 'false' }}"
                                @error('captcha') aria-describedby="captcha-error" @enderror
                            >
                            <label for="captcha" class="auth-field__label">{{ __('auth.captcha') }}</label>
                            <p class="auth-field__hint">{{ __('auth.captcha_hint') }}</p>
                            @error('captcha')
                                <div id="captcha-error" class="auth-field__error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="auth-captcha">
                            <div class="auth-captcha__frame">
                                <img
                                    src="{{ $captchaImageUrl }}"
                                    alt="{{ __('auth.captcha') }}"
                                    class="auth-captcha__image"
                                    data-auth-captcha-image
                                >
                            </div>
                            <button
                                type="button"
                                class="ui-btn ui-btn-secondary auth-captcha__refresh"
                                data-auth-captcha-refresh
                                data-endpoint="{{ localized_route('auth.captcha.refresh') }}"
                            >
                                {{ __('auth.refresh_captcha') }}
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700 dark:text-slate-200">
                            <input
                                type="checkbox"
                                name="remember"
                                value="1"
                                {{ old('remember') ? 'checked' : '' }}
                                class="h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white dark:focus:ring-slate-800/50"
                            >
                            {{ __('auth.remember_me') }}
                        </label>
                        <a href="{{ localized_route('password.request') }}" class="text-sm font-semibold text-slate-700 underline decoration-slate-300 underline-offset-4 transition hover:text-slate-900 dark:text-slate-200 dark:decoration-slate-700 dark:hover:text-white">
                            {{ __('auth.forgot_password') }}
                        </a>
                    </div>

                    <button type="submit" class="ui-btn ui-btn-primary auth-submit w-full" data-auth-submit>
                        <span class="auth-submit__spinner" aria-hidden="true"></span>
                        <span class="auth-submit__label">{{ __('auth.login_button') }}</span>
                    </button>

                    <div class="auth-social">
                        <a href="{{ localized_route('social.redirect', ['provider' => 'google']) }}" class="ui-btn ui-btn-secondary w-full">
                            <span aria-hidden="true">G</span>
                            Google
                        </a>
                        <a href="{{ localized_route('social.redirect', ['provider' => 'facebook']) }}" class="ui-btn ui-btn-secondary w-full">
                            <span aria-hidden="true">f</span>
                            Facebook
                        </a>
                        <a href="{{ localized_route('social.redirect', ['provider' => 'apple']) }}" class="ui-btn ui-btn-secondary w-full">
                            <span aria-hidden="true"></span>
                            Apple
                        </a>
                    </div>

                    <div class="auth-links">
                        <p class="ui-muted">{{ __('auth.no_account') }}</p>
                        <a href="{{ localized_route('register') }}" class="ui-btn ui-btn-ghost mt-2" data-auth-switch>
                            {{ __('auth.create_account') }}
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
