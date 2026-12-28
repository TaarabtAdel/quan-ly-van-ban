@php
$jobs=$board['missions'];
$month=$board['month'];
$mineJobs=$jobs->filter(fn($j)=>App\Services\WorkBoard::matches($j,$u,'mine')&&!$j->completed_at);
$reviewJobs=$jobs->filter(fn($j)=>App\Services\WorkBoard::matches($j,$u,'review'));
$period=App\Services\CommitteeReport::period($month);
$status=DB::table('committee_reports')->where('month',$month)->value('state')??'draft';
$waiting=$board['metrics']->reject(fn($metric)=>$board['approved']->has($metric->id));
$canReport=in_array($u->role,['Lãnh đạo','Văn thư','Quản trị']);
$urgent=$jobs->filter(fn($j)=>App\Services\WorkBoard::urgent($j))->sortBy('due');
$reviewCount=$board['results']->filter(fn($item)=>$item->state==='pending' && $jobs[$board['metrics']->firstWhere('id',$item->indicator_id)->mission_id]->reviewer===$u->id)->count();
$total=$board['metrics']->count();
$count=$board['approved']->count();
$ratio=$total?round(100*$count/$total):0;
$leader=App\Models\Record::leader($u);
@endphp
<div class="top-grid">
<section class="panel welcome">
<span>Xin chào,</span><h1>{{$u->name}}</h1>
<p>Hôm nay, {{today()->format('d/m/Y')}} · <b>{{$mineJobs->count()}}</b> việc đang nhận và <b>{{$reviewJobs->count()+$reviewCount}}</b> mục chờ bạn duyệt.</p>
<svg aria-hidden="true" viewBox="0 0 176 140" fill="none">
<g transform="rotate(9 88 70)"><rect x="49" y="21" width="85" height="106" rx="12" fill="#c4bcff"/><rect x="44" y="16" width="85" height="106" rx="12" fill="white"/><rect x="68" y="10" width="38" height="14" rx="6" fill="#7861ef"/>
<path d="M60 44h49M60 55h30" stroke="#c6c0f8" stroke-width="5" stroke-linecap="round"/>
<path d="M62 102V89M78 102V76M94 102V84M110 102V66" stroke="#806df3" stroke-width="9" stroke-linecap="round"/></g>
<circle cx="127" cy="99" r="20" fill="#20af87" stroke="#e5fff4" stroke-width="4"/><path d="m118 98 6 6 12-12" stroke="white" stroke-width="4" stroke-linecap="round"/>
</svg></section>
<section class="panel quick-tools"><h5>Thao tác nhanh</h5>
@if($leader || App\Models\Record::clerk($u))
<a href="{{route('work.index',['new'=>1])}}#new-task"><i class="bi bi-plus-lg"></i>Tạo nhiệm vụ</a>
@else
<a href="{{route('work.index',['filter'=>'mine'])}}"><i class="bi bi-inbox"></i>Việc tôi nhận</a>
@endif
<a style="--tone:#14986d" href="{{route('missions.index')}}"><i class="bi bi-clipboard-check"></i>Chỉ tiêu tháng</a>
<a style="--tone:#dc8024" href="{{route('work.index',['view'=>'timeline'])}}"><i class="bi bi-calendar3"></i>Tiến độ</a>
<a style="--tone:#4668d2" href="{{route('work.index',['view'=>'board'])}}"><i class="bi bi-columns-gap"></i>Bảng việc</a>
</section>
</div>
@include('work-stats',compact('jobs'))
<div class="dash-grid">
<section class="panel urgent-list">
<div class="dash-title"><h5>Nhiệm vụ cần chú ý <em>{{$urgent->count()}}</em></h5><a href="{{route('work.index',['filter'=>'urgent'])}}">Xem tất cả <i class="bi bi-arrow-right"></i></a></div>
<div class="urgent-line legend-row"><span>Nhiệm vụ</span><span>Phụ trách</span><span>Hạn xử lý</span><span>Tiến độ</span></div>
@forelse($urgent->take(5) as $job)
<a class="urgent-line" href="{{route('work.index')}}#job-{{$job->id}}"><b>{{$job->title}}</b><span>{{$users[$job->owner]->name??$users[$job->head]->name??$job->unit}}</span><span class="{{$job->due<today()->toDateString()?'text-danger':'text-warning'}}">{{date('d/m/Y',strtotime($job->due))}}</span><span>{{$job->progress}}%</span></a>
@empty
<div class="quiet">
<svg width="96" height="77" viewBox="0 0 96 77" aria-hidden="true">
<ellipse cx="48" cy="69" rx="39" ry="5" fill="#e9eff8"/><circle cx="44" cy="37" r="35" fill="#eff5ff"/>
<g stroke="#6c99d9" stroke-width="2" fill="#fff"><rect x="23" y="12" width="44" height="54" rx="6"/><rect x="35" y="8" width="20" height="9" rx="3" fill="#cde1ff"/><path d="M31 29h5m4 0h17M31 39h5m4 0h12M31 49h5m4 0h8" stroke-linecap="round"/></g>
<circle cx="65" cy="54" r="15" fill="#119977" stroke="white" stroke-width="3"/><path d="m59 54 4 4 8-9" stroke="white" stroke-width="2.6" fill="none" stroke-linecap="round"/>
</svg>
<b>Không có nhiệm vụ cần cảnh báo</b>
<small>Việc quá hạn hoặc đến hạn trong 3 ngày tới sẽ hiện ở đây.</small></div>
@endforelse
</section>
<section class="panel report-box">
<div class="dash-title"><h5>Báo cáo tháng {{date('m/Y',strtotime($month.'-01'))}}</h5><span class="report-state">{{['draft'=>'Bản nháp','pending'=>'Chờ duyệt','approved'=>'Đã duyệt'][$status]}}</span></div>
<div class="ring-area"><div class="report-ring" style="--ratio:{{$ratio}}%"><strong>{{$ratio}}%</strong></div>
<div><b>{{$count}} / {{$total}} chỉ tiêu đã duyệt</b><small>{{$total?$waiting->count().' chỉ tiêu chưa duyệt':'Chưa có chỉ tiêu trong kỳ'}}</small></div></div>
@foreach(['confirm'=>'Xác nhận số liệu','due'=>'Hạn gửi báo cáo'] as $key=>$name)
<div class="date-line"><i class="bi bi-calendar-event"></i>{{$name}}<b>{{date('d/m/Y',strtotime($period[$key]))}}</b></div>
@endforeach
@if($canReport || $status==='approved')<a class="report-link" href="{{route('monthly.index')}}">Mở báo cáo tháng <i class="bi bi-arrow-right"></i></a>
@else<a class="report-link" href="{{route('missions.index')}}">Cập nhật số liệu →</a>@endif
</section>
<section class="panel">
<div class="dash-title"><h5>Việc đang chờ tôi</h5></div>
<div class="queue">
@foreach([['mine','Việc tôi nhận',$mineJobs->count(),'inbox'],['review','Kết quả chờ duyệt',$reviewJobs->count(),'clipboard-check'],['metrics','Số liệu chờ duyệt',$reviewCount,'bar-chart']] as [$filter,$label,$number,$icon])
<a href="{{route($filter==='metrics'?'missions.index':'work.index',['filter'=>$filter==='metrics'?'review':$filter])}}"><i class="bi bi-{{$icon}}"></i>{{$label}}<b>{{$number}}</b><i class="bi bi-chevron-right"></i></a>
@endforeach
@if($leader)<a href="{{route('work.index',['filter'=>'assign'])}}"><i class="bi bi-person-plus"></i>Chờ giao việc<b>{{$jobs->filter(fn($j)=>App\Services\WorkBoard::matches($j,$u,'assign'))->count()}}</b><i class="bi bi-chevron-right"></i></a>@endif
</div>
@foreach($reviewJobs->union($mineJobs)->sortBy('due')->take(4) as $job)
<a class="dash-item" href="{{route('work.index')}}#job-{{$job->id}}">{{$job->title}} · {{App\Services\WorkBoard::status($job)}} · {{$job->due}}</a>
@endforeach
</section>
<section class="panel">
<div class="dash-title"><h5>Ý kiến chỉ đạo</h5><i class="bi bi-chat-left-text"></i></div>
@forelse($jobs->flatMap(fn($job)=>collect(json_decode($job->events??'[]',true))->where('action','direct')->map(fn($e)=>$e+['job'=>$job])->values())->sortByDesc('at')->take(5) as $event)
<a class="dash-item" href="{{route('work.index')}}#job-{{$event['job']->id}}"><b>{{$event['job']->title}}</b><br>{{$event['note']}}<small>{{$event['at']}}</small></a>
@empty
<div class="quiet"><i class="bi bi-chat-square-text"></i><small>Chưa có ý kiến chỉ đạo</small></div>
@endforelse
</section>
@if($jobs->count())
<section class="panel">
<div class="dash-title"><h5>Tiến độ thực hiện</h5></div>
@php
$completed=$jobs->where('stage','done')->count();
$pending=$jobs->where('stage','review')->count();
$running=$jobs->filter(fn($job)=>$job->stage==='returned'||($job->stage==='active'&&$job->progress>0))->count();
$breakdown=['Hoàn thành'=>[$completed,'#18a67d'],'Chờ duyệt'=>[$pending,'#efa230'],'Đang xử lý'=>[$running,'#6051e6'],'Chưa bắt đầu'=>[$jobs->count()-$completed-$pending-$running,'#ccd3e4']];
$arcs=[];
$angle=0;
foreach($breakdown as [$amount,$color]){
    $end=$angle+360*$amount/$jobs->count();
    $arcs[]="$color ".$angle."deg ".$end."deg";
    $angle=$end;
}
@endphp
<div class="status-chart">
<div class="report-ring" style="background:conic-gradient({{implode(',',$arcs)}})"><strong>{{$jobs->count()}}</strong></div>
<div>@foreach($breakdown as $statusLabel=>[$amount,$color])
<span><i style="background:{{$color}}"></i>{{$statusLabel}}<b>{{$amount}}</b></span>
@endforeach</div>
</div>
@foreach(['unit'=>'Đơn vị','sector'=>'Lĩnh vực'] as $group=>$label)
<details class="dash-item" @if($loop->first) open @endif><summary>{{$label}}</summary>
@foreach($jobs->groupBy($group) as $key=>$list)
<div class="date-line">{{$key?:'Chưa giao'}}<b>{{$list->where('stage','done')->count()}} / {{$list->count()}}</b><progress max="{{$list->count()}}" value="{{$list->where('stage','done')->count()}}"></progress></div>
@endforeach
</details>
@endforeach
</section>
<section class="panel">
<div class="dash-title"><h5>Chỉ tiêu tháng</h5><a href="{{route('missions.index')}}">Chi tiết →</a></div>
@foreach($waiting->groupBy(fn($metric)=>$jobs[$metric->mission_id]->unit) as $unit=>$pending)
<div class="dash-item">{{$unit}} · {{$pending->count()}} chỉ tiêu chưa duyệt</div>
@endforeach
@foreach($board['metrics']->filter(fn($metric)=>$board['approved']->has($metric->id))->take(5) as $metric)
@php $entry=$board['approved'][$metric->id]->data; @endphp
<div class="dash-item">{{$metric->name}} · {{App\Services\MissionBoard::value($entry)}} {{$entry['quality']==='missing'?'':$metric->measure}} {{$entry['quality']==='preliminary'?'(Sơ bộ)':''}}</div>
@endforeach
@if(!$total)<small class="dash-item">Chưa có chỉ tiêu trong kỳ.</small>@endif
</section>
@endif
</div>
