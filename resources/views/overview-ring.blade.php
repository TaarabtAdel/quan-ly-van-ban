@php
$total=array_sum($groups);
$angle=0;
$segments=[];
foreach($groups as $key=>$n){
    $color=$colors[array_search($key,array_keys($groups))%count($colors)];
    if(!$n)continue;
    $next=$angle+360*$n/$total;
    $segments[]="$color ".$angle."deg ".$next."deg";
    $angle=$next;
}
@endphp
<div class="dispatch-chart">
<div class="dispatch-wheel" style="background:{{$segments?'conic-gradient('.implode(',',$segments).')':'#e8eef8'}}"><span><b>{{$total}}</b>{{$ringLabel??'nhiệm vụ'}}</span></div>
<div class="overview-key">
@forelse($groups as $label=>$value)
<div><i style="background:{{$colors[$loop->index%count($colors)]}}"></i><span>{{$label}} · {{$value}} ({{str_replace('.',',',round(100*$value/max(1,$total),1))}}%)</span></div>
@empty
<small>Chưa có nhiệm vụ đến hạn trong kỳ.</small>
@endforelse
</div>
</div>
