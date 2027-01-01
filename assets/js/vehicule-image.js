/**
 * Vehicle Image Management – Client-side preview & confirmation modal.
 */
(function () {
    'use strict';

    // Preview selected image before upload
    function previewImage(input) {
        const preview = document.getElementById('image-preview');
        const emptyState = document.getElementById('image-empty-state');
        const img = document.getElementById('preview-img');

        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function (e) {
                if (img) {
                    img.src = e.target.result;
                } else {
                    const newImg = document.createElement('img');
                    newImg.id = 'preview-img';
                    newImg.src = e.target.result;
                    if (emptyState) emptyState.remove();
                    preview.innerHTML = '';
                    preview.appendChild(newImg);
                }
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    // Show confirmation modal for image removal
    function showRemoveConfirmation() {
        const modal = document.getElementById('confirm-modal');
        if (modal) modal.style.display = 'flex';
    }

    function hideRemoveConfirmation() {
        const modal = document.getElementById('confirm-modal');
        if (modal) modal.style.display = 'none';
    }

    function confirmRemoveImage() {
        const form = document.getElementById('remove-image-form');
        if (form) form.submit();
    }

    // Attach global functions
    window.previewImage = previewImage;
    window.showRemoveConfirmation = showRemoveConfirmation;
    window.hideRemoveConfirmation = hideRemoveConfirmation;
    window.confirmRemoveImage = confirmRemoveImage;

    // Close modal when clicking overlay background
    document.addEventListener('DOMContentLoaded', function () {
        const overlay = document.getElementById('confirm-modal');
        if (overlay) {
            overlay.addEventListener('click', function (e) {
                if (e.target === overlay) hideRemoveConfirmation();
            });
        }
    });
})();