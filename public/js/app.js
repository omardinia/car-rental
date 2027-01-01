/**
 * Car Rental Public Website — Main Application Script
 *
 * Provides:
 *  - DOM ready callback
 *  - Loading spinner toggling
 *  - Basic client‑side form validation (augments server checks)
 *  - Date input validation for search forms
 *  - Currency formatting helper
 */

(function () {
    'use strict';

    // =====================================================================
    // 1. DOM READY
    // =====================================================================
    function ready(fn) {
        if (document.readyState !== 'loading') {
            fn();
        } else {
            document.addEventListener('DOMContentLoaded', fn);
        }
    }

    // =====================================================================
    // 2. LOADING STATE
    // =====================================================================
    function showLoading(el) {
        el.classList.add('loading');
        el.disabled = true;
    }
    function hideLoading(el) {
        el.classList.remove('loading');
        el.disabled = false;
    }

    // =====================================================================
    // 3. SIMPLE CLIENT‑SIDE VALIDATION HELPERS
    // (All final validation is performed on the server)
    // =====================================================================
    function isEmailValid(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }

    function isDateValid(dateStr) {
        return /^\d{4}-\d{2}-\d{2}$/.test(dateStr) && !isNaN(Date.parse(dateStr));
    }

    function isPickupBeforeReturn(pickup, returnDate) {
        return new Date(pickup) < new Date(returnDate);
    }

    function showFieldError(input, message) {
        // Remove existing error
        removeFieldError(input);
        const errorSpan = document.createElement('span');
        errorSpan.className = 'field-error';
        errorSpan.textContent = message;
        input.parentNode.appendChild(errorSpan);
        input.classList.add('input-error');
    }

    function removeFieldError(input) {
        const existing = input.parentNode.querySelector('.field-error');
        if (existing) existing.remove();
        input.classList.remove('input-error');
    }

    // =====================================================================
    // 4. DATE SEARCH FORM (homepage & vehicles page)
    // =====================================================================
    function initDateSearchForms() {
        const forms = document.querySelectorAll('form[action*="vehicles.php"]');
        forms.forEach(form => {
            const pickupInput = form.querySelector('input[name="pickup_date"]');
            const returnInput = form.querySelector('input[name="return_date"]');

            if (!pickupInput || !returnInput) return;

            form.addEventListener('submit', function (e) {
                let valid = true;

                // Clear previous errors
                removeFieldError(pickupInput);
                removeFieldError(returnInput);

                const pickupVal = pickupInput.value.trim();
                const returnVal = returnInput.value.trim();

                if (!pickupVal) {
                    showFieldError(pickupInput, 'Pickup date is required.');
                    valid = false;
                } else if (!isDateValid(pickupVal)) {
                    showFieldError(pickupInput, 'Invalid date format.');
                    valid = false;
                }

                if (!returnVal) {
                    showFieldError(returnInput, 'Return date is required.');
                    valid = false;
                } else if (!isDateValid(returnVal)) {
                    showFieldError(returnInput, 'Invalid date format.');
                    valid = false;
                }

                if (valid && pickupVal && returnVal) {
                    if (!isPickupBeforeReturn(pickupVal, returnVal)) {
                        showFieldError(returnInput, 'Return date must be after pickup.');
                        valid = false;
                    }
                }

                if (!valid) {
                    e.preventDefault();
                }
            });
        });
    }

    // =====================================================================
    // 5. BOOKING FORM (client‑side enhancement)
    // =====================================================================
    function initBookingForm() {
        const form = document.querySelector('form[action*="booking.php"]');
        if (!form) return;

        const firstNameInput = form.querySelector('input[name="first_name"]');
        const lastNameInput  = form.querySelector('input[name="last_name"]');
        const emailInput     = form.querySelector('input[name="email"]');
        const submitBtn      = form.querySelector('button[type="submit"]');

        form.addEventListener('submit', function (e) {
            let valid = true;
            if (firstNameInput) {
                removeFieldError(firstNameInput);
                if (!firstNameInput.value.trim()) {
                    showFieldError(firstNameInput, 'First name is required.');
                    valid = false;
                }
            }
            if (lastNameInput) {
                removeFieldError(lastNameInput);
                if (!lastNameInput.value.trim()) {
                    showFieldError(lastNameInput, 'Last name is required.');
                    valid = false;
                }
            }
            if (emailInput) {
                removeFieldError(emailInput);
                const email = emailInput.value.trim();
                if (!email) {
                    showFieldError(emailInput, 'Email is required.');
                    valid = false;
                } else if (!isEmailValid(email)) {
                    showFieldError(emailInput, 'Please enter a valid email address.');
                    valid = false;
                }
            }

            if (!valid) {
                e.preventDefault();
                return;
            }

            // Show loading state on submit button
            if (submitBtn) {
                showLoading(submitBtn);
                // The form will still submit (we don't stop it).
            }
        });
    }

    // =====================================================================
    // 6. CURRENCY FORMATTING HELPER (if needed)
    // =====================================================================
    function formatCurrency(amount, currencySymbol) {
        return currencySymbol + Number(amount).toFixed(2);
    }

    // =====================================================================
    // 7. PUBLIC API (expose to global scope if needed)
    // =====================================================================
    window.CarRental = {
        ready: ready,
        showLoading: showLoading,
        hideLoading: hideLoading,
        isEmailValid: isEmailValid,
        isDateValid: isDateValid,
        formatCurrency: formatCurrency
    };

    // =====================================================================
    // 8. INITIALISE ON PAGE LOAD
    // =====================================================================
    ready(function () {
        initDateSearchForms();
        initBookingForm();
    });

})();