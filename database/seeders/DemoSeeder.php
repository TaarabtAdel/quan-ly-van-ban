<?php

namespace Database\Seeders;

use App\Models\Record;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! env('OFFICE_DEMO') || config('database.connections.mysql.host') !== 'demo-db' || Record::exists()) {
            return;
        }
        foreach (['phieu-muon', 'thong-bao'] as $key) {
            $path = "demo/$key.pdf";
            Storage::disk('local')->put($path, file_get_contents(database_path("demo/$key.pdf")));
            $pdf[$key] = ['path' => $path, 'name' => "$key.pdf", 'mime' => 'application/pdf'];
        }
        DB::transaction(function () use ($pdf) {
            $add = function ($kind, $title, $status, $attrs = []) {
                $d = Record::create($attrs + ['title' => $title, 'kind' => $kind, 'author' => 1, 'status' => $status, 'details' => [], 'people' => [], 'reads' => [], 'files' => []]);
                $d->logStep($status);

                return $d;
            };
            $folders = [];
            foreach (['Hợp đồng kinh tế', 'Hồ sơ nhân sự', 'Báo cáo tài chính', 'Chứng từ công tác', 'Hồ sơ mua sắm', 'Công văn hành chính'] as $i => $name) {
                $f = $add('folder', $name, 'Đang lưu', ['code' => 'HS-'.(now()->year - 1).'-00'.($i + 1), 'details' => ['location' => 'Kệ A · Tủ 02 · Hộp 0'.($i + 1), 'years' => 5], 'due' => today()->addYears($i - 1)]);
                $folders[] = $f->id;
                $add('loan', 'Đối chiếu '.$name, ['Chờ mượn', 'Đang mượn', 'Đang mượn', 'Đã trả', 'Chờ mượn', 'Đã trả'][$i], ['code' => 'PM-00'.($i + 1), 'author' => 1 + $i % 5, 'parent_id' => $f->id, 'due' => today()->addDays($i * 3 - 4), 'finished' => in_array($i, [3, 5]) ? now() : null]);
            }
            $add('form', 'Phiếu mượn hồ sơ, tài liệu', 'Dùng chung', ['code' => 'BM-VP-02', 'files' => [$pdf['phieu-muon']]]);
            $add('internal', 'Lịch họp giao ban đầu tuần', 'Đã gửi', ['code' => 'NB-15', 'author' => 4, 'people' => [1, 2, 3, 5]]);
            $titles = ['Đề nghị báo giá thiết bị phục vụ dự án nhà xưởng', 'Xác nhận công nợ đến cuối quý', 'Thông báo lịch làm việc tại bộ phận tiếp nhận hồ sơ', 'Về việc cập nhật thông tin người đại diện pháp luật', 'Đề nghị phối hợp nghiệm thu hạng mục công trình', 'Thông báo kết quả đóng bảo hiểm xã hội', 'Mời tham dự hội nghị tổng kết năm', 'Kế hoạch triển khai công tác an toàn lao động', 'Phê duyệt dự toán sửa chữa văn phòng', 'Tổng hợp tình hình thực hiện kế hoạch kinh doanh'];
            foreach (['out' => 48, 'in' => 84] as $kind => $n) {
                for ($i = $n - 1; $i >= 0; $i--) {
                    $incoming = $kind === 'in';
                    $stage = $i === 0 ? ($incoming ? 0 : 1) : ($i < 18 ? $i % 3 : 3 + $i % 2);
                    $complete = $stage >= 3;
                    $created = now()->subDays($i < 24 ? $i : 24 + ($i - 24) * 3);
                    $code = ($n - $i).($incoming ? '/ĐẾN-MẪU' : '/CV-MA-VP-MẪU');
                    $add($kind, $i === 0 && $incoming ? 'Thông báo về việc rà soát hồ sơ lưu trữ cuối năm' : $titles[$i % 10], Record::FLOW[$kind][$stage], [
                        'author' => $incoming ? 4 : ($stage === 1 ? 5 : 1), 'owner' => $incoming && $stage ? ($i < 18 ? 1 : 1 + $i % 5) : null, 'reviewer' => $stage === 0 && ! $incoming ? null : 1, 'code' => $incoming || $complete ? $code : null, 'symbol' => $incoming ? (428 - $i).'/'.['MA', 'BP', 'PCCC', 'BHXH', 'VP'][$i % 5] : null, 'created_at' => $created, 'finished' => $complete ? $created->copy()->addDays(2) : null, 'due' => $complete ? $created->copy()->addDays($i % 13 ? 4 : 1) : today()->addDays(6 - $i), 'folder_id' => $stage === 4 ? $folders[$i % 6] : null,
                        'details' => ['sender' => $incoming ? ['Phòng Hành chính', 'Công ty Cổ phần Minh An', 'Sở Công Thương', 'Bảo hiểm xã hội'][$i % 4] : null, 'type' => $incoming ? ['Thông báo', 'Công văn', 'Công văn', 'Quyết định', 'Giấy mời', 'Công văn', 'Báo cáo'][$i % 7] : 'CV', 'unit' => 'MA', 'department' => 'VP', 'dated' => $created->toDateString()],
                        'files' => $i === 0 && $incoming ? [$pdf['thong-bao'], $pdf['phieu-muon']] : []]);
                }
            }
        });
        $this->call(CommuneDemoSeeder::class);
    }
}
