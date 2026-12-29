<?php
declare(strict_types=1);

namespace App\Core;

final class Request
{
    private ?array $json = null;

    public function __construct(
        public readonly string $method,
        public readonly string $path,
        private array $query,
        private array $post,
        private array $files,
        private array $server
    ) {
    }

    public static function fromGlobals(): self
    {
        $path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
        $base = app(Config::class)->basePath();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }
        return new self($_SERVER['REQUEST_METHOD'], '/' . trim($path, '/'), $_GET, $_POST, $_FILES, $_SERVER);
    }

    public function query(string $key, string $default = ''): string
    {
        $value = $this->query[$key] ?? $default;
        return is_string($value) ? trim($value) : $default;
    }

    /** Texto de un formulario, sin espacios en las puntas. */
    public function input(string $key, string $default = ''): string
    {
        $value = $this->post[$key] ?? $default;
        return is_string($value) ? trim($value) : $default;
    }

    /** Solo acepta dígitos: "1.500" no es un número válido y no se interpreta como 1. */
    public function inputInt(string $key, int $default = 0): int
    {
        $value = $this->input($key);
        return ctype_digit($value) ? (int) $value : $default;
    }

    public function inputBool(string $key): bool
    {
        return isset($this->post[$key]);
    }

    public function inputArray(string $key): array
    {
        return is_array($this->post[$key] ?? null) ? $this->post[$key] : [];
    }

    public function json(): array
    {
        return $this->json ??= (array) (json_decode((string) file_get_contents('php://input'), true) ?: []);
    }

    /** Archivo subido (['tmp_name', 'name', 'size', 'error']) o null si no se eligió ninguno. */
    public function file(string $key): ?array
    {
        $file = $this->files[$key] ?? null;
        return $file && !is_array($file['error']) && $file['error'] !== UPLOAD_ERR_NO_FILE ? $file : null;
    }

    /** @return array[] Archivos de un campo múltiple. */
    public function fileList(string $key): array
    {
        $files = $this->files[$key] ?? null;
        if (!$files || !is_array($files['error'])) {
            return [];
        }
        $list = [];
        foreach ($files['error'] as $i => $error) {
            if ($error !== UPLOAD_ERR_NO_FILE) {
                $list[] = ['name' => $files['name'][$i], 'tmp_name' => $files['tmp_name'][$i], 'size' => $files['size'][$i], 'error' => $error];
            }
        }
        return $list;
    }

    public function header(string $name): string
    {
        return (string) ($this->server['HTTP_' . strtoupper(str_replace('-', '_', $name))] ?? '');
    }

    /** La subida superó post_max_size: PHP descarta todo el contenido. */
    public function exceedsPostLimit(): bool
    {
        return $this->method === 'POST' && !$this->post && !$this->files
            && (int) ($this->server['CONTENT_LENGTH'] ?? 0) > ini_bytes('post_max_size');
    }

    public function ip(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '');
    }

    public function isApi(): bool
    {
        return str_starts_with($this->path, '/api/');
    }
}
