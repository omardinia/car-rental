(function () {
    'use strict';

    const MONTHS = ["January","February","March","April","May","June","July","August","September","October","November","December"];
    const DAYS_ABBR = ["Sun","Mon","Tue","Wed","Thu","Fri","Sat"];
    const TODAY = new Date(); TODAY.setHours(0,0,0,0);

    // ========== SINGLE DATE PICKER ==========
    function attachDatePicker(input) {
        if (input.dataset.pickerAttached) return;
        input.dataset.pickerAttached = '1';

        // Hide original input but keep it in DOM for form submission
        input.type = 'hidden';

        // Create visible button
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'datepicker-trigger';
        input.parentNode.insertBefore(btn, input.nextSibling);

        let overlay = null, popup = null;
        let currentMonth, currentYear, selectedDate = null;

        function renderButton() {
            if (input.value) {
                const d = new Date(input.value);
                btn.textContent = d.toLocaleDateString('en-US', { month:'short', day:'numeric', year:'numeric' });
            } else {
                btn.textContent = 'Pick a date';
            }
        }

        function openPicker() {
            if (overlay) closePicker();
            // Base the calendar on the current value or today
            if (input.value) {
                const d = new Date(input.value);
                currentMonth = d.getMonth();
                currentYear = d.getFullYear();
                selectedDate = d;
            } else {
                currentMonth = TODAY.getMonth();
                currentYear = TODAY.getFullYear();
                selectedDate = null;
            }

            overlay = document.createElement('div');
            overlay.className = 'calendar-overlay';
            document.body.appendChild(overlay);
            popup = document.createElement('div');
            popup.className = 'calendar-popup';
            overlay.appendChild(popup);
            renderPopup();

            overlay.addEventListener('click', function(e) {
                if (e.target === overlay) closePicker();
            });
        }

        function renderPopup() {
            const firstDay = new Date(currentYear, currentMonth, 1).getDay();
            const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();
            const monthLabel = `${MONTHS[currentMonth]} ${currentYear}`;

            // Build month and year dropdowns
            const monthOptions = MONTHS.map((m,i) => `<option value="${i}" ${i===currentMonth?'selected':''}>${m}</option>`).join('');
            const minYear = currentYear - 100;
            const maxYear = currentYear + 10;
            let yearOptions = '';
            for (let y = maxYear; y >= minYear; y--) {
                yearOptions += `<option value="${y}" ${y===currentYear?'selected':''}>${y}</option>`;
            }

            popup.innerHTML = `
                <div class="calendar-header">
                    <select class="cal-month-select" style="padding:0.3rem;border:1px solid var(--border);border-radius:4px;background:var(--bg-main);color:var(--text-primary);font-size:0.85rem;">
                        ${monthOptions}
                    </select>
                    <select class="cal-year-select" style="padding:0.3rem;border:1px solid var(--border);border-radius:4px;background:var(--bg-main);color:var(--text-primary);font-size:0.85rem;">
                        ${yearOptions}
                    </select>
                </div>
                <div class="calendar-grid">
                    <div class="cal-weekdays">
                        ${DAYS_ABBR.map(d => `<div>${d}</div>`).join('')}
                    </div>
                    <div class="cal-days">
                        ${Array(firstDay).fill('<div class="cal-day empty"></div>').join('')}
                        ${Array.from({length: daysInMonth}, (_, i) => {
                            const day = i + 1;
                            const date = new Date(currentYear, currentMonth, day);
                            const dateStr = formatDate(date);
                            const isPast = date < TODAY;
                            let cls = 'cal-day';
                            if (isPast) cls += ' disabled';
                            if (selectedDate && dateStr === formatDate(selectedDate)) cls += ' selected';
                            if (date.getTime() === TODAY.getTime()) cls += ' today';
                            return `<div class="${cls}" data-date="${dateStr}">${day}</div>`;
                        }).join('')}
                    </div>
                </div>
                <div class="calendar-footer">
                    <button type="button" class="btn btn-secondary btn-sm cal-clear">Clear</button>
                    <button type="button" class="btn btn-primary btn-sm cal-apply">Apply</button>
                </div>
            `;

            // Month/year select change
            popup.querySelector('.cal-month-select').addEventListener('change', function() {
                currentMonth = parseInt(this.value);
                renderPopup();
            });
            popup.querySelector('.cal-year-select').addEventListener('change', function() {
                currentYear = parseInt(this.value);
                renderPopup();
            });

            // Day selection
            popup.querySelectorAll('.cal-day:not(.disabled)').forEach(day => {
                day.addEventListener('click', function() {
                    selectedDate = new Date(this.dataset.date);
                    renderPopup();
                });
            });

            // Clear
            popup.querySelector('.cal-clear').addEventListener('click', () => {
                selectedDate = null;
                input.value = '';
                renderButton();
                closePicker();
            });

            // Apply
            popup.querySelector('.cal-apply').addEventListener('click', () => {
                if (selectedDate) input.value = formatDate(selectedDate);
                else input.value = '';
                renderButton();
                closePicker();
            });
        }

        function closePicker() {
            if (overlay) { overlay.remove(); overlay = null; popup = null; }
        }

        btn.addEventListener('click', openPicker);
        renderButton();
    }

    // ========== RANGE PICKER (booking flow) ==========
    function attachRangePicker(container) {
        if (container.dataset.rangeAttached) return;
        container.dataset.rangeAttached = '1';

        const pickupHidden = container.querySelector('[data-pickup]');
        const returnHidden = container.querySelector('[data-return]');
        const display = container.querySelector('.datepicker-display');
        if (!pickupHidden || !returnHidden || !display) return;

        let pickupDate = pickupHidden.value ? new Date(pickupHidden.value) : null;
        let returnDate = returnHidden.value ? new Date(returnHidden.value) : null;
        let activeInput = 'pickup';
        let overlay, popup, currentMonth, currentYear;

        function renderDisplay() {
            const p = pickupDate ? pickupDate.toLocaleDateString('en-US', { month:'short', day:'numeric', year:'numeric' }) : 'Select pickup';
            const r = returnDate ? returnDate.toLocaleDateString('en-US', { month:'short', day:'numeric', year:'numeric' }) : 'Select return';
            display.innerHTML = `<span>${p}</span> <span class="date-arrow">→</span> <span>${r}</span>`;
        }

        function openPicker() {
            if (overlay) closePicker();
            const base = pickupDate || TODAY;
            currentMonth = base.getMonth();
            currentYear = base.getFullYear();
            overlay = document.createElement('div');
            overlay.className = 'calendar-overlay';
            document.body.appendChild(overlay);
            popup = document.createElement('div');
            popup.className = 'calendar-popup';
            overlay.appendChild(popup);
            renderPopup();
            overlay.addEventListener('click', e => { if (e.target === overlay) closePicker(); });
        }

        function renderPopup() {
            const firstDay = new Date(currentYear, currentMonth, 1).getDay();
            const daysInMonth = new Date(currentYear, currentMonth+1, 0).getDate();

            const monthOptions = MONTHS.map((m,i) => `<option value="${i}" ${i===currentMonth?'selected':''}>${m}</option>`).join('');
            const minYear = currentYear - 100;
            const maxYear = currentYear + 10;
            let yearOptions = '';
            for (let y = maxYear; y >= minYear; y--) {
                yearOptions += `<option value="${y}" ${y===currentYear?'selected':''}>${y}</option>`;
            }

            popup.innerHTML = `
                <div class="calendar-header">
                    <select class="cal-month-select" style="padding:0.3rem;border:1px solid var(--border);border-radius:4px;background:var(--bg-main);color:var(--text-primary);font-size:0.85rem;">
                        ${monthOptions}
                    </select>
                    <select class="cal-year-select" style="padding:0.3rem;border:1px solid var(--border);border-radius:4px;background:var(--bg-main);color:var(--text-primary);font-size:0.85rem;">
                        ${yearOptions}
                    </select>
                </div>
                <div class="calendar-grid">
                    <div class="cal-weekdays">${DAYS_ABBR.map(d => `<div>${d}</div>`).join('')}</div>
                    <div class="cal-days">
                        ${Array(firstDay).fill('<div class="cal-day empty"></div>').join('')}
                        ${Array.from({length:daysInMonth}, (_, i) => {
                            const date = new Date(currentYear, currentMonth, i+1);
                            const dateStr = formatDate(date);
                            const isPast = date < TODAY;
                            let cls = 'cal-day';
                            if (isPast) cls += ' disabled';
                            if (pickupDate && dateStr === formatDate(pickupDate)) cls += ' pickup-selected';
                            if (returnDate && dateStr === formatDate(returnDate)) cls += ' return-selected';
                            if (pickupDate && returnDate && date > pickupDate && date < returnDate) cls += ' in-range';
                            if (date.getTime() === TODAY.getTime()) cls += ' today';
                            return `<div class="${cls}" data-date="${dateStr}">${i+1}</div>`;
                        }).join('')}
                    </div>
                </div>
                <div class="calendar-footer">
                    <span class="cal-selected-info"></span>
                    <button type="button" class="btn btn-primary btn-sm cal-apply">Apply</button>
                </div>
            `;

            popup.querySelector('.cal-month-select').addEventListener('change', function() {
                currentMonth = parseInt(this.value);
                renderPopup();
            });
            popup.querySelector('.cal-year-select').addEventListener('change', function() {
                currentYear = parseInt(this.value);
                renderPopup();
            });

            popup.querySelectorAll('.cal-day:not(.disabled)').forEach(day => {
                day.addEventListener('click', function() {
                    const date = new Date(this.dataset.date);
                    if (activeInput === 'pickup') {
                        pickupDate = date;
                        returnDate = null;
                        activeInput = 'return';
                    } else {
                        if (date < pickupDate) {
                            returnDate = pickupDate;
                            pickupDate = date;
                        } else {
                            returnDate = date;
                        }
                        activeInput = 'pickup';
                    }
                    renderPopup();
                    updateInfo();
                });
            });

            popup.querySelector('.cal-apply').addEventListener('click', () => {
                if (pickupDate) pickupHidden.value = formatDate(pickupDate);
                else pickupHidden.value = '';
                if (returnDate) returnHidden.value = formatDate(returnDate);
                else returnHidden.value = '';
                renderDisplay();
                closePicker();
            });

            function updateInfo() {
                const info = popup.querySelector('.cal-selected-info');
                let txt = '';
                if (pickupDate) txt += `Pickup: ${pickupDate.toLocaleDateString('en-US',{month:'short',day:'numeric',year:'numeric'})}`;
                if (returnDate) txt += txt ? ` → Return: ${returnDate.toLocaleDateString('en-US',{month:'short',day:'numeric',year:'numeric'})}` : '';
                info.textContent = txt;
            }
            updateInfo();
        }

        function closePicker() {
            if (overlay) { overlay.remove(); overlay = null; popup = null; }
        }

        display.addEventListener('click', openPicker);
        renderDisplay();
    }

    // ========== HELPER ==========
    function formatDate(date) {
        const y = date.getFullYear();
        const m = String(date.getMonth()+1).padStart(2,'0');
        const d = String(date.getDate()).padStart(2,'0');
        return `${y}-${m}-${d}`;
    }

    // ========== INIT ==========
    function init() {
        // Single date picker for all date inputs (except those inside a range container)
        document.querySelectorAll('input[type="date"]').forEach(input => {
            if (!input.closest('.datepicker-container')) {
                attachDatePicker(input);
            }
        });

        // Range picker containers
        document.querySelectorAll('.datepicker-container').forEach(container => {
            attachRangePicker(container);
        });
    }

    document.addEventListener('DOMContentLoaded', init);
})();