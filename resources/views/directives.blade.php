@php
$canCreate=App\Models\Record::clerk($u);
$tones=['done'=>'active','active'=>'late','new'=>'urgent'];
$typeTone=fn($type)=>match($type){'Kế hoạch'=>'all','Thông báo'=>'active','Quyết định'=>'urgent',default=>'review'};
$pageUrl=fn($n)=>route('in.index',['p'=>$n]+$filters);
$filterBase=Illuminate\Support\Arr::except($filters,['p','implementation']);
$formatDay=fn($day)=>$day?date('d/m/Y',strtotime($day)):'—';
@endphp
<section class="dispatch directives">
<div class="dispatch-heading">
<i class="bi bi-file-earmark-text"></i>
<div><h1>Văn bản chỉ đạo</h1><p>Lưu trữ, tra cứu và theo dõi việc triển khai các văn bản chỉ đạo, hướng dẫn</p></div>
<div class="directive-actions">
@if($canCreate)<button class="btn btn-primary" data-open="new"><i class="bi bi-plus-lg"></i> Thêm văn bản</button>@endif
<a class="btn" href="{{route('in.index',['excel'=>1]+$filters)}}"><i class="bi bi-download"></i> Xuất Excel</a>
@if($canCreate)<button class="btn" data-open="categories"><i class="bi bi-folder"></i> Quản lý danh mục</button>@endif
</div>
</div>
<div class="dispatch-totals">
@foreach(['all'=>'Tổng văn bản']+$states as $key=>$label)
<a class="state-{{$tones[$key]??'review'}}" href="{{route('in.index',$key==='all'?$filterBase:['implementation'=>$key]+$filterBase)}}" @if(request('implementation')===$key) aria-current="true" @endif>
<i class="bi bi-{{['file-earmark-text','check-circle','clock','exclamation-triangle'][$loop->index]}}"></i>
<span><strong>{{$key==='all'?$matched->count():$counts->get($key,0)}}</strong>{{$label}}</span>
</a>
@endforeach
</div>
<div class="directive-grid">
<section class="dispatch-box document-list">
<div class="box-title"><h2><i class="bi bi-list-ul"></i>Danh sách văn bản</h2>
<a title="Văn bản đã lưu tham khảo" href="{{route('in.index',request('saved')?[]:['saved'=>1])}}"><i class="bi bi-bookmark{{request('saved')?'-fill':''}}"></i> {{request('saved')?'Tất cả văn bản':'Đã lưu'}}</a></div>
<form method="get" action="{{route('in.index')}}" class="doc-filters">
@foreach(['saved','size'] as $key)
@if(request()->filled($key))<input type="hidden" name="{{$key}}" value="{{request($key)}}">@endif
@endforeach
<label><button title="Tìm văn bản"><i class="bi bi-search"></i></button>
<input id="find" name="q" type="search" value="{{request('q')}}" placeholder="Tìm theo số ký hiệu, trích yếu…" aria-label="Tìm văn bản"></label>
<select data-native name="type" aria-label="Loại văn bản" onchange="this.form.requestSubmit()"><option value="">Tất cả loại văn bản</option>
@foreach($categories as $name)<option @selected(request('type')===$name)>{{$name}}</option>@endforeach
</select>
<select data-native name="implementation" aria-label="Trạng thái triển khai" onchange="this.form.requestSubmit()"><option value="">Tất cả trạng thái</option>
@foreach($states as $key=>$name)<option value="{{$key}}" @selected(request('implementation')===$key)>{{$name}}</option>@endforeach
</select>
<select data-native name="year" aria-label="Năm ban hành" onchange="this.form.requestSubmit()"><option value="">Tất cả năm</option>
@foreach($years as $year)<option value="{{$year}}" @selected(request('year')==$year)>Năm {{$year}}</option>@endforeach
</select>
</form>
<div class="dispatch-table">
<table>
<thead><tr><th>#</th><th>Số ký hiệu</th><th>Ngày ban hành</th><th>Trích yếu nội dung</th><th>Loại văn bản</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
<tbody>
@foreach($rows as $doc)
@php
$meta=$info[$doc->id];
$url=route('in.show',['record'=>$doc->id]+$filters);
@endphp
<tr @if($doc->id===$d?->id) class="doc-selected" @endif>
<td>{{($current-1)*$size+$loop->iteration}}</td>
<td><a href="{{$url}}" class="doc-open">{{$doc->symbol?:$doc->code}}</a></td>
<td>{{$formatDay($meta['dated'])}}</td>
<td><a href="{{$url}}" class="doc-open">{{$doc->title}}</a></td>
<td><span class="state-{{$typeTone($meta['type'])}}">{{$meta['type']}}</span></td>
<td><span class="state-{{$tones[$meta['state']]}}">{{$states[$meta['state']]}}</span></td>
<td><a class="doc-open" title="Xem văn bản" href="{{$url}}"><i class="bi bi-eye"></i></a>
@if(count($doc->files??[])===1)
<a title="Tải tệp đính kèm" href="{{route('attachments.show',[$doc,array_key_first($doc->files),'download'=>1])}}"><i class="bi bi-download"></i></a>
@elseif(count($doc->files??[])>1)
<a title="Chọn tệp để tải" href="{{$url}}#attachments"><i class="bi bi-download"></i></a>
@endif</td>
</tr>
@endforeach
</tbody></table></div>
@if(!$rows->count())<div class="dispatch-empty"><i class="bi bi-file-earmark-text"></i>Không có văn bản phù hợp.<a href="{{route('in.index')}}">Bỏ bộ lọc</a></div>@endif
<footer>
<span>Hiển thị {{$rows->count()?($current-1)*$size+1:0}}–{{($current-1)*$size+$rows->count()}} / {{$list->count()}} văn bản</span>
<div>
@if($current>1)<a aria-label="Trang trước" href="{{$pageUrl($current-1)}}">‹</a>@endif
@foreach(collect([1,$current-1,$current,$current+1,$pages])->filter(fn($n)=>$n>=1&&$n<=$pages)->unique()->sort() as $n)
@if(!$loop->first && $n>$previous+1) … @endif
<a href="{{$pageUrl($n)}}" @if($n==$current) aria-current="page" @endif>{{$n}}</a>
@php $previous=$n; @endphp
@endforeach
@if($current<$pages)<a aria-label="Trang sau" href="{{$pageUrl($current+1)}}">›</a>@endif
</div>
<label>Số dòng/trang
<select data-native onchange="location.href=this.value">@foreach([6,10,20,50] as $limit)<option value="{{route('in.index',['size'=>$limit,'p'=>1]+$filters)}}" @selected($size===$limit)>{{$limit}}</option>@endforeach</select>
</label></footer>
</section>
<section id="doc-info" class="dispatch-box doc-info">
<h2><i class="bi bi-file-earmark-text"></i>Thông tin văn bản</h2>
@if($d)
@php
$detail=$info[$d->id];
$files=$d->files??[];
$pdf=collect($files)->contains(fn($f)=>strtolower(pathinfo($f['name'],PATHINFO_EXTENSION))==='pdf');
$saved=isset($bookmarks[$d->id]);
@endphp
<div class="doc-banner"><i class="bi {{$pdf?'bi-file-earmark-pdf text-danger':'bi-file-earmark-text'}}"></i><div><strong>{{$d->symbol?:$d->code}}</strong><div>{{$d->title}}</div></div></div>
<dl>
@foreach([['file-earmark-text','Số ký hiệu',$d->symbol],['calendar3','Ngày ban hành',$formatDay($detail['dated'])],['card-list','Loại văn bản',$detail['type']],['bank','Cơ quan ban hành',$d->details['sender']??null],['person','Người ký',$d->details['signer']??null],['file-text','Trích yếu',$d->title]] as [$icon,$label,$value])
<dt><i class="bi bi-{{$icon}}"></i>{{$label}}</dt><dd>{{$value?:'—'}}</dd>
@endforeach
<dt><i class="bi bi-check-circle"></i>Trạng thái</dt><dd><span class="state-{{$tones[$detail['state']]}}">{{$states[$detail['state']]}}</span></dd>
</dl>
<div class="doc-section" id="attachments">
<h3><i class="bi bi-paperclip"></i> Tệp đính kèm ({{count($files)}})</h3>
@forelse($files as $i=>$file)
@include('attachment-row')
@empty<small>Chưa có tệp đính kèm.</small>@endforelse
@foreach(collect($d->details['links']??[])->push($d->details['link']??null)->filter()->unique() as $link)
<a class="doc-link" href="{{$link}}" target="_blank" rel="noopener">{{$link}}</a>
@endforeach
</div>
<div class="doc-section">
@if($detail['tasks']->isNotEmpty())
<h3>Nhiệm vụ · {{$detail['done']}} / {{$detail['tasks']->count()}} hoàn thành</h3>
@elseif($d->owner)
<h3>Xử lý trực tiếp · {{$d->status}}</h3>
<p>Người chủ trì · {{$users[$d->owner]->name??'—'}}</p>
@if($mine->has($d->id))<a class="doc-link" href="{{route('tasks.show',$d)}}">Mở việc cần xử lý →</a>@endif
@endif
@foreach($detail['tasks'] as $task)
<a class="doc-link" href="{{route('work.index')}}#job-{{$task->id}}">{{$task->title}} · {{$task->progress}}% · {{App\Services\WorkBoard::status($task)}}</a>
@endforeach
<a class="btn btn-primary" href="{{route('work.index',['record_id'=>$d->id])}}">{{$canCreate||App\Models\Record::leader($u)?'Nhiệm vụ / Tách việc':'Xem nhiệm vụ'}}</a>
@include('incoming.bookmark')
</div>
<details class="doc-section"><summary>Thông tin tiếp nhận</summary>
<p>{{$d->code}} · {{$d->registerDate()->format('d/m/Y')}}</p>
<p>{{$d->details['priority']??''}} · {{$d->details['field']??''}} · {{$d->deadlineLabel()}}</p>
<p>{{$d->details['body']??''}}</p>
@include('workflow-timeline')
</details>
@else
<div class="dispatch-empty">Chọn văn bản để xem thông tin.</div>
@endif
</section>
</div>
</section>
@if($canCreate)
@include('incoming.create')
<dialog id="categories">
<h5>Quản lý loại văn bản</h5>
<form method="post" action="{{route('in.categories')}}">@csrf
<input required name="category" maxlength="80" placeholder="Tên loại văn bản" aria-label="Tên loại văn bản">
<button class="btn btn-primary" name="operation" value="add">Thêm loại</button></form>
<small>Ẩn loại khỏi biểu mẫu tiếp nhận. Văn bản đã lưu vẫn giữ nguyên loại.</small>
@foreach($catalog as $category)
<form method="post" action="{{route('in.categories')}}">@csrf
<input type="hidden" name="category" value="{{$category}}"><span>{{$category}}</span>
<button class="btn" name="operation" value="hide">Ẩn</button></form>
@endforeach
<button class="btn" onclick="this.closest('dialog').close()">Đóng</button>
</dialog>
@endif
<script>
document.querySelectorAll('.doc-open').forEach(link=>link.addEventListener('click',()=>{
 if(matchMedia('(max-width: 1120px)').matches)link.hash='doc-info'
}))
@if($canCreate && ($r->has('new') || old('op')==='new'))
document.getElementById('new').showModal()
@elseif($canCreate && $errors->has('category'))
document.getElementById('categories').showModal()
@endif
</script>
