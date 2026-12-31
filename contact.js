(function () {
    'use strict';

    const form = document.getElementById('contactForm');

    if (!form) {
        return;
    }

    const statusEl = document.getElementById('formStatus');
    const submitBtn = document.getElementById('submitBtn');
    const csrfInput = document.getElementById('csrfToken');
    const startedInput = document.getElementById('formStartedAt');
    const fields = ['name', 'email', 'message'];
    const defaultButtonText = submitBtn.textContent;

    function setStatus(type, message, items) {
        if (!statusEl) {
            return;
        }

        statusEl.className = 'form-status ' + type;
        statusEl.setAttribute('role', type === 'error' ? 'alert' : 'status');
        statusEl.textContent = '';

        if (Array.isArray(items) && items.length > 0) {
            const intro = document.createElement('p');
            intro.textContent = message;
            statusEl.appendChild(intro);

            const list = document.createElement('ul');
            items.forEach(function (item) {
                const li = document.createElement('li');
                li.textContent = item;
                list.appendChild(li);
            });
            statusEl.appendChild(list);
        } else {
            statusEl.textContent = message;
        }
    }

    function clearStatus() {
        if (!statusEl) {
            return;
        }

        statusEl.className = 'form-status';
        statusEl.textContent = '';
        statusEl.setAttribute('role', 'status');
    }

    function clearFieldErrors() {
        fields.forEach(function (name) {
            const field = form.querySelector('[name="' + name + '"]');
            if (field) {
                field.classList.remove('invalid');
                field.removeAttribute('aria-invalid');
            }
        });
    }

    function applyFieldErrors(errors) {
        let firstInvalid = null;

        fields.forEach(function (name) {
            const field = form.querySelector('[name="' + name + '"]');
            if (!field || !errors[name]) {
                return;
            }

            field.classList.add('invalid');
            field.setAttribute('aria-invalid', 'true');

            if (!firstInvalid) {
                firstInvalid = field;
            }
        });

        if (firstInvalid) {
            firstInvalid.focus();
        }
    }

    function setLoading(isLoading) {
        submitBtn.disabled = isLoading;
        submitBtn.textContent = isLoading ? 'Sending…' : defaultButtonText;
        submitBtn.setAttribute('aria-busy', isLoading ? 'true' : 'false');
    }

    async function refreshToken() {
        const response = await fetch('backend/csrf.php', {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                'Accept': 'application/json'
            }
        });

        let data = null;
        try {
            data = await response.json();
        } catch (error) {
            data = null;
        }

        if (!response.ok || !data || !data.success || !data.token) {
            throw new Error('Unable to start a secure form session.');
        }

        csrfInput.value = data.token;
        startedInput.value = String(data.issued_at);
    }

    fields.forEach(function (name) {
        const field = form.querySelector('[name="' + name + '"]');
        if (!field) {
            return;
        }

        field.addEventListener('input', function () {
            field.classList.remove('invalid');
            field.removeAttribute('aria-invalid');
        });
    });

    setLoading(false);
    submitBtn.disabled = true;

    refreshToken().then(function () {
        submitBtn.disabled = false;
    }).catch(function (error) {
        submitBtn.disabled = true;
        setStatus('error', error.message || 'The contact form could not be loaded. Please refresh the page and try again.');
    });

    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        clearFieldErrors();
        clearStatus();

        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        if (!csrfInput.value || !startedInput.value) {
            try {
                await refreshToken();
            } catch (error) {
                setStatus('error', 'The contact form could not be loaded. Please refresh the page and try again.');
                return;
            }
        }

        setLoading(true);

        try {
            const response = await fetch('backend/contact.php', {
                method: 'POST',
                credentials: 'same-origin',
                cache: 'no-store',
                body: new FormData(form),
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': csrfInput.value
                }
            });

            let data = null;
            try {
                data = await response.json();
            } catch (error) {
                data = null;
            }

            if (response.ok && data && data.success) {
                form.reset();
                setStatus('success', data.message || 'Thanks! Your message has been sent.');

                try {
                    await refreshToken();
                } catch (error) {
                    // A fresh token will be requested again on the next submit.
                }
                return;
            }

            if (response.status === 419) {
                try {
                    await refreshToken();
                } catch (error) {
                    // Keep the original error message if the session cannot be refreshed.
                }

                setStatus('error', (data && data.message) || 'Your session expired. Please try again.');
                statusEl.focus({ preventScroll: true });
                return;
            }

            if (response.status === 422 && data && data.errors) {
                applyFieldErrors(data.errors);

                const items = fields
                    .filter(function (name) { return Boolean(data.errors[name]); })
                    .map(function (name) {
                        const labels = { name: 'Name', email: 'Email', message: 'Message' };
                        return labels[name] + ': ' + data.errors[name];
                    });

                setStatus('error', data.message || 'Please correct the highlighted fields.', items);

                if (!form.querySelector('.invalid')) {
                    statusEl.focus({ preventScroll: true });
                }
                return;
            }

            if (response.status === 422 && data && data.code === 'expired_form') {
                try {
                    await refreshToken();
                } catch (error) {
                    // Ignore refresh errors here.
                }
            }

            setStatus('error', (data && data.message) || 'Your message could not be sent. Please try again.');
            statusEl.focus({ preventScroll: true });
        } catch (error) {
            setStatus('error', 'Network error. Please check your connection and try again.');
            statusEl.focus({ preventScroll: true });
        } finally {
            setLoading(false);
        }
    });
})();
