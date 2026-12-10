<?php

namespace App\Http\Controllers;

use App\Models\PilgrimFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class PrivateFileController extends Controller
{
    public function show(PilgrimFile $file): Response
    {
        $user = auth()->user();
        abort_unless($user, 403);

        if ($user->isAdminKbihu() && $user->kbihu_id) {
            $allowed = $file->pilgrim?->enrollments()->where('kbihu_id', $user->kbihu_id)->exists();
            abort_unless($allowed, 403);
        } elseif ($user->isPetugasKua() && $user->district_id) {
            abort_unless($file->pilgrim?->district_id === $user->district_id, 403);
        }

        abort_unless(Storage::disk('local')->exists($file->file_path), 404);

        return Storage::disk('local')->response($file->file_path, basename($file->file_path));
    }
}
