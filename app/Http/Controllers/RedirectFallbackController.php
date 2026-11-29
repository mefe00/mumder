<?php

namespace App\Http\Controllers;

use App\Models\Concerns\Publishable;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\Redirect;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Last route of the site: sends an old path to its new place, or answers 404.
 *
 * The query string is ignored and a trailing slash does not matter; the rest of the path must match exactly.
 * The fallback route itself only answers GET and HEAD.
 *
 * Old image addresses (/uploads/..., /image/...) that have no redirect row are looked up by the "legacy_path"
 * of the imported media (database only, never the file system) and sent to the media's URL, unless the
 * page the image belongs to is trashed, a draft or scheduled: then it stays a 404.
 */
class RedirectFallbackController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $redirect = Redirect::query()
            ->where('from_path', Redirect::normalizePath($request->getPathInfo()))
            ->first();

        if ($redirect === null) {
            return $this->legacyFile($request);
        }

        // Atomic counter straight on the table: no model events, so hits do not fill the audit log.
        Redirect::query()->toBase()->where('id', $redirect->getKey())
            ->increment('hits', 1, ['last_hit_at' => now()]);

        return redirect()->to($redirect->to_path, $redirect->status_code);
    }

    /**
     * 301 to the media whose "legacy_path" equals the requested old image path, or 404.
     * Only /uploads/ and /image/ are looked at; an unsafe path never reaches the database.
     */
    private function legacyFile(Request $request): RedirectResponse
    {
        $relative = $this->legacyPath($request->getPathInfo());

        abort_if($relative === null, 404);

        $media = Media::query()->where('custom_properties->legacy_path', $relative)->orderBy('id')->first();

        abort_if($media === null || ! $this->ownerIsLive($media), 404);

        return redirect()->to($media->getUrl(), 301);
    }

    /**
     * Whether the page the image belongs to is publicly there: its owner exists, is not trashed and, when it
     * has a publication lifecycle, is published (not a draft, not scheduled). A gallery item follows its gallery.
     * Database only.
     */
    private function ownerIsLive(Media $media): bool
    {
        // withTrashed() so a trashed owner is found and refused, not mistaken for a missing one.
        $owner = $media->model()->withTrashed()->first();

        if ($owner instanceof GalleryItem) {
            $owner = Gallery::withTrashed()->find($owner->gallery_id);
        }

        if (! $owner instanceof Model) {
            return false;
        }

        if (in_array(SoftDeletes::class, class_uses_recursive($owner), true) && method_exists($owner, 'trashed') && $owner->trashed()) {
            return false;
        }

        if (in_array(Publishable::class, class_uses_recursive($owner), true) && method_exists($owner, 'isPublished')) {
            return $owner->isPublished();
        }

        return true;
    }

    /**
     * The requested path without the leading slash and percent-decoded, or null when it is not an
     * old image path or is not safe: dot segments, empty segments, backslashes, control characters, bad UTF-8.
     */
    private function legacyPath(string $pathInfo): ?string
    {
        $path = rawurldecode(rtrim($pathInfo, '/'));

        if (! str_starts_with($path, '/uploads/') && ! str_starts_with($path, '/image/')) {
            return null;
        }

        if (! mb_check_encoding($path, 'UTF-8') || preg_match('/[\x00-\x1F\x7F\\\\]/', $path) === 1) {
            return null;
        }

        $relative = substr($path, 1);

        foreach (explode('/', $relative) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return null;
            }
        }

        return $relative;
    }
}
