<?php

namespace App\Services;

use App\Models\Record;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class Notices
{
    public static function dispatch(Record $record, bool $reminder = false): void
    {
        DB::afterCommit(function () use ($record, $reminder) {
            foreach (User::all() as $user) {
                if (! $record->pending($user)) {
                    continue;
                }
                $subject = $reminder ? 'Nhắc hạn xử lý' : 'Bạn có việc cần xử lý';
                $body = implode("\n", [
                    $subject.' · '.($record->secret ? 'Văn bản mật' : $record->title),
                    $record->status.' · '.$record->due?->format('d/m/Y'),
                    route($record->kind.'.show', $record),
                ]);
                try {
                    Mail::raw($body, fn ($m) => $m->to($user->email)->subject($subject));
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        });
    }
}
