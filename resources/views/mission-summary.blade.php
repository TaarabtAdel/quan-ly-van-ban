@php($board=App\Services\MissionBoard::load($workspace,substr($to ?: today()->toDateString(),0,7)))

@if(config('committee.enabled') && $page==='home')
@include('committee-home')
@else
@include('work-stats',['jobs'=>$board['missions']])
<div class="panel mb-3">
<a href="{{route('missions.index',['month'=>$board['month']])}}"><strong>Nhiệm vụ & chỉ tiêu · {{$board['month']}}</strong> · {{$board['approved']->count()}}/{{$board['metrics']->count()}} đã duyệt →</a>
@foreach($board['metrics']->filter(fn($metric)=>$board['approved']->has($metric->id))->take(5) as $metric)
@php($entry=$board['approved'][$metric->id]->data)
<div>{{$metric->name}} · {{App\Services\MissionBoard::value($entry)}} {{$entry['quality']==='missing'?'':$metric->measure}} {{$entry['quality']==='preliminary'?'(Sơ bộ)':''}}</div>
@endforeach
</div>
@endif
