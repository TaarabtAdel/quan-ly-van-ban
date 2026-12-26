<div class="toolbar"><div class="mr-auto"><strong>Xin chào, {{$u->name}}.</strong> <a class="text-primary" href="/tasks?urgency=danger">{{$late->count()}} văn bản</a> quá hạn, <a class="text-primary" href="/tasks?urgency=warning">{{$soon->count()}}</a> sắp đến hạn.</div>
@if(App\Models\Record::clerk($u))<a href="/in?new=1" class="btn btn-primary"><i class="bi bi-file-earmark-plus-fill"></i> Vào sổ văn bản đến</a>@endif<a href="/out?new=1" class="btn"><i class="bi bi-file-earmark-text-fill"></i> Soạn văn bản đi</a></div>
@php
$current=$in->filter(fn($x)=>$x->created_at->isCurrentMonth())->count();
$diff=$current-$in->filter(fn($x)=>$x->created_at->isSameMonth(now()->subMonthNoOverflow()))->count();
@endphp
<div class="grid">
@foreach([['Văn bản đến tháng này',$current,($diff>=0?'↑ ':'↓ ').abs($diff).' so với tháng trước','in?from='.today()->startOfMonth()->toDateString(),'file-text-fill','#435bdc'],['Đến đang xử lý',$running->count(),$in->where('status','Chờ bút phê')->count().' chờ bút phê','in?status=Đang xử lý','arrow-repeat','#7552ce'],['Quá hạn xử lý',$stats['Quá hạn xử lý'],$in->filter(fn($x)=>$x->urgency()==='warning')->count().' sắp đến hạn','in?urgency=danger','clock-fill','#dc3949'],['Đúng hạn năm nay',$ontime($done->filter(fn($x)=>$x->finished->isCurrentYear())).'%','Văn bản đến đã hoàn thành','report','check-circle-fill','#208455']] as [$label,$n,$hint,$url,$icon,$c])
<a href="/{{$url}}" class="panel metric" style="--ink:{{$c}}"><strong><i class="bi bi-{{$icon}}"></i>{{$label}}</strong><b>{{$n}}</b><span>{{$hint}}</span>
@if($loop->last)<progress value="{{intval($n)}}" max="100"></progress>@elseif($loop->first)<svg viewBox="0 0 100 34"><polyline fill="none" stroke="#435bdc" stroke-width="2" points="@foreach(range(6,0) as $i){{(6-$i)*16}},{{31-min(28,$in->filter(fn($x)=>$x->created_at->isSameMonth(now()->subMonthsNoOverflow($i)))->count()*3)}} @endforeach"/></svg>@endif</a>
@endforeach
@foreach(App\Models\Record::FLOW as $k=>$flow)
<section class="panel half"><h5><i class="bi bi-{{$icons[$k]}} text-primary"></i> Quy trình {{mb_strtolower($types[$k])}}</h5><div class="flow">
@foreach($flow as $s)<a style="--ink:{{($k==='in'?['#b35e18','#3d55bc','#6b3cb0','#197a48','#67717e']:['#67717e','#b35e18','#6b3cb0','#197a48','#67717e'])[$loop->index]}}" href="/{{$k}}?status={{$s}}"><b>{{$list->where('kind',$k)->where('status',$s)->count()}}</b>{{$s}}</a>@endforeach</div></section>
@endforeach
@include('charts')
@foreach(['Tỷ lệ đúng hạn theo phòng (%)','Đang xử lý theo phòng'] as $chart)
<section class="panel chart"><h5>{{$chart}}</h5>
@if($loop->last)<div class="legend"><em></em> Trong hạn　<em style="background:#da4354"></em> Quá hạn</div>@endif
<div class="bars">
@foreach($users->pluck('department')->unique() as $dept)
@php
$group=fn($x)=>$users[$x->owner?:$x->author]->department===$dept;
$n=$ontime($done->filter($group));
$work=$running->filter($group);
$over=$work->filter(fn($x)=>$x->urgency()==='danger')->count();
@endphp
<a href="/in?dept={{urlencode($dept)}}{{$loop->parent->last?'&status=Đang xử lý':''}}"><span>{{$dept}}</span><div>
@if($loop->parent->first)<b style="background:#29915b;width:{{$n}}%">{{$n}}%</b>@else<b style="flex:{{$work->count()-$over}}">{{$work->count()-$over}}</b><b style="flex:{{$over}};background:#df4254">{{$over}}</b>@endif</div></a>
@endforeach
</div></section>
@endforeach
<section class="panel half feed"><h5>Cần chú ý <a href="/tasks" class="float-right text-primary">Việc của tôi</a></h5>
@forelse($late->concat($soon)->sortBy('due') as $x)<a href="/{{$x->kind}}?id={{$x->id}}"><i class="bi bi-clock-fill text-{{$x->urgency()}}"></i><div><strong>{{$x->urgency()==='danger'?'Quá hạn':'Còn'}} {{$x->due->diffInDays(today())}} ngày</strong><small>{{$x->label()}} · {{$x->title}}</small></div></a>@empty<p class="text-muted">Không có việc gần hạn hoặc quá hạn.</p>@endforelse</section>
<section class="panel half feed"><h5>Vừa luân chuyển</h5>
@forelse($recent as $s)<a href="/{{$all[$s->record_id]->kind}}?id={{$s->record_id}}"><b class="avatar">{{$initial($users[$s->actor]->name)}}</b><div><strong>{{$users[$s->actor]->name}}</strong> {{mb_strtolower($s->action)}}<small>{{$all[$s->record_id]->label()}} · {{$all[$s->record_id]->title}}</small></div><small class="ml-auto">{{date('d/m H:i',strtotime($s->created_at))}}</small></a>@empty<p>Chưa có hoạt động.</p>@endforelse</section></div>