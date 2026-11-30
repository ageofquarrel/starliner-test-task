<?php

declare(strict_types=1);

namespace App\Core;

use Smarty;

/**
 * Обёртка над Smarty для рендеринга шаблонов.
 */
final class View
{
    private Smarty $smarty;

    /**
     * Инициализация.
     */
    public function __construct(string $basePath)
    {
        $this->smarty = new Smarty();
        $this->smarty->setTemplateDir($basePath . '/templates');
        $this->smarty->setCompileDir($basePath . '/storage/cache/smarty');
        $this->smarty->setCacheDir($basePath . '/storage/cache/smarty');
    }

    /**
     * Рендерит шаблон с переданными данными и возвращает HTML.
     *
     * @throws \SmartyException
     */
    public function render(string $template, array $data = []): string
    {
        foreach ($data as $key => $value) {
            $this->smarty->assign($key, $value);
        }

        return $this->smarty->fetch($template);
    }
}
