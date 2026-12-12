function fieldLabel(field) {
    if (field.id) {
        const label = Array.from(document.querySelectorAll('label[for]'))
            .find((candidate) => candidate.htmlFor === field.id);

        if (label) {
            return label.textContent.trim()
                .replace(/^\d+\.\s*/, '')
                .replace(/\s*\*\s*$/, '')
                .replace(/\s+/g, ' ');
        }
    }

    return (field.getAttribute('aria-label') || field.name || 'Este campo')
        .replace(/[_[\]]/g, ' ')
        .replace(/\s+/g, ' ')
        .trim();
}

function validationMessage(field) {
    const label = fieldLabel(field);
    const value = field.value.trim();

    if (field.required) {
        if (field.type === 'checkbox' || field.type === 'radio') {
            if (!field.checked) {
                return `Debes seleccionar ${label.toLowerCase()}.`;
            }
        } else if (field.type === 'file') {
            if (!field.files || field.files.length === 0) {
                return `Selecciona un archivo en «${label}».`;
            }
        } else if (value === '') {
            return `El campo «${label}» es obligatorio.`;
        }
    }

    if (field.validity.typeMismatch && field.type === 'email') {
        return 'Ingresa un correo electrónico válido.';
    }
    if (field.validity.tooShort) {
        return `${label} debe tener al menos ${field.minLength} caracteres.`;
    }
    if (field.validity.tooLong) {
        return `${label} no puede superar ${field.maxLength} caracteres.`;
    }
    if (field.validity.rangeUnderflow) {
        return `${label} debe ser igual o mayor que ${field.min}.`;
    }
    if (field.validity.rangeOverflow) {
        return `${label} debe ser igual o menor que ${field.max}.`;
    }
    if (field.validity.stepMismatch || field.validity.badInput || field.validity.patternMismatch || field.validity.customError) {
        return field.validationMessage || `Revisa el valor ingresado en ${label.toLowerCase()}.`;
    }

    return '';
}

function clearFieldError(field) {
    const error = field.nextElementSibling;
    if (error && error.hasAttribute('data-client-validation-error')) {
        error.remove();
    }

    field.removeAttribute('aria-invalid');
    field.classList.remove('!border-rose-500');
}

function showFieldError(field, message) {
    clearFieldError(field);
    field.setAttribute('aria-invalid', 'true');
    field.classList.add('!border-rose-500');

    const error = document.createElement('p');
    error.className = 'mt-1 text-sm text-rose-700';
    error.setAttribute('data-client-validation-error', '');
    error.setAttribute('role', 'alert');
    error.textContent = message;
    field.insertAdjacentElement('afterend', error);
}

function initializeFormValidation() {
    const dialog = document.getElementById('app-confirmation-dialog');
    const dialogTitle = document.getElementById('app-confirmation-title');
    const dialogMessage = document.getElementById('app-confirmation-message');
    const cancelButton = document.getElementById('app-confirmation-cancel');
    const acceptButton = document.getElementById('app-confirmation-accept');
    let pendingConfirmation = null;

    document.querySelectorAll('form').forEach((form) => {
        form.noValidate = true;

        form.querySelectorAll('input, select, textarea').forEach((field) => {
            field.addEventListener('input', () => {
                if (!validationMessage(field)) {
                    clearFieldError(field);
                }
            });
            field.addEventListener('change', () => {
                if (!validationMessage(field)) {
                    clearFieldError(field);
                }
            });
        });

        form.addEventListener('submit', (event) => {
            const confirmed = form.dataset.confirmed === 'true';
            delete form.dataset.confirmed;

            const invalidFields = Array.from(form.querySelectorAll('input, select, textarea'))
                .filter((field) => !field.disabled && field.type !== 'hidden')
                .map((field) => ({ field, message: validationMessage(field) }))
                .filter(({ message }) => message !== '');

            if (invalidFields.length > 0) {
                event.preventDefault();
                event.stopImmediatePropagation();
                invalidFields.forEach(({ field, message }) => showFieldError(field, message));
                invalidFields[0].field.focus();
                invalidFields[0].field.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }

            const message = form.dataset.confirmMessage;
            if (message && !confirmed) {
                event.preventDefault();
                event.stopImmediatePropagation();

                if (!dialog) {
                    return;
                }

                pendingConfirmation = {
                    form,
                    submitter: event.submitter,
                };
                dialogTitle.textContent = form.dataset.confirmTitle || 'Confirmar acción';
                dialogMessage.textContent = message;
                dialog.showModal();
                cancelButton.focus();
            }
        }, true);
    });

    cancelButton?.addEventListener('click', () => {
        pendingConfirmation = null;
        dialog.close();
    });

    acceptButton?.addEventListener('click', () => {
        if (!pendingConfirmation) {
            dialog.close();
            return;
        }

        const { form, submitter } = pendingConfirmation;
        pendingConfirmation = null;
        form.dataset.confirmed = 'true';
        dialog.close();

        if (submitter && submitter.form === form && !submitter.disabled) {
            form.requestSubmit(submitter);
        } else {
            form.requestSubmit();
        }
    });

    dialog?.addEventListener('close', () => {
        pendingConfirmation = null;
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeFormValidation, { once: true });
} else {
    initializeFormValidation();
}
