<?php

class DeprecationMiddleware
{
    public function before(): void
    {
        $url = Flight::request()->url;
        if ($url !== '/api/v1' && !str_starts_with($url, '/api/v1/')) {
            return;
        }

        $response = Flight::response();
        $response->header('Deprecation', 'true');
        $response->header('Sunset', 'Wed, 30 Jun 2027 23:59:59 GMT');
        $response->header('Link', '</api/v2>; rel="successor-version"');
    }
}
