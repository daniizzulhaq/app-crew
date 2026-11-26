<?php

namespace App\Http\Controllers;

use App\Support\PrivateFiles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PrivateFileController extends Controller
{
    public function __invoke(Request $request, string $type, int $id)
    {
        abort_unless(isset(PrivateFiles::TYPES[$type]), 404);
        [$model, $field, $permission] = PrivateFiles::TYPES[$type];
        abort_unless($request->user()->can($permission), 403);
        $record = $model::findOrFail($id);
        $path = $record->{$field};
        abort_unless($path && PrivateFiles::validPath($path), 404);
        $disk = Storage::disk('private');
        abort_unless($disk->exists($path), 404);
        $mime = $disk->mimeType($path);
        $inline = in_array($mime, ['application/pdf', 'image/jpeg', 'image/png']);

        return $disk->response($path, basename($path), [
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'self'; sandbox",
        ], $inline ? 'inline' : 'attachment');
    }
}
