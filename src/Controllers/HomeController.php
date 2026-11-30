<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Response;

/**
 * Контроллер главной страницы с формой поиска маршрута.
 */
final class HomeController extends Controller
{
    /**
     * Показывает главную страницу с формой.
     *
     * @throws \SmartyException
     */
    public function index(): Response
    {
        return $this->render('home/index.tpl');
    }
}
