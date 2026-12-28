<!doctype html><html lang="vi"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Đăng nhập · Ban Chỉ đạo cấp xã</title><link rel="stylesheet" href="/bootstrap.min.css"><link rel="stylesheet" href="/icons/bootstrap-icons.min.css">
<style>
body{margin:0;min-height:100vh;min-height:100dvh;display:grid;place-items:center;padding:18px;color:#1b2036;background:radial-gradient(ellipse at 95% 95%,#dff2ff,transparent 54%),radial-gradient(ellipse at 0 0,#e7e3ff,transparent 60%),#f8f8fd;font:14px/1.5 "Segoe UI",Arial,sans-serif}
main{width:min(100%,404px);padding:36px 30px 24px;border:1px solid #fff;background:white;border-radius:19px;box-shadow:0 18px 60px #352c711a;text-align:center}
.logo{display:inline-grid;place-items:center;width:52px;height:52px;background:#6049df;color:white;border-radius:15px;font-size:25px;box-shadow:0 5px 14px #5747cc30}
h1{font-size:22px;font-weight:700;letter-spacing:-.4px;margin:18px 0 6px}
p,small{color:#73798b}p{margin:0 0 24px}
label{display:flex;align-items:center;border-radius:10px;gap:11px;border:1px solid #e1e3ef;padding:12px 14px;margin:14px 0;color:#858ba1}
label:focus-within{border-color:#7765f1;box-shadow:0 0 0 3px #f1eeff}
input{color:#22263a;min-width:0;flex:1;border:none;outline:none}
button{border:none;background:none;color:inherit;padding:0}
button[type=submit]{width:100%;border-radius:10px;color:white;background:#6049df;padding:13px;font-weight:600;box-shadow:0 4px 10px #6147db27;margin:6px 0 26px}
button[type=submit]:hover{background:#5039c8}
</style>
<body><main><i class="logo bi bi-bank"></i>
<h1>Ban Chỉ đạo cấp xã</h1><p>Đăng nhập để tiếp tục làm việc</p>
<form method="post">@csrf
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<label><i class="bi bi-person"></i><input required id="email" name="email" value="{{old('email')}}" placeholder="Tài khoản hoặc email" aria-label="Tài khoản" autocomplete="username" autofocus></label>
<label><i class="bi bi-lock"></i><input required id="password" name="password" type="password" placeholder="Mật khẩu" aria-label="Mật khẩu" autocomplete="current-password">
<button type="button" aria-label="Hiện mật khẩu" onclick="const p=document.getElementById('password');p.type=p.type==='text'?'password':'text';this.setAttribute('aria-label',p.type==='text'?'Ẩn mật khẩu':'Hiện mật khẩu');this.firstElementChild.className=p.type==='text'?'bi bi-eye-slash':'bi bi-eye'"><i class="bi bi-eye"></i></button></label>
<button type="submit"><i class="bi bi-box-arrow-in-right"></i> Đăng nhập</button>
</form><small>Hệ thống nội bộ · Phiên bản 1.0</small></main></body></html>
