<?php

declare(strict_types=1);

/**
 * BaseController — Contrôleur de base MVC (Workshop 2 : Template Integration)
 * Gère le rendu modulaire des vues via ob_start() / ob_get_clean() et les layouts Front/Back Office.
 */
abstract class BaseController
{
    /**
     * Capture le rendu HTML d'un fichier PHP avec des variables isolées.
     */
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

    /**
     * Assemble la vue demandée dans son layout Front Office (layout.php) ou Back Office (layout_admin.php).
     */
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

    /**
     * Raccourci d'échappement XSS (htmlspecialchars UTF-8).
     */
    public static function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
