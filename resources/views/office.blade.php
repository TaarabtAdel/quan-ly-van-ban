<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $menu[$page] }} · Ban Chỉ đạo cấp xã</title>
<link rel="stylesheet" href="/bootstrap.min.css"><link rel="stylesheet" href="/icons/bootstrap-icons.min.css"><link rel="stylesheet" href="/office.css">
@if(!in_array($part,['home','dispatch','task-register','report-overview','admin-dashboard']) && $page!=='help')
<link rel="stylesheet" href="/widgets/select2.min.css">
<link rel="stylesheet" href="/widgets/bootstrap-datepicker3.min.css">
<link rel="stylesheet" href="{{ asset('forms.css') }}?v={{ filemtime(public_path('forms.css')) }}">
@foreach(['jquery.min','select2.min','select2.vi','bootstrap-datepicker.min','bootstrap-datepicker.vi.min'] as $library)
<script defer src="/widgets/{{$library}}.js"></script>
@endforeach
<script defer src="{{ asset('forms.js') }}?v={{ filemtime(public_path('forms.js')) }}"></script>
@endif
@if($part!=='directives' && in_array($page, ['in', 'out']))
<link rel="stylesheet" href="{{ asset('incoming.css') }}?v={{ filemtime(public_path('incoming.css')) }}">
<script defer src="{{ asset('incoming.js') }}?v={{ filemtime(public_path('incoming.js')) }}"></script>
@endif
@if($page === 'in')
<link rel="stylesheet" href="/incoming-register.css">
<script defer src="/incoming-register.js"></script>
@endif
@if(config('committee.enabled'))<link rel="stylesheet" href="{{asset('committee.css')}}?v={{filemtime(public_path('committee.css'))}}">@endif
@if(config('committee.enabled') || $part==='dispatch')<link rel="stylesheet" href="{{asset('dispatch.css')}}?v={{filemtime(public_path('dispatch.css'))}}">@endif
@if($part==='task-register')<link rel="stylesheet" href="{{asset('task-register.css')}}?v={{filemtime(public_path('task-register.css'))}}">@endif
@if($part==='report-overview')<link rel="stylesheet" href="{{asset('report-overview.css')}}?v={{filemtime(public_path('report-overview.css'))}}">@endif
@if($part==='directives')<link rel="stylesheet" href="{{asset('directives.css')}}?v={{filemtime(public_path('directives.css'))}}">@endif
@if($part==='admin-dashboard')<link rel="stylesheet" href="{{asset('admin-dashboard.css')}}?v={{filemtime(public_path('admin-dashboard.css'))}}">@endif
</head>
<body class="page-{{ $page }}">
@php
$dispatch=config('committee.enabled') || $part==='dispatch';
$committee=config('committee.enabled');
$icons=['monthly'=>'bar-chart-line-fill','work'=>'list-task','missions'=>'clipboard-check','home'=>'pie-chart-fill','tasks'=>'inbox-fill','report'=>'bar-chart-line-fill','in'=>'file-earmark-arrow-down-fill','out'=>'file-earmark-arrow-up-fill','internal'=>'building-fill','folder'=>'archive-fill','loan'=>'hand-index-fill','form'=>'file-earmark-fill','users'=>'tags-fill','settings'=>'gear-fill','help'=>'question-circle-fill','search'=>'search'];
if($dispatch) {
    $icons=array_replace($icons,['home'=>'diagram-3','work'=>'check2-square','monthly'=>'bar-chart','in'=>'file-earmark-text','users'=>'gear']);
    $menu['work']='Nhiệm vụ & Chỉ tiêu';
    $menu['monthly']='Báo cáo';
}
$colors=['#405ce1','#ed8504','#6856c9','#009bb2','#8543de','#148a76','#b16a20','#bc3571','#258354','#698098','#526175','#118cc9','#268678','#007d85'];
$pageRoute = fn($key) => match($key) {
    'home' => 'dashboard',
    'monthly' => config('committee.enabled')?'committee.overview':'monthly.index',
    'report' => 'reports.index',
    'settings', 'help' => $key,
    default => $key.'.index',
};
$initial=fn($name)=>mb_substr(explode(' ',$name)[0],0,1).mb_substr(strrchr(' '.$name,' '),1,1);
$create=['in'=>'Vào sổ văn bản đến','out'=>'Soạn văn bản đi','internal'=>'Gửi nội bộ','folder'=>'Thêm hồ sơ','loan'=>'Xin mượn','form'=>'Thêm biểu mẫu'];
@endphp
<aside><a href="{{ route('dashboard') }}" class="brand"><i class="bi bi-bank"></i><span>Ban Chỉ đạo cấp xã<small>Hệ thống điều hành</small></span></a>
@if($dispatch)<a class="navitem {{$part==='home'?'active':''}}" href="{{route('home')}}"><i class="bi bi-house"></i>Trang chủ</a>
@elseif($committee)<small class="nav-caption">Chức năng</small>@endif
@foreach($committee?collect(['home','work','monthly','in','users'])->reject(fn($k)=>$k==='users'&&$u->role!=='Quản trị')->mapWithKeys(fn($k)=>[$k=>$menu[$k]]):$menu as $key=>$label)
@continue($key==='search')
@if(!$committee && (isset(['home'=>1,'in'=>1,'folder'=>1,'users'=>1][$key])||($key==='settings'&&!isset($menu['users']))))<small>{{['home'=>'Điều hành','in'=>'Văn bản','folder'=>'Lưu trữ'][$key]??'Hệ thống'}}</small>@endif
<a href="{{ route($pageRoute($key)) }}" class="navitem {{(($page===$key&&$part!=='home')||($page==='missions'&&$key==='work'))?'active':''}}" style="--ink:{{$colors[$loop->index]}}"><i class="bi bi-{{$icons[$key]}}"></i>{{$label}} @if($key==='help')<b class="badge badge-success ml-auto">Mới</b>@endif</a>
@endforeach
@if($dispatch) @include('dispatch-landscape') @elseif($committee)<div class="side-base mt-auto"><i class="bi bi-shield-check"></i> Hệ thống nội bộ <small>Phiên bản 1.0</small></div>@endif</aside>
<div id="shade" onclick="document.body.classList.remove('toggle')"></div>
<header><button onclick="document.body.classList.toggle('toggle')" aria-label="Menu"><i class="bi bi-list"></i></button><strong>{{$part==="admin-dashboard"?"Quản trị hệ thống":($committee && $part==="home"?"Trang chủ":$menu[$page])}}</strong>
@if($part!=='directives' && in_array($page, ['in', 'out']))
<span class="incoming-count">{{ $list->count() }} văn bản · <a href="{{ route($page.'.index', ['urgency'=>'danger'] + \Illuminate\Support\Arr::except($filters, ['p'])) }}"><b>{{ $overdue }}</b> quá hạn</a></span>
@endif
@if($dispatch)
<a class="alarm ml-auto" href="{{route('work.index',['filter'=>'review'])}}" title="Việc đang chờ tôi"><i class="bi bi-bell"></i>@if($alerts=($jobs??$missions??App\Services\WorkBoard::visible($all))->where('stage','review')->where('reviewer',$u->id)->count())<b>{{$alerts}}</b>@endif</a>
<details class="dispatch-account"><summary><i class="bi bi-person-circle"></i><span><b>{{$u->name}}</b><small>{{config("committee.roles")[$u->role]??$u->role}}</small></span><i class="bi bi-chevron-down"></i></summary>
<div><a href="{{route('settings')}}">Tài khoản của tôi</a><form method="post" action="{{route('logout')}}">@csrf<button>Đăng xuất</button></form></div></details>
@else
<form action="{{ route($committee?'in.index':'search.index') }}" class="ml-auto quick"><i class="bi bi-search"></i><input name="q" placeholder="Tìm văn bản chỉ đạo" value="{{$r->q}}" id="find"><small>Ctrl K</small></form>
<a class="mobile ml-auto" href="{{ route($committee?'in.index':'search.index') }}"><i class="bi bi-search"></i></a>
@if(env('OFFICE_DEMO'))<b class="tag warning">Demo</b>@else<span class="desk">🇻🇳 VI</span>@endif<button class="desk" onclick="location.reload()" aria-label="Làm mới"><i class="bi bi-arrow-repeat"></i></button>
@if($committee)<a href="{{route('work.index',['filter'=>'mine'])}}" title="Việc tôi nhận"><i class="bi bi-bell-fill"></i></a>@else
<a href="{{ route('tasks.index') }}" class="position-relative"><i class="bi bi-bell-fill"></i><b class="badge badge-danger">{{$mine->count()}}</b></a>@endif
<a href="{{ route('settings') }}" class="d-flex align-items-center"><b class="avatar">{{$initial($u->name)}}</b><span class="desk"><strong>{{$u->name}}</strong><small>{{config("committee.roles")[$u->role]??$u->role}}</small></span></a>
<form method="post" action="{{ route('logout') }}">@csrf<button title="Đăng xuất"><i class="bi bi-box-arrow-right"></i></button></form>@endif</header>
<main>
@if($part==='monthly')<a class="btn mb-3" href="{{route('committee.overview')}}">← Báo cáo tổng hợp</a>@endif
@if(!in_array($part,['task-register','report-overview','directives','admin-dashboard']) && $committee && in_array($page,['work','monthly','missions','users','in']))
<div class="page-intro"><h1>{{$menu[$page]}}</h1>
@if($page==='work' && (App\Models\Record::leader($u)||App\Models\Record::clerk($u)))
<button type="button" class="btn btn-primary" onclick="const box=document.getElementById('new-task');box.open=true;box.querySelector('[name=title]').focus()"><i class="bi bi-plus-lg"></i> Tạo nhiệm vụ</button>
@else<span><i class="bi bi-calendar3"></i> {{today()->format('d/m/Y')}}</span>@endif</div>
@endif
@if(session('ok'))<div class="alert alert-success">{{session('ok')}}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{implode(' · ',$errors->all())}}</div>@endif
@if($part!=='task-register' && $committee && in_array($page,['missions','work']))<div class="toolbar mb-3"><a class="btn {{$page==='work'?'btn-primary':''}}" href="{{route('work.index')}}">Nhiệm vụ</a><a class="btn {{$page==='missions'?'btn-primary':''}}" href="{{route('missions.index')}}">Chỉ tiêu và số liệu</a></div>@endif
@if($part!=='dispatch' && in_array($page,['home','report'])) @include('mission-summary') @endif
@unless($committee && $part==='home') @include($part) @endunless
</main>
<nav>@foreach(($committee?['home','work','monthly','in']:['home','tasks','in','folder']) as $k)<a href="{{ route($pageRoute($k)) }}" class="{{$page===$k?'text-primary':''}}"><i class="bi bi-{{$icons[$k]}}"></i>{{$menu[$k]}}</a>@endforeach<button onclick="document.body.classList.toggle('toggle')"><i class="bi bi-three-dots"></i>Thêm</button></nav>
<script>
document.addEventListener('keydown',e=>{if(e.ctrlKey&&e.key==='k'){e.preventDefault();document.querySelector('#find')?document.querySelector('#find').focus():location.assign(@json(route('in.index')))}});
document.querySelectorAll('[data-open]').forEach(el=>el.onclick=()=>document.getElementById(el.dataset.open).showModal());
document.querySelectorAll('dialog').forEach(el=>el.addEventListener('click',e=>{if(e.target===el) el.close()}));
</script></body></html>
