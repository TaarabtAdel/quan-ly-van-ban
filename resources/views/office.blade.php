<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $menu[$page] }} · Văn thư Minh An</title>
<link rel="stylesheet" href="/bootstrap.min.css"><link rel="stylesheet" href="/icons/bootstrap-icons.min.css"><link rel="stylesheet" href="/office.css">
@if($part!=='home' && $page!=='help')
<link rel="stylesheet" href="/widgets/select2.min.css">
<link rel="stylesheet" href="/widgets/bootstrap-datepicker3.min.css">
<link rel="stylesheet" href="{{ asset('forms.css') }}?v={{ filemtime(public_path('forms.css')) }}">
@foreach(['jquery.min','select2.min','select2.vi','bootstrap-datepicker.min','bootstrap-datepicker.vi.min'] as $library)
<script defer src="/widgets/{{$library}}.js"></script>
@endforeach
<script defer src="{{ asset('forms.js') }}?v={{ filemtime(public_path('forms.js')) }}"></script>
@endif
@if(in_array($page, ['in', 'out']))
<link rel="stylesheet" href="{{ asset('incoming.css') }}?v={{ filemtime(public_path('incoming.css')) }}">
<script defer src="{{ asset('incoming.js') }}?v={{ filemtime(public_path('incoming.js')) }}"></script>
@endif
@if($page === 'in')
<link rel="stylesheet" href="/incoming-register.css">
<script defer src="/incoming-register.js"></script>
@endif
</head>
<body class="page-{{ $page }}">
@php
$icons=['home'=>'pie-chart-fill','tasks'=>'inbox-fill','report'=>'bar-chart-line-fill','in'=>'file-earmark-arrow-down-fill','out'=>'file-earmark-arrow-up-fill','internal'=>'building-fill','folder'=>'archive-fill','loan'=>'hand-index-fill','form'=>'file-earmark-fill','users'=>'tags-fill','settings'=>'gear-fill','help'=>'question-circle-fill','search'=>'search'];
$colors=['#405ce1','#ed8504','#6856c9','#009bb2','#8543de','#148a76','#b16a20','#bc3571','#258354','#698098','#526175','#118cc9'];
$pageRoute = fn($key) => match($key) {
    'home' => 'dashboard',
    'report' => 'reports.index',
    'settings', 'help' => $key,
    default => $key.'.index',
};
$initial=fn($name)=>mb_substr(explode(' ',$name)[0],0,1).mb_substr(strrchr(' '.$name,' '),1,1);
$create=['in'=>'Vào sổ văn bản đến','out'=>'Soạn văn bản đi','internal'=>'Gửi nội bộ','folder'=>'Thêm hồ sơ','loan'=>'Xin mượn','form'=>'Thêm biểu mẫu'];
@endphp
<aside><a href="{{ route('dashboard') }}" class="brand"><i class="bi bi-person-fill"></i><span>Văn thư Minh An<small>Sổ hóa công văn, xử lý đúng hạn</small></span></a>
@foreach($menu as $key=>$label)
@continue($key==='search')
@if(isset(['home'=>1,'in'=>1,'folder'=>1,'users'=>1][$key])||($key==='settings'&&!isset($menu['users'])))<small>{{['home'=>'Điều hành','in'=>'Văn bản','folder'=>'Lưu trữ'][$key]??'Hệ thống'}}</small>@endif
<a href="{{ route($pageRoute($key)) }}" class="navitem {{$page===$key?'active':''}}" style="--ink:{{$colors[$loop->index]}}"><i class="bi bi-{{$icons[$key]}}"></i>{{$label}} @if($key==='help')<b class="badge badge-success ml-auto">Mới</b>@endif</a>
@endforeach
<small class="mt-auto text-center">Version 1.0</small></aside>
<div id="shade" onclick="document.body.classList.remove('toggle')"></div>
<header><button onclick="document.body.classList.toggle('toggle')" aria-label="Menu"><i class="bi bi-list"></i></button><strong>{{$menu[$page]}}</strong>
@if(in_array($page, ['in', 'out']))
<span class="incoming-count">{{ $list->count() }} văn bản · <a href="{{ route($page.'.index', ['urgency'=>'danger'] + \Illuminate\Support\Arr::except($filters, ['p'])) }}"><b>{{ $overdue }}</b> quá hạn</a></span>
@endif
<form action="{{ route('search.index') }}" class="ml-auto quick"><i class="bi bi-search"></i><input name="q" placeholder="Tìm kiếm…" value="{{$r->q}}" id="find"><small>Ctrl K</small></form>
<a class="mobile ml-auto" href="{{ route('search.index') }}"><i class="bi bi-search"></i></a>
@if(env('OFFICE_DEMO'))<b class="tag warning">Demo</b>@else<span class="desk">🇻🇳 VI</span>@endif<button class="desk" onclick="location.reload()" aria-label="Làm mới"><i class="bi bi-arrow-repeat"></i></button>
<a href="{{ route('tasks.index') }}" class="position-relative"><i class="bi bi-bell-fill"></i><b class="badge badge-danger">{{$mine->count()}}</b></a>
<a href="{{ route('settings') }}" class="d-flex align-items-center"><b class="avatar">{{$initial($u->name)}}</b><span class="desk"><strong>{{$u->name}}</strong><small>{{$u->role}}</small></span></a>
<form method="post" action="{{ route('logout') }}">@csrf<button title="Đăng xuất"><i class="bi bi-box-arrow-right"></i></button></form></header>
<main>
@if(session('ok'))<div class="alert alert-success">{{session('ok')}}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{implode(' · ',$errors->all())}}</div>@endif
@include($part)
</main>
<nav>@foreach(['home','tasks','in','folder'] as $k)<a href="{{ route($pageRoute($k)) }}" class="{{$page===$k?'text-primary':''}}"><i class="bi bi-{{$icons[$k]}}"></i>{{$menu[$k]}}</a>@endforeach<button onclick="document.body.classList.toggle('toggle')"><i class="bi bi-three-dots"></i>Thêm</button></nav>
<script>
document.addEventListener('keydown',e=>{if(e.ctrlKey&&e.key==='k'){e.preventDefault();document.querySelector('#find').focus()}});
document.querySelectorAll('[data-open]').forEach(el=>el.onclick=()=>document.getElementById(el.dataset.open).showModal());
document.querySelectorAll('dialog').forEach(el=>el.addEventListener('click',e=>{if(e.target===el) el.close()}));
</script></body></html>
