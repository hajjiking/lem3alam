import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;
Alpine.start();

const root = document.documentElement;

function applyTheme(theme) {
    const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    const useDark = theme ? theme === 'dark' : prefersDark;
    root.classList.toggle('dark', useDark);
    root.dataset.theme = useDark ? 'dark' : 'light';
    const tokens = getThemeTokens();
    applyChartDefaults(tokens);
    document.dispatchEvent(new CustomEvent('app:theme-changed', { detail: tokens }));
}

function getThemeTokens() {
    const isDark = root.classList.contains('dark');
    return {
        isDark,
        text: isDark ? '#e2e8f0' : '#0f172a',
        muted: isDark ? '#94a3b8' : '#475569',
        grid: isDark ? 'rgba(148,163,184,0.25)' : 'rgba(148,163,184,0.35)',
        border: isDark ? 'rgba(148,163,184,0.28)' : 'rgba(148,163,184,0.40)',
        surface: isDark ? '#020617' : '#ffffff',
    };
}

function applyChartDefaults(tokens) {
    const Chart = window.Chart;
    if (!Chart || !Chart.defaults) return;
    Chart.defaults.color = tokens.muted;
    Chart.defaults.borderColor = tokens.grid;
    if (Chart.defaults.plugins?.legend?.labels) {
        Chart.defaults.plugins.legend.labels.color = tokens.muted;
    }
    if (Chart.defaults.scale?.ticks) {
        Chart.defaults.scale.ticks.color = tokens.muted;
    }
    if (Chart.defaults.scale?.grid) {
        Chart.defaults.scale.grid.color = tokens.grid;
    }
}

function initTheme() {
    const saved = localStorage.getItem('theme');
    applyTheme(saved);

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-theme-toggle]');
        if (!btn) return;
        const current = root.classList.contains('dark') ? 'dark' : 'light';
        const next = current === 'dark' ? 'light' : 'dark';
        localStorage.setItem('theme', next);
        applyTheme(next);
        btn.setAttribute('aria-pressed', next === 'dark' ? 'true' : 'false');
    });
}

function initSidebar() {
    document.addEventListener('click', (e) => {
        const toggle = e.target.closest('[data-sidebar-toggle]');
        if (!toggle) return;
        root.classList.toggle('sidebar-collapsed');
        localStorage.setItem('sidebar', root.classList.contains('sidebar-collapsed') ? 'collapsed' : 'expanded');
    });

    const saved = localStorage.getItem('sidebar');
    if (saved === 'collapsed') root.classList.add('sidebar-collapsed');
}

function initMobileNav() {
    document.addEventListener('click', (e) => {
        const toggle = e.target.closest('[data-mobile-nav-toggle]');
        if (!toggle) return;
        const id = toggle.getAttribute('data-mobile-nav-toggle');
        if (!id) return;
        const panel = document.getElementById(id);
        if (!panel) return;
        panel.classList.toggle('hidden');
        toggle.setAttribute('aria-expanded', panel.classList.contains('hidden') ? 'false' : 'true');
    });
}

function initDismiss() {
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-dismiss]');
        if (!btn) return;
        const selector = btn.getAttribute('data-dismiss');
        const el = selector ? document.querySelector(selector) : btn.closest('[data-dismissible]');
        if (!el) return;
        el.remove();
    });
}

function initCategoryColors() {
    const els = document.querySelectorAll('[data-cat-color]');
    els.forEach((el) => {
        const value = (el.getAttribute('data-cat-color') || '').trim();
        const color = /^#[0-9a-fA-F]{6}$/.test(value) ? value : '#0f172a';
        el.style.setProperty('--cat-color', color);
    });
}

function initAuthMotion() {
    const shells = document.querySelectorAll('[data-auth-shell]');
    if (!shells.length) return;

    const prefersReducedMotion = () =>
        window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const csrfToken = document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content');

    const syncFieldState = (field) => {
        const control = field.querySelector('[data-auth-control]');
        if (!control) return;

        const value = typeof control.value === 'string' ? control.value.trim() : '';
        field.dataset.filled = value !== '' ? 'true' : 'false';
    };

    const pulseInvalidField = (field) => {
        if (!field || prefersReducedMotion()) return;
        field.classList.remove('auth-field--invalid');
        // Force reflow so repeated invalid submissions replay the shake animation.
        void field.offsetWidth;
        field.classList.add('auth-field--invalid');
    };

    const setRequestStatus = (container, type, message) => {
        if (!container) return;

        container.textContent = message || '';
        container.className = 'auth-request-status';

        if (!message) return;

        container.classList.add('is-visible', `auth-request-status--${type}`);
    };

    const startCountdown = (button, seconds) => {
        const defaultLabel =
            button.dataset.defaultLabel || button.textContent.trim();
        const template = button.dataset.countdownTemplate || 'Resend in __seconds__ s';
        let remaining = Number(seconds) || 0;

        button.disabled = true;

        const tick = () => {
            if (remaining <= 0) {
                button.disabled = false;
                button.textContent = defaultLabel;
                return;
            }

            button.textContent = template.replace('__seconds__', String(remaining));
            remaining -= 1;
            window.setTimeout(tick, 1000);
        };

        tick();
    };

    const evaluatePasswordStrength = (value) => {
        const checks = {
            length: value.length >= 8,
            mixed: /[a-z]/.test(value) && /[A-Z]/.test(value),
            number: /\d/.test(value),
            symbol: /[^A-Za-z0-9]/.test(value),
        };

        const score = Object.values(checks).filter(Boolean).length;

        return { checks, score };
    };

    shells.forEach((shell) => {
        requestAnimationFrame(() => {
            shell.classList.add('is-ready');
        });

        shell.querySelectorAll('[data-auth-field]').forEach((field) => {
            const control = field.querySelector('[data-auth-control]');
            if (!control) return;

            syncFieldState(field);

            ['input', 'change', 'blur'].forEach((eventName) => {
                control.addEventListener(eventName, () => syncFieldState(field));
            });

            control.addEventListener('invalid', () => {
                field.classList.add('auth-field--invalid');
            });
        });

        shell.querySelectorAll('form[data-auth-form]').forEach((form) => {
            form.addEventListener(
                'invalid',
                (event) => {
                    pulseInvalidField(event.target.closest('[data-auth-field]'));
                },
                true,
            );

            form.addEventListener('submit', (event) => {
                if (!form.checkValidity()) return;

                const submitter =
                    event.submitter?.closest('[data-auth-submit]') ||
                    form.querySelector('[data-auth-submit]');

                form.classList.add('is-submitting');
                shell.classList.add('is-submitting');

                if (submitter) {
                    submitter.classList.add('is-loading');
                    submitter.setAttribute('aria-busy', 'true');
                    submitter.setAttribute('disabled', 'disabled');
                }
            });

            form.querySelectorAll('[data-auth-password-toggle]').forEach((button) => {
                button.addEventListener('click', () => {
                    const field = button.closest('[data-auth-field]');
                    const input = field?.querySelector('[data-auth-password-input]');
                    const srLabel = button.querySelector('.auth-sr-only');
                    if (!input) return;

                    const reveal = input.type === 'password';
                    input.type = reveal ? 'text' : 'password';
                    const nextLabel = reveal
                        ? button.dataset.hideLabel || 'Hide'
                        : button.dataset.showLabel || 'Show';

                    if (srLabel) {
                        srLabel.textContent = nextLabel;
                    }

                    button.setAttribute(
                        'aria-label',
                        nextLabel,
                    );
                    button.setAttribute('aria-pressed', reveal ? 'true' : 'false');
                    button.classList.toggle('is-revealed', reveal);
                });
            });

            const strengthContainer = form.querySelector('[data-auth-password-strength]');
            const strengthInput = form.querySelector('[data-auth-strength-source]');

            if (strengthContainer && strengthInput) {
                const fill = strengthContainer.querySelector('[data-auth-strength-fill]');
                const text = strengthContainer.querySelector('[data-auth-strength-text]');

                const messages = {
                    0: strengthContainer.dataset.emptyLabel || text?.textContent || '',
                    1: strengthInput.dataset.strengthWeak || '',
                    2: strengthInput.dataset.strengthFair || '',
                    3: strengthInput.dataset.strengthGood || '',
                    4: strengthInput.dataset.strengthStrong || '',
                };

                const syncStrength = () => {
                    const { checks, score } = evaluatePasswordStrength(strengthInput.value);

                    if (fill) {
                        fill.style.width = `${score * 25}%`;
                        fill.style.filter = score >= 3 ? 'saturate(1.05)' : 'saturate(0.9)';
                    }

                    if (text) {
                        text.textContent =
                            score === 0
                                ? text.dataset.emptyLabel || text.textContent
                                : messages[score] || text.textContent;
                    }

                    Object.entries(checks).forEach(([key, met]) => {
                        const item = strengthContainer.querySelector(
                            `[data-auth-strength-check="${key}"]`,
                        );

                        if (item) {
                            item.classList.toggle('is-met', met);
                        }
                    });
                };

                if (text) {
                    text.dataset.emptyLabel = text.textContent;
                }

                strengthInput.dataset.strengthWeak =
                    strengthInput.dataset.strengthWeak || 'Weak';
                strengthInput.dataset.strengthFair =
                    strengthInput.dataset.strengthFair || 'Fair';
                strengthInput.dataset.strengthGood =
                    strengthInput.dataset.strengthGood || 'Good';
                strengthInput.dataset.strengthStrong =
                    strengthInput.dataset.strengthStrong || 'Strong';

                syncStrength();
                strengthInput.addEventListener('input', syncStrength);
                strengthInput.addEventListener('blur', syncStrength);
            }

            form.querySelectorAll('[data-auth-captcha-refresh]').forEach((button) => {
                button.addEventListener('click', async () => {
                    if (!csrfToken || button.disabled) return;

                    const image = form.querySelector('[data-auth-captcha-image]');
                    if (!image) return;

                    button.disabled = true;

                    try {
                        const response = await fetch(button.dataset.endpoint, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': csrfToken,
                                Accept: 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        });

                        const payload = await response.json();

                        if (response.ok && payload.image_url) {
                            image.src = payload.image_url;
                        }
                    } catch (_) {
                        // Ignore captcha refresh errors and keep the current challenge visible.
                    } finally {
                        button.disabled = false;
                    }
                });
            });

            form.querySelectorAll('[data-auth-send-code]').forEach((button) => {
                const status = form.querySelector('[data-auth-request-status]');

                button.addEventListener('click', async () => {
                    if (!csrfToken || button.disabled) return;

                    const emailInput = form.querySelector('input[name="email"]');

                    if (!emailInput || !emailInput.value.trim()) {
                        pulseInvalidField(emailInput?.closest('[data-auth-field]'));
                        setRequestStatus(status, 'error', emailInput?.validationMessage || '');
                        emailInput?.focus();
                        return;
                    }

                    setRequestStatus(status, 'loading', button.dataset.loadingLabel || 'Sending...');
                    button.disabled = true;

                    try {
                        const response = await fetch(button.dataset.endpoint, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                Accept: 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: JSON.stringify({
                                email: emailInput.value.trim(),
                            }),
                        });

                        const payload = await response.json();

                        if (!response.ok || !payload.ok) {
                            setRequestStatus(
                                status,
                                'error',
                                payload.message || 'Request failed.',
                            );
                            button.disabled = false;
                            return;
                        }

                        setRequestStatus(status, 'success', payload.message || '');
                        startCountdown(button, payload.cooldown || 60);
                    } catch (_) {
                        setRequestStatus(status, 'error', 'Request failed.');
                        button.disabled = false;
                    }
                });
            });
        });
    });

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[data-auth-switch]');
        if (!link) return;
        if (prefersReducedMotion()) return;
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        if (link.target && link.target !== '_self') return;

        const href = link.getAttribute('href');
        if (!href) return;

        const destination = new URL(href, window.location.href);
        if (destination.href === window.location.href) return;

        const shell = link.closest('[data-auth-shell]');
        if (!shell || shell.classList.contains('is-leaving')) return;

        event.preventDefault();
        shell.classList.add('is-leaving');

        window.setTimeout(() => {
            window.location.assign(destination.href);
        }, 340);
    });

    window.addEventListener('pageshow', () => {
        document.querySelectorAll('[data-auth-submit].is-loading').forEach((button) => {
            button.classList.remove('is-loading');
            button.removeAttribute('aria-busy');
            button.removeAttribute('disabled');
        });

        document.querySelectorAll('form[data-auth-form].is-submitting').forEach((form) => {
            form.classList.remove('is-submitting');
        });

        document.querySelectorAll('[data-auth-shell].is-submitting').forEach((shell) => {
            shell.classList.remove('is-submitting');
        });
    });
}

function readJsonAttribute(element, attributeName, fallback = []) {
    try {
        const raw = element?.getAttribute(attributeName);
        const parsed = raw ? JSON.parse(raw) : fallback;
        return Array.isArray(parsed) ? parsed : fallback;
    } catch (_) {
        return fallback;
    }
}

function createHiddenSkillInput(skill) {
    const hiddenInput = document.createElement('input');
    hiddenInput.type = 'hidden';
    hiddenInput.name = 'required_skills[]';
    hiddenInput.value = skill;
    return hiddenInput;
}

function initTaskSkillControls(form) {
    const skillInput = form.querySelector('#skillInput');
    const addSkillBtn = form.querySelector('#addSkillBtn');
    const skillsList = form.querySelector('#skillsList');
    if (!skillInput || !addSkillBtn || !skillsList) return;

    let skills = readJsonAttribute(form, 'data-initial-skills')
        .map((skill) => (typeof skill === 'string' ? skill.trim() : ''))
        .filter(Boolean);

    const updateSkillsDisplay = () => {
        skillsList.replaceChildren();

        skills.forEach((skill) => {
            const badge = document.createElement('span');
            badge.className = 'ui-badge border-slate-200 bg-white text-slate-700 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-200';
            badge.append(document.createTextNode(skill));

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'ms-1 inline-flex h-5 w-5 items-center justify-center rounded-full bg-slate-900 text-white dark:bg-white dark:text-slate-900';
            removeBtn.setAttribute('aria-label', 'Remove');
            removeBtn.textContent = '×';
            removeBtn.addEventListener('click', () => {
                skills = skills.filter((entry) => entry !== skill);
                updateSkillsDisplay();
            });

            badge.append(removeBtn);
            skillsList.append(badge, createHiddenSkillInput(skill));
        });
    };

    const addSkill = () => {
        const skill = (skillInput.value || '').trim();
        if (!skill || skills.includes(skill)) return;

        skills.push(skill);
        updateSkillsDisplay();
        skillInput.value = '';
        skillInput.focus();
    };

    addSkillBtn.addEventListener('click', addSkill);
    skillInput.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        addSkill();
    });

    updateSkillsDisplay();
}

function initTaskImagePreview(form) {
    const imagesInput = form.querySelector('#images');
    const preview = form.querySelector('#preview');
    const previewError = form.querySelector('#previewError');
    if (!imagesInput || !preview || !previewError) return;

    const showPreviewError = (text) => {
        if (!text) {
            previewError.classList.add('hidden');
            previewError.textContent = '';
            return;
        }

        previewError.textContent = text;
        previewError.classList.remove('hidden');
    };

    imagesInput.addEventListener('change', () => {
        preview.replaceChildren();
        showPreviewError('');

        const files = Array.from(imagesInput.files || []);
        if (files.length === 0) return;

        files.forEach((file) => {
            if (!file.type.startsWith('image/')) {
                showPreviewError(`"${file.name}" is not a valid image.`);
                return;
            }

            if (file.size > 2048 * 1024) {
                showPreviewError(`"${file.name}" is too large. Max size is 2MB.`);
                return;
            }

            const reader = new FileReader();
            reader.onload = (event) => {
                const src = event.target?.result;
                const item = document.createElement('div');
                item.className = 'ui-card overflow-hidden';

                const wrapper = document.createElement('div');
                wrapper.className = 'p-2';

                const img = document.createElement('img');
                img.className = 'h-24 w-full rounded-xl object-cover';
                img.alt = '';
                if (typeof src === 'string') {
                    img.src = src;
                }

                const caption = document.createElement('div');
                caption.className = 'mt-2 truncate text-xs font-semibold text-slate-600 dark:text-slate-300';
                caption.textContent = file.name;

                wrapper.append(img, caption);
                item.append(wrapper);
                preview.append(item);
            };
            reader.readAsDataURL(file);
        });
    });
}

function initTaskCreateForm() {
    const form = document.getElementById('taskCreateForm');
    if (!form) return;

    const locationInput = form.querySelector('#location');
    const onsiteRadio = form.querySelector('#onsite');
    const remoteRadio = form.querySelector('#remote');
    const citiesDropdown = form.querySelector('#cities-dropdown');
    const citiesDropdownItems = form.querySelector('#cities-dropdown-items');
    const submitBtn = form.querySelector('#submitBtn');

    if (!locationInput || !citiesDropdown || !citiesDropdownItems) return;

    const setCitiesDropdownOpen = (open) => {
        citiesDropdown.classList.toggle('hidden', !open);
    };

    const updateLocationRequirement = () => {
        if (remoteRadio?.checked) {
            locationInput.removeAttribute('required');
            locationInput.disabled = true;
            locationInput.value = '';
            setCitiesDropdownOpen(false);
            return;
        }

        locationInput.setAttribute('required', 'required');
        locationInput.disabled = false;
    };

    onsiteRadio?.addEventListener('change', updateLocationRequirement);
    remoteRadio?.addEventListener('change', updateLocationRequirement);
    updateLocationRequirement();

    initTaskSkillControls(form);
    initTaskImagePreview(form);

    form.addEventListener('submit', () => {
        if (!submitBtn) return;
        submitBtn.disabled = true;
        submitBtn.classList.add('opacity-80');
    });

    let allCities = [];

    const renderCityItems = (cities) => {
        citiesDropdownItems.replaceChildren();

        if (cities.length === 0) {
            const emptyState = document.createElement('div');
            emptyState.className = 'px-3 py-2 text-sm font-semibold text-slate-500 dark:text-slate-400';
            emptyState.textContent = 'No cities found';
            citiesDropdownItems.append(emptyState);
            return;
        }

        cities.forEach((city) => {
            const item = document.createElement('button');
            item.type = 'button';
            item.className = 'city-item w-full rounded-xl px-3 py-2 text-start transition hover:bg-slate-50 dark:hover:bg-slate-900';
            item.dataset.city = `${city?.name ?? ''}`;

            const content = document.createElement('div');
            content.className = 'flex items-start justify-between gap-3';

            const names = document.createElement('div');
            names.className = 'min-w-0';

            const primaryName = document.createElement('div');
            primaryName.className = 'truncate text-sm font-extrabold text-slate-900 dark:text-white';
            primaryName.textContent = city?.name ?? '';

            const secondaryName = document.createElement('div');
            secondaryName.className = 'truncate text-xs font-semibold text-slate-500 dark:text-slate-400';
            secondaryName.textContent = city?.name_ar ?? '';

            const region = document.createElement('div');
            region.className = 'shrink-0 text-xs font-semibold text-slate-500 dark:text-slate-400';
            region.textContent = city?.region ?? '';

            names.append(primaryName, secondaryName);
            content.append(names, region);
            item.append(content);
            citiesDropdownItems.append(item);
        });
    };

    fetch('/api/v1/cities/all')
        .then((response) => response.json())
        .then((data) => {
            if (data?.success) {
                allCities = Array.isArray(data.data) ? data.data : [];
            }
        })
        .catch(() => {});

    locationInput.addEventListener('focus', () => {
        if (locationInput.disabled) return;
        renderCityItems(allCities.slice(0, 50));
        setCitiesDropdownOpen(true);
    });

    locationInput.addEventListener('input', () => {
        if (locationInput.disabled) return;

        const query = (locationInput.value || '').toLowerCase().trim();
        const cities = query.length === 0
            ? allCities.slice(0, 50)
            : allCities
                .filter((city) =>
                    (city.name || '').toLowerCase().includes(query)
                    || (city.name_ar || '').toLowerCase().includes(query)
                    || (city.region || '').toLowerCase().includes(query))
                .slice(0, 50);

        renderCityItems(cities);
        setCitiesDropdownOpen(true);
    });

    document.addEventListener('click', (event) => {
        const target = event.target;
        if (
            target instanceof Node
            && !citiesDropdown.contains(target)
            && !locationInput.contains(target)
        ) {
            setCitiesDropdownOpen(false);
        }
    });

    citiesDropdown.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) return;

        const item = target.closest('.city-item');
        if (!(item instanceof HTMLElement)) return;

        const cityName = item.dataset.city;
        if (!cityName) return;

        locationInput.value = cityName;
        setCitiesDropdownOpen(false);
    });
}

function initTaskEditForm() {
    const form = document.getElementById('taskEditForm');
    if (!form) return;

    const submitBtn = form.querySelector('#submitBtn');
    initTaskSkillControls(form);

    form.addEventListener('submit', () => {
        if (!submitBtn) return;
        submitBtn.disabled = true;
        submitBtn.classList.add('opacity-80');
    });
}

function initSafeUiActions() {
    document.addEventListener('click', (event) => {
        const submitButton = event.target.closest('[data-submit-target]');
        if (submitButton) {
            const target = document.querySelector(submitButton.getAttribute('data-submit-target') || '');
            if (target instanceof HTMLFormElement) {
                target.requestSubmit();
            }
            return;
        }

        const dismissButton = event.target.closest('[data-dismiss-target]');
        if (dismissButton) {
            const target = document.querySelector(dismissButton.getAttribute('data-dismiss-target') || '');
            target?.classList.add('d-none');
            return;
        }

        const cookieSettingsButton = event.target.closest('[data-cookie-settings-trigger]');
        if (cookieSettingsButton) {
            window.alert('Cookie settings panel would open here. This is where users can manage their cookie preferences.');
            return;
        }

        const printButton = event.target.closest('[data-print-page]');
        if (printButton) {
            window.print();
            return;
        }
    });

    document.addEventListener(
        'submit',
        (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement)) return;

            const message = form.getAttribute('data-confirm-message');
            if (!message) return;

            if (!window.confirm(message)) {
                event.preventDefault();
            }
        },
        true,
    );

    document.addEventListener(
        'error',
        (event) => {
            const target = event.target;
            if (!(target instanceof HTMLImageElement)) return;
            if (!target.hasAttribute('data-remove-on-error')) return;
            target.remove();
        },
        true,
    );

    document.addEventListener('change', (event) => {
        const input = event.target;
        if (input instanceof HTMLSelectElement && input.matches('[data-auto-submit]')) {
            input.form?.requestSubmit();
            return;
        }

        if (!(input instanceof HTMLInputElement)) return;
        if (!input.matches('[data-image-preview-input]')) return;

        const file = input.files?.[0];
        if (!file) return;

        const previewImage = document.getElementById(input.dataset.previewImageTarget || '');
        const previewWrapper = document.getElementById(input.dataset.previewWrapperTarget || '');
        const placeholder = document.getElementById(input.dataset.previewPlaceholderTarget || '');
        if (!(previewImage instanceof HTMLImageElement) || !previewWrapper || !placeholder) return;

        const reader = new FileReader();
        reader.onload = (readerEvent) => {
            const result = readerEvent.target?.result;
            if (typeof result !== 'string') return;

            previewImage.src = result;
            previewWrapper.classList.remove('hidden');
            placeholder.classList.add('hidden');
        };
        reader.readAsDataURL(file);
    });
}

window.__lem3alamTheme = { get: getThemeTokens };

initTheme();
initSidebar();
initMobileNav();
initDismiss();
initCategoryColors();
initAuthMotion();
initTaskCreateForm();
initTaskEditForm();
initSafeUiActions();
