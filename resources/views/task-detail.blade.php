@php
$events=json_decode($job->events??'[]',true);
$doc=$all->get($job->record_id);
$available=$users->filter(fn($person)=>$person->id!==$u->id && (!$doc || $doc->visible($person)));
$heads=$available->where('role','Trưởng phòng');
$staff=$available->where('department',$job->unit)->where('role','Nhân viên')->except($job->reviewer);
@endphp
<div id="job-{{$job->id}}" class="panel mb-3">
@if($part==='task-register')<a class="btn float-right" href="#">Đóng ×</a>@endif
@if($doc)<a href="{{route('in.show',$doc)}}">{{$doc->symbol}} · {{$doc->title}}</a>@endif
@foreach($links->get($job->id,[]) as $link)
<a href="{{route('in.show',$link->record_id)}}">{{$all[$link->record_id]->title}}</a>
@endforeach
<small>NV-{{$job->id}} · {{$job->origin}} · {{$job->sector}}</small><h5 class="mt-2">{{$job->title}}</h5>
<div class="row-actions">
<span class="tag">{{App\Services\WorkBoard::status($job)}}</span>
@if($job->reviewer)
<progress max="100" value="{{$job->progress}}"></progress> {{$job->progress}}%
<b class="{{App\Services\WorkBoard::urgent($job)?'text-danger':''}}">Hạn {{date('d/m/Y',strtotime($job->due))}}
@if(App\Services\WorkBoard::urgent($job)) · {{$job->due<today()->toDateString()?'Quá hạn':'Sắp đến hạn'}} @endif</b>
@endif
</div>
@if(!$job->reviewer && $leader)
@if($u->role!=='Trưởng phòng' && $heads->count())
<form method="post" action="{{route('work.change',$job->id)}}">@csrf
<input type="hidden" name="version" value="0">
<label>Phòng tiếp nhận<select name="head" required><option value="">Chọn trưởng phòng</option>
@foreach($heads as $person)<option value="{{$person->id}}">{{$person->department}} · {{$person->name}}</option>@endforeach
</select></label>
<label>Hạn xử lý<input type="date" name="due" required></label>
<label>Sản phẩm đầu ra<input name="product" required></label>
<button class="btn btn-primary" name="action" value="delegate">Giao phòng</button>
</form>
@endif
<details><summary>Giao trực tiếp cho cá nhân</summary>
<form method="post" action="{{route('missions.update')}}">@csrf
<input type="hidden" name="work" value="1"><input type="hidden" name="mission" value="{{$job->id}}"><input type="hidden" name="month" value="{{$month}}">
<label>Người chủ trì<select name="owner" required>
@foreach($available as $person)
@if($u->role!=='Trưởng phòng'||$person->department===$u->department)<option value="{{$person->id}}">{{$person->department}} · {{$person->name}}</option>@endif
@endforeach
</select></label>
<label>Hạn xử lý<input type="date" name="due" required></label><label>Sản phẩm đầu ra<input name="product" required></label>
<button class="btn" name="op" value="assign">Giao cá nhân</button></form></details>
@elseif($job->reviewer)
<p>{{$job->unit}} · {{$users[$job->owner]->name??'Chưa phân công'}} · Duyệt bởi {{$users[$job->reviewer]->name}}<br>Sản phẩm cần nộp · {{$job->product}}</p>
@if(!$job->completed_at && in_array($u->role,['Quản trị','Văn thư','Lãnh đạo']))
<form method="post" action="{{route('work.change',$job->id)}}">@csrf<input type="hidden" name="version" value="{{count($events)}}"><label>Ý kiến chỉ đạo / Đôn đốc<input name="note" required></label><button class="btn" name="action" value="direct">Gửi ý kiến</button></form>
@endif
@if(in_array($u->id,[$job->owner,$job->head],true) && (collect($events)->whereIn('action',['direct','ack'])->last()['action']??null)==='direct')
<form method="post" action="{{route('work.change',$job->id)}}">@csrf<input type="hidden" name="version" value="{{count($events)}}"><button class="btn" name="action" value="ack">Xác nhận đã nhận chỉ đạo</button></form>
@endif
@if($events)
<details @if($job->stage==='review'||$job->stage==='returned') open @endif><summary>Lịch sử và minh chứng ({{count($events)}})</summary>
@foreach(array_reverse($events,true) as $version=>$entry)
<div class="log"><b>{{$steps[$entry['action']]}} · {{$users[$entry['by']]->name??'—'}} · {{$entry['at']}}</b>
{{$users[$entry['recipient']??0]->name??''}} {{$entry['note']??''}} {{$entry['delay']??''}} {{isset($entry['progress'])?$entry['progress'].'%':''}}
@if(isset($entry['path']))<a href="{{route('work.proof',[$job->id,$version])}}">{{$entry['filename']}}</a>@endif</div>
@endforeach
</details>
@endif
<form method="post" action="{{route('work.change',$job->id)}}" enctype="multipart/form-data">@csrf
<input type="hidden" name="version" value="{{count($events)}}">
@if(!$job->owner && $job->head===$u->id)
<label>Chuyên viên cùng phòng<select name="owner" required>
<option value="">Chọn người thực hiện</option>
@foreach($staff as $person)<option value="{{$person->id}}">{{$person->name}}</option>@endforeach
<option value="{{$u->id}}">Tôi trực tiếp xử lý</option>
</select></label>
<button class="btn btn-primary" name="action" value="allocate">Phân công</button>
@if(!$staff->count())
<small>Chưa có nhân viên cùng phòng đủ quyền xem văn bản. Kiểm tra tài khoản trong Danh mục.</small>
@endif
@elseif($job->owner===$u->id && in_array($job->stage,['active','returned']))
<label class="wide">Nội dung đã thực hiện / Kết quả<textarea name="note" required></textarea></label>
<label>Tiến độ (0–99%)<input type="number" name="progress" value="{{$job->progress}}" min="0" max="99"></label>
@if($job->due<today()->toDateString())<label>Nguyên nhân chậm<input name="delay" required></label>@endif
<label>Minh chứng bắt buộc khi trình<input type="file" name="proof"></label>
<button class="btn" name="action" value="progress">Lưu tiến độ</button>
<button class="btn btn-primary" name="action" value="send">Trình duyệt 100%</button>
@elseif($job->reviewer===$u->id && $job->stage==='review')
<label>Lý do nếu trả lại<input name="note"></label>
<button class="btn" name="action" value="redo">Trả lại</button>
<button class="btn btn-primary" name="action" value="finish">Duyệt hoàn thành</button>
@endif
</form>
@endif
</div>
