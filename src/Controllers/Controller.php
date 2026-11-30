<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Enums\ResponseCodesEnum;
use App\Http\Request;
use App\Http\Response;
use App\Support\ErrorMessages;
use SmartyException;

/**
 * Базовый контроллер: доступ к шаблонизатору и запросу, хелперы для HTML- и JSON-ответов.
 */
abstract class Controller
{
    /**
     * Инициализация.
     */
    public function __construct(
        protected View $view,
        protected Request $request,
    ) {
    }

    /**
     * Рендерит шаблон Smarty и возвращает HTML-ответ.
     *
     * @throws SmartyException
     */
    protected function render(string $template, array $data = []): Response
    {
        return Response::html($this->view->render($template, $data));
    }

    /**
     * Возвращает JSON-ответ с указанным HTTP-статусом.
     */
    protected function json(array $data, ResponseCodesEnum $status = ResponseCodesEnum::Ok): Response
    {
        return Response::json($data, $status);
    }

    /**
     * Возвращает HTML-ответ 404.
     */
    protected function notFound(string $body = ErrorMessages::NOT_FOUND): Response
    {
        return Response::notFound($body);
    }
}
