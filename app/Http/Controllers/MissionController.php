<?php

namespace App\Http\Controllers;

use App\Models\Record;
use App\Models\User;
use App\Services\MissionBoard;
use App\Services\MissionExport;
use App\Services\OfficeWorkspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class MissionController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['month' => 'sometimes|required|date_format:Y-m', 'export' => 'sometimes|in:docx,xlsx']);
        $workspace = new OfficeWorkspace($request->user());
        $board = MissionBoard::load($workspace, $request->input('month', today()->format('Y-m')));
        if ($request->has('export')) {
            return MissionExport::download($board, $request->input('export'));
        }
        $links = DB::table('mission_links')->whereIn('record_id', $workspace->records->keys())->get()->groupBy('mission_id');

        return view('office', $workspace->layout('missions', 'missions') + $board + compact('links'));
    }

    public function evidence(Request $request, int $result, int $version)
    {
        $row = DB::table('indicator_results')->find($result);
        abort_unless($row, 404);
        $metric = DB::table('indicators')->find($row->indicator_id);
        $this->mission($request, $metric->mission_id);
        $data = json_decode($row->history, true)[$version]['data'] ?? [];
        abort_unless(isset($data['path']), 404);

        return Storage::disk('local')->download($data['path'], $data['filename']);
    }

    private function mission(Request $request, int $id)
    {
        $mission = DB::table('missions')->find($id);
        abort_unless($mission, 404);
        if ($mission->record_id) {
            abort_unless(Record::findOrFail($mission->record_id)->visible($request->user()), 403);
        }

        return $mission;
    }

    private function check($condition, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages(['mission' => $message]);
        }
    }

    public function update(Request $request)
    {
        $request->validate(['month' => 'required|date_format:Y-m', 'op' => 'required|in:create,link,assign,metric,submit,approve,return,close,reopen']);
        $month = $request->month;
        $user = $request->user();
        $leader = Record::leader($user);
        $op = $request->op;
        DB::transaction(function () use ($request, $user, $leader, $op, $month) {
            $months = DB::table('report_months')->where('month', $month);
            DB::table('report_months')->insertOrIgnore(['month' => $month]);
            $period = $months->lockForUpdate()->first();
            if (! in_array($op, ['create', 'link', 'assign'])) {
                if (! in_array($op, ['close', 'reopen'])) {
                    $this->check(! DB::table('committee_reports')->where('month', $month)->whereIn('state', ['pending', 'approved'])->exists(), 'Báo cáo đã trình duyệt.');
                }
                $this->check((bool) $period->closed === ($op === 'reopen'), 'Kỳ đã khóa hoặc trạng thái vừa thay đổi.');
            }
            $event = ['by' => $user->id, 'at' => now()->toDateTimeString(), 'op' => $op];
            if (in_array($op, ['close', 'reopen'])) {
                abort_unless(Record::leader($user) && $user->role !== 'Trưởng phòng', 403);
                if ($op === 'reopen') {
                    $this->check(! DB::table('committee_reports')->where('month', $month)->whereIn('state', ['pending', 'approved'])->exists(), 'Cần trả lại hoặc mở lại báo cáo trước khi sửa số liệu.');
                    $event += $request->validate(['reason' => 'required|string|max:1000']);
                } else {
                    $count = MissionBoard::indicators($month)->count();
                    $this->check($count && MissionBoard::results($month)->where('state', 'approved')->count() === $count, 'Cần duyệt tất cả chỉ tiêu trong kỳ trước khi chốt.');
                }
                $log = json_decode($period->log ?? '[]', true);
                $log[] = $event;
                $months->update(['closed' => $op === 'close', 'log' => json_encode($log)]);

                return;
            }
            if ($op === 'link') {
                abort_unless($leader || Record::clerk($user), 403);
                $job = $this->mission($request, $request->integer('mission'));
                $record = Record::where('kind', 'in')->findOrFail($request->integer('record_id'));
                abort_unless($record->visible($user), 403);
                if ($job->record_id !== $record->id) {
                    DB::table('mission_links')->insertOrIgnore(['mission_id' => $job->id, 'record_id' => $record->id]);
                }

                return;
            }
            if ($op === 'create') {
                abort_unless($leader || Record::clerk($user), 403);
                $request->merge(['title' => is_string($request->title) ? str($request->title)->squish()->toString() : null]);
                $fields = $request->validate(['title' => 'required|string|max:255|unique:missions', 'record_id' => 'nullable|integer'], ['title.unique' => 'Nhiệm vụ đã có trong danh mục.']);
                if ($request->record_id) {
                    $record = Record::where('kind', 'in')->findOrFail($request->record_id);
                    abort_unless($record->visible($user), 403);
                }
                $fields += $request->validate(['origin' => 'sometimes|in:Trung ương,Tỉnh,Xã', 'sector' => ['sometimes', \Illuminate\Validation\Rule::in(config('committee.sectors'))]]);
                DB::table('missions')->insert($fields + ['registered' => now()]);

                return;
            }
            if (in_array($op, ['assign', 'metric'])) {
                abort_unless($leader, 403);
                DB::table('missions')->where('id', $request->integer('mission'))->lockForUpdate()->first();
                $job = $this->mission($request, $request->integer('mission'));
                if ($op === 'assign') {
                    abort_if($job->reviewer, 409);
                    $fields = $request->validate(['owner' => 'required|integer|exists:users,id|not_in:'.$user->id, 'due' => 'required|date_format:Y-m-d', 'product' => 'required|string|max:255'], ['owner.not_in' => 'Người chủ trì phải khác người duyệt.']);
                    $owner = User::findOrFail($fields['owner']);
                    abort_if($user->role === 'Trưởng phòng' && $user->department !== $owner->department, 403);
                    if ($job->record_id) {
                        $this->check(Record::findOrFail($job->record_id)->visible($owner), 'Người chủ trì chưa có quyền xem văn bản.');
                    }
                    DB::table('missions')->where('id', $job->id)->update($fields + ['unit' => $owner->department, 'reviewer' => $user->id]);
                } else {
                    abort_unless($job->reviewer === $user->id, 403);
                    if (is_string($request->name)) {
                        $request->merge(['name' => str($request->name)->squish()->toString()]);
                    }
                    $fields = $request->validate(['name' => 'required|string|max:255|unique:indicators', 'source' => 'required|string|max:255', 'measure' => 'required|string|max:50|not_regex:/%/'], ['name.unique' => 'Chỉ tiêu đã có nguồn và đơn vị phụ trách.', 'measure.not_regex' => 'Nhập đơn vị số lượng. Hệ thống sẽ tính phần trăm.']);
                    $this->check(! DB::table('report_months')->where('month', '>=', $month)->where('closed', true)->exists()
                        && ! DB::table('committee_reports')->where('month', '>=', $month)->where('state', 'pending')->exists(), 'Không thể thêm chỉ tiêu ảnh hưởng kỳ đã trình hoặc đã chốt.');
                    $fields += $request->validate(['frequency' => 'sometimes|in:month,quarter,year']);
                    DB::table('indicators')->insert($fields + ['mission_id' => $job->id, 'start' => $month]);
                }

                return;
            }
            $metric = MissionBoard::indicators($month)->find($request->integer('metric'));
            abort_unless($metric, 404);
            $job = $this->mission($request, $metric->mission_id);
            $key = ['indicator_id' => $metric->id, 'month' => $month];
            $row = DB::table('indicator_results')->where($key)->first();
            $history = json_decode($row->history ?? '[]', true);
            $data = json_decode($row->data ?? '[]', true);
            if ($op === 'submit') {
                abort_unless($job->owner === $user->id, 403);
                $this->check(($row->state ?? '') !== 'pending', 'Kết quả đang chờ duyệt.');
                $data = $this->submission($request, $month, $metric, $row);
                $state = 'pending';
            } else {
                abort_unless($leader && $job->reviewer === $user->id && ($row->state ?? '') === 'pending' && $data['author'] !== $user->id, 403);
                $this->check($request->integer('version') === count($history), 'Kết quả đã thay đổi. Vui lòng tải lại.');
                if ($op === 'return') {
                    $event += $request->validate(['reason' => 'required|string|max:1000']);
                }
                $state = $op === 'approve' ? 'approved' : 'returned';
            }
            $history[] = $event + ['data' => $data];
            DB::table('indicator_results')->updateOrInsert($key, ['state' => $state, 'data' => json_encode($data), 'history' => json_encode($history)]);
        });

        if ($op === 'create' && $request->has('draft')) {
            $id = $request->integer('record_id');
            $remaining = collect(session('drafts.'.$id, []))->forget($request->integer('draft'))->values()->all();

            return redirect()->route('work.index', ['record_id' => $id])->with('drafts.'.$id, $remaining)->with('ok', 'Đã tạo nhiệm vụ.');
        }
        if ($request->boolean('work')) {
            return back()->with('ok', 'Đã cập nhật nhiệm vụ.');
        }

        return redirect()->route('missions.index', ['month' => $month])->with('ok', 'Đã cập nhật nhiệm vụ và kỳ báo cáo.');
    }

    private function submission(Request $request, string $month, $metric, $row): array
    {
        $data = $request->validate([
            'result' => 'required|string|max:4000', 'quality' => 'required|in:confirmed,preliminary,missing',
            'amount' => 'nullable|required_unless:quality,missing|prohibited_if:quality,missing|numeric|min:0|max:999999999999',
            'total' => 'nullable|prohibited_if:quality,missing|numeric|gt:0|max:999999999999',
            'reason' => 'nullable|required_if:quality,missing|string|max:1000',
            'correction' => 'nullable|string|max:1000',
        ]);
        if (($row->state ?? '') === 'approved') {
            $this->check(filled($data['correction'] ?? null), 'Cần ghi lý do sửa số đã duyệt.');
        }
        $previous = MissionBoard::results(\Carbon\CarbonImmutable::parse($month.'-01')->subMonth()->format('Y-m'))->get($metric->id);
        if (($previous->state ?? '') === 'approved' && isset($previous->data['amount'],$data['amount'])) {
            $old = $previous->data['amount'];
            if ($data['amount'] < $old || $data['amount'] > $old * 1.2) {
                $this->check(filled($data['reason'] ?? null), 'Số giảm hoặc tăng trên 20% so với tháng trước. Cần giải trình.');
            }
        }
        $request->validate(['proof' => 'nullable|file|max:15360|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx']);
        if ($file = $request->file('proof')) {
            $data['path'] = $file->store('mission-proof', 'local');
            abort_unless($data['path'], 500);
            $data['filename'] = $file->getClientOriginalName();
        }

        return $data + ['author' => $request->user()->id];
    }
}
