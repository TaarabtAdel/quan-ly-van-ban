@php
$leader=App\Models\Record::leader($u);
$clerk=App\Models\Record::clerk($u);
$month=today()->format('Y-m');
$steps=['direct'=>'Chỉ đạo / đôn đốc','ack'=>'Đã nhận chỉ đạo','delegate'=>'Giao phòng','allocate'=>'Phân công','progress'=>'Cập nhật','send'=>'Trình kết quả','finish'=>'Duyệt','redo'=>'Trả lại'];
$metricJobs=$missions->where('reviewer',$u->id)->whereNotNull('owner');
$metricTab=request('tab')==='metrics';
$cards=['all'=>['clipboard-check','Nhiệm vụ được giao','review'],'metrics'=>['bullseye','Chỉ tiêu năm '.$year,'urgent'],'done'=>['check-circle','Hoàn thành','active'],'running'=>['clock','Đang thực hiện','late'],'late'=>['exclamation-triangle','Quá hạn','urgent']];
@endphp
<section class="dispatch register">
<div class="dispatch-heading">
<i class="bi bi-check2-square"></i><div><h1>Nhiệm vụ và chỉ tiêu</h1><p>Giao việc, cập nhật tiến độ, số liệu và minh chứng</p></div>
<div class="register-actions">
@if($leader||$clerk)<a class="btn btn-primary" href="{{route('work.index',['new'=>1])}}#new-task"><i class="bi bi-plus-circle"></i> Giao nhiệm vụ</a>@endif
@if($leader)<button class="btn" data-open="add-indicator"><i class="bi bi-plus-circle"></i> Thêm chỉ tiêu</button>@endif
<a class="btn" href="{{request()->fullUrlWithQuery(['excel'=>1])}}"><i class="bi bi-download"></i> Xuất Excel</a>
</div>
</div>
<div class="dispatch-totals">
@foreach($cards as $key=>[$icon,$label,$tone])
<a class="state-{{$tone}}" href="{{route('work.index',['year'=>$year,'tab'=>$key==='metrics'?'metrics':'tasks','state'=>in_array($key,['metrics','all'])?null:$key,'filter'=>$key==='all'?'assigned':null])}}">
<i class="bi bi-{{$icon}}"></i><span><strong>{{$numbers[$key]}}</strong>{{$label}}</span>
</a>
@endforeach
</div>
<div class="register-tabs">
<a class="{{!$metricTab?'selected':''}}" href="{{route('work.index',['year'=>$year,'tab'=>'tasks'])}}"><i class="bi bi-list-ul"></i> Danh sách nhiệm vụ</a>
<a class="{{$metricTab?'selected':''}}" href="{{route('work.index',['year'=>$year,'tab'=>'metrics'])}}"><i class="bi bi-bullseye"></i> Danh sách chỉ tiêu</a>
<div><a href="{{route('work.index',['view'=>'board'])}}"><i class="bi bi-columns-gap"></i> Kanban</a>
<a href="{{route('work.index',['view'=>'timeline'])}}"><i class="bi bi-calendar3"></i> Tiến độ</a>
<a href="{{route('missions.index')}}"><i class="bi bi-clipboard-data"></i> Số liệu tháng</a></div>
</div>
<section class="dispatch-box">
<form class="register-filters" method="get">
@foreach(['tab','filter','sector','person'] as $param)
@if(request()->filled($param))<input type="hidden" name="{{$param}}" value="{{request($param)}}">@endif
@endforeach
<select name="year" aria-label="Năm" onchange="this.form.requestSubmit()">@foreach($years as $yr)<option value="{{$yr}}" @selected($yr==$year)>Năm {{$yr}}</option>@endforeach</select>
<select name="state" aria-label="Trạng thái" onchange="this.form.requestSubmit()"><option value="">Tất cả trạng thái</option>@foreach($statuses as $key=>$label)<option value="{{$key}}" @selected(request('state')===$key)>{{$label}}</option>@endforeach</select>
<select name="dept" aria-label="Đơn vị" onchange="this.form.requestSubmit()"><option value="">Tất cả đơn vị</option>@foreach($units as $unit)<option @selected(request('dept')===$unit)>{{$unit}}</option>@endforeach</select>
<label><button title="Tìm kiếm"><i class="bi bi-search"></i></button><input id="find" type="search" aria-label="Tìm nhiệm vụ, chỉ tiêu" name="q" value="{{request('q')}}" placeholder="Tìm kiếm nhiệm vụ, chỉ tiêu…"></label>
</form>
@if(request()->anyFilled(['filter','person','sector','state','dept','q','tab']))
<a class="clear-register" href="{{route('work.index',['year'=>$year])}}">× Bỏ bộ lọc · {{$rows->count()}} kết quả</a>
@endif
<div class="dispatch-table">
<table><thead><tr><th>#</th><th>Nhiệm vụ / Chỉ tiêu</th><th>Đơn vị chủ trì</th><th>Thời hạn</th><th>Tiến độ</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
<tbody>
@foreach($pageRows as $index=>$row)
@php
$j=$row['job'];
$tone=match($row['status']){'done','approved'=>'active','running'=>'late','late','returned'=>'urgent','review'=>'review',default=>'unassigned'};
@endphp
<tr>
<td>{{$index+1}}</td>
<td><div><a href="{{$row['link']}}">{{$row['name']}}</a><span class="{{$row['metric']?'state-review':'state-all'}}">{{$row['metric']?'Chỉ tiêu':'Nhiệm vụ'}}</span></div></td>
<td>{{$j->unit??'Chưa giao'}}</td>
<td><i class="bi bi-calendar3"></i> {{$row['deadline']}}</td>
<td><b>{{$row['value']}}</b>
@if($row['progress']!==null)<progress max="100" value="{{min(100,$row['progress'])}}" style="--fill:{{$row['progress']>=90?'#12a83a':'#076bf1'}}"></progress>@endif
@if($row['metric'])<small>Kỳ {{$row['period']}}</small>@endif</td>
<td><span class="state-{{$tone}}">{{$statuses[$row['status']]}}</span></td>
<td>
<a href="{{$row['link']}}" title="Xem chi tiết"><i class="bi bi-eye"></i></a>
@if($leader||$j->owner===$u->id||$j->head===$u->id)
<a href="{{$row['edit']??$row['link']}}" data-edit title="Cập nhật"><i class="bi bi-pencil"></i></a>
@endif
<button data-open="extra-{{$index}}" title="Thao tác khác"><i class="bi bi-three-dots"></i></button>
<dialog id="extra-{{$index}}"><h5>{{$row['code']}} · {{$row['name']}}</h5>
<p>{{$j->sector}} · {{$j->unit??'Chưa giao'}}</p>
<a class="btn" href="{{route('work.index')}}#job-{{$j->id}}" onclick="this.closest('dialog').close()">Nhiệm vụ gốc</a>
@if($j->record_id)<a class="btn" href="{{route('in.show',$j->record_id)}}">Văn bản chỉ đạo</a>@endif
<a class="btn" href="{{route('missions.index',['month'=>$row['period']??$month])}}#mission-{{$j->id}}">Số liệu tháng</a>
<button class="btn" onclick="this.closest('dialog').close()">Đóng</button></dialog>
</td></tr>
@endforeach
</tbody></table></div>
@if(!$rows->count())<div class="dispatch-empty"><i class="bi bi-clipboard-check"></i>{{!$missions->count()?'Chưa có nhiệm vụ.':'Không có dữ liệu phù hợp.'}}</div>@endif
@if($rows->count()>8)
<div class="dispatch-pages">
@if($currentPage>1)<a href="{{request()->fullUrlWithQuery(['p'=>$currentPage-1])}}">← Trước</a>@endif
{{$currentPage}} / {{ceil($rows->count()/8)}}
@if($currentPage*8<$rows->count())<a href="{{request()->fullUrlWithQuery(['p'=>$currentPage+1])}}">Sau →</a>@endif
</div>
@endif
</section>
@include('task-charts')
@if($leader)
<dialog id="add-indicator"><h5>Thêm chỉ tiêu</h5>
@if($metricJobs->count())
<form method="post" action="{{route('missions.update')}}">@csrf
<label>Nhiệm vụ<select required name="mission">@foreach($metricJobs as $j)<option value="{{$j->id}}">{{$j->title}}</option>@endforeach</select></label>
<label>Tên chỉ tiêu<input required name="name"></label>
<label>Nguồn số liệu<input required name="source"></label>
<label>Đơn vị tính<input required name="measure"></label>
<label>Kỳ bắt đầu<input required name="month" type="month" value="{{$month}}"></label>
<label>Tần suất<select name="frequency"><option value="month">Hằng tháng</option><option value="quarter">Cuối quý</option><option value="year">Cuối năm</option></select></label>
<button class="btn btn-primary" name="op" value="metric">Thêm chỉ tiêu</button>
<button type="button" class="btn" onclick="this.closest('dialog').close()">Hủy</button></form>
@else
<p>Cần có nhiệm vụ đã phân công người thực hiện và do bạn phụ trách duyệt.</p>
<a class="btn btn-primary" href="{{route('work.index',['new'=>1])}}#new-task">Giao nhiệm vụ</a>
<button class="btn" onclick="this.closest('dialog').close()">Đóng</button>
@endif
</dialog>
@endif
</section>
<section class="work register-detail">
@foreach($missions as $job)
@include('task-detail')
@endforeach
</section>
<script>
function showTaskDetails(){
 const job=document.querySelector('.register-detail .panel:target');
 if(job)job.scrollIntoView({block:'start'});
}
addEventListener('hashchange',showTaskDetails);
showTaskDetails();
document.querySelectorAll('[data-edit]').forEach(a=>a.addEventListener('click',()=>setTimeout(()=>{
 const job=document.querySelector('.register-detail .panel:target');
 if(job)job.querySelector('textarea,select,input:not([type=hidden])')?.focus();
},50)));
</script>
