<?php

namespace App\Jobs\Order;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class SendOrderNotification implements ShouldQueue
{
    use Dispatchable, Queueable;

    public int $tries = 3;

    public int $timeout = 30;

    public function __construct(public readonly int $notificationId) {}

    public function backoff(): array
    {
        return [30, 120];
    }

    public function handle(): void
    {
        DB::transaction(function () {
            $notice = DB::table('order_notifications')->where('id', $this->notificationId)->lockForUpdate()->first();
            if (! $notice || $notice->status === 'sent') {
                return;
            }
            $event = DB::table('order_events')->find($notice->event_id);
            $order = Order::findOrFail($event->order_id);
            if (! $this->safeMailer((string) config('mail.default'))) {
                throw new \RuntimeException('Real order mail transport required');
            }
            $url = rtrim(config('orders.frontend_url'), '/').'/orders/'.$order->public_id;
            if (! $order->member_id) {
                $url .= '#access='.hash_hmac('sha256', 'guest-order:'.$order->public_id, config('app.key'));
            }
            try {
                Mail::raw(__('messages.order_mail', ['id' => $order->public_id, 'status' => $event->to_status, 'total' => $order->total, 'url' => $url]), fn ($mail) => $mail->to($notice->recipient)->subject(__('messages.order_mail_subject')));
            } catch (\Throwable $e) {
                // Provider exceptions may contain the private action link.
                throw new \RuntimeException('Order mail delivery failed');
            }
            DB::table('order_notifications')->where('id', $notice->id)->update(['status' => 'sent', 'sent_at' => now(), 'attempts' => $notice->attempts + 1, 'updated_at' => now()]);
        });
    }

    private function safeMailer(string $name, array $seen = []): bool
    {
        if (in_array($name, $seen, true)) {
            return false;
        }
        $mailer = config('mail.mailers.'.$name, []);
        $transport = $mailer['transport'] ?? null;
        if (! $transport || $transport === 'log') {
            return false;
        }
        if ($transport === 'array') {
            return app()->environment(['local', 'testing']);
        }
        if (in_array($transport, ['failover', 'roundrobin'], true)) {
            return ! empty($mailer['mailers']) && collect($mailer['mailers'])->every(fn ($child) => $this->safeMailer($child, [...$seen, $name]));
        }

        return true;
    }
}
