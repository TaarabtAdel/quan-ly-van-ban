@php
$days=(int)request('days',30);
$first=\Carbon\CarbonImmutable::parse(request('start')?:today()->subDays(5))->startOfDay();
$lastDay=$first->addDays($days-1);
$todayIndex=$first->diffInDays(today(),false);
$window=fn($start)=>request()->fullUrlWithQuery(['start'=>$start->toDateString()]);
$unscheduled=$shown->whereNull('due');
$scheduled=$shown->whereNotNull('due')->filter(fn($task)=>$task->due>=$first->toDateString() && min($task->due,substr($task->registered??$task->due,0,10))<=$lastDay->toDateString());
@endphp
<section class="panel timeline">
<div class="row-actions">
<a class="btn" aria-label="Kỳ trước" href="{{$window($first->subDays($days))}}"><i class="bi bi-chevron-left"></i></a>
<b>{{$first->format('d/m/Y')}} – {{$lastDay->format('d/m/Y')}}</b>
<a class="btn" aria-label="Kỳ sau" href="{{$window($first->addDays($days))}}"><i class="bi bi-chevron-right"></i></a>
<a class="btn" href="{{$window(today()->subDays(5))}}">Hôm nay</a>
@foreach([30,60,90] as $span)
<a class="btn {{$days===$span?'chosen':''}}" href="{{request()->fullUrlWithQuery(['days'=>$span])}}">{{$span}} ngày</a>
@endforeach
</div>
<div class="time-scroll" tabindex="0" aria-label="Lịch tiến độ theo ngày">
<div class="time-grid" style="--days:{{$days}}">
<div class="time-head"><b>Nhiệm vụ · {{$scheduled->count()}}</b>
@for($i=0;$i<$days;$i++)
@php $day=$first->addDays($i); @endphp
<span class="{{$day->isToday()?'current-day':($day->isWeekend()?'weekend':'')}}">{{$day->format('d')}}<small>T{{$day->format('n')}}</small></span>
@endfor
</div>
@foreach($scheduled as $job)
@php
$startDate=min($job->due,substr($job->registered??$job->due,0,10));
$startIndex=max(0,$first->diffInDays($startDate,false));
$endIndex=min($days-1,$first->diffInDays($job->due,false));
$tone=$job->completed_at?'#169a71':($job->due<today()->toDateString()?'#d84659':($job->stage==='review'?'#c97712':'#6652e6'));
@endphp
<a class="time-row" href="{{request()->fullUrlWithQuery(['view'=>'list'])}}#job-{{$job->id}}" title="{{$job->title}} · Hạn {{$job->due}} · {{$job->progress}}%">
<div><strong>{{$job->title}}</strong><small>{{$users[$job->owner]->name??$job->unit??'Chưa giao'}} · {{$job->progress}}%</small></div>
<div class="time-track">
@if($todayIndex>=0 && $todayIndex<$days)<i style="left:{{($todayIndex+0.5)*100/$days}}%"></i>@endif
<span style="--tone:{{$tone}};left:{{$startIndex*100/$days}}%;width:{{($endIndex-$startIndex+1)*100/$days}}%"><b style="width:{{$job->progress}}%"></b></span>
</div>
</a>
@endforeach
</div>
</div>
@if(!$scheduled->count())<div class="quiet"><i class="bi bi-calendar3"></i>Không có nhiệm vụ có hạn trong khoảng này.</div>@endif
<small class="mt-3">Thanh màu thể hiện khoảng từ ngày tạo đến hạn xử lý. Phần đậm là tiến độ đã cập nhật. Việc chưa ghi ngày tạo chỉ hiển thị ngày đến hạn.</small>
@if($unscheduled->count())
<details><summary>Chưa có hạn xử lý ({{$unscheduled->count()}})</summary>
@foreach($unscheduled as $job)<a class="dash-item" href="{{request()->fullUrlWithQuery(['view'=>'list'])}}#job-{{$job->id}}">{{$job->title}}</a>@endforeach
</details>
@endif
</section>
