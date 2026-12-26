<div class="report"><section class="panel no-print"><h5>Kỳ báo cáo</h5><div class="d-flex flex-wrap mb-3">
@foreach(['Tất cả'=>[$all->min(fn($record) => $record->registerDate())?:today(),today()],'Hôm nay'=>[today(),today()],'Tháng này'=>[today()->startOfMonth(),today()],'Tháng trước'=>[today()->subMonthNoOverflow()->startOfMonth(),today()->startOfMonth()->subDay()],'Quý này'=>[today()->startOfQuarter(),today()],'Năm nay'=>[today()->startOfYear(),today()]] as $title=>[$a,$b])
<a class="btn mb-1 mr-1" href="{{ route('reports.index', ['from' => $a->toDateString(), 'to' => $b->toDateString()]) }}">{{$title}}</a>@endforeach</div>
<form><label>Từ ngày<input class="form-control" type="date" name="from" value="{{$from}}"></label>
<label>Đến ngày<input class="form-control" type="date" name="to" value="{{$to}}"></label><button class="btn btn-block mb-3">Xem báo cáo</button></form><h5>Tổng hợp nhanh</h5>
@foreach($stats as $label=>$value)<div class="mb-2"><b class="float-right">{{$value}}</b>{{$label}}</div>@endforeach<hr>
<button class="btn btn-primary" onclick="print()"><i class="bi bi-printer"></i> In / Lưu PDF</button> <a class="btn" href="{{request()->fullUrlWithQuery(['excel'=>1])}}">Xuất Excel</a></section>
<div class="panel paper"><div class="float-right text-right">Ngày lập: {{today()->format('d/m/Y')}}<small>Người lập: {{$u->name}}</small></div><strong>CÔNG TY CỔ PHẦN MINH AN</strong><small>Sổ văn thư · Hành chính</small><hr>
<h4 class="text-center font-weight-bold mt-4">Báo cáo công tác văn thư, lưu trữ</h4><p class="text-muted text-center mb-4">Kỳ báo cáo {{date('d/m/Y',strtotime($from))}} – {{date('d/m/Y',strtotime($to))}}</p>
<h5 class="text-primary">1. Nhận xét chung</h5><p>{{$remark}}</p>
<h5 class="text-primary">2. Số liệu tổng hợp</h5><table class="table table-sm"><thead><tr><th>Chỉ tiêu</th><th class="text-right">Kỳ này</th></tr></thead><tbody>@foreach($stats as $label=>$value)<tr><td>{{$label}}</td><td class="text-right">{{$value}}</td></tr>@endforeach</tbody></table>
<div class="grid mt-4">@include('charts')</div><p class="text-right mt-4 mr-5"><strong>Người lập báo cáo</strong><br><br><br>{{$u->name}}</p></div></div>
