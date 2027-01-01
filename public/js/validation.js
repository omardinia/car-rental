/**
 * Client‑Side Validation Helpers
 *
 * Provides a simple validation system that attaches to forms
 * and displays inline error messages. All validation is supplementary;
 * the server performs the authoritative checks.
 */
(function () {
    'use strict';

    // Ensure global namespace
    window.CarRental = window.CarRental || {};

    const Validation = {
        /**
         * Attach validation to a form.
         * @param {HTMLFormElement} form
         * @param {Object} [options]  Optional configuration.
         *   - errorClass: CSS class for error messages (default 'field-error')
         *   - inputErrorClass: CSS class for invalid inputs (default 'input-error')
         *   - onBeforeValidate: callback(form) – return false to skip validation
         */
        attach: function (form, options) {
            if (!form) return;

            options = Object.assign({
                errorClass: 'field-error',
                inputErrorClass: 'input-error',
                onBeforeValidate: null
            }, options);

            form.addEventListener('submit', function (e) {
                // Allow external condition to skip validation
                if (options.onBeforeValidate && !options.onBeforeValidate(form)) {
                    return;
                }

                // Clear all previous errors
                Validation.clearErrors(form, options);

                let isValid = true;

                // Validate each field marked with data-validate attribute
                const fields = form.querySelectorAll('[data-validate]');
                fields.forEach(function (field) {
                    const rules = field.getAttribute('data-validate').split(',');
                    rules.forEach(function (rule) {
                        rule = rule.trim();
                        let error = null;

                        if (rule === 'required') {
                            if (!field.value.trim()) {
                                error = (field.getAttribute('data-required-msg') || 'This field is required.');
                            }
                        } else if (rule === 'email') {
                            if (field.value.trim() && !Validation.isEmail(field.value.trim())) {
                                error = (field.getAttribute('data-email-msg') || 'Please enter a valid email address.');
                            }
                        } else if (rule === 'date') {
                            if (field.value && !Validation.isDate(field.value)) {
                                error = (field.getAttribute('data-date-msg') || 'Invalid date format (YYYY-MM-DD).');
                            }
                        } else if (rule === 'numeric') {
                            if (field.value && isNaN(parseFloat(field.value))) {
                                error = (field.getAttribute('data-numeric-msg') || 'Please enter a valid number.');
                            }
                        } else if (rule === 'min') {
                            const min = parseFloat(field.getAttribute('data-min'));
                            if (!isNaN(min) && parseFloat(field.value) < min) {
                                error = (field.getAttribute('data-min-msg') || 'Value must be at least ' + min + '.');
                            }
                        } else if (rule === 'max') {
                            const max = parseFloat(field.getAttribute('data-max'));
                            if (!isNaN(max) && parseFloat(field.value) > max) {
                                error = (field.getAttribute('data-max-msg') || 'Value must be at most ' + max + '.');
                            }
                        } else if (rule === 'pickup_before_return') {
                            // Special rule: pickup date must be before return date.
                            const pickup = form.querySelector('[name="pickup_date"]');
                            const returnField = form.querySelector('[name="return_date"]');
                            if (pickup && returnField && pickup.value && returnField.value) {
                                if (new Date(pickup.value) >= new Date(returnField.value)) {
                                    error = (field.getAttribute('data-date-order-msg') || 'Return date must be after pickup date.');
                                    // attach error to the return date field
                                    Validation.showFieldError(returnField, error, options);
                                    isValid = false;
                                    return; // don't show same error on other field
                                }
                            }
                        }

                        if (error) {
                            Validation.showFieldError(field, error, options);
                            isValid = false;
                        }
                    });
                });

                // Additionally, check date order if both fields present without the special rule
                const pickup = form.querySelector('[name="pickup_date"]');
                const returnField = form.querySelector('[name="return_date"]');
                if (pickup && returnField && pickup.value && returnField.value) {
                    if (new Date(pickup.value) >= new Date(returnField.value)) {
                        const msg = (returnField.getAttribute('data-date-order-msg') || 'Return date must be after pickup date.');
                        Validation.showFieldError(returnField, msg, options);
                        isValid = false;
                    }
                }

                if (!isValid) {
                    e.preventDefault();
                }
            });
        },

        /**
         * Remove all error messages and input error classes from a form.
         */
        clearErrors: function (form, options) {
            options = options || {};
            const errorClass = options.errorClass || 'field-error';
            const inputErrorClass = options.inputErrorClass || 'input-error';
            form.querySelectorAll('.' + errorClass).forEach(el => el.remove());
            form.querySelectorAll('.' + inputErrorClass).forEach(el => el.classList.remove(inputErrorClass));
        },

        /**
         * Display an error message next to a specific field.
         */
        showFieldError: function (field, message, options) {
            options = options || {};
            const errorClass = options.errorClass || 'field-error';
            const inputErrorClass = options.inputErrorClass || 'input-error';
            // Remove existing error for this field
            const existing = field.parentNode.querySelector('.' + errorClass);
            if (existing) existing.remove();
            field.classList.add(inputErrorClass);
            const errorSpan = document.createElement('span');
            errorSpan.className = errorClass;
            errorSpan.textContent = message;
            field.parentNode.appendChild(errorSpan);
        },

        // ----- Static helpers -----
        isEmail: function (value) {
            return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
        },
        isDate: function (value) {
            return /^\d{4}-\d{2}-\d{2}$/.test(value) && !isNaN(Date.parse(value));
        }
    };

    // Expose under CarRental.Validation
    window.CarRental.Validation = Validation;

})();