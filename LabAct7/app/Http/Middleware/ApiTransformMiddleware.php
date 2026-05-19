<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ApiTransformMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $this->convertRequestBodyToSnakeCase($request);

        $response = $next($request);

        return $this->convertResponseToCamelCase($response);
    }

    protected function convertRequestBodyToSnakeCase(Request $request): void
    {
        if ($request->isJson()) {
            $data = $request->json()->all();
            if (is_array($data)) {
                $request->merge($this->convertKeys($data, fn ($key) => Str::snake($key)));
            }
        }
    }

    protected function convertResponseToCamelCase(Response $response): Response
    {
        $content = json_decode($response->getContent(), true);
        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($content)) {
            return $response;
        }

        $response->setContent(json_encode($this->convertKeys($content, fn ($key) => Str::camel($key))));
        $response->headers->set('Content-Type', 'application/json');

        return $response;
    }

    protected function convertKeys(array $data, callable $transform): array
    {
        return array_combine(
            array_map($transform, array_keys($data)),
            array_map(function ($value) use ($transform) {
                if (is_array($value)) {
                    return $this->convertKeys($value, $transform);
                }

                return $value;
            }, $data)
        );
    }
}
