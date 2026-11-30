<?php

declare(strict_types=1);

namespace App\Core;

use App\Http\HttpException;
use App\Http\Request;
use App\Http\ResponseCodesEnum;
use App\Support\ErrorMessages;

final class Router
{
    /** @param array<string, array<string, array{0: class-string, 1: string}>> $routes */
    public function __construct(private readonly array $routes)
    {
    }

    /**
     * @return array{0: class-string, 1: string, 2: array<int, string>}
     *
     * @throws HttpException
     */
    public function dispatch(Request $request): array
    {
        // HEAD обрабатывается как GET (тело отбрасывает веб-сервер).
        $method = $request->method() === 'HEAD' ? 'GET' : $request->method();

        foreach (($this->routes[$method] ?? []) as $pattern => $handler) {
            $params = $this->match($pattern, $request->path());

            if ($params !== null) {
                return [$handler[0], $handler[1], $params];
            }
        }

        $allowed = $this->allowedMethods($request->path());

        if ($allowed !== []) {
            throw new HttpException(ResponseCodesEnum::MethodNotAllowed, ErrorMessages::METHOD_NOT_ALLOWED, ['Allow' => implode(', ', $allowed)]);
        }

        throw new HttpException(ResponseCodesEnum::NotFound, ErrorMessages::NOT_FOUND);
    }

    /** @return list<string> */
    private function allowedMethods(string $path): array
    {
        $allowed = [];

        foreach ($this->routes as $method => $routes) {
            foreach ($routes as $pattern => $_) {
                if ($this->match($pattern, $path) !== null) {
                    $allowed[] = $method;
                    break;
                }
            }
        }

        if (in_array('GET', $allowed, true)) {
            $allowed[] = 'HEAD';
        }

        return $allowed;
    }

    /** @return array<int, string>|null */
    private function match(string $pattern, string $path): ?array
    {
        $regex = preg_replace('#\{([a-zA-Z_]+)\}#', '([^/]+)', $pattern);
        $regex = '#^' . $regex . '$#';

        if (!preg_match($regex, $path, $matches)) {
            return null;
        }

        array_shift($matches);

        return $matches;
    }
}
