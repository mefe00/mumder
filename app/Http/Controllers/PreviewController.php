<?php

namespace App\Http\Controllers;

use App\Models\Contracts\Previewable;
use App\Support\RichText;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;

class PreviewController extends Controller
{
    /**
     * Signed, 30-minute preview URL for a record.
     */
    public static function urlFor(Model&Previewable $record): string
    {
        return URL::temporarySignedRoute('preview', now()->addMinutes(30), [
            'type' => self::encodeType($record::class),
            'id' => $record->getKey(),
        ]);
    }

    public function __invoke(string $type, string $id): Response
    {
        $class = self::decodeType($type);

        abort_unless(
            $class !== null && class_exists($class) && is_subclass_of($class, Model::class) && is_subclass_of($class, Previewable::class),
            404,
        );

        /** @var Model $record */
        $record = $class::query()->findOrFail($id);

        return response()
            ->view('preview', [
                'title' => (string) ($record->getAttribute('title') ?? $record->getAttribute('name') ?? ''),
                'body' => RichText::clean((string) $record->getAttribute('body')),
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('Cache-Control', 'private, no-store');
    }

    private static function encodeType(string $class): string
    {
        return rtrim(strtr(base64_encode($class), '+/', '-_'), '=');
    }

    private static function decodeType(string $type): ?string
    {
        $decoded = base64_decode(strtr($type, '-_', '+/'), true);

        return $decoded === false ? null : $decoded;
    }
}
