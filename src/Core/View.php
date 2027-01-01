<?php
declare(strict_types=1);

namespace App\Core;

/** Arma el HTML desde views/. Las plantillas reciben cada dato como variable. */
final class View
{
    public function render(string $template, array $data = [], ?string $layout = 'layouts/shop'): string
    {
        $content = $this->partial($template, $data);
        return $layout === null ? $content : $this->partial($layout, $data + ['content' => $content]);
    }

    public function partial(string $__template, array $__data = []): string
    {
        extract($__data, EXTR_SKIP);
        ob_start();
        try {
            require ROOT . "/views/$__template.php";
        } catch (\Throwable $__error) {
            ob_end_clean();   // que lo que se llegó a armar no aparezca en otra página
            throw $__error;
        }
        return (string) ob_get_clean();
    }
}
