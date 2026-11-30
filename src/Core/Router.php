<?php

declare(strict_types=1);

namespace App\Core;

use App\Enums\ResponseCodesEnum;
use App\Exceptions\HttpException;
use App\Http\Header;
use App\Http\Request;
use App\Support\ErrorMessages;

/**
 * Роутер: сопоставляет метод и путь запроса с контроллером и действием.
 */
final class Router
{
    /**
     * Плейсхолдер в шаблоне маршрута: {name}.
     *
     * @var string
     */
    private const string PLACEHOLDER_PATTERN = '#\{([a-zA-Z_]+)\}#';

    /**
     * Чем заменяется плейсхолдер: любой сегмент пути без слеша.
     *
     * @var string
     */
    private const string PLACEHOLDER_REGEX = '([^/]+)';

    /**
     * Разделитель методов в заголовке Allow.
     *
     * @var string
     */
    private const string ALLOW_SEPARATOR = ', ';

    /**
     * Инициализация.
     */
    public function __construct(private readonly array $routes)
    {
    }

    /**
     * Находит обработчик запроса: класс контроллера, действие и параметры из пути.
     *
     * HEAD обрабатывается как GET. Если путь существует, но метод не подходит, — 405 с заголовком Allow,
     * если пути нет — 404.
     *
     * @throws HttpException
     */
    public function dispatch(Request $request): array
    {
        // HEAD обрабатывается как GET (тело отбрасывает веб-сервер).
        $method = $request->method() === Request::METHOD_HEAD ? Request::METHOD_GET : $request->method();

        foreach (($this->routes[$method] ?? []) as $pattern => $handler) {
            $params = $this->match($pattern, $request->path());

            if ($params !== null) {
                return [$handler[0], $handler[1], $params];
            }
        }

        $allowed = $this->allowedMethods($request->path());

        if ($allowed !== []) {
            throw new HttpException(ResponseCodesEnum::MethodNotAllowed, ErrorMessages::METHOD_NOT_ALLOWED, [Header::ALLOW => implode(self::ALLOW_SEPARATOR, $allowed)]);
        }

        throw new HttpException(ResponseCodesEnum::NotFound, ErrorMessages::NOT_FOUND);
    }

    /**
     * Возвращает HTTP-методы, для которых зарегистрирован указанный путь.
     */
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

        if (in_array(Request::METHOD_GET, $allowed, true)) {
            $allowed[] = Request::METHOD_HEAD;
        }

        return $allowed;
    }

    /**
     * Сопоставляет путь с шаблоном маршрута и возвращает параметры из {плейсхолдеров} или null.
     */
    private function match(string $pattern, string $path): ?array
    {
        $regex = '#^' . preg_replace(self::PLACEHOLDER_PATTERN, self::PLACEHOLDER_REGEX, $pattern) . '$#';

        if (!preg_match($regex, $path, $matches)) {
            return null;
        }

        array_shift($matches);

        return $matches;
    }
}
