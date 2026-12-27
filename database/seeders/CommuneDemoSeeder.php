<?php

namespace Database\Seeders;

use App\Models\Record;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CommuneDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Chỉ nạp mẫu trong môi trường local hoặc testing.');
        }

        DB::transaction(function () {
            $users = User::whereIn('email', array_map(fn ($login) => $login.'@example.test',
                ['admin', 'lanhdao', 'truongphong', 'vanthu', 'nhanvien']))->lockForUpdate()->pluck('id', 'email');
            if (Record::where('details->sample', 'bcd-xa-v1')->exists()) {
                return;
            }
            if ($users->count() !== 5) {
                throw new \RuntimeException('Cần đủ 5 tài khoản mẫu ban đầu.');
            }
            $admin = $users['admin@example.test'];
            $lead = $users['lanhdao@example.test'];
            $head = $users['truongphong@example.test'];
            $staff = $users['nhanvien@example.test'];
            $clerk = $users['vanthu@example.test'];
            $create = function ($kind, $code, $title, $status, $author, $data = []) {
                $data['details'] = ['sample' => 'bcd-xa-v1'] + ($data['details'] ?? []);
                $title = '[Mẫu xã] '.$title;

                return Record::create(compact('kind', 'code', 'title', 'status', 'author') + $data +
                    ['people' => [], 'reads' => [], 'files' => []]);
            };
            $step = function ($record, $actor, $action, $note = null) {
                $at = $record->finished ?? $record->created_at->copy()->addMinutes(match ($action) {
                    'Bút phê, giao xử lý','Duyệt mượn','Trình duyệt' => 30,
                    'Báo cáo kết quả','Duyệt, ký' => 60,
                    default => 0,
                })->min(now());
                $record->updated_at = $at;
                $record->save();
                DB::table('steps')->insert(['record_id' => $record->id, 'actor' => $actor, 'action' => $action,
                    'note' => $note, 'snapshot' => $record->toJson(), 'created_at' => $record->updated_at]);
            };

            foreach (['ket-qua' => 'Phiếu báo cáo kết quả xử lý', 'doi-chieu' => 'Phiếu đối chiếu số liệu'] as $key => $label) {
                $path = "demo/bcd-xa-v1/$key.pdf";
                if (! Storage::disk('local')->put($path, file_get_contents(database_path("demo/$key.pdf")))) {
                    throw new \RuntimeException('Không lưu được biểu mẫu.');
                }
                $files[$key] = ['name' => "$key.pdf", 'mime' => 'application/pdf', 'path' => $path];
                $form = $create('form', "MAU-BM-$key", $label, 'Dùng chung', $clerk, ['files' => [$files[$key]]]);
                $step($form, $clerk, 'Thêm biểu mẫu');
            }
            foreach (['Đề án 06', 'Dịch vụ công trực tuyến', 'Hạ tầng số', 'Báo cáo Ban Chỉ đạo'] as $i => $title) {
                $start = today()->subYears($i === 2 ? 6 : 1);
                $folder = $create('folder', 'MAU-HS-0'.($i + 1), $title, 'Đang lưu', $clerk, [
                    'details' => ['location' => 'Kệ A · Tủ 01 · Hộp 0'.($i + 1), 'years' => 5, 'dated' => $start->toDateString()],
                    'due' => $start->copy()->addYears(5), 'created_at' => $start]);
                $folders[] = $folder->id;
                $step($folder, $clerk, 'Tạo hồ sơ');
                $loan = $create('loan', 'MAU-PM-0'.($i + 1), 'Đối chiếu hồ sơ '.$title, 'Chờ mượn', [$staff, $admin, $head, $staff][$i],
                    ['parent_id' => $folder->id, 'created_at' => now()->subDays(8), 'due' => today()->addDays([4, -2, 3, 2][$i])]);
                $step($loan, $loan->author, 'Xin mượn');
                if ($i > 0) {
                    $loan->status = 'Đang mượn';
                    $step($loan, $clerk, 'Duyệt mượn');
                }
                if ($i === 3) {
                    $loan->status = 'Đã trả';
                    $loan->finished = now();
                    $step($loan, $clerk, 'Nhận lại');
                }
            }
            $topics = ['Rà soát hồ sơ dịch vụ công trực tuyến', 'Cập nhật danh sách tổ công nghệ số cộng đồng',
                'Đối chiếu số liệu Đề án 06', 'Tổng hợp kiến nghị về đường truyền tại các thôn',
                'Kiểm kê máy tính tại bộ phận một cửa', 'Tổ chức tập huấn kỹ năng số',
                'Rà soát danh mục dữ liệu chuyên ngành', 'Tổng hợp kết quả thanh toán trực tuyến',
                'Kiểm tra tiến độ số hóa hồ sơ', 'Đánh giá kết quả hỗ trợ người dân sử dụng dịch vụ công',
                'Tổng hợp nhu cầu kinh phí chuyển đổi số', 'Chuẩn bị báo cáo tháng của Ban Chỉ đạo'];
            for ($i = 35; $i >= 0; $i--) {
                $n = sprintf('%03d', 36 - $i);
                $stage = $i < 12 ? $i % 3 : 3 + $i % 2;
                $created = now()->subDays($i < 12 ? $i : 12 + ($i - 12) * 7);
                $title = $topics[$i % 12].' · tháng '.$created->format('m/Y');
                $reviewer = $i % 2 ? $lead : $admin;
                $d = $create('in', "MAU-DEN-$n", $title, 'Chờ bút phê', $clerk, [
                    'symbol' => "$n/BCĐ-MẪU", 'reviewer' => $reviewer, 'created_at' => $created,
                    'due' => $created->copy()->addDays(5), 'details' => ['sender' => 'Cơ quan Thường trực Ban Chỉ đạo xã mẫu',
                        'type' => ['Công văn', 'Thông báo', 'Kế hoạch', 'Giấy mời'][$i % 4], 'dated' => $created->toDateString(),
                        'body' => 'Đề nghị đơn vị chủ trì tổng hợp kết quả, nêu rõ vướng mắc và gửi minh chứng trước hạn.'],
                    'files' => [$files['ket-qua']]]);
                $step($d, $clerk, 'Vào sổ');
                if ($stage >= 1) {
                    $d->owner = $reviewer === $admin ? $staff : $admin;
                    $d->people = [$head];
                    $d->status = 'Đang xử lý';
                    $step($d, $reviewer, 'Bút phê, giao xử lý', 'Phối hợp với các thôn, kiểm tra số liệu trước khi gửi.');
                }
                if ($stage >= 2) {
                    $d->status = 'Chờ duyệt kết quả';
                    $step($d, $d->owner, 'Báo cáo kết quả', 'Đã đối chiếu thông tin từ 8/8 thôn, không có chênh lệch.');
                }
                if ($stage >= 3) {
                    $d->status = 'Hoàn thành';
                    $d->finished = $created->copy()->addDays($i % 5 ? 4 : 7);
                    $step($d, $reviewer, 'Duyệt kết quả');
                }
                if ($stage === 4) {
                    $d->status = 'Đã lưu hồ sơ';
                    $d->folder_id = $folders[intdiv($i, 2) % 4];
                    $step($d, $clerk, 'Lưu hồ sơ');
                }
                if ($i % 3 === 0) {
                    $s = intdiv($i, 3) % 5;
                    $out = $create('out', null, 'Phản hồi về '.$title, 'Dự thảo', $staff, [
                        'parent_id' => $d->id, 'created_at' => $created, 'due' => $created->copy()->addDays(5),
                        'details' => [
                            'type' => 'CV', 'unit' => 'XA', 'department' => 'VP',
                            'recipient' => $d->details['sender'], 'field' => 'Chuyển đổi số',
                            'priority' => $s === 1 ? 'Hỏa tốc' : 'Thường', 'pages' => 2,
                            'body' => 'Kính gửi Ban Chỉ đạo xã. Đơn vị xin báo cáo tình hình triển khai và các đề xuất phối hợp.',
                        ],
                    ]);
                    $step($out, $staff, 'Soạn dự thảo');
                    foreach (array_slice(Record::FLOW['out'], 1, $s, true) as $index => $status) {
                        $out->status = $status;
                        $out->reviewer = $admin;
                        if ($index === 3) {
                            $out->symbol = $out->code = "$n/CV-XA-MẪU";
                            $out->finished = $created->copy()->addDay();
                        }
                        if ($index === 4) {
                            $out->folder_id = $folders[3];
                        }
                        $step($out, [$staff, $staff, $admin, $clerk, $clerk][$index], ['', 'Trình duyệt', 'Duyệt, ký', 'Cấp số, phát hành', 'Lưu hồ sơ'][$index]);
                    }
                }
            }
            foreach (['Lịch họp Ban Chỉ đạo', 'Nhắc hạn gửi số liệu tháng', 'Phân công hỗ trợ tổ công nghệ số cộng đồng'] as $i => $name) {
                $d = $create('internal', 'MAU-NB-0'.($i + 1), $name, 'Đã gửi', $lead, [
                    'people' => [$admin, $head, $staff, $clerk], 'reads' => [$head => now()->format('d/m/Y H:i')],
                    'due' => today()->addDays($i + 1), 'files' => [$files['doi-chieu']]]);
                $step($d, $lead, 'Gửi nội bộ');
            }
        });
    }
}
