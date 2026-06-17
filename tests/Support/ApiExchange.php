<?php

namespace Tests\Support;

use Illuminate\Testing\TestResponse;

final class ApiExchange
{
    /**
     * Print a formatted HTTP request/response to the terminal.
     * Useful for demos and debugging — run with: php artisan test --group=api-examples
     */
    public static function dump(
        string $title,
        string $method,
        string $uri,
        array|string|null $requestBody,
        TestResponse $response,
    ): void {
        $divider = str_repeat('─', 72);

        fwrite(STDOUT, PHP_EOL.$divider.PHP_EOL);
        fwrite(STDOUT, "  {$title}".PHP_EOL);
        fwrite(STDOUT, $divider.PHP_EOL);
        fwrite(STDOUT, 'REQUEST'.PHP_EOL);
        fwrite(STDOUT, "  {$method} {$uri}".PHP_EOL);

        if ($requestBody !== null) {
            $json = is_array($requestBody)
                ? json_encode($requestBody, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
                : $requestBody;
            fwrite(STDOUT, $json.PHP_EOL);
        }

        fwrite(STDOUT, PHP_EOL.'RESPONSE'.PHP_EOL);
        fwrite(STDOUT, "  HTTP {$response->getStatusCode()}".PHP_EOL);
        fwrite(STDOUT, json_encode(
            $response->json(),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES,
        ).PHP_EOL);
        fwrite(STDOUT, $divider.PHP_EOL.PHP_EOL);
    }
}
