<?php

namespace App\Http\Controllers\Api\ContentStudio;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\ContentStudio\Publishers\TikTok\TikTokAccount;
use App\Services\ContentStudio\Publishers\TikTok\TikTokException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TikTokController extends Controller
{
    public function __construct(private readonly TikTokAccount $account) {}

    public function show(): JsonResponse
    {
        return ApiResponse::success($this->account->health());
    }

    public function connect(): JsonResponse
    {
        try {
            return ApiResponse::success(['authorize_url' => $this->account->authorizeUrl($this->actor())]);
        } catch (TikTokException $e) {
            return ApiResponse::error($e->getMessage(), 422, data: ['code' => $e->errorCode]);
        }
    }

    public function disconnect(): JsonResponse
    {
        $this->account->disconnect($this->actor());

        return ApiResponse::success($this->account->health(), 'The TikTok account was disconnected.');
    }

    /**
     * TikTok sends the browser here. There is no admin token on this request: the
     * one-time `state` issued to an admin is what authorises it. The outcome goes back
     * to the admin page as a short code, never with a token or the provider's text.
     */
    public function callback(Request $request): RedirectResponse
    {
        $outcome = 'connected';
        if ($request->query('error') !== null) {
            $outcome = 'denied';
        } else {
            try {
                $this->account->connect((string) $request->query('code', ''), (string) $request->query('state', ''));
            } catch (TikTokException $e) {
                $outcome = $e->errorCode === 'bad_state' ? 'expired' : 'failed';
            }
        }
        $return = (string) config('content-studio.tiktok.return_url');

        return redirect()->away($return.(str_contains($return, '?') ? '&' : '?').'tiktok='.$outcome);
    }

    private function actor(): string
    {
        return 'admin:'.auth('api')->id();
    }
}
