<?php

namespace App\Console\Commands;

use App\Models\Record;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class InstallLaptop extends Command
{
    protected $signature = 'office:install-laptop';

    protected $description = 'Khôi phục dữ liệu mẫu vào MySQL trống để chạy cục bộ';

    public function handle(): int
    {
        if (! app()->environment('local') || DB::getDriverName() !== 'mysql' || Schema::getTableListing()) {
            $this->error('Chỉ cài trên MySQL trống trong môi trường local.');

            return self::FAILURE;
        }

        $password = env('OFFICE_PASSWORD');
        if (! is_string($password) || strlen($password) < 12) {
            $this->error('Đặt OFFICE_PASSWORD trong .env với ít nhất 12 ký tự.');

            return self::FAILURE;
        }

        $disk = Storage::disk('local');
        foreach (['doi-chieu.pdf', 'ket-qua.pdf'] as $file) {
            $source = database_path('demo/'.$file);
            $path = 'demo/bcd-xa-v1/'.$file;
            if (! $disk->exists($path) && ! $disk->put($path, file_get_contents($source))) {
                $this->error("Không thể lưu $path");

                return self::FAILURE;
            }
        }

        DB::unprepared(file_get_contents(database_path('laptop.sql')));
        DB::table('users')->where('password', '!')->update(['password' => Hash::make($password)]);
        $this->info(sprintf('Đã khôi phục %d bản ghi và %d bước xử lý.', Record::count(), DB::table('steps')->count()));

        return $this->call('migrate');
    }
}
