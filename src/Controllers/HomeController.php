<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Response;
use SmartyException;

/**
 * Контроллер главной страницы с формой поиска маршрута.
 */
final class HomeController extends Controller
{
    /**
     * Шаблон главной страницы.
     *
     * @var string
     */
    private const string TEMPLATE = 'home/index.tpl';

    /**
     * Показывает главную страницу с формой.
     *
     * @throws SmartyException
     */
    public function index(): Response
    {
        return $this->render(self::TEMPLATE);
    }
}
