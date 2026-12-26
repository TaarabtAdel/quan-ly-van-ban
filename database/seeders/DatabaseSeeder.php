<?php

namespace Database\Seeders;

use App\Models\Record;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }
        foreach (['admin', 'lanhdao', 'truongphong', 'vanthu', 'nhanvien'] as $i => $login) {
            User::firstOrCreate(['email' => "$login@example.test"], ['name' => ['Quản trị viên', 'Trần Thị Thu Hà', 'Nguyễn Hoàng Nam', 'Bùi Văn Thành', 'Nguyễn Mai Phương'][$i], 'password' => env('OFFICE_PASSWORD') ?: throw new \Exception('Set OFFICE_PASSWORD'), 'role' => Record::ROLES[$i], 'department' => ['Văn phòng', 'Ban giám đốc', 'Kinh doanh', 'Văn phòng', 'Kỹ thuật'][$i]]);
        }
    }
}
