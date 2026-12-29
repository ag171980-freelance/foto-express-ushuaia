<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/** Datos editables desde el panel. La lista y los valores iniciales están en config/settings.php. */
final class Settings
{
    private array $groups;
    private array $fields = [];
    private ?array $saved = null;

    public function __construct(private Database $db)
    {
        $this->groups = require ROOT . '/config/settings.php';
        foreach ($this->groups as $group) {
            $this->fields += $group['fields'];
        }
    }

    public function get(string $key): string|int|bool
    {
        $field = $this->fields[$key] ?? throw new \InvalidArgumentException("No existe el ajuste \"$key\".");
        $this->saved ??= array_column($this->db->all('SELECT name, value FROM settings'), 'value', 'name');
        $value = $this->saved[$key] ?? $field['default'];
        return match ($field['type']) {
            'number' => (int) $value,
            'bool' => (bool) $value,
            default => (string) $value,
        };
    }

    public function groups(): array
    {
        return $this->groups;
    }

    /** @param array<string, string|int|bool> $values */
    public function save(array $values): void
    {
        foreach (array_intersect_key($values, $this->fields) as $key => $value) {
            $this->db->run(
                'INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)',
                [$key, (string) (is_bool($value) ? (int) $value : $value)]
            );
        }
        $this->saved = null;
    }

    public function fullAddress(): string
    {
        return implode(', ', array_filter([$this->get('address'), $this->get('city')]));
    }
}
