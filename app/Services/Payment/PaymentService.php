<?php

namespace App\Services\Payment;

use App\Http\Responses\ApiResponse;
use App\Models\Order;
use App\Services\Order\OrderService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class PaymentService
{
    public function __construct(private readonly MomoSandbox $momo) {}

    public function methods(): array
    {
        $methods = ['cod'];
        $bank = config('payments.bank');
        if ($bank['enabled'] && filled($bank['name']) && filled($bank['account']) && filled($bank['beneficiary'])) {
            $methods[] = 'bank';
        }
        if ($this->momo->enabled()) {
            $methods[] = 'momo';
        }

        return $methods;
    }

    public function open(Order $order): object
    {
        $id = DB::table('payment_attempts')->insertGetId([
            'order_id' => $order->id, 'provider' => $order->payment_method,
            'reference' => 'JB'.Str::upper(Str::random(20)), 'amount' => $order->total,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $attempt = DB::table('payment_attempts')->find($id);
        $this->audit($attempt, 'created');

        return $attempt;
    }

    public function codDelivered(Order $order, string $reason): void
    {
        $attempt = DB::table('payment_attempts')->where('order_id', $order->id)->first() ?? $this->open($order);
        $this->update($attempt, ['status' => 'captured', 'captured_at' => now()]);
        $this->audit($attempt, 'captured', null, $reason);
    }

    public function detail(Order $order): ?array
    {
        $attempt = DB::table('payment_attempts')->where('order_id', $order->id)->first();
        if (! $attempt) {
            return null;
        }
        $refund = DB::table('payment_refunds')->where('payment_attempt_id', $attempt->id)->first();
        $data = [
            'provider' => $attempt->provider, 'reference' => $attempt->reference,
            'currency' => $attempt->currency, 'amount' => (int) $attempt->amount,
            'status' => $attempt->status, 'refund' => $refund ? [
                'status' => $refund->status, 'amount' => (int) $refund->amount,
            ] : null,
        ];
        if ($attempt->provider === 'bank' && $order->fulfillment_status === 'pending'
            && $attempt->status === 'pending' && $order->expires_at?->isFuture()
            && in_array('bank', $this->methods(), true)) {
            $data['bank'] = collect(config('payments.bank'))->only(['name', 'account', 'beneficiary'])->all();
        }
        if (auth('api')->user()?->isAdmin()) {
            $data['events'] = DB::table('payment_events')->where('payment_attempt_id', $attempt->id)->orderBy('id')->get();
            $data['refund'] = $refund;
        }

        return $data;
    }

    public function start(string $id, ?string $access): array
    {
        $order = app(OrderService::class)->visible($id, $access);
        $attempt = DB::table('payment_attempts')->where('order_id', $order->id)->first();
        abort_unless($this->momo->enabled() && $attempt?->provider === 'momo', 404);
        $this->requireState($order->fulfillment_status === 'pending' && $order->expires_at?->isFuture() && $attempt->status === 'pending');
        if ($attempt->checkout_url) {
            return ['url' => $attempt->checkout_url];
        }
        try {
            $url = $this->momo->create($attempt);
        } catch (Throwable) {
            abort(503, __('payments.gateway'));
        }
        DB::table('payment_attempts')->where('id', $attempt->id)->where('status', 'pending')
            ->where('order_id', $order->id)->update(['checkout_url' => $url, 'updated_at' => now()]);
        $current = $order->fresh();
        $this->requireState($current->fulfillment_status === 'pending' && $current->expires_at?->isFuture()
            && DB::table('payment_attempts')->find($attempt->id)->status === 'pending');

        return ['url' => $url];
    }

    public function bank(string $id, array $data): array
    {
        return DB::transaction(function () use ($id, $data) {
            $order = app(OrderService::class)->visible($id, null, true);
            $attempt = $this->locked($order);
            abort_unless($attempt->provider === 'bank', 404);
            $this->capture($order, $attempt, $data['receipt'], (int) $data['amount'], $data['reason']);

            return $this->detail($order);
        }, 3);
    }

    public function ipn(array $data): void
    {
        abort_unless($this->momo->enabled(), 404);
        abort_unless($this->momo->verify($data), 403);
        $attempt = DB::table('payment_attempts')->where('provider', 'momo')->where('reference', $data['orderId'])->first();
        abort_unless($attempt, 404);
        abort_unless($data['requestId'] === $attempt->reference, 422);
        if ((int) $data['resultCode'] === 0) {
            $this->applyMomo($attempt, array_replace($data, ['resultCode' => 0]));
        }
    }

    public function applyMomo(object $attempt, array $data): void
    {
        if (($data['partnerCode'] ?? '') !== config('payments.momo.partner')
            || ($data['orderId'] ?? '') !== $attempt->reference
            || ($data['resultCode'] ?? null) !== 0
            || ! preg_match('/^[1-9][0-9]{0,18}$/D', (string) ($data['transId'] ?? ''))
            || ! filter_var($data['amount'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
            return;
        }
        DB::transaction(function () use ($attempt, $data) {
            $order = Order::whereKey($attempt->order_id)->lockForUpdate()->firstOrFail();
            $current = $this->locked($order);
            $this->capture($order, $current, (string) $data['transId'], (int) $data['amount'], 'MoMo sandbox');
        }, 3);
    }

    public function reconcile(): void
    {
        if (! $this->momo->enabled()) {
            return;
        }
        DB::table('payment_attempts')->where('provider', 'momo')->where('status', 'pending')
            ->where(fn ($q) => $q->whereNull('checked_at')->orWhere('checked_at', '<=', now()->subMinutes(15)))
            ->orderBy('checked_at')->orderBy('id')->limit(10)->get()->each(function ($attempt) {
                DB::table('payment_attempts')->where('id', $attempt->id)->update(['checked_at' => now()]);
                try {
                    $this->applyMomo($attempt, $this->momo->query($attempt->reference));
                } catch (Throwable) {
                    Log::warning('Payment reconciliation will retry', ['payment_id' => $attempt->id]);
                }
            });
    }

    private function capture(Order $order, object $attempt, string $receipt, int $amount, string $reason): void
    {
        if ($attempt->receipt === $receipt && (int) $attempt->amount === $amount) {
            return;
        }
        $this->requireState($attempt->status === 'pending');
        $this->requireState(! DB::table('payment_attempts')->where('provider', $attempt->provider)->where('receipt', $receipt)->exists());
        if ($amount !== (int) $attempt->amount) {
            $key = hash('sha256', $receipt.':'.$amount);
            if (! DB::table('payment_events')->where('payment_attempt_id', $attempt->id)->where('action', 'amount_mismatch')->where('evidence', $key)->exists()) {
                $this->audit($attempt, 'amount_mismatch', $key, 'Received '.$amount.' VND, receipt '.$receipt);
            }

            return;
        }
        $onTime = $order->fulfillment_status === 'pending' && $order->expires_at?->isFuture();
        $this->update($attempt, ['receipt' => $receipt, 'captured_at' => now(), 'status' => $onTime ? 'captured' : 'review']);
        if ($onTime) {
            app(OrderService::class)->confirmPayment($order);
        }
        $this->audit($attempt, $onTime ? 'captured' : 'late_capture', $receipt, $reason);
    }

    public function refund(string $id, ?string $access, array $data, bool $complete): array
    {
        return DB::transaction(function () use ($id, $access, $data, $complete) {
            $orders = app(OrderService::class);
            $order = $orders->visible($id, $access, true);
            $attempt = $this->locked($order);
            $refund = DB::table('payment_refunds')->where('payment_attempt_id', $attempt->id)->first();
            if ($refund?->status === 'completed') {
                return $this->detail($order);
            }
            $this->requireState(in_array($attempt->status, ['captured', 'review'], true) && $attempt->amount > 0);
            if (! $complete) {
                if (! $refund) {
                    DB::table('payment_refunds')->insert([
                        'payment_attempt_id' => $attempt->id, 'amount' => $attempt->amount,
                        'status' => 'requested', 'reason' => $data['reason'], 'requested_by' => $this->actor(),
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                    $this->audit($attempt, 'refund_requested', null, $data['reason']);
                }

                return $this->detail($order);
            }
            $this->requireState($refund !== null);
            $this->requireState(! DB::table('payment_refunds')->where('proof', $data['receipt'])->exists());
            if ($attempt->status !== 'review') {
                $orders->finalizeRefund($order, $data['reason'], (bool) ($data['returned'] ?? false));
            }
            DB::table('payment_refunds')->where('id', $refund->id)->update([
                'status' => 'completed', 'proof' => $data['receipt'], 'approved_by' => $this->actor(), 'updated_at' => now(),
            ]);
            $this->update($attempt, ['status' => 'refunded']);
            $this->audit($attempt, 'refund_completed', $data['receipt'], $data['reason']);

            return $this->detail($order);
        }, 3);
    }

    public function listing(?string $filter)
    {
        return DB::table('payment_attempts as p')->join('orders as o', 'o.id', '=', 'p.order_id')
            ->select('p.id', 'p.reference', 'p.amount', 'p.currency', 'p.provider', 'p.status', 'p.created_at', 'o.public_id')
            ->selectSub(DB::table('payment_refunds as r')->select('r.status')->whereColumn('r.payment_attempt_id', 'p.id'), 'refund_status')
            ->selectSub(DB::table('payment_events as e')->selectRaw('count(*)')->whereColumn('e.payment_attempt_id', 'p.id')->where('e.action', 'amount_mismatch'), 'mismatches')
            ->when($filter === 'pending', fn ($q) => $q->where('p.status', 'pending'))
            ->when($filter === 'refund', fn ($q) => $q->whereExists(DB::table('payment_refunds as r')->whereColumn('r.payment_attempt_id', 'p.id')->where('r.status', 'requested')))
            ->when($filter === 'review', fn ($q) => $q->where(fn ($q) => $q->where('p.status', 'review')->orWhereExists(
                DB::table('payment_events as e')->whereColumn('e.payment_attempt_id', 'p.id')->where('e.action', 'amount_mismatch')
            )))
            ->orderByDesc('p.id')->paginate(25);
    }

    public function cancelPending(Order $order): void
    {
        $attempt = DB::table('payment_attempts')->where('order_id', $order->id)->first();
        if ($attempt?->status === 'pending') {
            // Keep polling and accepting inbound confirmations from an already issued reference.
            $this->audit($attempt, 'order_closed');
        }
    }

    private function locked(Order $order): object
    {
        $attempt = DB::table('payment_attempts')->where('order_id', $order->id)->lockForUpdate()->first();
        abort_unless($attempt, 404);

        return $attempt;
    }

    private function requireState(bool $ok): void
    {
        if (! $ok) {
            throw new HttpResponseException(ApiResponse::error(__('payments.state'), 409));
        }
    }

    private function update(object $attempt, array $values): void
    {
        DB::table('payment_attempts')->where('id', $attempt->id)->update($values + ['updated_at' => now()]);
    }

    private function audit(object $attempt, string $action, ?string $evidence = null, ?string $reason = null): void
    {
        DB::table('payment_events')->insert([
            'payment_attempt_id' => $attempt->id, 'actor_id' => $this->actor(), 'action' => $action,
            'evidence' => $evidence, 'reason' => $reason, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function actor(): ?int
    {
        return app()->runningInConsole() && ! app()->runningUnitTests() ? null : auth('api')->id();
    }
}
