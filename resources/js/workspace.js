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

const memberEditor = document.querySelector('#edit-member');
const openMemberEditor = () => {
    if (!memberEditor) return;
    memberEditor.open = true;
    memberEditor.scrollIntoView({ block: 'start' });
};
document.querySelectorAll('[data-edit-member]').forEach(link => link.addEventListener('click', openMemberEditor));
if (location.hash === '#edit-member') openMemberEditor();

const photoDialog = document.querySelector('[data-photo-dialog]');
if (photoDialog) {
    document.querySelectorAll('[data-open-photo]').forEach(button => button.addEventListener('click', () => photoDialog.showModal()));
    photoDialog.querySelector('[data-close-photo]').addEventListener('click', () => photoDialog.close());
    photoDialog.addEventListener('click', event => {
        const bounds = photoDialog.getBoundingClientRect();
        if (event.target === photoDialog && (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom)) photoDialog.close();
    });
    if (photoDialog.hasAttribute('data-open-on-load')) photoDialog.showModal();
}
