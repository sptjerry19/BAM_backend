<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

class TrustProxies extends Middleware
{
    /**
     * The site's own nginx and tunnel containers. The nearest address outside these is the visitor, as Cloudflare saw
     * them; without this every visitor has the address of a container and all share one rate limit.
     *
     * @var array<int, string>|string|null
     */
    protected $proxies = ['127.0.0.1', '10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16'];

    /**
     * Only the address: the containers pass X-Forwarded-Host on as the visitor sent it, so it must not be believed.
     *
     * @var int
     */
    protected $headers =
        Request::HEADER_X_FORWARDED_FOR;
}
