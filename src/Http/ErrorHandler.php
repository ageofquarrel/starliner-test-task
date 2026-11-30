<?php

declare(strict_types=1);

namespace App\Http;

use App\Enums\ResponseCodesEnum;
use App\Exceptions\HttpException;
use App\Support\ErrorMessages;
use Closure;
use Throwable;

/**
 * Превращает всё, что не поймали контроллеры, в ответ.
 *
 * HttpException сохраняет свои статус и заголовки, всё остальное логируется и становится
 * общей ошибкой 500 без подробностей. Пути /api/* получают JSON, остальные — HTML.
 */
final class ErrorHandler
{
    /**
     * Префикс путей API: для них ошибка отдаётся JSON-ом, для остальных — HTML.
     *
     * @var string
     */
    private const string API_PATH_PREFIX = '/api/';

    /**
     * Событие лога для необработанного исключения.
     *
     * @var string
     */
    private const string LOG_EVENT = 'unhandled_exception';

    /**
     * Префикс строки в резервном логе, если сломан основной логгер.
     *
     * @var string
     */
    private const string FALLBACK_LOG_PREFIX = '[unhandled] ';

    /**
     * Кодировка для экранирования сообщения в HTML-ответе.
     *
     * @var string
     */
    private const string HTML_ENCODING = 'UTF-8';

    /**
     * Инициализация.
     */
    public function __construct(
        private readonly Closure $loggerProvider,
        private readonly ?Closure $fallbackLog = null,
    ) {
    }

    /**
     * Строит ответ для необработанного исключения.
     */
    public function handle(Throwable $e, Request $request): Response
    {
        if ($e instanceof HttpException) {
            return $this->respond($request, $e->status(), $e->getMessage(), $e->headers());
        }

        $this->log($e);

        return $this->respond(
            $request,
            ResponseCodesEnum::InternalServerError,
            ErrorMessages::INTERNAL_ERROR
        );
    }

    /**
     * Формирует JSON- или HTML-ответ с ошибкой в зависимости от пути запроса.
     */
    private function respond(Request $request, ResponseCodesEnum $status, string $message, array $headers = []): Response
    {
        $response = str_starts_with($request->path(), self::API_PATH_PREFIX)
            ? Response::json(['success' => false, 'message' => $message], $status)
            : Response::html(htmlspecialchars($message, ENT_QUOTES, self::HTML_ENCODING), $status);

        return $response->withHeaders($headers);
    }

    /**
     * Логирует исключение; если сломан сам логгер, пишет в резервный лог (по умолчанию error_log()).
     */
    private function log(Throwable $e): void
    {
        $context = [
            'exception' => $e::class,
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ];

        try {
            ($this->loggerProvider)()->error(self::LOG_EVENT, $context);
        } catch (Throwable) {
            $line = self::FALLBACK_LOG_PREFIX . json_encode($context, JSON_UNESCAPED_UNICODE);

            $this->fallbackLog !== null ? ($this->fallbackLog)($line) : error_log($line);
        }
    }
}
