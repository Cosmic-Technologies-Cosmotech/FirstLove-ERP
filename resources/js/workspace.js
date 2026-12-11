const photoInput = document.querySelector('[data-photo-input]');
const photoPreview = document.querySelector('[data-photo-preview]');
const photoFeedback = document.querySelector('[data-photo-feedback]');
let photoUrl;

if (photoInput && photoPreview && photoFeedback) {
    photoInput.addEventListener('change', () => {
        if (photoUrl) URL.revokeObjectURL(photoUrl);
        photoPreview.hidden = true;
        photoPreview.removeAttribute('src');
        photoFeedback.textContent = '';
        photoInput.setCustomValidity('');
        const file = photoInput.files[0];
        if (!file) return;

        if (!['image/jpeg', 'image/png'].includes(file.type) || file.size > 2 * 1024 * 1024) {
            const message = 'Choose a JPG or PNG photo no larger than 2 MB.';
            photoInput.setCustomValidity(message);
            photoFeedback.textContent = message;
            return;
        }

        photoUrl = URL.createObjectURL(file);
        photoPreview.src = photoUrl;
        photoPreview.hidden = false;
        photoFeedback.textContent = file.name;
    });
    window.addEventListener('pagehide', () => { if (photoUrl) URL.revokeObjectURL(photoUrl); });
}

const errors = document.querySelector('[data-validation-errors]');
if (errors) errors.focus();
