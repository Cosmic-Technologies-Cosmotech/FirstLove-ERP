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

const busingForm = document.querySelector('[data-busing-form]');
if (busingForm) {
    const counts = [...busingForm.querySelectorAll('[data-busing-count]')];
    const updateBusingTotal = () => {
        let total = 0;
        let recorded = 0;
        let valid = true;
        for (const input of counts) {
            const value = input.value.trim() || input.dataset.savedCount;
            if (!input.validity.valid) valid = false;
            if (value !== '') {
                const count = Number(value);
                if (!Number.isInteger(count) || count < 0) valid = false;
                else { total += count; recorded++; }
            }
        }
        busingForm.querySelector('[data-busing-total]').textContent = valid ? (recorded ? total.toLocaleString() : '—') : 'Check counts';
        busingForm.querySelector('[data-busing-recorded]').textContent = recorded.toLocaleString();
    };
    counts.forEach(input => input.addEventListener('input', updateBusingTotal));
    updateBusingTotal();
}

const membershipForm = document.querySelector('[data-membership-form]');
if (membershipForm) {
    const cards = [...membershipForm.querySelectorAll('[data-register-member]')];
    const checkboxes = cards.map(card => card.querySelector('[data-member-checkbox]'));
    const preserved = Number(membershipForm.dataset.preservedCount) || 0;
    const updateAttendance = () => {
        let selected = 0;
        cards.forEach((card, index) => {
            const present = checkboxes[index].checked;
            if (present) selected++;
            card.querySelector('[data-member-status]').textContent = present ? 'Present' : 'Not marked';
        });
        membershipForm.querySelector('[data-membership-selected]').textContent = selected.toLocaleString();
        membershipForm.querySelector('[data-membership-unselected]').textContent = (cards.length - selected).toLocaleString();
        membershipForm.querySelector('[data-membership-total]').textContent = (selected + preserved).toLocaleString();
    };
    checkboxes.forEach(input => input.addEventListener('change', updateAttendance));
    const search = membershipForm.querySelector('[data-register-search]');
    if (search) {
        membershipForm.querySelector('[data-register-tools]').hidden = false;
        membershipForm.querySelector('[data-register-search-note]').hidden = false;
        const filterMembers = () => {
            const term = search.value.trim().toLocaleLowerCase();
            cards.forEach(card => { card.hidden = !card.dataset.searchText.includes(term); });
            membershipForm.querySelector('[data-register-empty]').hidden = cards.some(card => !card.hidden);
        };
        search.addEventListener('input', filterMembers);
        search.addEventListener('keydown', event => { if (event.key === 'Enter') event.preventDefault(); });
        [['[data-select-shown]', true], ['[data-clear-shown]', false]].forEach(([selector, checked]) => {
            membershipForm.querySelector(selector).addEventListener('click', () => {
                cards.forEach((card, index) => { if (!card.hidden) checkboxes[index].checked = checked; });
                updateAttendance();
            });
        });
        filterMembers();
    }
    updateAttendance();
    window.addEventListener('pageshow', updateAttendance);
}
