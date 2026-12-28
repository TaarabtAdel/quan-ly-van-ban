@php
$leader = App\Models\Record::leader($u);
$states = ['pending'=>'Chờ duyệt','returned'=>'Trả lại','approved'=>'Đã duyệt','new'=>'Chưa nhập'];
$labels = ['confirmed'=>'Đã xác nhận','preliminary'=>'Sơ bộ','missing'=>'Chưa có số liệu'];
$actions = ['submit'=>'Gửi kết quả','return'=>'Trả lại','approve'=>'Duyệt','close'=>'Chốt kỳ','reopen'=>'Mở lại'];
@endphp
<style>
.missions form,.missions summary{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.missions form{margin:12px 0}.missions label{flex:1;min-width:145px;margin:0}
.missions :is(input,select,textarea){width:100%;max-width:100%;padding:8px;border:1px solid #ced7e5;border-radius:6px;background:white}
.missions summary{cursor:pointer;padding:10px 0;color:#274678}
.missions article{border-top:1px solid #dde4ef;padding:10px 0;overflow-wrap:anywhere}
.missions .wide{flex-basis:100%}.missions details{margin:6px 0}
</style>
<section class="missions">
<div class="panel mb-3">
<form method="get">
<label>Kỳ báo cáo <input type="month" name="month" value="{{$month}}" required></label>
<label>Danh mục<select name="filter">
@foreach([''=>'Tất cả nhiệm vụ','mine'=>'Tôi chủ trì','assign'=>'Chờ giao','review'=>'Chờ tôi duyệt','urgent'=>'Sắp hạn và quá hạn'] as $key=>$text)
<option value="{{$key}}" @selected(request('filter')===$key)>{{$text}}</option>
@endforeach
</select></label>
<button class="btn btn-primary">Xem</button>
@foreach(['docx'=>'Word','xlsx'=>'Excel'] as $type=>$text)
<a class="btn" href="{{route('missions.index',compact('month')+['export'=>$type])}}">Danh sách chỉ tiêu · {{$text}}</a>
@endforeach
</form>
<strong>{{$closed?'Đã khóa':'Đang mở'}} · {{$approved->count()}} / {{$metrics->count()}} chỉ tiêu đã duyệt</strong>
<small>Danh sách chỉ gồm chỉ tiêu đã duyệt. <a href="{{route('monthly.index',compact('month'))}}">Xem báo cáo tháng và phụ lục →</a></small>
@if(in_array($u->role,['Quản trị','Lãnh đạo']))
<form method="post" onsubmit="return confirm('Xác nhận thay đổi trạng thái kỳ báo cáo?')">@csrf
<input type="hidden" name="month" value="{{$month}}">
@if($closed)<label>Lý do mở lại<input name="reason" required></label>@endif
<button class="btn" name="op" value="{{$closed?'reopen':'close'}}">{{$closed?'Mở lại kỳ':'Chốt kỳ và khóa số'}}</button>
</form>
@endif
@foreach($log as $event)
<small>{{$event['at']}} · {{$users[$event['by']]->name ?? '—'}} · {{$actions[$event['op']]}} {{$event['reason']??''}}</small>
@endforeach
@unless(config('committee.enabled')) @include('work-create') @else <a href="{{route('work.index')}}">Tạo nhiệm vụ · Liên kết việc đã có →</a> @endunless
</div>
@php $shown=0; @endphp
@foreach($missions as $job)
@php
$items=$metrics->where('mission_id',$job->id);
$pending=$items->contains(fn($i)=>($results[$i->id]->state??'')==='pending');
$done=$items->isNotEmpty() && $items->every(fn($i)=>$approved->has($i->id));
$due=$job->due ? \Carbon\Carbon::parse($job->due) : null;
$urgent=App\Services\WorkBoard::urgent($job);
@endphp
@continue(!match(request('filter')){'mine'=>$job->owner===$u->id,'assign'=>!$job->owner,'review'=>$pending && $job->reviewer===$u->id,'urgent'=>$urgent,default=>true})
@php $shown++; @endphp
<div class="panel mb-3" id="mission-{{$job->id}}" style="scroll-margin-top:85px">
@if($job->record_id)<a href="{{route('in.show',$job->record_id)}}">{{$all[$job->record_id]->symbol}} · {{$all[$job->record_id]->title}}</a>@endif
<h5 class="mt-2">{{$job->title}}</h5>
@foreach($links->get($job->id,[]) as $link)
<p>Văn bản liên quan · <a href="{{route('in.show',$link->record_id)}}">{{$all[$link->record_id]->symbol}} · {{$all[$link->record_id]->title}}</a></p>
@endforeach
@if(!$job->reviewer)
<span class="tag warning">Chờ giao việc</span>
@if($leader && !$closed && !config("committee.enabled"))
<form method="post">@csrf
<input type="hidden" name="month" value="{{$month}}"><input type="hidden" name="mission" value="{{$job->id}}">
<label>Đơn vị và người chủ trì<select name="owner" required><option value="">Chọn người phụ trách</option>
@foreach($users->except($u->id) as $person)<option value="{{$person->id}}">{{$person->department}} · {{$person->name}}</option>@endforeach
</select></label>
<label>Hạn xử lý<input type="date" name="due" required></label>
<label>Sản phẩm đầu ra<input name="product" required></label>
<button class="btn btn-primary" name="op" value="assign">Duyệt giao việc</button></form>
@endif
@else
<p>{{$job->unit}} · {{$users[$job->owner]->name??'Chờ phân công'}} · Người duyệt {{$users[$job->reviewer]->name}}</p>
<p>{{$job->product}} · Hạn {{$due->format('d/m/Y')}}
@if($urgent)<b class="text-danger">{{$due->lt(today())?'Quá hạn':'Sắp đến hạn'}}</b>@endif</p>
@if(!$closed && $leader && $job->reviewer===$u->id)
<details @if(!$items->count()) open @endif><summary>＋ Thêm chỉ tiêu hằng tháng từ kỳ {{$month}}</summary>
<form method="post">@csrf
<input type="hidden" name="month" value="{{$month}}"><input type="hidden" name="mission" value="{{$job->id}}">
<label>Tần suất<select name="frequency"><option value="month">Hằng tháng</option><option value="quarter">Cuối quý</option><option value="year">Cuối năm</option></select></label><label>Tên chỉ tiêu<input name="name" required></label><label>Nguồn số liệu<input name="source" required></label><label>Đơn vị tính<input name="measure" required placeholder="hộ, hồ sơ…"></label>
<button class="btn btn-primary" name="op" value="metric">Thêm chỉ tiêu</button></form></details>
@endif
@forelse($items as $item)
@php
$row=$results->get($item->id);
$state=$row->state??'new';
$prior=$previous->get($item->id);
$data=$row->data??[];
@endphp
<article id="metric-{{$item->id}}" style="scroll-margin-top:85px">
<strong>CT-{{$item->id}} · {{$item->name}} ({{$item->measure}})</strong> · {{$item->source}} <span class="tag">{{$states[$state]}}</span>
@if($prior)<small>Tháng trước · {{App\Services\MissionBoard::value($prior->data)}}</small>@endif
@if($row)
<p class="mt-2">{{$data['result']}} · <b>{{App\Services\MissionBoard::value($data)}}</b>
@if($data['quality']!=='missing') · {{$labels[$data['quality']]}} {{$data['reason']??''}} @endif
@if(isset($prior->data['amount'],$data['amount'])) · Chênh lệch {{round($data['amount']-$prior->data['amount'],4)}} {{$item->measure}} @endif
</p>
@if($state==='returned')<p class="text-danger">Lý do trả lại · {{last($row->history)['reason']}}</p>@endif
<details><summary>Minh chứng và lịch sử ({{count($row->history)}})</summary>
@foreach($row->history as $v=>$event)
<p>{{$event['at']}} · {{$users[$event['by']]->name??'—'}} · {{$actions[$event['op']]}} {{$event['reason']??''}}
@if($event['op']==='submit')
· {{App\Services\MissionBoard::value($event['data'])}} · {{$event['data']['result']}} {{$event['data']['reason']??''}} {{$event['data']['correction']??''}}
@if(isset($event['data']['path']))<a href="{{route('missions.evidence',[$row->id,$v])}}">{{$event['data']['filename']}}</a>@endif
@endif</p>
@endforeach</details>
@endif
@if(!$closed && $job->owner===$u->id && $state!=='pending')
<details @if($state==='returned') open @endif><summary>{{$state==='approved'?'Sửa và trình duyệt lại':'Cập nhật kết quả'}}</summary>
<form method="post" enctype="multipart/form-data">@csrf
<input type="hidden" name="month" value="{{$month}}"><input type="hidden" name="metric" value="{{$item->id}}">
<label class="wide">Kết quả<textarea name="result" required>{{$data['result']??''}}</textarea></label>
<label>Loại số liệu<select name="quality">@foreach($labels as $k=>$label)<option value="{{$k}}" @selected(($data['quality']??'')===$k)>{{$label}}</option>@endforeach</select></label>
<label>Số lượng<input type="number" min="0" step="any" name="amount" value="{{$data['amount']??''}}"></label>
<label>Tổng để tính tỷ lệ (nếu có)<input type="number" step="any" name="total" value="{{$data['total']??''}}"></label>
<small class="wide">Chưa có số liệu thì để trống cả hai ô số và ghi lý do. Cần giải trình khi số lượng giảm hoặc tăng trên 20% so với tháng trước.</small>
<label>Giải trình<input name="reason"></label>
@if($state==='approved')<label>Lý do chỉnh sửa<input name="correction" required></label>@endif
<label>Minh chứng (≤ 15 MB)<input type="file" name="proof"></label>
<button class="btn btn-primary" name="op" value="submit">Gửi duyệt</button></form></details>
@endif
@if(!$closed && $leader && $job->reviewer===$u->id && $state==='pending')
<form method="post">@csrf
<input type="hidden" name="month" value="{{$month}}"><input type="hidden" name="metric" value="{{$item->id}}"><input type="hidden" name="version" value="{{count($row->history)}}">
<label>Lý do nếu trả lại<input name="reason"></label>
<button class="btn" name="op" value="return">Trả lại</button><button class="btn btn-primary" name="op" value="approve">Duyệt kết quả</button></form>
@endif
</article>
@empty
<small>Chưa có chỉ tiêu cho tháng này.</small>
@endforelse
@endif
</div>
@endforeach
@if(!$shown)<div class="panel">Chưa có nhiệm vụ phù hợp.</div>@endif
</section>
