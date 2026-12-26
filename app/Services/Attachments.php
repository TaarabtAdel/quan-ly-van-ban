<?php

namespace App\Services;

use App\Models\Record;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Attachments
{
    private static function drive(): PendingRequest
    {
        $data = config('services.drive');
        $token = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'client_id' => $data['client_id'],
            'client_secret' => $data['client_secret'],
            'refresh_token' => $data['refresh_token'],
            'grant_type' => 'refresh_token',
        ])->throw()->json('access_token');

        return Http::withToken($token)->timeout(90);
    }

    public static function upload(Request $request): array
    {
        $request->validate([
            'files' => 'array|max:10',
            'files.*' => 'file|max:15360|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,txt',
        ]);
        $files = [];
        foreach ($request->file('files', []) as $file) {
            $name = basename($file->getClientOriginalName());
            $mime = $file->getMimeType();
            $size = $file->getSize();
            if (config('services.drive.folder')) {
                $meta = ['name' => $name, 'parents' => [config('services.drive.folder')]];
                $url = self::drive()
                    ->post('https://www.googleapis.com/upload/drive/v3/files?uploadType=resumable', $meta)
                    ->throw()->header('Location');
                $drive = Http::timeout(90)->withBody($file->get(), $mime)->put($url)->throw()->json('id');
                $files[] = compact('name', 'mime', 'size', 'drive');
            } else {
                $path = $file->store('office', 'local');
                abort_unless($path, 500);
                $files[] = compact('name', 'mime', 'size', 'path');
            }
        }

        return $files;
    }

    public static function sizeLabel(array $file): ?string
    {
        $bytes = $file['size'] ?? null;
        if ($bytes === null && isset($file['path']) && Storage::disk('local')->exists($file['path'])) {
            $bytes = Storage::disk('local')->size($file['path']);
        }

        return match (true) {
            $bytes === null => null,
            $bytes >= 1048576 => round($bytes / 1048576, 1).' MB',
            default => ceil($bytes / 1024).' KB',
        };
    }

    public static function open(Record $record, int $index, bool $download): StreamedResponse
    {
        $file = $record->files[$index] ?? abort(404);
        $inline = ! $download && in_array($file['mime'], ['image/png', 'image/jpeg', 'application/pdf']);
        $headers = [
            'Content-Type' => $inline ? $file['mime'] : 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ];
        $mode = $inline ? 'inline' : 'attachment';
        if (isset($file['drive'])) {
            $body = self::drive()
                ->get('https://www.googleapis.com/drive/v3/files/'.$file['drive'], ['alt' => 'media'])
                ->throw()->body();

            return response()->streamDownload(fn () => print ($body), $file['name'], $headers, $mode);
        }

        return Storage::disk('local')->response($file['path'], $file['name'], $headers, $mode);
    }
}
