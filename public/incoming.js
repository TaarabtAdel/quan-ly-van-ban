const period = document.querySelector('#period');
window.jQuery(period).on('change', () => {
    if (period.value === 'custom') {
        document.querySelector('#filters').showModal();
        return;
    }
    const [from, to] = period.value.split('|');
    for (const [name, iso] of Object.entries({from, to})) {
        const input = period.form.querySelector('[data-date-field="' + name + '"]');
        input.value = iso.split('-').reverse().join('/');
        input.dispatchEvent(new Event('input', {bubbles: true}));
    }
    period.form.requestSubmit();
});

document.querySelectorAll('[data-note]').forEach(button => {
    button.addEventListener('click', () => {
        const note = button.form.elements.note;
        note.value = [note.value.trim(), button.dataset.note].filter(Boolean).join('\n');
        note.focus();
    });
});

const selected = document.querySelector('.listing .chosen');
if (selected) {
    const list = selected.closest('.scroll');
    const offset = selected.getBoundingClientRect().bottom - list.getBoundingClientRect().bottom;
    if (offset > 0) list.scrollTop += offset + 10;
}
