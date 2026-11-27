<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Http\Request;
use App\Http\Response;
use App\Http\ResponseCodesEnum;
use App\Support\ErrorMessages;

abstract class Controller
{
    public function __construct(
        protected View $view,
        protected Request $request,
    ) {
    }

    /** @param array<string, mixed> $data */
    protected function render(string $template, array $data = []): Response
    {
        return Response::html($this->view->render($template, $data));
    }

    /** @param array<string, mixed> $data */
    protected function json(array $data, ResponseCodesEnum $status = ResponseCodesEnum::Ok): Response
    {
        return Response::json($data, $status);
    }

    protected function notFound(string $body = ErrorMessages::NOT_FOUND): Response
    {
        return Response::notFound($body);
    }
}
