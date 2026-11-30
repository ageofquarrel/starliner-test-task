<?php

declare(strict_types=1);

namespace App\Core;

use Smarty;
use SmartyException;

/**
 * Обёртка над Smarty для рендеринга шаблонов.
 */
final class View
{
    /**
     * Директория шаблонов относительно корня проекта.
     *
     * @var string
     */
    private const string TEMPLATE_DIR = '/templates';

    /**
     * Директория скомпилированных шаблонов и кэша Smarty относительно корня проекта.
     *
     * @var string
     */
    private const string CACHE_DIR = '/storage/cache/smarty';

    private Smarty $smarty;

    /**
     * Инициализация.
     */
    public function __construct(string $basePath)
    {
        $this->smarty = new Smarty();
        $this->smarty->setTemplateDir($basePath . self::TEMPLATE_DIR);
        $this->smarty->setCompileDir($basePath . self::CACHE_DIR);
        $this->smarty->setCacheDir($basePath . self::CACHE_DIR);
    }

    /**
     * Рендерит шаблон с переданными данными и возвращает HTML.
     *
     * @throws SmartyException
     */
    public function render(string $template, array $data = []): string
    {
        foreach ($data as $key => $value) {
            $this->smarty->assign($key, $value);
        }

        return $this->smarty->fetch($template);
    }
}
