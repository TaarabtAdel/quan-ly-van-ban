@php
$palette=['done'=>'#17ae42','running'=>'#208bff','late'=>'#ffca05','review'=>'#794fe8','assign'=>'#a7b6cc','returned'=>'#ec4857'];
$stops=[];$angle=0;
foreach($palette as $key=>$color){
    $n=$counts->get($key,0);
    if(!$n)continue;
    $end=$angle+360*$n/$jobs->count();
    $stops[]="$color ".$angle."deg ".$end."deg";
    $angle=$end;
}
$ceiling=max(100,ceil(max([0,...array_values($trend)])/20)*20);
@endphp
<div class="dispatch-row register-charts">
<section class="dispatch-box"><h2><i class="bi bi-bar-chart-fill"></i>Tỷ lệ hoàn thành nhiệm vụ</h2>
<div class="dispatch-chart">
<div class="dispatch-wheel" style="background:{{$stops?'conic-gradient('.implode(',',$stops).')':'#e7edf6'}}"><span><b>{{$jobs->count()}}</b>nhiệm vụ</span></div>
<div>
@foreach($palette as $key=>$color)
@continue(!$counts->get($key) && $loop->iteration>3)
<a href="{{route('work.index',['year'=>$year,'state'=>$key,'tab'=>'tasks'])}}"><i style="background:{{$color}}"></i>{{$statuses[$key]}} · {{$counts->get($key,0)}} ({{str_replace('.',',',round(100*$counts->get($key,0)/max(1,$jobs->count()),1))}}%)</a>
@endforeach
</div></div></section>
<section class="dispatch-box"><h2><i class="bi bi-graph-up-arrow"></i>Tiến độ thực hiện chỉ tiêu năm {{$year}}</h2>
<div class="year-graph">
<svg viewBox="0 0 650 185" role="img" aria-label="Tỷ lệ trung bình các chỉ tiêu đã duyệt có tổng mục tiêu theo tháng">
<defs><linearGradient id="year-blue" x2="0" y2="1"><stop stop-color="#177aff" stop-opacity=".32"/><stop offset="1" stop-color="#177aff" stop-opacity=".02"/></linearGradient></defs>
@for($i=0;$i<=5;$i++)
<path d="M52 {{155-26*$i}}H625" stroke="#dae4f2"/>
<text x="44" y="{{159-26*$i}}" text-anchor="end">{{$ceiling*$i/5}}%</text>
@endfor
@for($i=1;$i<=12;$i++)
@php $x=52+52*($i-1); @endphp
<text x="{{$x}}" y="177" text-anchor="middle">T{{$i}}</text>
@if(isset($trend[$i]))
@php $y=155-130*$trend[$i]/$ceiling; @endphp
@if(isset($trend[$i-1]))
@php $previous=155-130*$trend[$i-1]/$ceiling; @endphp
<path d="M{{$x-52}} {{$previous}} L{{$x}} {{$y}} V155 H{{$x-52}} Z" fill="url(#year-blue)"/>
<path d="M{{$x-52}} {{$previous}} L{{$x}} {{$y}}" stroke="#076bf1" stroke-width="3"/>
@endif
<circle cx="{{$x}}" cy="{{$y}}" r="4" stroke="#076bf1" stroke-width="2.5" fill="white"><title>Tháng {{$i}} · {{$trend[$i]}}%</title></circle>
@if($i===max(array_keys($trend)))<text x="{{$x}}" y="{{$y-10}}" text-anchor="middle" fill="#005cd1">{{$trend[$i]}}%</text>@endif
@endif
@endfor
</svg>
@if(!$trend)<span>Chưa có tỷ lệ đã duyệt trong năm</span>@endif
</div>
<small>Trung bình tỷ lệ của các chỉ tiêu đã duyệt có tổng mục tiêu, theo tháng.</small>
</section>
</div>
