<?php

namespace App\Services\Payment;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class MomoSandbox
{
    private const HOST = 'test-payment.momo.vn';

    public function enabled(): bool
    {
        $config = config('payments.momo');

        return ! app()->environment('production')
            && $config['enabled'] && filled($config['partner']) && filled($config['access'])
            && filled($config['secret']) && $this->https($config['ipn']) && $this->https($config['return']);
    }

    private function https(?string $url): bool
    {
        return parse_url((string) $url, PHP_URL_SCHEME) === 'https' && filled(parse_url((string) $url, PHP_URL_HOST));
    }

    public function create(object $attempt): string
    {
        $payload = [
            'amount' => (int) $attempt->amount,
            'extraData' => '',
            'ipnUrl' => config('payments.momo.ipn'),
            'orderId' => $attempt->reference,
            'orderInfo' => 'JBAM '.$attempt->reference,
            'partnerCode' => config('payments.momo.partner'),
            'redirectUrl' => config('payments.momo.return'),
            'requestId' => $attempt->reference,
            'requestType' => 'captureWallet',
        ];
        $result = $this->post('create', $payload);
        $url = $result['payUrl'] ?? '';
        if (($result['resultCode'] ?? null) !== 0 || ($result['orderId'] ?? null) !== $attempt->reference
            || ! $this->https($url) || parse_url($url, PHP_URL_HOST) !== self::HOST) {
            throw new \RuntimeException('MoMo checkout unavailable');
        }

        return $url;
    }

    public function query(string $reference): array
    {
        return $this->post('query', [
            'orderId' => $reference,
            'partnerCode' => config('payments.momo.partner'),
            'requestId' => (string) Str::uuid(),
        ]);
    }

    public function verify(array $payload): bool
    {
        $keys = ['amount', 'extraData', 'message', 'orderId', 'orderInfo', 'orderType', 'partnerCode', 'payType', 'requestId', 'responseTime', 'resultCode', 'transId'];
        $signed = array_intersect_key($payload, array_flip($keys));

        return count($signed) === count($keys)
            && ($signed['partnerCode'] ?? null) === config('payments.momo.partner')
            && hash_equals($this->signature($signed), $payload['signature'] ?? '');
    }

    private function signature(array $payload): string
    {
        $payload['accessKey'] = config('payments.momo.access');
        ksort($payload);
        $parts = [];
        foreach ($payload as $key => $value) {
            $parts[] = $key.'='.$value;
        }

        return hash_hmac('sha256', implode('&', $parts), config('payments.momo.secret'));
    }

    private function post(string $operation, array $payload): array
    {
        $payload['signature'] = $this->signature($payload);

        return Http::acceptJson()->connectTimeout(5)->timeout(35)->withoutRedirecting()
            ->post('https://'.self::HOST.'/v2/gateway/api/'.$operation, $payload + ['lang' => 'vi'])
            ->throw()->json();
    }
}
