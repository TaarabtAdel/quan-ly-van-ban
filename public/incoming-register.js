(() => {
    const form = document.getElementById('register-incoming');
    if (!form) return;

    const dialog = form.closest('dialog');
    form.querySelectorAll('[data-dismiss-register]').forEach(button => {
        button.addEventListener('click', () => dialog.close());
    });
    const agencyForm = document.querySelector('#add-sender form');
    agencyForm.addEventListener('submit', event => {
        event.preventDefault();
        const name = agencyForm.elements.agency.value.trim();
        if (!name) return;
        const sender = form.elements.sender;
        const option = Array.from(sender.options).find(item =>
            item.value.localeCompare(name, 'vi', {sensitivity: 'accent'}) === 0
        );
        if (!option) sender.add(new Option(name, name));
        window.jQuery(sender).val(option?.value || name).trigger('change');
        agencyForm.reset();
        agencyForm.closest('dialog').close();
    });

    const link = form.elements.link;
    const links = document.getElementById('register-links');
    function validateLink() {
        link.setCustomValidity('');
        if (!link.value) return;
        if (!/^https?:\/\//i.test(link.value) || !link.validity.valid) {
            link.setCustomValidity('Vui lòng nhập liên kết bắt đầu bằng http:// hoặc https://.');
        } else if (Array.from(links.querySelectorAll('input')).some(item => item.value === link.value)) {
            link.setCustomValidity('Liên kết này đã được thêm.');
        }
    }
    function addLink() {
        validateLink();
        if (!link.value || !link.reportValidity()) return;
        const item = document.createElement('li');
        const text = document.createElement('span');
        text.textContent = link.value;
        const hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = 'links[]';
        hidden.value = link.value;
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.textContent = '✕';
        remove.setAttribute('aria-label', 'Gỡ liên kết');
        item.append(text, hidden, remove);
        links.append(item);
        link.value = '';
        link.focus();
    }

    links.addEventListener('click', event => {
        if (event.target.closest('button')) {
            event.target.closest('li').remove();
            validateLink();
        }
    });
    link.addEventListener('input', validateLink);
    link.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
            event.preventDefault();
            addLink();
        }
    });
    document.getElementById('add-link').addEventListener('click', addLink);

    const due = form.querySelector('[data-date-field="due"]');
    const received = form.querySelector('[data-date-field="received_on"]');
    if (due && received) {
        let manual = !!form.querySelector('.alert-danger');
        window.jQuery(due).on('input changeDate clearDate', () => { manual = true; });
        window.jQuery(received).on('changeDate change', () => {
            if (manual || !form.elements.received_on.value) return;
            const date = new Date(form.elements.received_on.value + 'T12:00:00');
            date.setDate(date.getDate() + 7);
            window.jQuery(due).datepicker('update', date).trigger('change');
        });
    }
})();
