<?php

namespace App\Http\Controllers;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Download of a private file (applicant attachments). The URL is signed and short-lived, the
 * visitor must be logged in, and the policy "view" of the owning record decides. Files are
 * sent as attachments, never inline, and every download is written to the activity log.
 */
class PrivateMediaController extends Controller
{
    public static function urlFor(Media $media, int $minutes = 5): string
    {
        return URL::temporarySignedRoute('private-media', now()->addMinutes($minutes), ['media' => $media->getKey()]);
    }

    public function __invoke(Request $request, Media $media): StreamedResponse
    {
        // A signed URL outlives a revoked account: re-check what the panel itself requires.
        $user = $request->user();

        abort_unless(
            $user instanceof User
                && $user->canAccessPanel(Filament::getPanel('panel'))
                && (! $user->requiresMultiFactor() || filled($user->getAppAuthenticationSecret())),
            403,
        );

        $record = $media->model;

        abort_unless($record instanceof Model, 404);

        Gate::authorize('view', $record);

        $disk = Storage::disk($media->disk);
        $path = $media->getPathRelativeToRoot();

        abort_unless($disk->exists($path), 404);

        activity()
            ->performedOn($record)
            ->causedBy(Auth::user())
            // No file name: applicant file names are personal data and must not outlive their retention in the log.
            ->withProperties(['media_id' => $media->getKey(), 'collection_name' => $media->collection_name])
            ->event('downloaded')
            ->log('downloaded');

        return $disk->response($path, $media->file_name, [
            'Content-Type' => $media->mime_type ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], 'attachment');
    }
}
