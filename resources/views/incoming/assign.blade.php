@php
    $retry = old('op') === 'assign' && (int) old('assignment_record') === $d->id;
    $owner = $retry ? old('owner') : $d->owner;
    $participants = $retry ? (array) old('people', []) : $d->people;
@endphp

<dialog id="assign" class="assign-dialog" aria-labelledby="assign-title" @if($retry && $errors->any()) data-reopen @endif>
    <form method="post" action="{{ route('workflow.update', [$d, 'assign']) }}" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="op" value="assign">
        <input type="hidden" name="assignment_record" value="{{ $d->id }}">
        <div class="assign-title">
            <h5 id="assign-title"><i class="bi bi-pen-fill"></i> Bút phê, giao xử lý</h5>
            <button type="button" aria-label="Đóng" onclick="this.closest('dialog').close()">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="fields assign-fields">
            @if($retry && $errors->any())
                <div class="full alert alert-danger mb-0" role="alert">{{ $errors->first() }}</div>
            @endif
            <label>Người chủ trì <b class="text-danger">*</b>
                <select name="owner" required data-clear data-placeholder="Chọn hoặc gõ để tìm…">
                    <option></option>
                    @foreach($users as $person)
                        <option value="{{ $person->id }}" data-dept="{{ $person->department }}" @selected($owner == $person->id)>{{ $person->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>Hạn xử lý
                <input name="due" type="date" required value="{{ $retry ? old('due') : $d->due?->toDateString() }}">
            </label>
            <label class="full">Người phối hợp
                <select name="people[]" multiple data-placeholder="Chọn hoặc gõ để tìm…">
                    @foreach($users as $person)
                        <option value="{{ $person->id }}" data-dept="{{ $person->department }}" @selected(in_array($person->id, $participants))>{{ $person->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="full">Ý kiến bút phê
                <textarea name="note" rows="3" maxlength="8000">{{ $retry ? old('note') : '' }}</textarea>
            </label>
            <div class="full assign-notes" role="group" aria-label="Ý kiến mẫu">
                @foreach(['Nghiên cứu, tham mưu trả lời', 'Xử lý và báo cáo kết quả', 'Phối hợp thực hiện'] as $text)
                    <button type="button" data-note="{{ $text }}">{{ $text }}</button>
                @endforeach
            </div>
            <div class="full" id="assignment-files" hidden>
                <input type="file" name="files[]" aria-label="Chọn tệp đính kèm" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.txt">
            </div>
        </div>

        <div class="assign-footer">
            <button type="button" class="assign-attach" aria-label="Tệp đính kèm" title="Tệp đính kèm" aria-expanded="false" aria-controls="assignment-files">
                <i class="bi bi-paperclip"></i><span data-file-count aria-live="polite"></span>
            </button>
            <button type="button" class="btn" onclick="this.closest('dialog').close()">Đóng</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-pen-fill"></i> Bút phê, giao xử lý</button>
        </div>
    </form>
</dialog>