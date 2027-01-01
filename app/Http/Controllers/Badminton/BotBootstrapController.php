<?php

namespace App\Http\Controllers\Badminton;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

/** Match-server-only bot provisioning. Never expose the roster to a member. */
class BotBootstrapController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $key = (string) config('badminton.server_key');
        $body = $request->getContent();
        $signature = hash_hmac('sha256', $body, $key);
        abort_unless($key !== '' && hash_equals($signature, (string) $request->header('X-Badminton-Signature')), 403);

        $input = json_decode($body, true);
        abort_unless(is_array($input) && ($input['purpose'] ?? null) === 'badminton-bot-bootstrap'
            && is_int($input['at'] ?? null) && abs(now()->timestamp - $input['at']) <= 60, 403);

        try {
            return Cache::lock('badminton-bot-bootstrap', 180)->block(10, function () {
                // Reuse the idempotent command; never allocate ids in the match server.
                abort_unless(Artisan::call('badminton:bots', ['--no-interaction' => true]) === 0, 503);
                $accounts = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);

                return response()->json($accounts)->header('Cache-Control', 'no-store');
            });
        } catch (LockTimeoutException) {
            abort(503);
        }
    }
}
