/**
 * Availability Checker
 *
 * Uses the Fetch API to ask the server if a vehicle is available for a date range,
 * then updates the UI accordingly. All final decisions are made by the server.
 */
(function () {
    'use strict';

    /**
     * Check availability and update the provided status container.
     *
     * @param {number} vehicleId
     * @param {string} pickupDate   (YYYY-MM-DD)
     * @param {string} returnDate   (YYYY-MM-DD)
     * @param {HTMLElement} container  Element where loading/result message will be shown.
     * @returns {Promise<object>}  The availability result from server.
     */
    async function checkAvailabilityAndDisplay(vehicleId, pickupDate, returnDate, container) {
        if (!container) return;

        // Show loading state
        container.innerHTML = '<span class="availability-loading">Checking availability...</span>';
        container.className = 'availability-status loading';

        try {
            const url = `../api/availability.php?vehicle_id=${encodeURIComponent(vehicleId)}&pickup_date=${encodeURIComponent(pickupDate)}&return_date=${encodeURIComponent(returnDate)}`;
            const response = await fetch(url);
            if (!response.ok) {
                throw new Error('Server returned ' + response.status);
            }
            const result = await response.json();

            if (!result.success) {
                throw new Error(result.message || 'Unknown error');
            }

            const data = result.data;
            // Update UI based on availability
            if (data.available) {
                container.innerHTML = '<span class="availability-yes">✅ Available for selected dates</span>';
                container.className = 'availability-status available';
            } else {
                container.innerHTML = '<span class="availability-no">❌ ' + escapeHTML(data.reason || 'Not available') + '</span>';
                container.className = 'availability-status unavailable';
            }
            return data;
        } catch (error) {
            container.innerHTML = '<span class="availability-error">⚠️ Could not check availability. Please try again.</span>';
            container.className = 'availability-status error';
            console.error('Availability check failed:', error);
            throw error;
        }
    }

    // Simple escape to prevent XSS in messages from server (though server sends safe text)
    function escapeHTML(str) {
        const div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }

    // Expose to global scope
    window.CarRental = window.CarRental || {};
    window.CarRental.checkAvailabilityAndDisplay = checkAvailabilityAndDisplay;

})();