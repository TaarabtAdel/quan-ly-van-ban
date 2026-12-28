@php
$tiles=[
'accounts'=>['people','Quản lý người dùng','Thêm, sửa, khóa tài khoản'],
'permissions'=>['shield-check','Phân quyền','Vai trò và quyền hạn'],
'catalog'=>['layers','Quản lý danh mục','Đơn vị, loại văn bản'],
'setup'=>['gear','Thiết lập hệ thống','Kỳ và biểu mẫu báo cáo'],
'backup'=>['database','Sao lưu và phục hồi','Hướng dẫn vận hành'],
'activity'=>['cloud-arrow-up','Nhật ký hệ thống','Hoạt động và truy cập'],
'release'=>['arrow-up-circle','Cập nhật phiên bản','Thông tin triển khai'],
'system'=>['info-circle','Thông tin hệ thống','Phiên bản và máy chủ']
];
$disk=$system['disk'];
@endphp
<section class="dispatch administration">
<div class="dispatch-heading"><i class="bi bi-gear"></i><div><h1>Quản trị hệ thống</h1><p>Quản lý người dùng, danh mục, phân quyền và các thiết lập hệ thống</p></div></div>
<div class="dispatch-totals">
@foreach([
['review','people',$users->count(),'Người dùng','accounts'],
['active','diagram-3',count($roles),'Vai trò','permissions'],
['late','database',$units->count()+count($types),'Đơn vị và loại VB','catalog'],
['all','card-list',$all->count(),'Văn bản',null],
['urgent','person-lock',$users->where('locked',true)->count(),'Tài khoản bị khóa','accounts']
] as [$tone,$icon,$number,$title,$target])
<a class="state-{{$tone}}" href="{{$target?'#'.$target:route('in.index')}}" @if($target) onclick="event.preventDefault();document.getElementById('{{$target}}').showModal()" @endif><i class="bi bi-{{$icon}}"></i><span><strong>{{$number}}</strong>{{$title}}</span></a>
@endforeach
</div>
<div class="dispatch-row admin-panels">
<section class="dispatch-box"><h2><i class="bi bi-grid"></i>Các chức năng quản trị</h2>
<div class="admin-tiles">
@foreach($tiles as $key=>[$icon,$title,$hint])
<button data-open="{{$key}}"><i class="bi bi-{{$icon}}"></i><b>{{$title}}</b><small>{{$hint}}</small></button>
@endforeach
</div></section>
<section class="dispatch-box"><h2><i class="bi bi-display"></i>Thông tin hệ thống</h2>
@php
$info=[
['database','Phiên bản','v'.$system['version']],
['server','Máy chủ',$system['server']],
['hdd','Cơ sở dữ liệu',$system['database']],
['device-hdd','Ổ đĩa đã dùng',$disk?$disk['used'].' / '.$disk['total'].' GiB ('.$disk['percent'].'%)':'Chưa xác định'],
['cloud-arrow-up','Lần sao lưu cuối','Chưa có thông tin'],
['shield-check','Thư mục lưu trữ',$system['writable']?'Có thể ghi':'Không thể ghi']
];
@endphp
@include('admin-info')
</section>
<section class="dispatch-box"><div class="box-title"><h2><i class="bi bi-list-ul"></i>Nhật ký hoạt động gần đây</h2><button data-open="activity">Xem tất cả ›</button></div>
@include('admin-log',['entries'=>$activities->take(5)])
</section>
<section class="dispatch-box"><h2><i class="bi bi-person"></i>Thống kê người dùng</h2>
@include('overview-ring',['ringLabel'=>'Người dùng','colors'=>['#0bb741','#1186ff','#ffcb05','#935af5','#ff6448']])
</section>
</div>
<datalist id="unitlist">@foreach($units as $unit)<option value="{{$unit->name}}"></option>@endforeach</datalist>
@foreach($tiles as $key=>[$icon,$title,$hint])
<dialog id="{{$key}}" aria-labelledby="title-{{$key}}">
<div class="box-title mb-3"><h2 id="title-{{$key}}"><i class="bi bi-{{$icon}}"></i>{{$title}}</h2><button aria-label="Đóng" onclick="this.closest('dialog').close()">×</button></div>
@if($key==='accounts')
@include('admin')
@elseif($key==='permissions')
@foreach($roles as $role=>$name)
<p><b>{{$name}}</b><br>{{['Quản trị'=>'Quản lý tài khoản, danh mục và cấu hình','Lãnh đạo'=>'Giao nhiệm vụ, chỉ đạo và phê duyệt','Văn thư'=>'Tiếp nhận và quản lý văn bản','Trưởng phòng'=>'Phân công công việc trong đơn vị','Nhân viên'=>'Cập nhật kết quả và minh chứng'][$role]??$role}}</p>
@endforeach
<button class="btn btn-primary" data-open="accounts">Gán vai trò cho người dùng</button>
@elseif(in_array($key,['catalog','setup']))
@include('committee-admin')
@elseif($key==='activity')
<p>Tối đa 100 hoạt động gần nhất</p>
@include('admin-log',['entries'=>$activities])
@elseif($key==='backup')
<p>Máy chủ chưa kết nối dịch vụ sao lưu tự động với màn quản trị.</p>
<p>Khi sao lưu, lưu cả cơ sở dữ liệu và các thư mục office, mission-proof, work-proof trong storage/app. Bảo quản khóa APP_KEY riêng.</p>
<p>Khi phục hồi, dùng dữ liệu và tệp cùng thời điểm. Kiểm tra đăng nhập và mở thử minh chứng trên môi trường thử nghiệm trước khi đưa vào sử dụng.</p>
@elseif($key==='release')
<p>Phiên bản hiện tại v{{$system['version']}}. Quản trị viên máy chủ thực hiện cập nhật theo tài liệu DOCKER.md của dự án.</p>
<p>Sao lưu dữ liệu trước khi triển khai và kiểm tra các chức năng sau cập nhật.</p>
@else
@include('admin-info')
<p class="mt-3">Dung lượng tính trên toàn bộ ổ đĩa chứa thư mục lưu trữ của ứng dụng.</p>
@endif
</dialog>
@endforeach
@if($errors->any())
<script>document.getElementById(@json($errors->hasAny(['unit','category'])?'catalog':(old('email') || old('id')?'accounts':'setup'))).showModal()</script>
@endif
</section>
