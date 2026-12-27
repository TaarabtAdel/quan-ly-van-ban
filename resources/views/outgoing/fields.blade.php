<label>Nơi nhận
    <input name="recipient" maxlength="255" value="{{ old('recipient', $all[$r->parent]->details['sender'] ?? '') }}">
</label>
<label>Lĩnh vực
    <input name="field" maxlength="120" list="outgoing-fields" value="{{ old('field') }}">
    <datalist id="outgoing-fields">
        @foreach($all->pluck('details.field')->filter()->unique()->sort() as $field)
            <option value="{{ $field }}"></option>
        @endforeach
    </datalist>
</label>
<label>Độ khẩn
    <select name="priority">
        @foreach(['Thường', 'Khẩn', 'Hỏa tốc'] as $priority)
            <option @selected(old('priority') === $priority)>{{ $priority }}</option>
        @endforeach
    </select>
</label>
<label>Số trang
    <input type="number" name="pages" min="1" max="99999" value="{{ old('pages') }}">
</label>
