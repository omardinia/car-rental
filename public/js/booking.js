/**
 * Booking Form Handler
 *
 * Intercepts the public booking form, submits via AJAX,
 * and redirects on success.
 */
(function () {
    'use strict';

    /**
     * Initialise the booking form for AJAX submission.
     */
    function initBookingForm() {
        const form = document.querySelector('form#booking-form');   // use ID if present, else any form posting to booking.php
        if (!form) return;

        const submitBtn = form.querySelector('button[type="submit"]');
        const errorContainer = document.getElementById('booking-errors');  // element to display errors
        const csrfToken = document.querySelector('input[name="csrf_token"]')?.value || '';

        form.addEventListener('submit', async function (e) {
            e.preventDefault();

            // Clear previous errors
            if (errorContainer) errorContainer.innerHTML = '';

            // Basic client‑side checks (redundant with app.js, but safe)
            const firstName = form.querySelector('[name="first_name"]')?.value.trim();
            const lastName = form.querySelector('[name="last_name"]')?.value.trim();
            const email = form.querySelector('[name="email"]')?.value.trim();
            if (!firstName || !lastName || !email) {
                if (errorContainer) errorContainer.innerHTML = '<div class="alert alert-error">Please fill in all required fields.</div>';
                return;
            }

            // Disable submit button and show loading
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Processing...';
            }

            try {
                // Build FormData or JSON
                const formData = new FormData(form);
                // Append CSRF token if not already in form (should be, but just in case)
                if (!formData.get('csrf_token')) {
                    formData.append('csrf_token', csrfToken);
                }

                const response = await fetch('../api/bookings.php', {
                    method: 'POST',
                    body: formData   // using FormData; the PHP endpoint reads $_POST
                });

                const result = await response.json();

                if (!result.success) {
                    throw new Error(result.message || 'Booking failed.');
                }

                // Success – redirect to confirmation
                window.location.href = 'confirmation.php?ref=' + encodeURIComponent(result.data.booking_reference);

            } catch (error) {
                // Show error on the page
                if (errorContainer) {
                    errorContainer.innerHTML = '<div class="alert alert-error">' + escapeHTML(error.message) + '</div>';
                } else {
                    alert(error.message);
                }
                console.error('Booking submission error:', error);
            } finally {
                // Re-enable the submit button
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Confirm Booking';
                }
            }
        });
    }

    function escapeHTML(str) {
        const div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }

    // Initialise on DOM ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initBookingForm);
    } else {
        initBookingForm();
    }

})();