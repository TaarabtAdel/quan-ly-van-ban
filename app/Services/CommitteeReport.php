<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class CommitteeReport
{
    public static function settings(): array
    {
        return json_decode(DB::table('committee_settings')->where('id', 1)->value('settings') ?? '{}', true) + [
            'start' => 24, 'end' => 25, 'due' => 26, 'lead' => 2, 'name' => 'Ban Chỉ đạo cấp xã', 'columns' => [],
        ];
    }

    public static function period(string $month): array
    {
        $settings = self::settings();
        $date = CarbonImmutable::parse($month.'-01');
        $due = $date->day($settings['due']);

        return ['from' => $date->subMonth()->day($settings['start'])->toDateString(), 'to' => $date->day($settings['end'])->toDateString(), 'due' => $due->toDateString(), 'confirm' => $due->subDays($settings['lead'])->toDateString()];
    }

    public static function tables(): array
    {
        $tables = [];
        foreach (config('committee.counts') as $i => $n) {
            for ($j = 1; $j <= $n; $j++) {
                $key = ($i + 1).'_'.$j;
                $tables[$key] = str_replace('_', '.', $key).' · '.match ($key) {
                    '1_1' => 'Số lượng nhiệm vụ','1_2' => 'Kết quả và nhiệm vụ quá hạn','1_3' => 'Thể chế','1_4' => 'Phản ánh, kiến nghị',
                    '2_1' => 'Dịch vụ công','2_2' => 'Đề án 06','3_1' => 'Dữ liệu chuyên ngành','3_2' => 'Hạ tầng','3_3' => 'An toàn thông tin',
                    '4_1' => 'Khoa học','4_2' => 'Công nghệ','4_3' => 'Đổi mới sáng tạo','5_1' => 'Dự toán và giải ngân','5_2' => 'Nguồn kinh phí',
                    '6_1' => 'Kết quả cấp xã','6_2' => 'Nhân lực','7_1' => 'Điểm nghẽn','7_2' => 'Kiến nghị','7_3' => 'Đối chiếu cam kết',
                };
            }
        }

        return $tables;
    }

    public static function build(OfficeWorkspace $workspace, string $month, array $fields): array
    {
        $settings = self::settings();
        $period = self::period($month);
        $from = $period['from'];
        $to = $period['to'];
        $cut = min(today()->toDateString(), $to);
        $board = MissionBoard::load($workspace, $month);
        $jobs = $board['missions']->filter(fn ($m) => ! $m->registered || substr($m->registered, 0, 10) <= $cut);
        $open = $jobs->filter(fn ($m) => ! $m->completed_at || substr($m->completed_at, 0, 10) > $cut);
        $done = $jobs->diffKeys($open)->filter(fn ($m) => substr($m->completed_at, 0, 10) >= $from);
        $late = $open->filter(fn ($m) => $m->due && $m->due < $cut);
        $missing = [];
        $title = $settings['name'].' · Báo cáo tháng '.$month;
        $rows = [[$title], ['Kỳ', $from, $to, 'Xác nhận', $period['confirm'], 'Hạn gửi', $period['due']]];
        foreach (config('committee.sections') as $i => $label) {
            $text = $fields['s'.$i] ?? '';
            if (blank($text)) {
                $missing[] = 'Mục '.($i + 1);
            }
            $rows[] = [($i + 1).'. '.$label, $text];
        }
        $rows[] = ['Chỉ tiêu', 'Nguồn', 'Đơn vị tính', 'Kỳ trước', 'Kỳ này', 'Trạng thái', 'Kết quả', 'Giải trình'];
        foreach ($board['metrics'] as $metric) {
            $entry = $board['approved']->get($metric->id);
            if (! $entry) {
                $missing[] = 'CT-'.$metric->id.' '.$metric->name.' · '.$board['missions'][$metric->mission_id]->unit;

                continue;
            }
            $data = $entry->data;
            $previous = $board['previous']->get($metric->id);
            $rows[] = ['CT-'.$metric->id.' '.$metric->name, $metric->source, $metric->measure, $previous ? MissionBoard::value($previous->data) : '—', MissionBoard::value($data), ['confirmed' => 'Đã xác nhận', 'preliminary' => 'Sơ bộ', 'missing' => 'Chưa có số liệu'][$data['quality']], $data['result'], $data['reason'] ?? ''];
        }
        $tables = self::tables();
        foreach ($tables as $key => $label) {
            $rows[] = ['Bảng '.$label];
            if ($key === '1_1') {
                $rows[] = ['Nội dung', 'Trung ương', 'Tỉnh', 'Xã', 'Tổng'];
                foreach (['Đang theo dõi' => $jobs->whereNotNull('due'), 'Đến hạn trong kỳ' => $jobs->whereBetween('due', [$from, $to]), 'Xong trong kỳ' => $done, 'Xong đúng hạn' => $done->filter(fn ($m) => substr($m->completed_at, 0, 10) <= $m->due), 'Quá hạn' => $late, 'Tồn quá hạn từ kỳ trước' => $late->where('due', '<', $from)] as $name => $list) {
                    $rows[] = [$name, $list->where('origin', 'Trung ương')->count(), $list->where('origin', 'Tỉnh')->count(), $list->where('origin', 'Xã')->count(), $list->count()];
                }
                foreach ($open as $m) {
                    if (! $m->due || ! $m->unit) {
                        $missing[] = 'NV-'.$m->id.' chưa giao đủ thông tin';
                    }
                }

                continue;
            }
            if ($key === '1_2') {
                $rows[] = ['Nhiệm vụ', 'Đơn vị', 'Hạn', 'Kết quả', 'Sản phẩm / lý do'];
                foreach ($done->union($late) as $m) {
                    $events = collect(json_decode($m->events ?? '[]', true))->filter(fn ($e) => substr($e['at'], 0, 10) <= $cut);
                    $reason = $events->filter(fn ($e) => filled($e['delay'] ?? null))->last()['delay'] ?? '';
                    if ($late->has($m->id) && ! $reason) {
                        $missing[] = 'NV-'.$m->id.' thiếu lý do chậm';
                    }
                    $rows[] = ['NV-'.$m->id.' '.$m->title, $m->unit, $m->due, $late->has($m->id) ? 'Quá hạn' : (substr($m->completed_at, 0, 10) <= $m->due ? 'Xong đúng hạn' : 'Xong trễ hạn'), $late->has($m->id) ? $reason : ($events->where('action', 'send')->last()['note'] ?? $m->product)];
                }
                if (! $done->count() && ! $late->count()) {
                    $rows[] = ['Không phát sinh'];
                }

                continue;
            }
            $raw = trim($fields[$key] ?? '');
            if ($key === '7_3') {
                foreach ($open as $m) {
                    $rows[] = ['Chưa hoàn thành', 'NV-'.$m->id.' '.$m->title, $m->unit, $m->due];
                }
            }
            if ($raw === '') {
                $missing[] = 'Bảng '.$label;

                continue;
            }
            if (mb_strtolower($raw) === 'không phát sinh') {
                $rows[] = ['Không phát sinh'];

                continue;
            }
            if ($key === '5_1') {
                $rows[] = ['Nội dung', 'Dự toán', 'Đã phân bổ', 'Giải ngân', 'Chưa phân bổ'];
            } elseif (filled($settings['columns'][$key] ?? null)) {
                $rows[] = explode('|', $settings['columns'][$key]);
            }
            $sum = [0, 0, 0, 0];
            foreach (preg_split('/\R/u', $raw) as $line) {
                $cols = array_map('trim', preg_split('/[|\t]/', $line));
                if (in_array('', $cols, true)) {
                    $missing[] = 'Ô trống bảng '.$label;
                }
                if ($key === '5_1') {
                    if (count($cols) !== 4 || count(array_filter(array_slice($cols, 1), fn ($v) => preg_match('/^\d{1,12}(\.\d{1,2})?$/', $v))) !== 3 || $cols[1] < $cols[2] || $cols[2] < $cols[3]) {
                        $missing[] = 'Dự toán ≥ phân bổ ≥ giải ngân, dùng 4 cột';

                        continue;
                    }
                    $cols[] = round($cols[1] - $cols[2], 2);
                    foreach ($sum as $i => $v) {
                        $sum[$i] = round($v + $cols[$i + 1], 2);
                    }
                } elseif (filled($settings['columns'][$key] ?? null) && count($cols) !== count(explode('|', $settings['columns'][$key]))) {
                    $missing[] = 'Sai số cột bảng '.$label;
                }
                $rows[] = $cols;
            }
            if ($key === '5_1') {
                $rows[] = ['Tổng', ...$sum];
            }
        }
        $missing = array_values(array_unique($missing));

        return compact('rows', 'missing', 'period', 'title');
    }
}
