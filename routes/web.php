<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::view('/login', 'login')->name('login');
Route::post('/login', function (Request $r) {
    $r->validate(['email' => 'required|string', 'password' => 'required|string']);
    $email = str_contains($r->email, '@') ? $r->email : $r->email.'@example.test';
    if (! Auth::attempt(['email' => $email, 'password' => $r->password])) {
        return back()->withErrors('Tên đăng nhập hoặc mật khẩu không đúng.');
    }
    $r->session()->regenerate();

    return redirect()->intended('/');
})->middleware('throttle:10,1');
Route::post('/logout', function (Request $r) {
    Auth::logout();
    $r->session()->invalidate();
    $r->session()->regenerateToken();

    return redirect('/login');
});
Route::middleware('auth')->group(function () {
    Route::get('/file/{record}/{index}', [\App\Models\Attachments::class, 'open'])->whereNumber('index');
    Route::post('/create/{kind}', function (Request $r, $kind) {
        $d = DB::transaction(fn () => \App\Models\Workflow::create($r, $kind));

        return redirect("/$kind?id=$d->id")->with('ok', 'Đã lưu thành công.');
    });
    Route::post('/step/{id}/{action}', function (Request $r, $id, $action) {
        $d = DB::transaction(fn () => \App\Models\Workflow::change($r, $id, $action));

        return redirect("/$d->kind".($d->visible($r->user()) ? "?id=$id" : ''))->with('ok', 'Đã cập nhật quy trình.');
    })->whereNumber('id');
    Route::post('/account', [\App\Http\Controllers\OfficeController::class, 'user']);
    Route::get('/{page?}', [\App\Http\Controllers\OfficeController::class, 'index']);
});
