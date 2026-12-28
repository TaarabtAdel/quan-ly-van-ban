@if($page==='loan')
<div class="grid mb-3">@foreach(['Đang mượn','Quá hạn trả','Chờ mượn','Đã trả'] as $s)<a class="panel metric" style="--ink:{{$colors[$loop->index]}}" href="{{ route('loan.index', $loop->index===1 ? ['urgency'=>'danger','status'=>'Đang mượn'] : ['status'=>$s]) }}">{{$s}}<b>{{$loop->index===1?$base->where('status','Đang mượn')->filter(fn($x)=>$x->urgency()==='danger')->count():$base->where('status',$s)->count()}}</b></a>@endforeach</div>
@endif
@if(in_array($page, ['in', 'out']))
    @include('correspondence.filters')
@else
<form class="toolbar filters" action="{{ route($page.'.index') }}">
@if($table)<input type="hidden" name="table" value="1">@endif
<input class="form-control flex-grow-1" name="q" placeholder="⌕  Tìm số ký hiệu, trích yếu, cơ quan…" value="{{$r->q}}">
<select name="status" aria-label="Trạng thái" class="form-control" onchange="this.form.requestSubmit()"><option value="">Tất cả trạng thái</option>@foreach($base->pluck('status')->unique()->push($r->status)->filter()->unique() as $s)<option @selected($r->status===$s)>{{$s}}</option>@endforeach</select>
<select name="dept" aria-label="Phòng ban" class="form-control" onchange="this.form.requestSubmit()"><option value="">Phòng ban</option>@foreach($users->pluck('department')->unique() as $dep)<option @selected($r->dept===$dep)>{{$dep}}</option>@endforeach</select>
<button class="btn"><i class="bi bi-search"></i> Lọc</button><button type="button" class="btn" data-open="filters"><i class="bi bi-sliders"></i> Lọc thêm</button>
<dialog id="filters"><section><h5>Lọc thêm</h5><div class="fields"><label>Từ ngày<input type="date" name="from" value="{{$from}}"></label><label>Đến ngày<input type="date" name="to" value="{{$to}}"></label>
<label>Hạn<select name="urgency"><option value="">Tất cả</option>@foreach(['danger'=>'Quá hạn','warning'=>'Sắp đến hạn','success'=>'Trong hạn'] as $k=>$v)<option value="{{$k}}" @selected($r->urgency===$k)>{{$v}}</option>@endforeach</select></label>
<label>Người phụ trách<select name="person"><option value="">Tất cả</option>@foreach($users as $person)<option value="{{$person->id}}" data-dept="{{$person->department}}" @selected($person->id==$r->person)>{{$person->name}}</option>@endforeach</select></label></div><button class="btn btn-primary">Áp dụng</button> <button type="button" class="btn" onclick="this.closest('dialog').close()">Đóng</button></section></dialog>
<a class="btn" title="Đặt lại" href="{{ route($page.'.index') }}"><i class="bi bi-arrow-counterclockwise"></i></a>
<a class="btn" title="{{$table?'Hộp thư':'Dạng bảng'}}" href="{{ route($page.'.index', ['table' => $table ? null : 1, 'view' => 'switch'] + $filters) }}"><i class="bi bi-{{$table?'layout-sidebar-inset':'table'}}"></i></a>
<a class="btn" href="{{ route($page.'.index', ['excel'=>1] + $filters) }}"><i class="bi bi-file-earmark-excel-fill"></i> Xuất Excel</a>
@if(isset($create[$page])&&App\Models\Record::canCreate($page,$u))<button class="btn btn-primary" type="button" data-open="new">＋ {{$create[$page]}}</button>
@endif
</form>
@endif
@if(isset($create[$page]) && App\Models\Record::canCreate($page, $u))
    @if($page === 'in')
        @include('incoming.create')
    @else
        @include('form', ['op'=>'new', 'kind'=>$page, 'caption'=>$create[$page]])
    @endif
@endif
@if($r->new||($errors->any()&&old('op')==='new'))<script>document.getElementById('new')?.showModal()</script>@endif
<div class="panel p-0 workspace {{$table?'wide':''}} {{$selectedId?'opened':''}}">
<div class="listing">
<div class="scroll">
@if($table)
@if(in_array($page, ['in', 'out']))
    @include('correspondence.table')
@else
<table class="table table-hover text-nowrap"><thead><tr><th>Số sổ</th><th>Số ký hiệu</th><th>Trích yếu</th><th>Đơn vị / Người tạo</th><th>Trạng thái</th><th>Ngày tạo</th><th>Hạn</th><th>Phụ trách</th></tr></thead><tbody>
@foreach($rows as $x)<tr onclick="location.href=this.querySelector('a').href"><td>{{$x->code}}</td><td><a href="{{ route($page.'.show', ['record'=>$x] + $filters) }}"><strong>{{$x->label()}}</strong></a></td><td class="text-truncate" style="max-width:380px">@if($x->kind==='loan'){{$all[$x->parent_id]->title??''}} · @endif{{$x->title}}</td><td>{{$x->details['sender']??$users[$x->author]->name}}</td><td><span class="tag">{{$x->status}}</span></td><td>{{$x->created_at->format('d/m/Y')}}</td><td>@include('due')</td><td>{{$users[$x->owner?:$x->author]->name}}</td></tr>@endforeach
</tbody></table>
@endif
@else
@foreach($rows as $x)
@if(in_array($page, ['in', 'out']))
    @include('correspondence.item')
@else
<a class="item {{$d?->id===$x->id?'chosen':''}}" href="{{ route($page.'.show', ['record'=>$x] + $filters) }}"><small class="float-right">{{$x->created_at->format('d/m')}}</small><strong>{{$x->secret?'🔒 ':''}}{{$x->label()}}</strong><div>{{$x->title}}</div><span class="tag">{{$x->status}}</span> @include('due')</a>
@endif
@endforeach
@endif
@if(!$rows->count())<div class="text-muted p-4">Không có dữ liệu phù hợp.</div>@endif
</div>
@if(($table && $page === 'in') || $page === 'out')
    @include('correspondence.pagination')
@else
<div class="pager">{{$list->count()}} kết quả <span class="ml-auto"></span>@for($i=max(1,$r->integer('p',1)-2);$i<=min(ceil($list->count()/$size),$r->integer('p',1)+2);$i++)<a class="btn {{$i===$r->integer('p',1)?'btn-primary':''}}" href="{{ route($page.'.index', ['p'=>$i, 'table'=>$table ? 1 : null] + $filters) }}">{{$i}}</a>@endfor</div>
@endif
</div>
@if(!$table&&$d&&!$r->has('new'))
<article><a class="mobile text-primary" href="{{ route($page.'.index', $filters) }}">← Danh sách</a>
@if(in_array($page, ['in', 'out']))
    @include('correspondence.heading')
@else
<div class="stamp">VĂN THƯ<br><b>{{$d->created_at->format('d/m/Y')}}</b><br>MINH AN</div>
<small>{{$types[$d->kind]}}　<span class="tag">{{$d->status}}</span> @if($d->secret)<b class="text-danger">MẬT</b>@endif</small>
<h4 class="mb-1 mt-2 font-weight-bold">{{$d->label()}}</h4><div class="leadline">{{$d->title}}</div>
@if($d->kind==='internal'&&!$selectedId&&in_array($u->id,$d->people)&&!isset($d->reads[$u->id]))<a class="btn mt-2" href="{{ route('internal.show', $d) }}">Xác nhận đã đọc</a>@endif
<div class="toolbar my-3">
@foreach($actions as $op=>$caption)<button class="btn {{$loop->first?'btn-primary':''}}" data-open="{{$op}}"><i class="bi bi-pen"></i> {{$caption}}</button>
@include($op === 'assign' ? 'incoming.assign' : 'form', ['kind'=>$d->kind])@endforeach
@if($d->kind==='in')<a class="btn" href="{{ route('out.index', ['new'=>1,'parent'=>$d->id]) }}">↩ Soạn trả lời</a>@endif
@if($d->kind==='folder')<a class="btn btn-primary" href="{{ route('loan.index', ['new'=>1,'parent'=>$d->id]) }}">Xin mượn</a>@endif
</div>
@endif
@if($d->kind==='in')
@php $related=App\Services\WorkBoard::related($all,$d->id); @endphp
<div class="my-3">
<a class="btn btn-primary" href="{{route('work.index',['record_id'=>$d->id])}}">Nhiệm vụ / Tách việc</a>
<strong>{{$related->where('stage','done')->count()}} / {{$related->count()}} hoàn thành</strong>
@foreach($related as $task)
<div class="mt-2"><a href="{{route('work.index',['record_id'=>$d->id])}}#job-{{$task->id}}">{{$task->title}}</a> · {{$task->unit??'Chưa giao'}} · {{$users[$task->owner]->name??$users[$task->head]->name??'—'}} · {{$task->progress}}% · {{App\Services\WorkBoard::status($task)}} · {{$task->due}}</div>
@endforeach
</div>
@endif
@php $assignedIncoming = $page === 'in' && $d->owner; @endphp
@if($assignedIncoming)
    @include('incoming.metadata')
@endif
<div class="split {{ $assignedIncoming ? 'in-assigned' : '' }}"><div>
@if($assignedIncoming)
    @include('workflow-timeline')
@elseif($page === 'in')
    @include('incoming.metadata')
@elseif($page === 'out')
    @include('outgoing.metadata')
@else
<h5>Thông tin</h5>
<dl>
@foreach(['Số sổ'=>$d->code,'Ngày tạo'=>$d->created_at->format('d/m/Y'),'Ngày văn bản'=>!empty($d->details['dated'])?date('d/m/Y',strtotime($d->details['dated'])):null,'Cơ quan gửi'=>$d->details['sender']??null,'Loại văn bản'=>$d->details['type']??null,'Người tạo'=>$users[$d->author]->name,'Chủ trì'=>$users[$d->owner]->name??null,'Người duyệt'=>$users[$d->reviewer]->name??null,'Kệ · Tủ · Hộp'=>$d->details['location']??null,'Số năm lưu'=>$d->details['years']??null] as $k=>$val)
@if($val)<dt>{{$k}}</dt><dd>{{$val}}</dd>@endif
@endforeach
@if($d->due)<dt>Thời hạn</dt><dd>@include('due',['x'=>$d])</dd>@endif
@foreach($d->people as $id)<dt>{{$d->kind==='internal'?'Người nhận':'Phối hợp'}}</dt><dd>{{$users[$id]->name}} @if($d->kind==='internal')· {{$d->reads[$id]??'Chưa đọc'}}@endif</dd>@endforeach
</dl>
@endif
@if($d->details['body']??null)<p style="white-space:pre-wrap">{{$d->details['body']}}</p>@endif
@foreach($all->filter(fn($z)=>in_array($z->id,[$d->folder_id,$d->parent_id])||($z->parent_id===$d->id && $d->kind!=='folder')) as $rel)
<a class="text-primary d-block mb-2" href="{{ route($rel->kind.'.show', $rel) }}"><i class="bi bi-link-45deg"></i> {{$rel->label()}} · {{$rel->title}}</a>@endforeach
@unless($assignedIncoming)
    @include('workflow-timeline')
@endunless
</div>
<div>
@if($d->kind==='folder')
@php $contents=$all->where('folder_id',$d->id); @endphp
<h5>Văn bản trong hồ sơ ({{$contents->count()}})</h5>
<div class="table-responsive"><table class="table table-sm"><thead><tr><th>Số ký hiệu</th><th>Ngày</th><th>Trích yếu</th></tr></thead><tbody>
@forelse($contents as $doc)<tr><td><a class="text-primary" href="{{ route($doc->kind.'.show', $doc) }}">{{$doc->label()}}</a></td><td>{{$doc->created_at->format('d/m/Y')}}</td><td>{{$doc->title}}</td></tr>@empty<tr><td colspan="3">Chưa có văn bản trong hồ sơ.</td></tr>@endforelse</tbody></table></div>
<h5>Mượn trả hồ sơ</h5>@foreach($all->where('parent_id',$d->id) as $loan)<a class="d-block mb-2" href="{{ route('loan.show', $loan) }}">{{$users[$loan->author]->name}} · {{$loan->status}} @include('due',['x'=>$loan])</a>@endforeach<hr>
@endif
<h5>Tệp đính kèm</h5>
@if($d->details['link']??null)<a class="btn text-primary mb-2" target="_blank" rel="noopener noreferrer" href="{{$d->details['link']}}">↗ Mở liên kết tài liệu</a>@endif
@foreach($d->details['links'] ?? [] as $url)
    <a class="file text-primary" target="_blank" rel="noopener noreferrer" href="{{ $url }}">
        <i class="bi bi-link-45deg"></i><span class="text-truncate flex-fill" title="{{ $url }}">{{ parse_url($url, PHP_URL_HOST) ?: $url }}</span>
        <small class="text-nowrap">Mở link</small>
    </a>
@endforeach
@forelse($d->files as $i=>$file)
    @include('attachment-row')
@empty
    @if(empty($d->details['links']) && empty($d->details['link']))<small>Chưa có tệp đính kèm.</small>@endif
@endforelse
@if(count($d->files))
<div id="viewer" hidden><div class="d-flex align-items-center mb-2"><button id="prev" aria-label="Trang trước">◀</button><small class="mx-2" id="pages"></small><button id="next" aria-label="Trang sau">▶</button><button class="ml-auto btn" id="zoom-button"><i class="bi bi-arrows-fullscreen"></i> Phóng to</button></div>
<div id="sheet"></div></div>
<dialog id="zoom" aria-labelledby="zoom-name">
    <div class="zoom-bar">
        <i id="zoom-icon" aria-hidden="true"></i>
        <strong id="zoom-name" class="text-truncate mr-auto"></strong>
        <button type="button" class="close" aria-label="Đóng" onclick="this.closest('dialog').close()">×</button>
    </div>
    <section tabindex="0"><div id="paper"></div></section>
    <div class="zoom-bar justify-content-end">
        <button type="button" class="btn" onclick="this.closest('dialog').close()">Đóng</button>
        <a id="save" class="btn btn-primary" download><i class="bi bi-download"></i> Tải về</a>
    </div>
</dialog>
<script type="module" src="/preview.js?v={{ filemtime(public_path('preview.js')) }}"></script>
@endif
</div></div></article>
@endif</div>
