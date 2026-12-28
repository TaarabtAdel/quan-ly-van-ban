@php
$tones=['review','all','active','late','urgent'];
$iconsByCard=['clipboard-check','people','check-circle','bullseye','file-earmark-text'];
$yearLabel=['Cả năm','Quý I','Quý II','Quý III','Quý IV'];
$cap=max(5,ceil(max($series)/5)*5);
$step=338/(count($series)-1);
$points=[];
foreach(array_values($series) as $i=>$n){
    if($n!==null)$points[]=round(40+$step*$i,1).','.round(168-135*$n/$cap,1);
}
@endphp
<section class="dispatch overview">
<div class="dispatch-heading">
<i class="bi bi-bar-chart"></i>
<div><h1>Báo cáo tổng hợp</h1><p>Thống kê nhiệm vụ, chỉ tiêu và kết quả báo cáo của Ban Chỉ đạo</p></div>
<form method="get">
<select name="year" aria-label="Năm" onchange="this.form.requestSubmit()">
@foreach($years as $y)<option value="{{$y}}" @selected($year===$y)>Năm {{$y}}</option>@endforeach
</select>
<select name="quarter" aria-label="Quý" onchange="this.form.requestSubmit()">
@foreach($yearLabel as $i=>$title)<option value="{{$i}}" @selected($quarter===$i)>{{$title}}</option>@endforeach
</select>
<select name="unit" aria-label="Đơn vị" onchange="this.form.requestSubmit()">
<option value="">Tất cả đơn vị</option>
@foreach($units as $name)<option @selected($name===$unit)>{{$name}}</option>@endforeach
</select>
<button class="btn btn-primary" name="export" value="xlsx" title="Xuất bảng tổng hợp Excel"><i class="bi bi-download"></i> Xuất báo cáo</button>
</form>
</div>
<div class="dispatch-totals">
@foreach($numbers as $i=>$n)
<div class="state-{{$tones[$i]}}">
<i class="bi bi-{{$iconsByCard[$i]}}"></i>
<div><strong>{{$n}}@if($i===3)/{{count($ratios)}}@endif</strong><b>{{$labels[$i]}}</b>
@if($i===3)
<small>{{count($ratios)?round(100*$n/count($ratios),1).'% đạt mục tiêu':'Chưa có chỉ tiêu'}}</small>
@elseif($changes[$i]===null)
<small class="muted">Chưa có số so sánh</small>
@else
<small class="{{$changes[$i]<0?'decrease':''}}">{{$changes[$i]>0?'↑':($changes[$i]<0?'↓':'')}} {{abs($changes[$i])}}% so với cùng kỳ</small>
@endif
</div></div>
@endforeach
</div>
<div class="dispatch-row overview-top">
<section class="dispatch-box">
<h2><i class="bi bi-pie-chart"></i>Nhiệm vụ theo lĩnh vực</h2>
@include('overview-ring',['groups'=>$sectors,'colors'=>['#0878ff','#11b453','#ffcb00','#9463ed','#ed6e39']])
</section>
<section class="dispatch-box">
<h2><i class="bi bi-bar-chart-fill"></i>Tình hình thực hiện chỉ tiêu</h2>
<div class="overview-bars">
@forelse($ratios as $metric)
<a href="{{route('missions.index',['month'=>$metric['period']])}}#metric-{{$metric['id']}}" title="{{$metric['name']}} · {{$metric['period']}}">
<span>{{$metric['name']}}</span><div><b style="width:{{min(100,$metric['percent']??0)}}%;background:{{$metric['met']?'#14ac39':'#0879f8'}}"></b></div>
<strong>{{$metric['percent']===null?'—':$metric['percent'].'%'}}</strong></a>
@empty
<div class="dispatch-empty"><i class="bi bi-bullseye"></i>Chưa có chỉ tiêu trong kỳ</div>
@endforelse
</div>
</section>
<section class="dispatch-box">
<h2><i class="bi bi-graph-up-arrow"></i>Nhiệm vụ hoàn thành theo tháng</h2>
<svg class="overview-line" viewBox="0 0 405 205" role="img" aria-label="Số nhiệm vụ được duyệt hoàn thành từng tháng">
<defs><linearGradient id="accent" x2="0" y2="1"><stop stop-color="#1d80ff" stop-opacity=".34"/><stop offset="1" stop-color="#1d80ff" stop-opacity=".04"/></linearGradient></defs>
@for($i=0;$i<=5;$i++)
<path d="M40 {{168-27*$i}}H382" stroke="#d7e0ef"/>
<text x="31" y="{{172-27*$i}}" text-anchor="end">{{$cap*$i/5}}</text>
@endfor
@if(count($points)>1)
<polygon points="40,168 {{implode(' ',$points)}} {{explode(',',last($points))[0]}},168" fill="url(#accent)"/>
<polyline points="{{implode(' ',$points)}}" fill="none" stroke="#0769ef" stroke-width="3" stroke-linejoin="round"/>
@endif
@foreach($series as $m=>$value)
@php $x=40+$step*$loop->index;$y=168-135*$value/$cap; @endphp
<text x="{{$x}}" y="191" text-anchor="middle">T{{$m}}</text>
@if($value!==null)
<circle cx="{{$x}}" cy="{{$y}}" r="4" stroke="#0769ef" stroke-width="2.5" fill="white"><title>Tháng {{$m}} · {{$value}} nhiệm vụ</title></circle>
@if($value || count($series)===3)
<rect x="{{$x-13}}" y="{{$y-27}}" width="26" height="17" rx="4" fill="#0769ef"/>
<text x="{{$x}}" y="{{$y-14}}" fill="white" text-anchor="middle">{{$value}}</text>
@endif
@endif
@endforeach
@if(!count($points))<text x="210" y="100" text-anchor="middle">Chưa đến kỳ báo cáo</text>@endif
</svg>
</section>
</div>
<div class="dispatch-row overview-bottom">
<section class="dispatch-box">
<div class="box-title"><h2><i class="bi bi-clipboard-data"></i>Danh sách báo cáo đã nộp</h2>
<a class="btn" href="{{route('monthly.index',['month'=>min(today()->format('Y-m'),$end)<$start?$start:min(today()->format('Y-m'),$end)])}}"><i class="bi bi-calendar3"></i> Báo cáo tháng</a>
</div>
<div class="dispatch-table">
<table><thead><tr><th>#</th><th>Tên báo cáo</th><th>Đơn vị</th><th>Kỳ báo cáo</th><th>Ngày nộp</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
<tbody>
@foreach($reports as $report)
<tr><td>{{$loop->iteration}}</td>
<td><a href="{{route('monthly.index',['month'=>$report->month])}}">{{$report->name}}</a></td>
<td>{{$report->unit}}</td>
<td>{{date('m/Y',strtotime($report->month.'-01'))}}</td>
<td>{{$report->submitted?date('d/m/Y',strtotime($report->submitted)):'—'}}</td>
<td><span class="{{$report->state==='approved'?'state-active':'state-late'}}">{{$report->label}}</span></td>
<td><a href="{{route('monthly.index',['month'=>$report->month])}}" title="Xem báo cáo"><i class="bi bi-eye"></i></a>
@if($report->state==='approved')<a href="{{route('monthly.index',['month'=>$report->month,'export'=>'docx'])}}" title="Tải bản Word đã duyệt"><i class="bi bi-download"></i></a>@endif
</td></tr>
@endforeach
</tbody></table>
</div>
@if(!$reports->count())<div class="dispatch-empty"><i class="bi bi-file-earmark-text"></i>{{$full?'Chưa có báo cáo đã nộp trong kỳ':'Chưa có báo cáo đã duyệt trong kỳ'}}</div>@endif
</section>
<section class="dispatch-box">
<h2><i class="bi bi-bullseye"></i>Tỷ lệ hoàn thành nhiệm vụ</h2>
@include('overview-ring',['groups'=>$completion,'colors'=>['#19b94a','#228aff','#ffc600']])
</section>
</div>
<details class="overview-help"><summary>Cách tính số liệu</summary>
<p>Thống kê nhiệm vụ theo hạn xử lý trong kỳ và trạng thái hiện tại. Biểu đồ đường đếm theo ngày duyệt hoàn thành, kể cả việc có hạn ở kỳ khác. Mức thay đổi so với cùng kỳ năm trước chỉ hiển thị khi có số gốc lớn hơn 0.</p>
<p>Mỗi chỉ tiêu dùng kết quả đã duyệt gần nhất trong kỳ. Chỉ tiêu đạt khi số đã xác nhận bằng hoặc vượt tổng mục tiêu. Dấu gạch ngang biểu thị chưa đủ dữ liệu xác nhận.</p>
<p>Bộ lọc đơn vị áp dụng theo đơn vị chủ trì nhiệm vụ và đơn vị nộp báo cáo. Báo cáo nộp lại trong một tháng chỉ tính một lần.</p>
</details>
</section>
