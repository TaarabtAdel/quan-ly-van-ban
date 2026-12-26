<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class Notices
{
    public static function dispatch(Record $d, bool $reminder = false)
    {
        DB::afterCommit(function () use ($d, $reminder) {
            foreach (User::all() as $u) {
                if (! $d->pending($u)) {
                    continue;
                }
                $subject = $reminder ? 'Nhắc hạn xử lý' : 'Bạn có việc cần xử lý';
                $body = $subject.' · '.($d->secret ? 'Văn bản mật' : $d->title)."\n".$d->status.' · '.$d->due?->format('d/m/Y')."\n".url("/$d->kind?id=$d->id");
                try {
                    Mail::raw($body, fn ($m) => $m->to($u->email)->subject($subject));
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        });
    }
}
