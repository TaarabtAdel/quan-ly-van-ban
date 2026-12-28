<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Record extends Model
{
    protected $guarded = [];

    protected $casts = ['received_on' => 'date', 'details' => 'array', 'files' => 'array', 'reads' => 'array', 'people' => 'array', 'due' => 'date', 'finished' => 'datetime', 'secret' => 'boolean'];

    public const TYPES = ['in' => 'Văn bản đến', 'out' => 'Văn bản đi', 'internal' => 'Văn bản nội bộ', 'folder' => 'Hồ sơ lưu trữ', 'loan' => 'Mượn trả hồ sơ', 'form' => 'Biểu mẫu'];

    public const OUTGOING_TYPES = [
        'CV' => 'Công văn', 'TB' => 'Thông báo', 'QD' => 'Quyết định',
        'GM' => 'Giấy mời', 'BC' => 'Báo cáo', 'KH' => 'Kế hoạch',
    ];

    public const ROLES = ['Quản trị', 'Lãnh đạo', 'Trưởng phòng', 'Văn thư', 'Nhân viên'];

    public const FLOW = ['in' => ['Chờ bút phê', 'Đang xử lý', 'Chờ duyệt kết quả', 'Hoàn thành', 'Đã lưu hồ sơ'], 'out' => ['Dự thảo', 'Chờ duyệt', 'Chờ cấp số', 'Đã phát hành', 'Đã lưu hồ sơ']];

    public static function clerk($u)
    {
        return in_array($u->role, ['Quản trị', 'Văn thư']);
    }

    public static function leader($u)
    {
        return in_array($u->role, ['Quản trị', 'Lãnh đạo', 'Trưởng phòng']);
    }

    public static function canCreate($kind, $u)
    {
        return in_array($kind, ['out', 'internal', 'loan']) || self::clerk($u);
    }

    public function visible($u)
    {
        if (config('committee.enabled') && $this->secret) {
            return false;
        }
        if (in_array($u->id, [$this->author, $this->owner, $this->reviewer], true) || in_array($u->id, $this->people, true)) {
            return true;
        }
        if ($this->status === 'Chờ cấp số' && self::clerk($u)) {
            return true;
        }
        if ($this->secret || $this->kind === 'internal') {
            return false;
        }
        if ($this->kind === 'loan') {
            return self::clerk($u);
        }
        if (in_array($this->status, ['Dự thảo', 'Chờ duyệt'])) {
            return $u->role === 'Quản trị';
        }

        return true;
    }

    public function pending($u)
    {
        if (! $this->visible($u)) {
            return false;
        }

        return match ($this->status) {
            'Chờ duyệt kết quả' => $this->reviewer === $u->id && $this->owner !== $u->id,
            'Chờ bút phê','Chờ duyệt' => $this->reviewer === $u->id,
            'Đang xử lý' => $this->owner === $u->id || in_array($u->id, $this->people),
            'Dự thảo','Đang mượn' => $this->author === $u->id,
            'Chờ cấp số','Chờ mượn' => self::clerk($u),
            'Đã gửi' => in_array($u->id, $this->people) && ! isset($this->reads[$u->id]),
            default => false
        };
    }

    public function urgency()
    {
        if (! $this->due || $this->finished) {
            return '';
        }

        return $this->due->lt(today()) ? 'danger' : ($this->due->lte(today()->addDays(3)) ? 'warning' : 'success');
    }

    public function incomingNumber(): string
    {
        $code = (string) $this->code;
        if (preg_match('~^(?:MAU-DEN-)?([0-9]+)(?:/|$)~', $code, $matches)) {
            return (string) (int) $matches[1];
        }

        return $code;
    }

    public function deadlineLabel(): ?string
    {
        if (! $this->due || $this->finished) {
            return null;
        }

        $days = today()->diffInDays($this->due, false);

        return match (true) {
            $days < 0 => 'Quá '.abs($days).' ngày',
            $days === 0 => 'Đến hạn hôm nay',
            default => 'Còn '.$days.' ngày',
        };
    }

    public function label()
    {
        return $this->symbol ?: ($this->code ?: 'Chưa cấp số');
    }

    public function registerDate(): \Illuminate\Support\Carbon
    {
        return $this->received_on ?? $this->created_at;
    }

    public static function number(string $prefix, ?int $year = null): string
    {
        $year ??= now()->year;
        $scope = "$prefix/$year";
        $q = DB::table('serials');
        $q->insertOrIgnore(['scope' => $scope, 'number' => 0]);
        $q->where('scope', $scope)->increment('number');

        return sprintf('%03d/%s-%s', $q->lockForUpdate()->value('number'), $prefix, $year);
    }

    public function logStep($action, $note = null)
    {
        DB::table('steps')->insert(['record_id' => $this->id, 'actor' => auth()->id() ?: $this->author, 'action' => $action, 'note' => $note, 'snapshot' => $this->toJson(), 'created_at' => now()]);
    }
}
