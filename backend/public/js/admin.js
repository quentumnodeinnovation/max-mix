document.addEventListener('DOMContentLoaded', () => {
    const body = document.body;

    // Restore desktop sidebar state
    if (window.innerWidth > 960 && localStorage.getItem('mm_sidebar_collapsed') === '1') {
        body.classList.add('sidebar-collapsed');
    }

    const collapseBtn = document.getElementById('desktopSidebarToggle');
    if (collapseBtn) {
        collapseBtn.addEventListener('click', () => {
            body.classList.toggle('sidebar-collapsed');
            localStorage.setItem(
                'mm_sidebar_collapsed',
                body.classList.contains('sidebar-collapsed') ? '1' : '0'
            );
        });
    }

    // Mobile drawer toggle
    const mobileMenuBtn = document.getElementById('mobileMenuToggle');
    const backdrop = document.getElementById('sidebarBackdrop');

    const closeMobileMenu = () => body.classList.remove('sidebar-open');

    if (mobileMenuBtn) {
        mobileMenuBtn.addEventListener('click', () => body.classList.toggle('sidebar-open'));
    }
    if (backdrop) {
        backdrop.addEventListener('click', closeMobileMenu);
    }

    // Header user dropdown
    const userTrigger = document.getElementById('userMenuTrigger');
    const userDropdown = document.getElementById('userDropdown');
    if (userTrigger && userDropdown) {
        userTrigger.addEventListener('click', (e) => {
            e.stopPropagation();
            userDropdown.classList.toggle('open');
        });
        document.addEventListener('click', () => userDropdown.classList.remove('open'));
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeMobileMenu();
            if (userDropdown) userDropdown.classList.remove('open');
        }
    });

    // Password visibility toggle (supports icon swap or label swap)
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-toggle-password');
            const input = document.getElementById(targetId);
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');

            const eyeOpen = btn.querySelector('[data-eye-open]');
            const eyeClosed = btn.querySelector('[data-eye-closed]');
            if (eyeOpen && eyeClosed) {
                eyeOpen.style.display = isHidden ? 'none' : 'block';
                eyeClosed.style.display = isHidden ? 'block' : 'none';
            } else {
                btn.textContent = isHidden ? 'Hide' : 'Show';
            }
        });
    });

    // Demo login quick-fill with visual highlight feedback
    const demoButtons = document.querySelectorAll('[data-demo-email]');
    demoButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const emailInput = document.getElementById('email');
            const passInput = document.getElementById('password');
            if (emailInput) emailInput.value = btn.getAttribute('data-demo-email') || '';
            if (passInput) passInput.value = btn.getAttribute('data-demo-password') || '';

            demoButtons.forEach((b) => b.classList.remove('filled'));
            btn.classList.add('filled');
            emailInput?.focus();
        });
    });

    // Alert dismiss
    document.querySelectorAll('.alert-close').forEach((btn) => {
        btn.addEventListener('click', () => btn.closest('.alert')?.remove());
    });

    // Initialize Toast Notification system and real-time form validation
    initServerNotifications();
    initRealtimeFormValidation();
});

/* ==========================================================================
   Modern Toast Notification Engine (Smooth Fade & Slide Transitions)
   ========================================================================== */
function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

window.showToast = function(options) {
    const opts = typeof options === 'string' ? { message: options } : (options || {});
    const type = opts.type || 'info'; // 'error', 'success', 'warning', 'info'
    const title = opts.title || '';
    const message = opts.message || '';
    const items = Array.isArray(opts.items) ? opts.items : [];
    const duration = typeof opts.duration === 'number' ? opts.duration : 5000;

    let container = document.getElementById('toastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toastContainer';
        container.className = 'toast-container';
        container.setAttribute('aria-live', 'polite');
        container.setAttribute('aria-atomic', 'true');
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `toast-card toast-${type}`;
    toast.setAttribute('role', type === 'error' ? 'alert' : 'status');

    // SVG icons by type
    const icons = {
        error: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>',
        success: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>',
        warning: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
        info: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>'
    };

    const defaultTitles = {
        error: 'Validation Required',
        success: 'Operation Successful',
        warning: 'Attention Needed',
        info: 'Notification'
    };

    const activeTitle = title || defaultTitles[type] || 'Notice';

    let itemsHtml = '';
    if (items.length > 0) {
        itemsHtml = `<ul class="toast-error-list">` +
            items.map(item => `
                <li class="toast-error-item">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span>${escapeHtml(item)}</span>
                </li>
            `).join('') +
            `</ul>`;
    }

    toast.innerHTML = `
        <div class="toast-main">
            <div class="toast-icon-wrap">
                ${icons[type] || icons.info}
            </div>
            <div class="toast-content">
                <div class="toast-title">${escapeHtml(activeTitle)}</div>
                ${message ? `<p class="toast-desc">${escapeHtml(message)}</p>` : ''}
                ${itemsHtml}
            </div>
            <button type="button" class="toast-close-btn" aria-label="Close notification">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>
        ${duration > 0 ? `
            <div class="toast-progress-track">
                <div class="toast-progress-fill" style="animation-duration:${duration}ms;"></div>
            </div>
        ` : ''}
    `;

    container.appendChild(toast);

    let dismissTimer = null;
    let remainingTime = duration;
    let startTime = Date.now();

    const dismiss = () => {
        if (toast.classList.contains('toast-exiting')) return;
        toast.classList.add('toast-exiting');
        setTimeout(() => {
            if (toast.parentNode) toast.parentNode.removeChild(toast);
        }, 300);
    };

    if (duration > 0) {
        dismissTimer = setTimeout(dismiss, duration);

        toast.addEventListener('mouseenter', () => {
            clearTimeout(dismissTimer);
            remainingTime -= (Date.now() - startTime);
        });

        toast.addEventListener('mouseleave', () => {
            if (remainingTime > 0) {
                startTime = Date.now();
                dismissTimer = setTimeout(dismiss, remainingTime);
            } else {
                dismiss();
            }
        });
    }

    const closeBtn = toast.querySelector('.toast-close-btn');
    if (closeBtn) {
        closeBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            clearTimeout(dismissTimer);
            dismiss();
        });
    }

    return toast;
};

// Shorthand helpers
window.toastSuccess = (msg, title) => window.showToast({ type: 'success', title: title || 'Success', message: msg });
window.toastError = (msg, title, items) => window.showToast({ type: 'error', title: title || 'Please check the form fields:', message: msg, items: items, duration: 6000 });
window.toastWarning = (msg, title) => window.showToast({ type: 'warning', title: title || 'Warning', message: msg });
window.toastInfo = (msg, title) => window.showToast({ type: 'info', title: title || 'Notice', message: msg });

function initServerNotifications() {
    const payloadEl = document.getElementById('serverNotificationPayload');
    if (!payloadEl) return;
    try {
        const data = JSON.parse(payloadEl.textContent || '{}');
        if (data.errors && Array.isArray(data.errors) && data.errors.length > 0) {
            window.showToast({
                type: 'error',
                title: 'Please check the form fields:',
                items: data.errors,
                duration: 6500
            });
        } else if (data.error) {
            window.showToast({
                type: 'error',
                title: 'Operation Failed',
                message: data.error,
                duration: 5500
            });
        }

        if (data.success) {
            window.showToast({
                type: 'success',
                title: 'Success',
                message: data.success,
                duration: 4500
            });
        }
    } catch (e) {
        console.error('Failed to parse server notifications:', e);
    }
}

/* ==========================================================================
   Real-Time Form Field Validation Engine
   ========================================================================== */
function initRealtimeFormValidation() {
    const forms = document.querySelectorAll('form#userForm, form#profileForm, form.auth-form, form[data-validate]');
    if (!forms.length) return;

    forms.forEach(form => {
        form.setAttribute('novalidate', 'true');

        const inputs = Array.from(form.querySelectorAll('input:not([type="hidden"]):not([type="file"]):not([type="checkbox"]):not([type="radio"]), select, textarea'));

        const getFieldLabel = (input) => {
            const formGroup = input.closest('.form-group');
            if (formGroup) {
                const label = formGroup.querySelector('.form-label');
                if (label) {
                    return label.textContent.replace('*', '').trim();
                }
            }
            return input.name ? (input.name.charAt(0).toUpperCase() + input.name.slice(1).replace('_', ' ')) : 'Field';
        };

        const validateInput = (input, showVisuals = true) => {
            const val = (input.value || '').trim();
            const name = input.name || input.id;
            const isRequired = input.hasAttribute('required') || input.dataset.required === 'true';
            const label = getFieldLabel(input);

            let error = null;

            // Required validation
            if (isRequired && !val) {
                if (name === 'name') {
                    error = 'The name field is required.';
                } else if (name === 'email') {
                    error = 'The email field is required.';
                } else {
                    error = `The ${label.toLowerCase()} field is required.`;
                }
            }

            // Email validation
            if (!error && input.type === 'email' && val) {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
                if (!emailRegex.test(val)) {
                    error = 'Please enter a valid email address.';
                }
            }

            // Password length validation
            if (!error && input.type === 'password' && val && (name === 'password' || name === 'new_password')) {
                if (val.length < 6) {
                    error = 'Password must be at least 6 characters.';
                }
            }

            // Password confirmation validation
            if (!error && (name === 'password_confirmation' || name === 'new_password_confirmation') && val) {
                const passInput = form.querySelector('input[name="password"], input[name="new_password"]');
                if (passInput && passInput.value && passInput.value !== val) {
                    error = 'Password confirmation does not match.';
                }
            }

            // Phone validation
            if (!error && (input.type === 'tel' || name === 'phone') && val) {
                if (!/^[\d\s+\-()]{7,20}$/.test(val)) {
                    error = 'Please enter a valid contact phone number.';
                }
            }

            if (showVisuals) {
                applyFieldFeedback(input, error);
            }

            return { isValid: !error, error: error, input: input, label: label };
        };

        const applyFieldFeedback = (input, errorMsg) => {
            const container = input.closest('.input-icon-wrap') || input;
            const formGroup = input.closest('.form-group') || input.parentElement;

            let errorEl = formGroup.querySelector('.field-error');

            if (errorMsg) {
                input.classList.add('is-invalid');
                input.classList.remove('is-valid');

                if (!errorEl) {
                    errorEl = document.createElement('span');
                    errorEl.className = 'field-error realtime-error';
                    if (container.nextSibling) {
                        formGroup.insertBefore(errorEl, container.nextSibling);
                    } else {
                        formGroup.appendChild(errorEl);
                    }
                }

                errorEl.innerHTML = `
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <circle cx="12" cy="12" r="10"/>
                        <line x1="12" y1="8" x2="12" y2="12"/>
                        <line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>
                    <span>${escapeHtml(errorMsg)}</span>
                `;
                errorEl.style.display = 'flex';
            } else {
                input.classList.remove('is-invalid');
                if (input.value.trim().length > 0) {
                    input.classList.add('is-valid');
                } else {
                    input.classList.remove('is-valid');
                }

                if (errorEl) {
                    errorEl.remove();
                }
            }
        };

        // Real-time input listeners
        inputs.forEach(input => {
            input.addEventListener('input', () => {
                if (input.classList.contains('is-invalid') || input.value.trim().length > 0) {
                    validateInput(input, true);
                }
            });

            input.addEventListener('blur', () => {
                validateInput(input, true);
            });
        });

        // Form submit interception & real-time toast notification
        form.addEventListener('submit', (e) => {
            let hasErrors = false;
            const errorMessages = [];
            let firstInvalidInput = null;

            inputs.forEach(input => {
                const result = validateInput(input, true);
                if (!result.isValid) {
                    hasErrors = true;
                    if (!firstInvalidInput) {
                        firstInvalidInput = input;
                    }
                    if (result.error && !errorMessages.includes(result.error)) {
                        errorMessages.push(result.error);
                    }
                }
            });

            if (hasErrors) {
                e.preventDefault();
                e.stopPropagation();

                // Fire custom animated error toast
                window.showToast({
                    type: 'error',
                    title: 'Please check the form fields:',
                    items: errorMessages,
                    duration: 6000
                });

                // Shake first invalid input and scroll to it smoothly
                if (firstInvalidInput) {
                    firstInvalidInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    firstInvalidInput.focus();
                    firstInvalidInput.classList.remove('field-shake');
                    void firstInvalidInput.offsetWidth;
                    firstInvalidInput.classList.add('field-shake');
                    setTimeout(() => firstInvalidInput.classList.remove('field-shake'), 400);
                }
            }
        });
    });
}

window.toggleNavDropdown = function(id) {
    const el = document.getElementById(id);
    if (el) el.classList.toggle('open');
};
