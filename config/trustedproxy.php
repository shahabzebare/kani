<?php

declare(strict_types=1);

return [

    /*
     * The proxies in front of the application, as a comma-separated list of addresses or ranges, or "*" when the
     * application can only be reached through the proxy. Without this, every visitor has the proxy's IP address.
     */
    'proxies' => env('TRUSTED_PROXIES'),

];
