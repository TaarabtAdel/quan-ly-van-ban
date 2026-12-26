@php
$months=collect(range(7,0))->map(fn($i)=>($page==='report'?Carbon\Carbon::parse($to):today())->subMonthsNoOverflow($i))->map(fn($m)=>[$m->month,$in->filter(fn($x)=>$x->registerDate()->isSameMonth($m))->count(),$out->filter(fn($x)=>$x->registerDate()->isSameMonth($m))->count()]);
$max=max(1,$months->max(1),$months->max(2));
$groups=$in->groupBy(fn($x)=>$x->details['type']??'Khác')->map->count()->sortDesc();
$at=0;$stops=[];
foreach($groups->values() as $i=>$count){$end=$at+$count*100/$in->count();$stops[]=$colors[($i*3)%11]." ".$at."% ".$end."%";$at=$end;}
@endphp
<section class="panel chart"><h5>Văn bản theo tháng</h5><div class="legend"><em></em> Đến　<em style="background:#19a3af"></em> Đi</div>
<div class="columns">@foreach($months as [$month,$a,$b])<div><b style="height:{{$a*90/$max}}%"><span>{{$a}}</span></b><b style="height:{{$b*90/$max}}%"><span>{{$b}}</span></b><small>T{{$month}}</small></div>@endforeach</div></section>
<section class="panel chart"><h5>Văn bản đến theo loại</h5><div class="ringbox"><div class="ring" style="background:{{count($stops)?'conic-gradient('.implode(',',$stops).')':'#eef1f6'}}"><div>Tổng<b>{{$in->count()}}</b></div></div><div>@foreach($groups as $name=>$count)<div><em style="background:{{$colors[($loop->index*3)%11]}}"></em>{{$name}} · {{$count}}</div>@endforeach</div></div></section>