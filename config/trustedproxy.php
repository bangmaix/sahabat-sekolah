<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Daftar IP/CIDR reverse proxy (mis. nginx atau edge Cloudflare) yang
    | dipercaya untuk membaca X-Forwarded-For pada Laravel TrustProxies.
    | Nilai null menonaktifkan kepercayaan header proxy (aman untuk akses langsung).
    |
    */
    'proxies' => env('TRUSTED_PROXIES'),
];
