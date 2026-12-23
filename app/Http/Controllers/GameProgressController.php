<?php

namespace App\Http\Controllers;

use App\Http\Requests\GameProgressRequest;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/** The signed-in member's saved progress for the badminton game. */
class GameProgressController extends Controller
{
    /** The stored copy, or version 0 with null data when nothing is saved yet. */
    public function show(): JsonResponse
    {
        return $this->success($this->stored());
    }

    /** Saves only when the sent version is the stored one; otherwise 409 with the stored copy. */
    public function update(GameProgressRequest $request): JsonResponse
    {
        $version = $request->validated('version');

        if (! $this->write($version, $request->encodedData())) {
            return $this->error(__('messages.validation_error'), 409, null, $this->stored());
        }

        return $this->success(['version' => $version + 1], __('messages.updated'));
    }

    /** One statement either way, so of two writers with the same version only one succeeds. */
    private function write(int $version, string $data): bool
    {
        $now = now();

        if ($version > 0) {
            return $this->row()->where('version', $version)->update(['version' => $version + 1, 'data' => $data, 'updated_at' => $now]) === 1;
        }

        try {
            return DB::table('game_progress')->insert(['user_id' => auth('api')->id(), 'version' => 1, 'data' => $data, 'created_at' => $now, 'updated_at' => $now]);
        } catch (UniqueConstraintViolationException) {
            return false;
        }
    }

    /** @return array{version: int, data: ?object} */
    private function stored(): array
    {
        $row = $this->row()->first(['version', 'data']);

        return $row
            ? ['version' => (int) $row->version, 'data' => json_decode($row->data)]
            : ['version' => 0, 'data' => null];
    }

    private function row(): Builder
    {
        return DB::table('game_progress')->where('user_id', auth('api')->id());
    }
}
