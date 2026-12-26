<dialog id="{{$op}}"><form method="post" enctype="multipart/form-data" action="{{ $op === 'new' ? route($kind.'.store') : route('workflow.update', [$d, $op]) }}">@csrf<input type="hidden" name="op" value="{{$op}}">
<h5><button class="float-right" type="button" onclick="this.closest('dialog').close()">✕</button><i class="bi bi-pencil-square text-primary"></i> {{$caption}}</h5>
@if($errors->any()&&old('op')===$op)<div class="alert alert-danger">{{$errors->first()}}</div>@endif
<div class="fields">
@if(in_array($op,['new','edit']))
<label class="full">{{$kind==='loan'?'Lý do mượn':'Tiêu đề / Trích yếu'}} *<input name="title" required maxlength="255" value="{{old('title',$op==='edit'?$d->title:($kind==='out'&&isset($all[$r->parent])?'Trả lời: '.$all[$r->parent]->title:''))}}"></label>
@if($op==='new')
@if($kind==='in')<label>Số ký hiệu *<input name="symbol" required value="{{old('symbol')}}"></label><label>Cơ quan gửi *<input name="sender" required value="{{old('sender')}}"></label>
<label>Ngày văn bản<input name="dated" type="date" required value="{{old('dated',today()->toDateString())}}"></label>
<label>Người ký<input name="signer" value="{{ old('signer') }}" maxlength="120"></label>
<label>Lĩnh vực<input name="field" value="{{ old('field') }}" maxlength="120"></label>
<label>Độ khẩn<select name="priority">
@foreach(['Thường','Khẩn','Hỏa tốc'] as $priority)
<option @selected(old('priority')===$priority)>{{ $priority }}</option>
@endforeach
</select></label>
<label>Số trang<input type="number" min="1" max="99999" name="pages" value="{{ old('pages') }}"></label>
@if($errors->has('symbol'))<label><input type="checkbox" name="confirm" value="1"> Xác nhận trùng số</label>@endif
@endif
@if(in_array($kind,['out','in']))<label>Loại văn bản<select name="type">@foreach(['CV'=>'Công văn','TB'=>'Thông báo','QD'=>'Quyết định','GM'=>'Giấy mời','BC'=>'Báo cáo','KH'=>'Kế hoạch'] as $code=>$name)<option value="{{$kind==='out'?$code:$name}}" @selected(old('type')===($kind==='out'?$code:$name))>{{$name}}</option>@endforeach</select></label>@endif
@if($kind==='out')<label>Mã đơn vị<input name="unit" required value="{{old('unit','MA')}}"></label><label>Mã phòng ban<input name="department" required value="{{old('department','VP')}}"></label><label class="full">Trả lời văn bản đến<select name="parent_id"><option value="">Không liên kết</option>@foreach($all->where('kind','in') as $p)<option value="{{$p->id}}" @selected($p->id==old('parent_id',$r->parent))>{{$p->label()}} · {{$p->title}}</option>@endforeach</select></label>@endif
@if($kind==='folder')<label class="full">Kệ, tủ và số hộp<input name="location" required placeholder="Kệ A · Tủ 01 · Hộp 03"></label><label>Ngày bắt đầu lưu<input type="date" name="dated" required value="{{old('dated',today()->toDateString())}}"></label><label>Thời hạn lưu (năm)<input required type="number" min="1" max="500" name="years" value="5"></label>@endif
@if($kind==='loan')<label>Hồ sơ<select name="parent_id" required>@foreach($folders as $p)<option value="{{$p->id}}" @selected($p->id==old('parent_id',$r->parent))>{{$p->code}} · {{$p->title}}</option>@endforeach</select></label>@endif
@if(in_array($kind,['in','out','internal']))<label><input type="checkbox" name="secret" value="1" @checked(old('secret'))> Văn bản mật</label>@endif
<label class="full">Liên kết tài liệu<input name="link" type="url" value="{{old('link')}}" placeholder="https://…"></label>
@endif
<label class="full">Nội dung<textarea rows="3" name="body">{{old('body',$op==='edit'?($d->details['body']??''):'')}}</textarea></label>
@endif
@if($op==='send'||($op==='new'&&$kind==='in'))<label>Lãnh đạo duyệt<select name="reviewer" required>@foreach($users as $p)@if(App\Models\Record::leader($p)&&($op!=='send'||$p->id!==$u->id))<option value="{{$p->id}}" data-dept="{{$p->department}}" @selected(old('reviewer',$u->id)==$p->id)>{{$p->name}}</option>@endif @endforeach</select></label>@endif
@if(in_array($op,['assign','move']))<label>Người chủ trì<select name="owner" required>@foreach($users as $p)<option value="{{$p->id}}" data-dept="{{$p->department}}" @selected($p->id==old('owner',$d->owner))>{{$p->name}}</option>@endforeach</select></label>@endif
@if(($op==='new'&&in_array($kind,['loan','in','out','internal']))||in_array($op,['assign','move']))<label>{{$kind==='loan'?'Hạn trả':'Hạn xử lý'}}<input type="date" name="due" value="{{old('due',$op==='new'?'':$d->due?->toDateString())}}" @required($op!=='new'||$kind==='loan')></label>@endif
@if(in_array($op,['assign','move'])||($op==='new'&&$kind==='internal'))<label class="full">{{$kind==='internal'?'Người nhận *':'Người phối hợp'}}
<select multiple name="people[]" data-placeholder="Tìm theo tên hoặc phòng ban…" @required($kind==='internal')>
@foreach($users as $p)<option value="{{$p->id}}" data-dept="{{$p->department}}" @selected(in_array($p->id,old('people',$op==='new'?[]:$d->people)))>{{$p->name}}</option>@endforeach
</select></label>@endif
@if($op==='archive')<label class="full">Hồ sơ lưu trữ<select required name="folder_id">@foreach($folders as $p)<option value="{{$p->id}}">{{$p->code}} · {{$p->title}}</option>@endforeach</select></label>@endif
@if($op!=='new')<label class="full">Ý kiến / Kết quả<textarea rows="4" name="note" placeholder="Nhập ý kiến xử lý…">{{ old('op')===$op ? old('note') : '' }}</textarea></label>@endif
@if($page === 'in' && $op === 'assign')
<div class="full quick-notes">
@foreach(['Nghiên cứu, tham mưu trả lời','Xử lý và báo cáo kết quả','Phối hợp thực hiện'] as $text)
<button type="button" class="btn" data-note="{{ $text }}">{{ $text }}</button>
@endforeach
</div>
@endif
<div class="full">Tệp đính kèm <small class="d-inline">· Tối đa 10 tệp, 15 MB mỗi tệp</small>
<input type="file" aria-label="Tệp đính kèm" name="files[]" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.txt" multiple></div></div>
<div class="text-right mt-3"><button class="btn" type="button" onclick="this.closest('dialog').close()">Đóng</button> <button class="btn btn-primary">{{$caption}}</button></div></form></dialog>
