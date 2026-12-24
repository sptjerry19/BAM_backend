<?php

namespace App\Http\Controllers\Badminton;

use App\Http\Controllers\Controller;
use App\Http\Requests\Badminton\PlayerRequest;
use App\Http\Requests\Social\BrowseRequest;
use App\Services\Badminton\PlayerService;
use App\Services\Badminton\Presence;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;

/** Game profiles, the friends lists of the game and presence. Friendships themselves change through Jbam's own API. */
class PlayerController extends Controller
{
    public function __construct(private readonly PlayerService $players) {}

    public function show(int $user): JsonResponse
    {
        return $this->success($this->players->show($user));
    }

    public function update(PlayerRequest $request, int $user): JsonResponse
    {
        try {
            return $this->success($this->players->update($user, $request->validated()), __('messages.updated'));
        } catch (UniqueConstraintViolationException) {
            return $this->error(__('messages.badminton.name_taken'), 409);
        }
    }

    public function people(BrowseRequest $request, string $list): JsonResponse
    {
        return $this->success($this->players->people($list, $request->validated()));
    }

    /** One report of an open game page; the answer says when to send the next. */
    public function beat(Presence $presence): JsonResponse
    {
        $presence->beat((int) auth('api')->id());

        return $this->success(['beat_seconds' => (int) config('badminton.presence.beat_seconds')]);
    }
}
