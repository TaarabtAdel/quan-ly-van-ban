@php
$clerk=App\Models\Record::clerk($u);
$leader=App\Models\Record::leader($u);
$filterUrl=fn($key)=>request()->fullUrlWithQuery(['status'=>$key==='all'?null:$key,'dept'=>null,'q'=>null,'p'=>1]);
@endphp
<section class="dispatch">
<div class="dispatch-heading">
<i class="bi bi-briefcase"></i>
<div><h1>Điều hành công việc</h1><p>Xem việc khẩn, việc chậm, việc chờ duyệt và ghi ý kiến chỉ đạo</p></div>
@if($leader || $clerk)
<a class="btn btn-primary" href="{{route('work.index',['new'=>1])}}#new-task"><i class="bi bi-plus-circle"></i> Giao việc mới</a>
@else
<a class="btn btn-primary" href="{{route('work.index',['filter'=>'mine'])}}">Việc tôi nhận</a>
@endif
</div>
<div class="dispatch-totals">
@foreach(['urgent','late','review','active','all'] as $key)
<a class="state-{{$key}}" href="{{$filterUrl($key)}}" @if(request('status')===$key) aria-current="true" @endif @if($key==='urgent') title="Việc khẩn, hỏa tốc hoặc đến hạn trong 3 ngày tới" @endif>
<i class="bi bi-{{$states[$key][1]}}"></i><span><strong>{{$key==='all'?$jobs->count():$counts->get($key,0)}}</strong>{{$states[$key][0]}}</span><i class="bi bi-chevron-right"></i>
</a>
@endforeach
</div>
<div class="dispatch-row first-row">
<section class="dispatch-box dispatch-tasks">
<div class="box-title"><h2><i class="bi bi-list-ul"></i>Danh sách công việc cần điều hành</h2>
<form method="get">
@if(request('calendar'))<input type="hidden" name="calendar" value="{{request('calendar')}}">@endif
<select name="status" aria-label="Trạng thái" onchange="this.form.requestSubmit()"><option value="">Tất cả trạng thái</option>
@foreach($states as $key=>[$label])
@if($key!=='all')<option value="{{$key}}" @selected(request('status')===$key)>{{$label}}</option>@endif
@endforeach
</select>
<select name="dept" aria-label="Đơn vị" onchange="this.form.requestSubmit()"><option value="">Tất cả đơn vị</option>
@foreach($units as $unit)<option @selected(request('dept')===$unit)>{{$unit}}</option>@endforeach
</select>
<button type="button" aria-label="Tìm việc" onclick="document.getElementById('find').hidden=false;document.getElementById('find').focus()"><i class="bi bi-search"></i></button>
<input id="find" name="q" type="search" placeholder="Nhập tên hoặc mã, nhấn Enter" value="{{request('q')}}" @if(!request('q')) hidden @endif>
<button type="submit" hidden>Tìm</button>
</form></div>
<div class="dispatch-table">
<table><thead><tr><th>#</th><th>Công việc / Nhiệm vụ</th><th>Đơn vị thực hiện</th><th>Hạn hoàn thành</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
<tbody>
@foreach($tasks as $j)
<tr><td>{{$tasks->firstItem()+$loop->index}}</td>
<td><a href="{{route('work.index')}}#job-{{$j->id}}">{{$j->title}}</a></td>
<td>{{$j->unit??'Chưa giao'}}</td>
<td>@if($j->due)<i class="bi bi-calendar3"></i> {{date('d/m/Y',strtotime($j->due))}}@else — @endif</td>
<td><span class="state-{{$j->group}}">{{$states[$j->group][0]}}</span></td>
<td><a title="Xem nhiệm vụ" href="{{route('work.index')}}#job-{{$j->id}}"><i class="bi bi-eye"></i></a>
@if($j->reviewer && !$j->completed_at && ($clerk||$u->role==='Lãnh đạo'))
<button title="Ghi ý kiến chỉ đạo" data-open="note-{{$j->id}}"><i class="bi bi-chat-left-dots"></i></button>
<dialog id="note-{{$j->id}}"><form method="post" action="{{route('work.change',$j->id)}}">@csrf
<h5>Ghi ý kiến chỉ đạo</h5><p>{{$j->title}}</p>
<input type="hidden" name="version" value="{{$j->version}}"><textarea required name="note" rows="4" maxlength="2000" aria-label="Ý kiến chỉ đạo" placeholder="Nhập nội dung chỉ đạo"></textarea>
<button type="button" class="btn" onclick="this.closest('dialog').close()">Hủy</button>
<button name="action" value="direct" class="btn btn-primary">Gửi ý kiến</button></form></dialog>
@endif
</td></tr>
@endforeach
</tbody></table>
</div>
@if(!$tasks->count())
<div class="dispatch-empty"><i class="bi bi-clipboard-check"></i>
@if(!$jobs->count())<b>Chưa có nhiệm vụ</b><a href="{{route('in.index')}}">Mở văn bản chỉ đạo để tách việc →</a>
@else<b>Không tìm thấy công việc phù hợp</b><a href="{{route('dashboard')}}">Bỏ bộ lọc</a>@endif</div>
@endif
@if($tasks->hasPages())<div class="dispatch-pages">@if($tasks->previousPageUrl())<a href="{{$tasks->previousPageUrl()}}">← Trước</a>@endif {{$tasks->currentPage()}} / {{$tasks->lastPage()}} @if($tasks->nextPageUrl())<a href="{{$tasks->nextPageUrl()}}">Sau →</a>@endif</div>@endif
</section>
<section class="dispatch-box"><h2><i class="bi bi-calendar3"></i>Lịch công tác</h2>
<div class="month-pick"><a aria-label="Tháng trước" href="{{request()->fullUrlWithQuery(['calendar'=>$date->subMonth()->format('Y-m')])}}"><i class="bi bi-chevron-left"></i></a>
<b>Tháng {{$date->format('m/Y')}}</b>
<a aria-label="Tháng sau" href="{{request()->fullUrlWithQuery(['calendar'=>$date->addMonth()->format('Y-m')])}}"><i class="bi bi-chevron-right"></i></a></div>
<div class="dispatch-agenda">
@foreach($schedule as $item)
@php $day=\Carbon\Carbon::parse($item['date']); @endphp
<a href="{{$item['href']}}" class="{{$day->isToday()?'today':''}}">
<time><b>{{$day->format('d')}}</b>{{$day->dayOfWeek?'T'.($day->dayOfWeek+1):'CN'}}</time>
<span><b>{{$item['name']}}</b><small>{{$item['info']}}</small></span></a>
@endforeach
</div>
</section>
</div>
<div class="dispatch-row second-row">
<section class="dispatch-box"><div class="box-title"><h2><i class="bi bi-megaphone"></i>Chỉ đạo mới nhất</h2>
@if($notes->count()>3)<a href="{{request()->fullUrlWithQuery(['all_notes'=>(int)!request()->boolean('all_notes')])}}">{{request()->boolean('all_notes')?'Thu gọn':'Xem tất cả'}} →</a>@endif</div>
@forelse($notes->take(request()->boolean('all_notes')?$notes->count():3) as $note)
<a class="dispatch-note" href="{{route('work.index')}}#job-{{$note['task']->id}}"><i class="bi bi-file-earmark-text"></i><strong>{{$note['note']}}</strong><time>{{date('d/m/Y H:i',strtotime($note['at']))}}</time></a>
@empty
<div class="dispatch-empty"><i class="bi bi-chat-left-dots"></i>Chưa có ý kiến chỉ đạo</div>
@endforelse
</section>
<section class="dispatch-box">
<h2><i class="bi bi-bar-chart"></i>Tiến độ công việc theo trạng thái</h2>
@php
$palette=['active'=>'#29aa48','review'=>'#248aff','late'=>'#ffcd24','urgent'=>'#f44345','done'=>'#b3c3db','unassigned'=>'#8868cf'];
if(!$counts->get('unassigned')) unset($palette['unassigned']);
$stops=[];$angle=0;
foreach($palette as $key=>$color){
    $n=$counts->get($key,0);
    if(!$n)continue;
    $end=$angle+360*$n/$jobs->count();
    $stops[]="$color ".$angle."deg ".$end."deg";
    $angle=$end;
}
@endphp
<div class="dispatch-chart"><div class="dispatch-wheel" style="background:{{$stops?'conic-gradient('.implode(',',$stops).')':'#e7edf6'}}"><span><b>{{$jobs->count()}}</b>nhiệm vụ</span></div>
<div>
@foreach($palette as $key=>$color)
<a href="{{$filterUrl($key)}}"><i style="background:{{$color}}"></i>{{$states[$key][0]}} · {{$counts->get($key,0)}} ({{str_replace('.',',',round(100*$counts->get($key,0)/max(1,$jobs->count()),1))}}%)</a>
@endforeach
</div>
</div>
</section>
</div>
<div class="dispatch-links"><a href="{{route('home')}}">Việc đang chờ tôi →</a><a href="{{route('work.index',['filter'=>'ontime'])}}">Xong đúng hạn →</a></div>
</section>
