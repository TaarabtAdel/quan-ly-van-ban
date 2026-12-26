<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveUserRequest;
use App\Services\OfficeWorkspace;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class UserController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->role === 'Quản trị', 404);

        return $this->page($request, 'users');
    }

    public function settings(Request $request): View
    {
        return $this->page($request, 'settings');
    }

    public function help(Request $request): View
    {
        return $this->page($request, 'help');
    }

    private function page(Request $request, string $page): View
    {
        $workspace = new OfficeWorkspace($request->user());

        return view('office', $workspace->layout($page, 'admin'));
    }

    public function save(SaveUserRequest $request): RedirectResponse
    {
        $account = $request->account();
        $data = $request->validated();
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $account->forceFill($data)->save();

        return back()->with('ok', 'Đã lưu tài khoản.');
    }
}
