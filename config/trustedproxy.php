<?php

return [
    /* TLS is usually terminated by a load balancer in front of the stateless app servers. */
    'proxies' => env('TRUSTED_PROXIES'),
];
