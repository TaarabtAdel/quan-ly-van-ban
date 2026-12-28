@php
$labels=['draft'=>'Bản nháp','pending'=>'Chờ duyệt','approved'=>'Đã duyệt và khóa','archive'=>'Phiên bản đã lưu'];
$ops=['save'=>'Lưu nháp','submit'=>'Trình duyệt','approve'=>'Duyệt và khóa kỳ','return'=>'Trả lại','reopen'=>'Mở lại'];
$editable=$canEdit && $state==='draft';
$dates=$summary['period'];
$tables=App\Services\CommitteeReport::tables();
$settings=App\Services\CommitteeReport::settings();
@endphp
<style>
.monthly details{padding:10px 0;border-bottom:1px solid #dae4ef}.monthly summary{cursor:pointer;font-weight:600;color:#234f84}
.monthly label,.monthly textarea{width:100%;display:block;margin:10px 0}.monthly textarea{border:1px solid #c5d3e4;padding:9px;border-radius:7px}
.monthly td{min-width:110px;white-space:pre-line;overflow-wrap:anywhere}.monthly .sticky-actions{position:sticky;bottom:0;background:white;padding:12px 0}
</style>
<div class="monthly">
<section class="panel mb-3">
<form class="toolbar"><input name="month" type="month" value="{{$month}}" required><button class="btn">Xem kỳ</button>
<b>{{$labels[$state]}}</b>
@if(in_array($state,['approved','archive']))
@foreach(['docx'=>'Word','xlsx'=>'Excel'] as $format=>$name)
<a class="btn btn-primary" href="{{request()->fullUrlWithQuery(['export'=>$format])}}">Xuất {{$name}}</a>
@endforeach
@endif
</form>
<h5 class="mt-3">{{$summary['title']}}</h5>
<p>Kỳ số liệu {{date('d/m/Y',strtotime($dates['from']))}} – {{date('d/m/Y',strtotime($dates['to']))}} · Xác nhận trước {{date('d/m',strtotime($dates['confirm']))}} · Hạn gửi {{date('d/m',strtotime($dates['due']))}}</p>
<small>Mẫu dùng thử theo thuyết minh Công văn 37. Cần đối chiếu mẫu tỉnh trước khi gửi. Các ngày giao nhau giữa hai kỳ có thể bị tính hai lần khi cộng dồn.</small>
@if($summary['missing'])
<details @if($report) open @endif><summary class="text-danger">{{count($summary['missing'])}} mục cần bổ sung</summary>
<p>{{implode(' · ',$summary['missing'])}}</p></details>
@endif
</section>
@if($editable)
<form method="post" class="panel mb-3">@csrf
<input type="hidden" name="month" value="{{$month}}"><input type="hidden" name="version" value="{{$report->version??0}}">
<h5>Nội dung báo cáo</h5>
<details open><summary>Đề cương 8 mục</summary>
@foreach(config('committee.sections') as $i=>$label)
<label>{{$i+1}}. {{$label}}<textarea name="fields[s{{$i}}]" rows="2">{{old('fields.s'.$i,$fields['s'.$i]??'')}}</textarea></label>
@endforeach
</details>
<h5 class="mt-3">Phụ lục · 19 bảng</h5>
<small>Mỗi dòng là một hàng. Dán từ Excel hoặc ngăn cột bằng dấu |. Nếu không phát sinh, ghi “Không phát sinh”. Lưu nháp để kiểm tra và xem trước.</small>
@foreach(config('committee.annexes') as $i=>$label)
<details><summary>Phụ lục 0{{$i+1}} · {{$label}}</summary>
@foreach($tables as $key=>$name)
@continue(!str_starts_with($key,($i+1).'_'))
@if(in_array($key,['1_1','1_2']))
<p class="mt-2">{{$name}} · Tự tổng hợp từ nhiệm vụ</p>
@else
<label>{{$name}}
@if($key==='5_1')<small>Nội dung | Dự toán | Đã phân bổ | Giải ngân (triệu đồng)</small>
@elseif($key==='7_3')<small>Hệ thống đưa việc chưa xong vào bảng. Ghi thêm kết quả đối chiếu.</small>
@else<small>{{$settings['columns'][$key]??''}}</small>@endif
<textarea name="fields[{{$key}}]" rows="3">{{old('fields.'.$key,$fields[$key]??'')}}</textarea></label>
@endif
@endforeach
</details>
@endforeach
<div class="sticky-actions"><button class="btn" name="op" value="save">Lưu nháp và kiểm tra</button>
<button class="btn btn-primary" name="op" value="submit">Trình lãnh đạo duyệt</button></div>
</form>
@endif
<section class="panel mb-3">
<h5>Bản tổng hợp</h5>
<div class="table-responsive"><table class="table table-sm"><tbody>
@foreach($summary['rows'] as $row)
<tr @if(count($row)===1) class="table-light" @endif>@foreach($row as $cell)<td @if($loop->last) colspan="{{max(1,9-count($row))}}" @endif>{{$cell}}</td>@endforeach</tr>
@endforeach
</tbody></table></div>
@if($canApprove && in_array($state,['approved','pending']))
<form method="post">@csrf
<input type="hidden" name="month" value="{{$month}}"><input type="hidden" name="version" value="{{$report->version}}">
<label>Lý do khi trả lại hoặc mở lại<textarea name="reason"></textarea></label>
@if($state==='pending')
<button class="btn" name="op" value="return">Trả lại</button>
@if($report->author!==$u->id)<button class="btn btn-primary" name="op" value="approve">Duyệt và khóa kỳ</button>@else<small>Cần lãnh đạo khác duyệt báo cáo bạn đã trình.</small>@endif
@else
<button class="btn" name="op" value="reopen">Mở lại kỳ để điều chỉnh</button>
@endif
</form>
@endif
</section>
<section class="panel"><h5>Lịch sử báo cáo</h5>
@foreach($history as $i=>$entry)
<p>{{$entry['at']}} · {{$users[$entry['by']]->name??'—'}} · {{$ops[$entry['op']]}} {{$entry['reason']??''}}
@if(isset($entry['approved']))<a href="{{route('monthly.index',['month'=>$month,'revision'=>$i+1])}}">Xem bản đã duyệt</a>@endif</p>
@endforeach
@foreach($months as $m=>$status)
@if($canApprove||$canEdit||$status==='approved')<a class="btn" href="{{route('monthly.index',['month'=>$m])}}">{{$m}} · {{$labels[$status]}}</a>@endif
@endforeach
</section>
</div>
