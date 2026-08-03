@extends('layouts.app')

@section('title', __('auth.register_title'))

@section('content')
<div class="auth-shell mx-auto w-full max-w-6xl" data-auth-shell data-auth-mode="register">
    <div class="auth-shell__grid">
        <aside class="auth-shell__showcase">
            <div class="auth-shell__showcase-content">
                <span class="auth-shell__eyebrow">{{ __('ui.app_name') }}</span>
                <h1 class="auth-shell__title">{{ __('auth.register_title') }}</h1>
                <p class="auth-shell__lead">{{ __('ui.create_account_subtitle') }}</p>
                <div class="auth-shell__chips">
                    <span class="auth-shell__chip">{{ __('auth.verification_code') }}</span>
                    <span class="auth-shell__chip">{{ __('auth.password_strength') }}</span>
                    <span class="auth-shell__chip">{{ __('auth.terms_conditions') }}</span>
                </div>
            </div>

            <div class="auth-shell__showcase-footer auth-shell__footer">
                <p class="font-semibold text-white">{{ __('auth.verification_code_hint') }}</p>
                <ul class="auth-shell__list mt-4">
                    <li>{{ __('auth.phone') }}</li>
                    <li>{{ __('auth.email') }}</li>
                    <li>{{ __('auth.password_strength') }}</li>
                </ul>
            </div>
        </aside>

        <div class="ui-card auth-panel">
            <div class="auth-panel__header">
                <div class="auth-toggle" role="tablist" aria-label="{{ __('auth.login') }} and {{ __('auth.register') }}">
                    <a href="{{ localized_route('login') }}" class="auth-toggle__item" role="tab" aria-selected="false" data-auth-switch>
                        {{ __('auth.login') }}
                    </a>
                    <a href="{{ localized_route('register') }}" class="auth-toggle__item is-active" role="tab" aria-selected="true" data-auth-switch>
                        {{ __('auth.register') }}
                    </a>
                </div>

                <h1 class="text-xl font-extrabold tracking-tight">{{ __('auth.register_title') }}</h1>
                <p class="ui-muted mt-1">{{ __('ui.create_account_subtitle') }}</p>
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

                <form method="POST" action="{{ localized_route('register') }}" class="auth-form" data-auth-form data-auth-mode="register">
                    @csrf

                    <div class="auth-form__grid">
                        <div class="auth-field @error('name') auth-field--invalid @enderror" data-auth-field data-filled="{{ old('name') ? 'true' : 'false' }}">
                            <input id="name" name="name" type="text" value="{{ old('name') }}" required autocomplete="name" placeholder=" " class="ui-input auth-field__input" data-auth-control aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" @error('name') aria-describedby="name-error" @enderror>
                            <label for="name" class="auth-field__label">{{ __('auth.full_name') }}</label>
                            @error('name')
                                <div id="name-error" class="auth-field__error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="auth-field @error('user_type') auth-field--invalid @enderror" data-auth-field data-filled="{{ old('user_type') ? 'true' : 'false' }}">
                            <select id="user_type" name="user_type" required class="ui-input auth-field__input auth-field__select" data-auth-control aria-invalid="{{ $errors->has('user_type') ? 'true' : 'false' }}" @error('user_type') aria-describedby="user-type-error" @enderror>
                                <option value="">{{ __('auth.select_user_type') }}</option>
                                <option value="client" {{ old('user_type', $preferredUserType ?? '') == 'client' ? 'selected' : '' }}>{{ __('auth.client_description') }}</option>
                                <option value="tasker" {{ old('user_type', $preferredUserType ?? '') == 'tasker' ? 'selected' : '' }}>{{ __('auth.tasker_description') }}</option>
                            </select>
                            <label for="user_type" class="auth-field__label">{{ __('auth.user_type') }}</label>
                            @error('user_type')
                                <div id="user-type-error" class="auth-field__error">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="auth-form__grid">
                        <div class="auth-field @error('email') auth-field--invalid @enderror" data-auth-field data-filled="{{ old('email') ? 'true' : 'false' }}">
                            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" placeholder=" " class="ui-input auth-field__input" data-auth-control aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" @error('email') aria-describedby="register-email-error" @enderror>
                            <label for="email" class="auth-field__label">{{ __('auth.email') }}</label>
                            @error('email')
                                <div id="register-email-error" class="auth-field__error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="auth-field @error('phone') auth-field--invalid @enderror" data-auth-field data-filled="{{ old('phone') ? 'true' : 'false' }}">
                            <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required autocomplete="tel" placeholder=" " class="ui-input auth-field__input" data-auth-control aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}" @error('phone') aria-describedby="phone-error" @enderror>
                            <label for="phone" class="auth-field__label">{{ __('auth.phone') }}</label>
                            @error('phone')
                                <div id="phone-error" class="auth-field__error">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="auth-inline">
                        <div class="auth-field auth-inline__grow @error('verification_code') auth-field--invalid @enderror" data-auth-field data-filled="{{ old('verification_code') ? 'true' : 'false' }}">
                            <input id="verification_code" name="verification_code" type="text" value="{{ old('verification_code') }}" required maxlength="6" inputmode="numeric" autocomplete="one-time-code" placeholder=" " class="ui-input auth-field__input tracking-[0.28em]" data-auth-control aria-invalid="{{ $errors->has('verification_code') ? 'true' : 'false' }}" @error('verification_code') aria-describedby="verification-code-error" @enderror>
                            <label for="verification_code" class="auth-field__label">{{ __('auth.verification_code') }}</label>
                            <p class="auth-field__hint">
                                {{ $verificationSentTo ? __('auth.verification_code_sent_to', ['email' => $verificationSentTo]) : __('auth.verification_code_hint') }}
                            </p>
                            @error('verification_code')
                                <div id="verification-code-error" class="auth-field__error">{{ $message }}</div>
                            @enderror
                        </div>

                        <button
                            type="button"
                            class="ui-btn ui-btn-secondary auth-code-action"
                            data-auth-send-code
                            data-endpoint="{{ localized_route('register.verification-code.send') }}"
                            data-default-label="{{ __('auth.verification_code_send') }}"
                            data-loading-label="{{ __('auth.verification_code_send') }}..."
                            data-countdown-template="{{ __('auth.verification_code_countdown', ['seconds' => '__seconds__']) }}"
                        >
                            {{ __('auth.verification_code_send') }}
                        </button>
                    </div>

                    <div class="auth-request-status" data-auth-request-status role="status" aria-live="polite"></div>

                    <div class="auth-form__grid">
                        <div class="auth-field auth-field--password @error('password') auth-field--invalid @enderror" data-auth-field data-filled="false">
                            <input id="password" name="password" type="password" required autocomplete="new-password" placeholder=" " class="ui-input auth-field__input auth-field__input--with-toggle" data-auth-control data-auth-password-input data-auth-strength-source data-strength-weak="{{ __('auth.password_strength_weak') }}" data-strength-fair="{{ __('auth.password_strength_fair') }}" data-strength-good="{{ __('auth.password_strength_good') }}" data-strength-strong="{{ __('auth.password_strength_strong') }}" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" @error('password') aria-describedby="register-password-error" @enderror>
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
                                <div id="register-password-error" class="auth-field__error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="auth-field auth-field--password" data-auth-field data-filled="false">
                            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" placeholder=" " class="ui-input auth-field__input auth-field__input--with-toggle" data-auth-control data-auth-password-input>
                            <label for="password_confirmation" class="auth-field__label">{{ __('auth.confirm_password') }}</label>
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
                        </div>
                    </div>

                    <div class="auth-strength" data-auth-password-strength>
                        <div class="auth-strength__meta">
                            <span class="font-semibold">{{ __('auth.password_strength') }}</span>
                            <span data-auth-strength-text>{{ __('auth.password_strength_empty') }}</span>
                        </div>
                        <div class="auth-strength__bar" aria-hidden="true">
                            <span class="auth-strength__fill" data-auth-strength-fill></span>
                        </div>
                        <div class="auth-strength__checks">
                            <span data-auth-strength-check="length">{{ __('auth.password_strength_rule_length') }}</span>
                            <span data-auth-strength-check="mixed">{{ __('auth.password_strength_rule_mixed') }}</span>
                            <span data-auth-strength-check="number">{{ __('auth.password_strength_rule_number') }}</span>
                            <span data-auth-strength-check="symbol">{{ __('auth.password_strength_rule_symbol') }}</span>
                        </div>
                    </div>

                    <label class="auth-check">
                        <input type="checkbox" id="terms" name="terms" required class="mt-1 h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white dark:focus:ring-slate-800/50">
                        <span class="min-w-0">
                            {{ __('auth.agree_to') }}
                            <a href="{{ localized_route('terms') }}" class="underline decoration-slate-300 underline-offset-4 transition hover:text-slate-900 dark:decoration-slate-700 dark:hover:text-white">{{ __('auth.terms_conditions') }}</a>
                            {{ __('auth.and') }}
                            <a href="{{ localized_route('privacy') }}" class="underline decoration-slate-300 underline-offset-4 transition hover:text-slate-900 dark:decoration-slate-700 dark:hover:text-white">{{ __('auth.privacy_policy') }}</a>
                        </span>
                    </label>
                    @error('terms')
                        <div class="auth-field__error">{{ $message }}</div>
                    @enderror

                    <button type="submit" class="ui-btn ui-btn-primary auth-submit w-full" data-auth-submit>
                        <span class="auth-submit__spinner" aria-hidden="true"></span>
                        <span class="auth-submit__label">{{ __('auth.register_button') }}</span>
                    </button>

                    <div class="auth-links">
                        <p class="ui-muted">{{ __('auth.already_have_account') }}</p>
                        <a href="{{ localized_route('login') }}" class="ui-btn ui-btn-ghost mt-2" data-auth-switch>{{ __('auth.login_button') }}</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
