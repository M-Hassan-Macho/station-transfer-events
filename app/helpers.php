<?php

use Illuminate\Http\JsonResponse;

if (! function_exists('errorResponse')) {
    /**
     * @param  array<string, list<string>>  $errors
     */
    function errorResponse(string $message, int $status = 400, array $errors = []): JsonResponse
    {
        $payload = ['message' => $message];

        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }
}
