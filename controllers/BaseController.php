<?php

declare(strict_types=1);

abstract class BaseController
{
    
    protected function capture(string $filePath, array $data = []): string
    {
        if (!is_file($filePath)) {
            throw new RuntimeException('Vue introuvable : ' . $filePath);
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $filePath;
        return (string) ob_get_clean();
    }

    
    public function render(string $view, array $data = [], string $layout = 'layout'): void
    {
        $viewsRoot = __DIR__ . '/../views/';
        $viewFile = $viewsRoot . $view . '.php';
        $layoutFile = $viewsRoot . $layout . '.php';

        $data['currentPage'] = $data['currentPage'] ?? $view;
        $data['pageTitle'] = $data['pageTitle'] ?? 'Rendezvouya — Santé Tunisie';

        $content = $this->capture($viewFile, $data);
        $data['content'] = $content;

        echo $this->capture($layoutFile, $data);
    }

    
    public static function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
