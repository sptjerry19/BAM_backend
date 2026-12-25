<?php

namespace App\Http\Controllers\Badminton;

use App\Http\Controllers\Controller;
use App\Services\Badminton\Catalogue;
use App\Services\Badminton\GameProfile;
use App\Services\Badminton\Rewards;
use App\Services\Badminton\Shop;
use App\Services\Badminton\Wallet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/** The signed-in member's coins, items, quests, letters and events. Every answer carries the whole state, so the game never adds up by itself. */
class EconomyController extends Controller
{
    public function __construct(
        private readonly Wallet $wallet,
        private readonly Catalogue $catalogue,
        private readonly Shop $shop,
        private readonly Rewards $rewards,
        private readonly GameProfile $profiles,
    ) {}

    public function show(): JsonResponse
    {
        return $this->success($this->state());
    }

    public function buy(Request $request): JsonResponse
    {
        ['request' => $id, 'item' => $item, 'price' => $price] = $request->validate([
            'request' => ['required', 'uuid'], 'item' => ['required', 'string', 'max:48'], 'price' => ['required', 'integer', 'min:1'],
        ]);
        $line = $this->shop->buy($this->user(), $id, $item, (int) $price);

        return $this->success($this->state() + ['transaction' => ['id' => $line->id, 'item' => $line->item, 'amount' => $line->amount, 'balance' => $line->balance]]);
    }

    public function wear(Request $request): JsonResponse
    {
        $input = $request->validate(['outfit' => ['required', 'array', 'max:20'], 'guest' => ['boolean']]);
        $repaired = $this->shop->wear($this->user(), $input['outfit'], (bool) ($input['guest'] ?? false));

        return $this->success($this->state() + ['repaired' => $repaired]);
    }

    public function claimQuest(string $quest): JsonResponse
    {
        $this->rewards->claimQuest($this->user(), $quest);

        return $this->show();
    }

    public function claimMail(int $mail): JsonResponse
    {
        $this->rewards->claimMail($this->user(), $mail);

        return $this->show();
    }

    public function join(string $event): JsonResponse
    {
        $this->rewards->join($this->user(), $event);

        return $this->show();
    }

    /** A finished match, told by the match server and signed with the shared key. Answers 200 also for a match that pays nothing, so it is not sent again. */
    public function match(Request $request): JsonResponse
    {
        $key = (string) config('badminton.server_key');
        $signature = hash_hmac('sha256', $request->getContent(), $key);
        abort_unless($key !== '' && hash_equals($signature, (string) $request->header('X-Badminton-Signature')), 403);
        $match = Validator::validate(json_decode($request->getContent(), true) ?? [], [
            'match' => ['required', 'uuid'], 'end' => ['required', 'in:score,left,timeout,service'],
            'winner' => ['present', 'nullable', 'integer'], 'gone' => ['present', 'nullable', 'integer'],
            'seconds' => ['required', 'integer', 'min:0'], 'endedAt' => ['required', 'date'],
            'players' => ['required', 'array', 'size:2'], 'players.*.id' => ['required', 'integer', 'distinct'],
        ]);

        return $this->success(['paid' => $this->rewards->match($match)]);
    }

    /** @return array<string, mixed> */
    private function state(): array
    {
        $user = $this->user();
        $wallet = $this->wallet->of($user);
        $xp = $this->profiles->of($user)->xp;

        return [
            'now' => $this->rewards->iso($this->rewards->now()),
            'balance' => $wallet->balance, 'xp' => $xp, 'level' => $this->profiles->level($xp),
            'items' => $this->wallet->items($user),
            'outfit' => json_decode($wallet->outfit ?? 'null'),
            'catalogue' => ['version' => $this->catalogue->version(), 'prices' => (object) $this->catalogue->prices()],
            'quests' => $this->rewards->quests($user), 'mails' => $this->rewards->mails($user), 'events' => $this->rewards->events($user),
        ];
    }

    private function user(): int
    {
        return (int) auth('api')->id();
    }
}
