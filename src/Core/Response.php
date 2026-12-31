<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    private function __construct(
        private int $status,
        private array $headers,
        private string $body = '',
        private ?string $file = null,
        private bool $deleteAfter = false
    ) {
    }

    public static function html(string $body, int $status = 200): self
    {
        return new self($status, ['Content-Type' => 'text/html; charset=utf-8', 'Cache-Control' => 'no-store'], $body);
    }

    public static function json(array $data, int $status = 200): self
    {
        return new self(
            $status,
            ['Content-Type' => 'application/json; charset=utf-8', 'Cache-Control' => 'no-store'],
            (string) json_encode($data, JSON_UNESCAPED_UNICODE)
        );
    }

    public static function redirect(string $path): self
    {
        return new self(303, ['Location' => url($path)]);
    }

    /** A otro sitio. La dirección no puede salir de lo que escribe un visitante. */
    public static function external(string $url): self
    {
        return new self(303, ['Location' => $url, 'Cache-Control' => 'no-store']);
    }

    /** Muestra un archivo privado en el navegador (por ejemplo, una miniatura). */
    public static function inline(string $file, string $type): self
    {
        return new self(200, ['Content-Type' => $type, 'Cache-Control' => 'private, max-age=86400'], '', $file);
    }

    public static function download(string $file, string $name, bool $deleteAfter = false): self
    {
        $ascii = preg_replace('/[^A-Za-z0-9._-]+/', '-', $name);
        return new self(200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => "attachment; filename=\"$ascii\"; filename*=UTF-8''" . rawurlencode($name),
            'Cache-Control' => 'no-store',
        ], '', $file, $deleteAfter);
    }

    public function send(): void
    {
        http_response_code($this->status);
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        // El único script escrito en la página es el mapa de módulos: se permite ese texto exacto.
        $importMap = str_contains($this->body, '<script type="importmap">')
            ? " 'sha256-" . base64_encode(hash('sha256', js_import_map(), true)) . "'" : '';
        header("Content-Security-Policy: default-src 'self'; script-src 'self'$importMap; img-src 'self' data: blob: https://*.googleusercontent.com; style-src 'self' 'unsafe-inline'; "
            . "frame-src https://www.google.com; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
        foreach ($this->headers as $name => $value) {
            header("$name: $value");
        }
        if ($this->file === null) {
            echo $this->body;
            return;
        }
        header('Content-Length: ' . filesize($this->file));
        while (ob_get_level()) {
            ob_end_clean();
        }
        set_time_limit(0);
        ignore_user_abort(true);   // para borrar el temporal aunque se cancele la descarga
        readfile($this->file);
        if ($this->deleteAfter) {
            unlink($this->file);
        }
    }
}
