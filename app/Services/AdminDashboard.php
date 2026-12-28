<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class AdminDashboard
{
    public static function log(User $actor, string $action, string $detail): void
    {
        DB::table('admin_activity')->insert(['actor' => $actor->id, 'action' => $action, 'detail' => mb_substr($detail, 0, 255), 'created_at' => now()]);
    }

    public static function data(OfficeWorkspace $workspace): array
    {
        $roles = config('committee.roles');
        $groups = $workspace->users->countBy(fn ($u) => $roles[$u->role] ?? $u->role)->sortDesc()->all();
        $units = DB::table('committee_units')->orderBy('name')->get();
        $types = DirectiveRegister::catalog();
        $settings = CommitteeReport::settings();
        $db = DB::connection();
        $driver = match ($db->getDriverName()) {
            'mysql' => 'MySQL','sqlite' => 'SQLite',default => $db->getDriverName(),
        };
        $version = $db->selectOne($driver === 'SQLite' ? 'select sqlite_version() as v' : 'select version() as v')->v;
        $size = disk_total_space(storage_path());
        $free = disk_free_space(storage_path());
        $disk = $size && $free !== false ? [
            'used' => round(($size - $free) / 1073741824, 1), 'total' => round($size / 1073741824, 1),
            'percent' => round(100 * ($size - $free) / $size, 1),
        ] : null;
        $system = ['server' => parse_url(config('app.url'), PHP_URL_HOST) ?: 'Nội bộ', 'database' => $driver.' '.$version, 'disk' => $disk, 'writable' => is_writable(storage_path('app')), 'version' => config('committee.version', '1.0')];
        $activities = DB::table('admin_activity')->latest('id')->limit(100)->get()->map(fn ($a) => [$a->created_at, $a->actor, $a->action, $a->detail]);
        foreach (DB::table('steps')->whereIn('record_id', $workspace->records->keys())->latest('id')->limit(100)->get() as $step) {
            $doc = $workspace->records[$step->record_id];
            $activities->push([$step->created_at, $step->actor, $step->action, $doc->symbol ?: $doc->title]);
        }
        $labels = ['delegate' => 'Giao phòng', 'allocate' => 'Phân công', 'progress' => 'Cập nhật tiến độ', 'send' => 'Trình kết quả', 'finish' => 'Duyệt nhiệm vụ', 'redo' => 'Yêu cầu làm lại', 'direct' => 'Ghi chỉ đạo', 'ack' => 'Nhận chỉ đạo', 'submit' => 'Trình duyệt', 'return' => 'Trả lại', 'approve' => 'Phê duyệt', 'close' => 'Chốt kỳ', 'reopen' => 'Mở kỳ', 'save' => 'Lưu nháp'];
        $visible = WorkBoard::visible($workspace->records);
        $metrics = DB::table('indicators')->whereIn('mission_id', $visible->keys())->pluck('name', 'id');
        foreach (['missions' => 'events', 'committee_reports' => 'history', 'indicator_results' => 'history', 'report_months' => 'log'] as $table => $column) {
            $query = DB::table($table)->whereNotNull($column);
            if ($table === 'missions') {
                $query->whereIn('id', $visible->keys());
            }
            if ($table === 'indicator_results') {
                $query->whereIn('indicator_id', $metrics->keys());
            }
            foreach ($query->cursor() as $row) {
                $detail = match ($table) {
                    'missions' => $row->title,
                    'indicator_results' => $metrics[$row->indicator_id].' · '.$row->month,
                    'committee_reports' => 'Báo cáo tháng '.$row->month,
                    default => 'Kỳ '.$row->month
                };
                foreach (json_decode($row->$column, true) as $entry) {
                    $op = $entry['action'] ?? $entry['op'];
                    $activities->push([$entry['at'], $entry['by'], $labels[$op] ?? $op, $detail]);
                }
            }
        }
        $activities = $activities->sortByDesc(0)->take(100)->values();

        return compact('roles', 'groups', 'units', 'types', 'settings', 'system', 'activities');
    }
}
