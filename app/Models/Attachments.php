<?php

namespace App\Models;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class Attachments
{
    public static function drive()
    {
        $data = config('services.drive');
        $token = Http::asForm()->post('https://oauth2.googleapis.com/token', array_merge(array_diff_key($data, ['folder' => true]), ['grant_type' => 'refresh_token']))->throw()->json('access_token');

        return Http::withToken($token)->timeout(90);
    }

    public static function upload($r)
    {
        $r->validate(['files' => 'array|max:10', 'files.*' => 'file|max:15360|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,txt']);
        $files = [];
        foreach ($r->file('files', []) as $file) {
            $name = basename($file->getClientOriginalName());
            $mime = $file->getMimeType();
            if (config('services.drive.folder')) {
                $meta = ['name' => $name, 'parents' => [config('services.drive.folder')]];
                $url = self::drive()->post('https://www.googleapis.com/upload/drive/v3/files?uploadType=resumable', $meta)->throw()->header('Location');
                $drive = Http::timeout(90)->withBody($file->get(), $mime)->put($url)->throw()->json('id');
                $files[] = compact('name', 'mime', 'drive');
            } else {
                $path = $file->store('office', 'local');
                abort_unless($path, 500);
                $files[] = compact('name', 'mime', 'path');
            }
        }

        return $files;
    }

    public static function open(Record $record, int $index)
    {
        abort_unless($record->visible(auth()->user()), 403);
        $f = $record->files[$index] ?? abort(404);
        $inline = ! request()->has('download') && in_array($f['mime'], ['image/png', 'image/jpeg', 'application/pdf']);
        $headers = ['Content-Type' => $inline ? $f['mime'] : 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'];
        $mode = $inline ? 'inline' : 'attachment';
        if (isset($f['drive'])) {
            $body = self::drive()->get('https://www.googleapis.com/drive/v3/files/'.$f['drive'], ['alt' => 'media'])->throw()->body();

            return response()->streamDownload(fn () => print ($body), $f['name'], $headers, $mode);
        }

        return Storage::disk('local')->response($f['path'], $f['name'], $headers, $mode);
    }
}
