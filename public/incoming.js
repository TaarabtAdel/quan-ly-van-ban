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

const selected = document.querySelector('.listing .chosen');
if (selected) {
    const list = selected.closest('.scroll');
    const offset = selected.getBoundingClientRect().bottom - list.getBoundingClientRect().bottom;
    if (offset > 0) list.scrollTop += offset + 10;
}

const incomingTable = document.querySelector('.incoming-table');
if (incomingTable) {
    const master = incomingTable.querySelector('thead input');
    const boxes = Array.from(incomingTable.querySelectorAll('tbody input'));
    const excel = document.getElementById('incoming-export');
    const exportUrl = excel.href;

    function syncSelection() {
        const selected = boxes.filter(box => box.checked);
        master.checked = selected.length > 0 && selected.length === boxes.length;
        master.indeterminate = selected.length > 0 && !master.checked;
        const url = new URL(exportUrl);
        selected.forEach(box => url.searchParams.append('selected[]', box.value));
        excel.href = url.href;
        excel.lastChild.textContent = selected.length ? ' Xuất Excel (' + selected.length + ')' : ' Xuất Excel';
    }

    incomingTable.addEventListener('change', event => {
        if (event.target === master) boxes.forEach(box => box.checked = master.checked);
        syncSelection();
    });
    incomingTable.addEventListener('click', event => {
        const cell = event.target.closest('td');
        if (!cell || event.target.closest('a,input') || window.getSelection().toString()) return;
        if (cell.cellIndex === 0) cell.querySelector('input').click();
        else cell.parentElement.querySelector('a').click();
    });
    window.addEventListener('pageshow', syncSelection);
}
