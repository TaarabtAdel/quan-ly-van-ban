<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveUserRequest;
use App\Models\User;
use App\Services\AdminDashboard;
use App\Services\OfficeWorkspace;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class UserController extends Controller
{
    public function index(Request $request, ?string $section=null): View
    {
        abort_unless($request->user()->role === 'Quản trị', 404);

        if (! config('committee.enabled')) {
            abort_if($section,404);
            return $this->page($request, 'users');
        }
        $workspace = new OfficeWorkspace($request->user());

        $data=['section'=>$section,'roles'=>config('committee.roles')];
        if(in_array($section,['accounts','catalog','permissions'],true)){
            $data['units']=DB::table('committee_units')->orderBy('name')->get();
            $data['catalog']=\App\Services\DirectiveRegister::catalog();
            if($section==='accounts' && $request->has('edit')){
                $data['person']=$request->edit==='new'?new User:User::findOrFail($request->integer('edit'));
            }
        }elseif($section==='setup'){
            $data['settings']=\App\Services\CommitteeReport::settings();
        }elseif($section!=='backup'){
            $data+=AdminDashboard::data($workspace);
        }
        return view('office',$workspace->layout('users','admin-dashboard')+$data);
    }

    public function role(Request $request, User $account):RedirectResponse
    {
        abort_unless($request->user()->role==='Quản trị' && !$request->user()->is($account),403);
        $request->validate(['role'=>['required',\Illuminate\Validation\Rule::in(\App\Models\Record::ROLES)]]);
        $account->role=$request->role;
        $account->save();
        AdminDashboard::log($request->user(),'Đổi vai trò',$account->name.' · '.$account->role);
        return back()->with('ok','Đã lưu vai trò.');
    }

    public function destroy(Request $request, User $account):RedirectResponse
    {
        abort_unless($request->user()->role==='Quản trị' && !$request->user()->is($account),403);
        DB::transaction(function()use($account,$request){
            $row=User::lockForUpdate()->findOrFail($account->id);
            $linked=['admin_activity'=>['actor'],'committee_reports'=>['author'],'steps'=>['actor'],'missions'=>['head','owner','reviewer'],'records'=>['author','owner','reviewer']];
            foreach($linked as $table=>$fields){
                $query=DB::table($table);
                foreach($fields as $field) $query->orWhere($field,$row->id);
                if($table==='records') $query->orWhereJsonContains('people',$row->id)->orWhereJsonContains('people',(string)$row->id);
                if($query->exists()){
                    throw \Illuminate\Validation\ValidationException::withMessages(['account'=>'Tài khoản đã có hoạt động hoặc hồ sơ liên quan. Hãy khóa tài khoản để giữ lịch sử.']);
                }
            }
            $row->delete();
            AdminDashboard::log($request->user(),'Xóa tài khoản',$row->name);
        });
        return back()->with('ok','Đã xóa tài khoản.');
    }

    public function unit(Request $request,int $unit):RedirectResponse
    {
        abort_unless($request->user()->role==='Quản trị',403);
        DB::transaction(function()use($request,$unit){
            $query=DB::table('committee_units')->where('id',$unit);
            $old=$query->lockForUpdate()->value('name');
            abort_if($old===null,404);
            $deleting=$request->isMethod('delete');
            $members=User::where('department',$old);
            if(DB::table('missions')->where('unit',$old)->exists() || ($deleting && $members->exists())){
                throw \Illuminate\Validation\ValidationException::withMessages(['unit'=>'Đơn vị đang được sử dụng. Hãy kiểm tra nhiệm vụ và tài khoản liên quan.']);
            }
            if($deleting){
                $query->delete();
            }else{
                $request->validate(['name'=>['required','string','max:60',\Illuminate\Validation\Rule::unique('committee_units','name')->ignore($unit)]]);
                $query->update(['name'=>$request->name]);
                $members->update(['department'=>$request->name]);
            }
            AdminDashboard::log($request->user(),$deleting?'Xóa đơn vị':'Đổi tên đơn vị',$deleting?$old:$old.' → '.$request->name);
        });
        return back()->with('ok','Đã cập nhật danh mục.');
    }

    public function lock(Request $request, User $account): RedirectResponse
    {
        abort_unless($request->user()->role === 'Quản trị' && ! $request->user()->is($account), 403);
        $request->validate(['locked' => 'required|boolean']);
        DB::transaction(function () use ($request, $account) {
            $row = User::lockForUpdate()->findOrFail($account->id);
            $locked = $request->boolean('locked');
            if ((bool) $row->locked === $locked) {
                return;
            }
            $row->locked = $locked;
            $row->access_version++;
            $row->remember_token = null;
            $row->save();
            AdminDashboard::log($request->user(), $locked ? 'Khóa tài khoản' : 'Mở khóa tài khoản', $row->name);
        });

        return back()->with('ok', 'Đã cập nhật trạng thái tài khoản.');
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
        $action = ! $account->exists ? 'Thêm người dùng' : ($account->role !== ($data['role'] ?? $account->role) ? 'Đổi vai trò' : 'Cập nhật tài khoản');
        $account->forceFill($data)->save();
        AdminDashboard::log($request->user(), $action, $account->name.' · '.$account->role);
        if (config('committee.enabled') && filled($account->department)) {
            \Illuminate\Support\Facades\DB::table('committee_units')->insertOrIgnore(['name' => $account->department]);
        }

        if($request->user()->role==='Quản trị' && $request->input('source')==='accounts'){
            return redirect()->route('users.section','accounts')->with('ok','Đã lưu tài khoản.');
        }
        return back()->with('ok', 'Đã lưu tài khoản.');
    }
}
