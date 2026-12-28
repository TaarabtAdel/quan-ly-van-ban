@if($key==='catalog')
@foreach($units as $unit)<p>DV-{{$unit->id}} · {{$unit->name}}</p>@endforeach
<form method="post" action="{{route('committee.configure')}}">@csrf<input required name="unit" placeholder="Tên đơn vị"><button class="btn btn-primary">Thêm đơn vị</button></form>
<h5 class="mt-4">Loại văn bản</h5>
<form method="post" action="{{route('in.categories')}}">@csrf
<input required name="category" maxlength="80" placeholder="Tên loại văn bản"><button class="btn btn-primary" name="operation" value="add">Thêm loại</button></form>
@foreach($types as $type)
<form class="d-flex justify-content-between border-bottom py-1" method="post" action="{{route('in.categories')}}">@csrf
<input type="hidden" name="category" value="{{$type}}">{{$type}}<button class="btn btn-sm" name="operation" value="hide">Ẩn</button></form>
@endforeach
@else
<h5>Cấu hình mẫu và hạn báo cáo</h5>
<form method="post" action="{{route('committee.configure')}}">@csrf
<div class="fields"><label>Tên Ban Chỉ đạo<input name="name" required value="{{$settings['name']}}"></label>
@foreach(['start'=>'Ngày bắt đầu tháng trước','end'=>'Ngày kết thúc tháng này','due'=>'Ngày gửi','lead'=>'Số ngày xác nhận trước hạn'] as $k=>$label)
<label>{{$label}}<input name="{{$k}}" type="number" min="{{$k==='lead'?0:1}}" max="28" required value="{{$settings[$k]}}"></label>
@endforeach</div>
<p>Nhập tên các cột cách nhau bằng dấu | để kiểm tra số cột khi nhập. Ba bảng tự tính có cấu trúc cố định.</p>
<div class="fields">@foreach(App\Services\CommitteeReport::tables() as $k=>$name)
@continue(in_array($k,['1_1','1_2','5_1']))
<label>{{$name}}<input name="columns[{{$k}}]" value="{{$settings['columns'][$k]??''}}"></label>
@endforeach</div><button class="btn btn-primary">Lưu cấu hình</button></form>

@endif
