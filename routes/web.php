<?php
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
Route::view('/login','login')->name('login');
Route::post('/login',function(Request $r){
 $r->validate(['email'=>'required|string','password'=>'required|string']);
 $email=str_contains($r->email,'@')?$r->email:$r->email.'@example.test';
 if(!Auth::attempt(['email'=>$email,'password'=>$r->password]))return back()->withErrors('Tên đăng nhập hoặc mật khẩu không đúng.');
 $r->session()->regenerate();
 return redirect()->intended('/');
})->middleware('throttle:10,1');
Route::post('/logout',function(Request $r){
 Auth::logout(); $r->session()->invalidate(); $r->session()->regenerateToken(); return redirect('/login');
});
Route::get('/',fn()=>auth()->user()->name)->middleware('auth');