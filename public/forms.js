// Enhance the native controls only after the local libraries have loaded.
(function ($) {
    if (!$?.fn.select2 || !$.fn.datepicker) return;

    const normalize = value => value.toLowerCase().normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd');

    function setupSelect(select) {
        if (select.hasAttribute('data-native')) return;
        const $select = $(select);
        const dialog = select.closest('dialog');
        const name = select.getAttribute('aria-label') || select.closest('label')?.firstChild.textContent.trim();
        $select.select2({
            language: 'vi',
            width: '100%',
            tags: select.hasAttribute('data-allow-new'),
            allowClear: select.hasAttribute('data-clear'),
            insertTag(results, tag) {
                results.push(tag);
            },
            createTag(params) {
                const text = params.term.trim();
                if (!text || text.length > (select.name === 'field' ? 120 : 150)) return null;
                const existing = Array.from(select.options).some(option => normalize(option.text) === normalize(text));
                if (existing) return null;
                return { id: text, text, isNew: true };
            },
            dropdownParent: $(dialog || document.body),
            closeOnSelect: !select.multiple,
            placeholder: select.dataset.placeholder || undefined,
            matcher(params, option) {
                const text = option.text + ' ' + (option.element?.dataset.dept || '');
                return normalize(text).includes(normalize(params.term || '').trim()) ? option : null;
            },
            templateResult(option) {
                if (option.isNew) return '＋ Thêm “' + option.text + '”';
                const dept = option.element?.dataset.dept;
                if (!dept) return option.text;
                return $('<span class="person-option">').text(option.text).append($('<small>').text(dept));
            }
        });
        const $box = $select.next('.select2');
        $box.find('.select2-selection').attr('aria-label', name);
        // A wrapping label forwards clicks on Select2 to the original native select.
        for (const label of select.labels) {
            label.addEventListener('click', event => {
                if (!$select.hasClass('select2-hidden-accessible') || event.target === select) return;
                if (event.target.closest('input, button, a')) return;
                event.preventDefault();
                if (!$box[0].contains(event.target)) $select.select2('open');
            });
        }
        // A wrapping label forwards clicks on Select2 to the original native select.
        for (const label of select.labels) {
            label.addEventListener('click', event => {
                if (!$select.hasClass('select2-hidden-accessible') || event.target === select) return;
                if (event.target.closest('input, button, a')) return;
                event.preventDefault();
                if (!$box[0].contains(event.target)) $select.select2('open');
            });
        }
        $select.on('select2:open', function () {
            const search = select.multiple ? $box.find('input')[0]
                : (dialog || document).querySelector('.select2-dropdown .select2-search__field');
            if (search) {
                search.placeholder = select.multiple ? 'Thêm người…' : 'Tìm kiếm…';
                search.setAttribute('aria-label', 'Tìm kiếm ' + name);
                search.focus();
            }
        });
        select.addEventListener('invalid', function (event) {
            event.preventDefault();
            $box.addClass('invalid-field');
            $box.find('.select2-selection').attr('aria-invalid', 'true');
            if (!$box.next().hasClass('field-error')) {
                $box.after($('<small class="field-error" role="alert">').text('Vui lòng chọn ít nhất một mục.'));
            }
            $box[0].scrollIntoView({block: 'nearest'});
        });
        $select.on('change', () => {
            $box.removeClass('invalid-field').next('.field-error').remove();
            $box.find('.select2-selection').removeAttr('aria-invalid');
        });
    }

    function isoDate(text) {
        const match = /^(\d{1,2})\/(\d{1,2})\/(\d{4})$/.exec(text.trim());
        if (!match) return '';
        const [, day, month, year] = match;
        const date = new Date(+year, +month - 1, +day);
        if (date.getFullYear() !== +year || date.getMonth() !== +month - 1 || date.getDate() !== +day) return '';
        return [year, month.padStart(2, '0'), day.padStart(2, '0')].join('-');
    }

    function setupDate(input) {
        const dialog = input.closest('dialog');
        const form = input.form;
        const name = input.name;
        const value = input.value;
        const $input = $(input);
        const $iso = $('<input type="hidden">').attr('name', name).val(value);
        $input.removeAttr('name').attr({
            type: 'text', placeholder: 'dd/mm/yyyy', autocomplete: 'off',
            'data-date-field': name, maxlength: 10
        }).val(value.split('-').reverse().join('/'))
            .wrap('<span class="date-field"></span>').after($iso);
        const $toggle = $('<button type="button" aria-label="Mở lịch"><i class="bi bi-calendar3"></i></button>');
        $input.after($toggle);

        function sync() {
            const date = isoDate(input.value);
            $iso.val(date);
            input.setCustomValidity(input.value && !date ? 'Ngày không hợp lệ. Nhập ngày/tháng/năm.' : '');
            const to = form.querySelector('[data-date-field="to"]');
            const fromDate = form.elements.from?.value;
            const toDate = form.elements.to?.value;
            if (to && isoDate(to.value)) {
                to.setCustomValidity(fromDate && toDate && fromDate > toDate
                    ? 'Ngày kết thúc phải từ ngày bắt đầu trở đi.' : '');
            }
        }

        $input.datepicker({
            language: 'vi', format: 'dd/mm/yyyy', weekStart: 1,
            autoclose: true, todayHighlight: true, todayBtn: 'linked',
            clearBtn: !input.required, forceParse: false,
            container: dialog || 'body', showOnFocus: false,
            templates: {leftArrow: '‹', rightArrow: '›'}
        });
        const picker = $input.data('datepicker');
        function position() {
            const rect = input.getBoundingClientRect();
            const width = picker.picker.outerWidth();
            const height = picker.picker.outerHeight();
            const y = rect.bottom + height + 10 <= window.innerHeight
                ? rect.bottom + 5 : rect.top - height - 5;
            picker.picker.css({
                position: 'fixed',
                top: Math.max(6, Math.min(y, window.innerHeight - height - 6)),
                left: Math.max(6, Math.min(rect.left, window.innerWidth - width - 6))
            });
        }
        $input.on('show', position).on('input change changeDate clearDate', sync);
        $input.on('click', () => picker.show());
        $toggle.on('click', () => picker.show());
        $input.on('keydown', event => {
            if (event.key === 'Escape' && picker.picker.is(':visible')) {
                event.preventDefault();
                picker.hide();
            }
        });
        dialog?.addEventListener('close', () => picker.hide());
        window.addEventListener('resize', () => {
            if (picker.picker.is(':visible')) requestAnimationFrame(position);
        });
        window.addEventListener('scroll', event => {
            if (picker.picker.is(':visible') && (event.target === document || event.target.contains?.(input))) position();
        }, true);
    }

    function setupFiles(input) {
        if (!window.DataTransfer) return;
        const limit = 15 * 1024 * 1024;
        const $input = $(input);
        const $button = $('<button type="button" class="file-drop"><i class="bi bi-cloud-arrow-up"></i> Chọn tệp hoặc kéo thả vào đây</button>');
        const $list = $('<ul class="upload-list" aria-live="polite">');
        const $error = $('<small class="field-error" role="alert">');
        if (input.hasAttribute('data-compact')) {
            $button.html('<i class="bi bi-paperclip"></i> Chọn tệp');
            $input.prop('hidden', true).after($button);
            $input.closest('.register-files').append($error, $list);
        } else {
            $input.prop('hidden', true).after($button, $error, $list);
        }
        $button.on('click', () => input.click());
        let files = [];

        function update(next) {
            const transfer = new DataTransfer();
            $list.empty();
            files = next;
            files.forEach((file, i) => {
                transfer.items.add(file);
                const size = file.size < 1048576 ? Math.ceil(file.size / 1024) + ' KB'
                    : (file.size / 1048576).toFixed(1) + ' MB';
                const remove = $('<button type="button"><i class="bi bi-x-lg"></i></button>')
                    .attr('aria-label', 'Gỡ ' + file.name)
                    .on('click', () => update(files.filter((_, index) => index !== i)));
                $('<li>').append($('<span>').text(file.name), $('<small>').text(size), remove).appendTo($list);
            });
            input.files = transfer.files;
            const count = input.form.querySelector('[data-file-count]');
            if (count) count.textContent = files.length ? String(files.length) : '';
            $error.empty();
        }

        function add(incoming) {
            const next = files.slice();
            for (const file of incoming) {
                if (!next.some(f => f.name === file.name && f.size === file.size && f.lastModified === file.lastModified)) next.push(file);
            }
            const message = next.length > 10 ? 'Chỉ chọn tối đa 10 tệp.'
                : next.some(f => f.size > limit) ? 'Mỗi tệp tối đa 15 MB.'
                : next.reduce((sum, file) => sum + file.size, 0) >= 80 * 1024 * 1024 ? 'Tổng dung lượng phải dưới 80 MB.'
                : next.some(f => !/\.(pdf|jpe?g|png|docx?|xlsx?|txt)$/i.test(f.name)) ? 'Chỉ nhận PDF, ảnh JPG/PNG, Word, Excel hoặc TXT.'
                : '';
            update(message ? files : next);
            $error.text(message);
        }
        $input.on('change', () => add(Array.from(input.files)));
        $button.on('dragover', event => {
            event.preventDefault();
            $button.addClass('dragging');
        }).on('dragleave drop', event => {
            event.preventDefault();
            $button.removeClass('dragging');
            if (event.type === 'drop') add(event.originalEvent.dataTransfer.files);
        });
    }

    document.querySelectorAll('input[type=file][multiple]').forEach(setupFiles);
    document.querySelectorAll('select').forEach(setupSelect);
    document.querySelectorAll('input[type=date]').forEach(setupDate);
    const assignment = document.getElementById('assign');
    if (assignment) {
        const toggle = assignment.querySelector('.assign-attach');
        const panel = assignment.querySelector('#assignment-files');
        toggle.addEventListener('click', () => {
            panel.hidden = !panel.hidden;
            toggle.setAttribute('aria-expanded', String(!panel.hidden));
            if (!panel.hidden) panel.scrollIntoView({block: 'nearest'});
        });

        assignment.querySelectorAll('[data-note]').forEach(button => {
            button.addEventListener('click', () => {
                const note = button.form.elements.note;
                note.value = [note.value.trim(), button.dataset.note].filter(Boolean).join('\n');
                note.focus();
            });
        });
        if (assignment.hasAttribute('data-reopen')) assignment.showModal();
    }

    document.querySelectorAll('dialog').forEach(dialog => {
        dialog.addEventListener('keydown', event => {
            if (event.key !== 'Escape') return;
            const open = dialog.querySelector('.select2-container--open');
            const calendar = dialog.querySelector('.datepicker-dropdown');
            if (!open && !calendar) return;
            event.preventDefault();
            event.stopPropagation();
            if (open) $(dialog).find('select').select2('close');
            if (calendar) $(dialog).find('[data-date-field]').datepicker('hide');
        }, true);
        dialog.addEventListener('close', () => $(dialog).find('select').select2('close'));
    });
})(window.jQuery);
