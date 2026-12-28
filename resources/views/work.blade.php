@php
$leader=App\Models\Record::leader($u);
$month=today()->format('Y-m');
$closed=false;
$filters=[''=>'Tất cả','sent'=>'Tôi giao','mine'=>'Tôi nhận','unit'=>'Phòng tôi','assign'=>'Chờ giao','review'=>'Chờ tôi duyệt','urgent'=>'Sắp hạn / quá hạn','ontime'=>'Xong đúng hạn','late'=>'Xong trễ hạn','running'=>'Đang trong hạn','overdue'=>'Đang quá hạn'];
$steps=['direct'=>'Chỉ đạo / đôn đốc','ack'=>'Đã nhận chỉ đạo','delegate'=>'Giao phòng','allocate'=>'Phân công','progress'=>'Cập nhật','send'=>'Trình kết quả','finish'=>'Duyệt','redo'=>'Trả lại'];
$scope=$record?['record_id'=>$record]:[];
@endphp
<style>
.work form,.work .row-actions{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:12px 0}
.work label{flex:1;min-width:155px;margin:0}.work .wide{flex-basis:100%}
.work :is(input:not([type=hidden]),select,textarea){width:100%;max-width:100%;padding:8px;border:1px solid #ccd8ed;background:white;border-radius:7px}
.work summary{cursor:pointer;color:#2154a1;font-weight:600;padding:8px 0}
.work .panel{overflow-wrap:anywhere;scroll-margin-top:90px}
.work progress{width:150px;accent-color:#138074}
.work .log{padding:8px 12px;border-left:3px solid #ccd8ed;margin:8px 0;white-space:pre-line}
</style>
<section class="work">
@if($record)
<div class="panel mb-3"><a href="{{route('in.show',$record)}}">← {{$all[$record]->symbol}} · {{$all[$record]->title}}</a>
<a class="btn" href="{{route('work.index')}}">Xem tất cả nhiệm vụ</a></div>
@endif

<div class="panel mb-3">
<form class="board-tools" method="get">
<input type="hidden" name="view" value="{{request('view')}}">
<input type="hidden" name="filter" value="{{request('filter')}}">
<label>Tìm nhiệm vụ<input name="q" value="{{request('q')}}" placeholder="Tên nhiệm vụ hoặc mã NV"></label>
@if($record)<input type="hidden" name="record_id" value="{{$record}}">@endif
@foreach(['days','start'] as $param)
@if(request()->filled($param))<input type="hidden" name="{{$param}}" value="{{request($param)}}">@endif
@endforeach
<label>Người thực hiện<select name="person"><option value="">Tất cả người thực hiện</option>
@foreach($users as $person)<option value="{{$person->id}}" @selected(request()->integer('person')===$person->id)>{{$person->name}}</option>@endforeach
</select></label>
<label>Lĩnh vực<select name="sector"><option value="">Tất cả lĩnh vực</option>@foreach(config('committee.sectors') as $sector)<option @selected(request('sector')===$sector)>{{$sector}}</option>@endforeach</select></label><button class="btn">Lọc</button>
<a href="{{request()->fullUrlWithQuery(['view'=>'list'])}}" class="btn {{!in_array(request('view'),['board','timeline'])?'chosen':''}}"><i class="bi bi-list-task"></i> Danh sách</a>
<a href="{{request()->fullUrlWithQuery(['view'=>'board'])}}" class="btn {{request('view')==='board'?'chosen':''}}"><i class="bi bi-columns-gap"></i> Bảng</a>
<a href="{{request()->fullUrlWithQuery(['view'=>'timeline'])}}" class="btn {{request('view')==='timeline'?'chosen':''}}"><i class="bi bi-calendar3"></i> Tiến độ</a></form>
<div class="row-actions work-tabs">
@foreach($filters as $key=>$label)
<a href="{{request()->fullUrlWithQuery(['filter'=>$key])}}" class="btn {{(string)request('filter')===$key?'btn-primary':''}}">{{$label}} <b>{{$missions->filter(fn($j)=>App\Services\WorkBoard::matches($j,$u,$key))->count()}}</b></a>
@endforeach
</div>
@if($leader || App\Models\Record::clerk($u))
@include('work-create',['missions'=>App\Services\WorkBoard::visible($all)])
@if($record && !$all[$record]->secret)
<details open><summary>{{!config('committee.enabled') && config('work.host') && config('work.model')?'Đề xuất tách việc bằng AI nội bộ':'Tách theo dòng hoặc dấu chấm phẩy · xử lý tại chỗ'}}</summary>
<form method="post" action="{{route('work.suggest',$record)}}">@csrf
<label class="wide">Kiểm tra trích yếu và dán thêm nội dung cần phân tích<textarea name="content" rows="4" maxlength="16000" required>{{$all[$record]->details['body']??$all[$record]->title}}</textarea></label>
<button class="btn btn-primary">Phân tích văn bản</button></form>
@foreach(session('drafts.'.$record,[]) as $draft)
<form method="post" action="{{route('missions.update')}}">@csrf
<input type="hidden" name="month" value="{{$month}}"><input type="hidden" name="record_id" value="{{$record}}"><input type="hidden" name="work" value="1"><input type="hidden" name="draft" value="{{$loop->index}}">
<label>Đề xuất · {{$draft['unit']??''}} {{$draft['due']??''}}<input name="title" value="{{$draft['title']}}" required></label>
<button class="btn" name="op" value="create">Xác nhận tạo việc</button>
</form>
@endforeach
</details>
@endif
@endif
<details class="work-analysis"><summary>Thống kê theo phòng và cá nhân</summary>
<small>Tính trên các nhiệm vụ đã giao trong phạm vi đang xem. Tỷ lệ đúng hạn = số xong đúng hạn / số đã xong.</small>
<div class="table-responsive"><table class="table"><thead><tr><th>Phòng / Người xử lý</th><th>Đã giao</th><th>Đã xong</th><th>Đúng hạn</th><th>Đang quá hạn</th></tr></thead><tbody>
@foreach(['unit','owner'] as $group)
@foreach($missions->whereNotNull($group)->groupBy($group) as $key=>$set)
@php
$finished=$set->where('stage','done')->count();
$timely=$set->filter(fn($j)=>App\Services\WorkBoard::matches($j,$u,'ontime'))->count();
@endphp
<tr><td>{{$group==='unit'?$key:$users[$key]->name}}</td><td>{{$set->count()}}</td><td>{{$finished}}</td><td>{{$finished?round(100*$timely/$finished,1).'%':'—'}}</td><td>{{$set->filter(fn($j)=>App\Services\WorkBoard::matches($j,$u,'overdue'))->count()}}</td></tr>
@endforeach
@endforeach
</tbody></table></div></details>
</div>
@php
$shown=$missions->filter(fn($j)=>App\Services\WorkBoard::matches($j,$u,request('filter')))->sortBy(fn($j)=>[$j->stage==='done',$j->due??'9999']);
@endphp
@if(request('view')==='timeline')
@include('work-timeline')
@elseif(request('view')==='board')
<div class="task-board">
@foreach([['Chưa bắt đầu','#728097'],['Đang xử lý','#594ddc'],['Chờ duyệt','#cc7611'],['Hoàn thành','#168357']] as $index=>[$label,$color])
@php
$lane=$shown->filter(fn($j)=>match($j->stage){'done'=>3,'review'=>2,'returned'=>1,default=>$j->progress?1:0}===$index);
@endphp
<section class="board-lane" style="--tone:{{$color}}"><div class="board-heading">{{$label}} <b>{{$lane->count()}}</b></div>
@forelse($lane as $job)
<a class="task-tile" href="{{request()->fullUrlWithQuery(['view'=>'list'])}}#job-{{$job->id}}">
<small>NV-{{$job->id}} · {{$job->sector}}</small>
<strong>{{$job->title}}</strong>
<small>{{App\Services\WorkBoard::status($job)}} · {{$job->progress}}%</small>
<progress max="100" value="{{$job->progress}}"></progress>
<footer><span>{{$users[$job->owner]->name??$job->unit??'Chưa giao'}}</span>
@if($job->due)<span class="{{App\Services\WorkBoard::urgent($job)?'text-danger':''}}">{{date('d/m',strtotime($job->due))}}</span>@endif</footer>
</a>
@empty
<small class="text-center my-4">Chưa có nhiệm vụ</small>
@endforelse
</section>
@endforeach
</div>
@else
@forelse($shown as $job)
@include('task-detail')
@empty
<div class="panel">Không có nhiệm vụ phù hợp.</div>
@endforelse
@endif
</section>
