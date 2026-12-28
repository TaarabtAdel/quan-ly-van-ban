@if($page==='help')
<section class="panel"><h5>Hướng dẫn sử dụng</h5>
@foreach(['Văn bản đến'=>'Văn thư vào sổ và chọn người duyệt. Lãnh đạo mở Việc của tôi, chọn Bút phê, giao xử lý. Người chủ trì gửi báo cáo để duyệt kết quả. Văn thư có thể lưu hồ sơ sau khi hoàn thành.','Văn bản đi'=>'Tạo dự thảo, trình lãnh đạo khác duyệt. Có thể thu hồi trước khi duyệt. Văn thư cấp số sau khi duyệt.','Văn bản nội bộ'=>'Chọn người nhận khi gửi. Mở văn bản để xem ai đã đọc và thời gian đọc.','Hồ sơ lưu trữ'=>'Tạo hồ sơ và nhập vị trí cất giữ. Trong văn bản đã hoàn thành chọn Lưu hồ sơ. Mở hồ sơ để xem văn bản hoặc xin mượn. Văn thư duyệt và xác nhận khi nhận lại.','Tìm kiếm và hạn'=>'Nhấn Ctrl K để tìm. Màu đỏ cho biết đã quá hạn, vàng là còn tối đa 3 ngày, xanh là còn trên 3 ngày.','Quyền xem'=>'Văn bản mật chỉ hiện với người tạo, người duyệt và người được giao, cùng văn thư khi chờ cấp số. Liên kết bên ngoài có quyền truy cập riêng.','Tệp và báo cáo'=>'Tệp PDF và ảnh hỗ trợ xem trực tiếp. Chọn Xuất Excel để tải dữ liệu đang lọc. Vào Báo cáo để in khổ A4 hoặc lưu PDF.'] as $title=>$info)<details open><summary><strong>{{$title}}</strong></summary><p class="mt-2">{{$info}}</p></details>@endforeach</section>
@else
<section class="panel"><h5>{{$page==='settings'?'Tài khoản của tôi':'Tài khoản và phòng ban'}}</h5>
@foreach($page==='settings'?[$u]:$users->values()->push(new App\Models\User) as $person)
<details @if($page==='settings'||!$person->exists) open @endif><summary><strong>{{$person->name??'＋ Thêm tài khoản'}}</strong> {{$person->locked?"(Đã khóa)":""}} · {{config('committee.roles')[$person->role]??$person->role}} · {{$person->department}}</summary>
<form method="post" action="{{ route('users.save') }}" class="mt-3">@csrf<input type="hidden" name="id" value="{{$person->id}}"><div class="fields">
<label>Họ và tên<input required name="name" value="{{$person->name}}"></label><label>Email đăng nhập<input required name="email" type="email" value="{{$person->email}}"></label>
@if($u->role==='Quản trị')<label>Phòng ban<input list="unitlist" name="department" required value="{{$person->department}}"></label><label>Vai trò<select name="role">@foreach(App\Models\Record::ROLES as $role)<option value="{{$role}}" @selected($person->role===$role)>{{config("committee.roles")[$role]??$role}}</option>@endforeach</select></label>@endif
<label>Mật khẩu mới {{$person->exists?'(để trống nếu giữ nguyên)':''}}<input name="password" type="password" minlength="8" autocomplete="new-password" @required(!$person->exists)></label>
</div><button class="btn btn-primary mt-3">Lưu tài khoản</button></form>
@if($part==='admin-dashboard' && $person->exists && !$u->is($person))
<form method="post" action="{{route('users.lock',$person)}}" onsubmit="return confirm('Xác nhận thay đổi trạng thái tài khoản?')">@csrf @method('PUT')
<button class="btn btn-outline-danger mt-2" name="locked" value="{{$person->locked?0:1}}">{{$person->locked?'Mở khóa':'Khóa tài khoản'}}</button></form>
@endif
</details>
@endforeach</section>
@endif
