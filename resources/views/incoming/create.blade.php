@php
    $senders = $base->pluck('details.sender')->push(old('sender'))->filter()->unique()->sort();
    $fields = $base->pluck('details.field')->merge([
        'Hành chính', 'Tài chính – Thuế', 'Chuyển đổi số', 'Nhân sự', 'Giáo dục', 'Y tế', 'Kinh tế',
    ])->push(old('field'))->filter()->unique()->sort();
    $leaders = $users->filter(fn ($person) => App\Models\Record::leader($person));
    $reviewer = old('reviewer', $leaders->firstWhere('role', 'Lãnh đạo')?->id ?? $leaders->first()?->id);
@endphp
<dialog id="new" class="register-dialog" aria-labelledby="register-title">
    <form method="post" action="{{ route('in.store') }}" enctype="multipart/form-data" id="register-incoming">
        @csrf
        <input type="hidden" name="op" value="new">
        <div class="register-title">
            <h5 id="register-title"><i class="bi bi-file-earmark-arrow-down-fill"></i> Vào sổ văn bản đến</h5>
            <button type="button" aria-label="Đóng" data-dismiss-register><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="fields register-fields">
            @if($errors->any() && old('op') === 'new')
                <div class="full alert alert-danger mb-0" role="alert" tabindex="-1" autofocus>
                    @foreach($errors->all() as $message)<div>{{ $message }}</div>@endforeach
                    @if($errors->has('symbol'))
                        <label><input type="checkbox" name="confirm" value="1"> Xác nhận vào sổ dù trùng số ký hiệu</label>
                    @endif
                </div>
            @endif
            <label>Số ký hiệu <span>*</span>
                <input name="symbol" required maxlength="100" placeholder="125/SNV-VP" value="{{ old('symbol') }}" @if(!$errors->any()) autofocus @endif>
            </label>
            <label>Loại văn bản <span>*</span>
                <select name="type" required>
                    @foreach(($catalog??App\Services\DirectiveRegister::TYPES) as $type)
                        <option @selected(old('type','Công văn') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </label>
            <label>Số đến
                <input readonly placeholder="Tự động" title="Cấp số theo năm của ngày đến khi lưu">
            </label>
            <label class="full">Trích yếu nội dung <span>*</span>
                <textarea name="title" rows="2" maxlength="255" required>{{ old('title') }}</textarea>
            </label>
            <div class="half-field">
                <label for="register-sender">Cơ quan gửi <span>*</span></label>
                <div class="sender-control">
                    <select id="register-sender" name="sender" required data-clear data-allow-new
                            aria-label="Cơ quan gửi" data-placeholder="Chọn hoặc gõ để tìm…">
                        <option></option>
                        @foreach($senders as $sender)
                            <option @selected(old('sender') === $sender)>{{ $sender }}</option>
                        @endforeach
                    </select>
                    <button class="btn" type="button" data-open="add-sender" aria-label="Thêm cơ quan gửi" title="Thêm cơ quan gửi"><i class="bi bi-plus-lg"></i></button>
                </div>
            </div>
            <label class="half-field">Người ký
                <input name="signer" maxlength="120" value="{{ old('signer') }}">
            </label>
            <label>Ngày văn bản <span>*</span>
                <input name="dated" type="date" required value="{{ old('dated',today()->toDateString()) }}">
            </label>
            <label>Ngày đến <span>*</span>
                <input name="received_on" type="date" required value="{{ old('received_on',today()->toDateString()) }}">
            </label>
            <label>Hạn xử lý
                <input name="due" type="date" value="{{ old('due',today()->addDays(7)->toDateString()) }}">
            </label>
            <label class="half-field">Trình lãnh đạo
                <select name="reviewer" required>
                    @foreach($leaders as $person)
                        <option value="{{ $person->id }}" data-dept="{{ $person->department }}" @selected($reviewer==$person->id)>{{ $person->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="half-field">Lĩnh vực
                <select name="field" data-clear data-allow-new data-placeholder="Chọn hoặc gõ để tìm…">
                    <option></option>
                    @foreach($fields as $field)
                        <option @selected(old('field')===$field)>{{ $field }}</option>
                    @endforeach
                </select>
            </label>
            <label>Độ khẩn
                <select name="priority">
                    @foreach(['Thường','Khẩn','Hỏa tốc'] as $priority)
                        <option @selected(old('priority')===$priority)>{{ $priority }}</option>
                    @endforeach
                </select>
            </label>
            @unless(config("committee.enabled"))<label>Độ mật
                <select name="secret">
                    <option value="0">Thường</option>
                    <option value="1" @selected(old('secret'))>Mật</option>
                </select>
            </label>
            @else<small>Không đưa văn bản mật lên hệ thống.</small>@endunless
            <label>Số trang
                <input type="number" min="1" max="99999" name="pages" value="{{ old('pages') }}">
            </label>
            <label class="full">Văn bản liên quan
                <select name="parent_id" data-clear data-placeholder="Chọn hoặc gõ để tìm…">
                    <option></option>
                    @foreach($all->whereIn('kind', ['in','out','internal']) as $related)
                        <option value="{{ $related->id }}" @selected(old('parent_id')==$related->id)>{{ $related->label() }} · {{ $related->title }}</option>
                    @endforeach
                </select>
            </label>
            <div class="full register-files">
                <label for="register-upload">Tệp đính kèm</label>
                <div class="attachment-control">
                    <input type="file" id="register-upload" name="files[]" data-compact multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.txt">
                    <input type="url" name="link" aria-label="Liên kết tài liệu" maxlength="2000"
                           placeholder="Dán link tài liệu rồi bấm Thêm" value="{{ old('link') }}">
                    <button type="button" class="btn" id="add-link">Thêm</button>
                </div>
                <ul class="upload-list" id="register-links" aria-live="polite">
                    @foreach((array) old('links',[]) as $url)
                        @if(is_string($url))
                            <li><span>{{ $url }}</span><input type="hidden" name="links[]" value="{{ $url }}">
                                <button type="button" aria-label="Gỡ liên kết">✕</button>
                            </li>
                        @endif
                    @endforeach
                </ul>
            </div>
            <label class="full">Ghi chú
                <textarea name="body" rows="2" maxlength="30000">{{ old('body') }}</textarea>
            </label>
        </div>
        <div class="register-footer">
            <button type="button" class="btn" data-dismiss-register>Đóng</button>
            <button class="btn btn-primary"><i class="bi bi-floppy-fill"></i> Lưu</button>
        </div>
    </form>
</dialog>
<dialog id="add-sender" aria-label="Thêm cơ quan gửi">
    <form method="dialog">
        <h5>Thêm cơ quan gửi</h5>
        <label class="w-100">Tên cơ quan
            <input class="form-control mt-1" name="agency" maxlength="150" required autofocus>
        </label>
        <small>Cơ quan sẽ có trong danh sách sau khi lưu văn bản.</small>
        <div class="text-right mt-3">
            <button class="btn" type="button" onclick="this.closest('dialog').close()">Hủy</button>
            <button class="btn btn-primary">Thêm</button>
        </div>
    </form>
</dialog>
