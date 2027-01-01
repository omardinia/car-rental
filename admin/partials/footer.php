        </div><!-- /.content-area -->
    </div><!-- /.main-wrapper -->

    <?php if ($isAdmin): ?>
    <!-- Reset Data Modals -->
    <!-- Step 1 -->
    <div id="resetModal1" class="reset-modal-overlay" style="display:none;">
        <div class="reset-modal">
            <h3>Reset All Data?</h3>
            <p>This action will permanently remove the current application data and restore the system to its initial state.</p>
            <div class="reset-modal-actions">
                <button class="btn btn-secondary" onclick="closeResetModals()">Cancel</button>
                <button class="btn btn-warning" onclick="showResetStep(2)">Continue</button>
            </div>
        </div>
    </div>
    <!-- Step 2 -->
    <div id="resetModal2" class="reset-modal-overlay" style="display:none;">
        <div class="reset-modal">
            <h3>Are you absolutely sure?</h3>
            <p>This will permanently delete your current bookings, customers, vehicles, payments, and other application data. This action cannot be undone.</p>
            <div class="reset-modal-actions">
                <button class="btn btn-secondary" onclick="showResetStep(1)">Go Back</button>
                <button class="btn btn-danger" onclick="showResetStep(3)">Continue</button>
            </div>
        </div>
    </div>
    <!-- Step 3 -->
    <div id="resetModal3" class="reset-modal-overlay" style="display:none;">
        <div class="reset-modal">
            <h3>FINAL WARNING</h3>
            <p>You are about to permanently reset the entire system. All current data will be deleted and the database will be returned to its initial/default state.</p>
            <p><strong>Type <code>RESET</code> to continue.</strong></p>
            <input type="text" id="resetConfirmInput" placeholder="Type RESET" autocomplete="off" style="width:100%;padding:0.5rem;margin-bottom:1rem;">
            <div class="reset-modal-actions">
                <button class="btn btn-secondary" onclick="closeResetModals()">Cancel</button>
                <button id="resetExecuteBtn" class="btn btn-danger" disabled>Reset Everything</button>
            </div>
        </div>
    </div>

    <script>
    function showResetStep(step) {
        document.querySelectorAll('.reset-modal-overlay').forEach(el => el.style.display = 'none');
        const modal = document.getElementById('resetModal' + step);
        if (modal) {
            modal.style.display = 'flex';
        }
        if (step === 3) {
            const input = document.getElementById('resetConfirmInput');
            const btn = document.getElementById('resetExecuteBtn');
            input.value = '';
            btn.disabled = true;
            input.focus();
            input.oninput = function() {
                btn.disabled = (input.value !== 'RESET');
            };
        }
    }

    function closeResetModals() {
        document.querySelectorAll('.reset-modal-overlay').forEach(el => el.style.display = 'none');
    }

    document.getElementById('resetAllDataBtn')?.addEventListener('click', function() {
        showResetStep(1);
    });

   document.getElementById('resetExecuteBtn')?.addEventListener('click', function() {
    fetch('<?php echo APP_URL; ?>/admin/reset-data.php', {
        method: 'POST',
        credentials: 'same-origin',   // send session cookie
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({ action: 'reset' })
    })
    .then(async response => {
        const text = await response.text();
        console.log('Server response:', text); // log for debugging
        try {
            const data = JSON.parse(text);
            if (data.success) {
                alert('System Reset Complete\nAll application data has been successfully reset.');
                window.location.href = '<?php echo APP_URL; ?>/admin/dashboard.php';
            } else {
                alert('Reset failed: ' + data.message);
            }
        } catch (e) {
            console.error('JSON parse error. Raw response:', text);
            alert('Reset failed. Check console (F12) for details.');
        }
    })
    .catch(err => {
        console.error('Fetch error:', err);
        alert('Network or server error. Check console (F12).');
    });
    closeResetModals();
});
    </script>

    <style>
    /* Reset modal styles */
    .reset-modal-overlay {
        position: fixed;
        top: 0; left: 0; right: 0; bottom: 0;
        background: rgba(0,0,0,0.6);
        z-index: 99999;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .reset-modal {
        background: var(--bg-card, #fff);
        border: 1px solid var(--border, #ddd);
        border-radius: var(--radius-lg, 12px);
        padding: 2rem;
        max-width: 450px;
        width: 90%;
        box-shadow: var(--shadow-lg, 0 8px 24px rgba(0,0,0,0.2));
    }
    .reset-modal h3 {
        margin-bottom: 1rem;
    }
    .reset-modal p {
        margin-bottom: 1rem;
        color: var(--text-secondary, #555);
    }
    .reset-modal-actions {
        display: flex;
        gap: 1rem;
        justify-content: flex-end;
        margin-top: 1.5rem;
    }
    </style>
    <?php endif; ?>

</body>
</html>