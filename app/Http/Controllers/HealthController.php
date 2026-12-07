<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $headers = ['Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex, nofollow'];

        try {
            DB::table('settings')->exists();
        } catch (Throwable $exception) {
            Log::error('Sağlık kontrolü uygulama veritabanına erişemedi.', ['exception' => $exception::class]);

            return response()->json(['status' => 'down', 'component' => 'database'], 503, $headers);
        }

        $marker = base_path('.release-revision');

        if (is_readable($marker)) {
            $revision = trim((string) file_get_contents($marker));

            if (preg_match('/\A[0-9a-f]{40}\z/', $revision) === 1) {
                $headers['X-Mumder-Revision'] = $revision;
            }
        }

        return response()->json(['status' => 'up'], 200, $headers);
    }
}
