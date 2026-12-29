<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use PDOException;

/** Alta, edición y baja de las listas simples definidas en config/listas.php. */
final class ListController extends AdminController
{
    private const DUPLICATE_KEY = 1062;
    private array $lists;

    public function __construct(private Database $db)
    {
        $this->lists = require ROOT . '/config/listas.php';
    }

    public function index(Request $request, string $list): Response
    {
        $definition = $this->definition($list);
        $rows = $this->db->all("SELECT * FROM {$definition['table']} ORDER BY {$definition['order']}");
        $filter = $definition['filter'] ?? '';
        $selected = $this->filterValue($definition, $request->query('filtro'));
        return $this->page('list', $definition['title'], "lista-$list", [
            'list' => $list,
            'definition' => $definition,
            'total' => count($rows),
            'counts' => $filter ? array_count_values(array_column($rows, $filter)) : [],
            'selected' => $selected,
            'rows' => $selected === '' ? $rows : array_filter($rows, static fn ($row) => $row[$filter] === $selected),
        ]);
    }

    public function create(Request $request, string $list): Response
    {
        $definition = $this->definition($list);
        $defaults = array_map(static fn ($field) => $field['default'] ?? '', $definition['fields']);
        if (isset($definition['filter'])) {
            $defaults[$definition['filter']] = $this->filterValue($definition, $request->query('filtro'));
        }
        return $this->form($list, ['id' => 0] + $defaults);
    }

    public function edit(Request $request, string $list, int $id): Response
    {
        return $this->form($list, $this->row($list, $id));
    }

    public function save(Request $request, string $list, int $id): Response
    {
        $definition = $this->definition($list);
        if ($id) {
            $this->row($list, $id);
        }
        $validator = new Validator();
        $values = [];
        foreach ($definition['fields'] as $key => $field) {
            $values[$key] = $this->read($request, $key, $field, $validator);
        }
        if (isset($values['zip_from'], $values['zip_to'])) {
            $validator->check('zip_to', $values['zip_to'] >= $values['zip_from'], 'Tiene que ser igual o mayor que el primero.');
        }
        if (!$validator->fails()) {
            try {
                $id ? $this->db->update($definition['table'], $values, $id) : $this->db->insert($definition['table'], $values);
                return $this->back($this->listPath($list, $values), 'Guardaste los cambios.');
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? 0) !== self::DUPLICATE_KEY) {
                    throw $e;
                }
                $validator->check(array_key_first($definition['fields']), false, 'Ya hay uno igual cargado.');
            }
        }
        return $this->form($list, ['id' => $id] + $values, $validator->errors());
    }

    public function delete(Request $request, string $list, int $id): Response
    {
        $row = $this->row($list, $id);
        $this->db->run("DELETE FROM {$this->definition($list)['table']} WHERE id = ?", [$id]);
        return $this->back($this->listPath($list, $row), 'Listo, lo borraste.', 'info');
    }

    private function read(Request $request, string $key, array $field, Validator $validator): string|int|null
    {
        $value = str_replace("\r", '', $request->input($key));
        $validator->check($key, empty($field['required']) || $value !== '', 'Completá este dato.');
        switch ($field['type']) {
            case 'bool':
                return (int) $request->inputBool($key);
            case 'date':
                $validator->check($key, $value === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1, 'Revisá la fecha.');
                return $value ?: null;
            case 'select':
                $validator->check($key, isset($field['options'][$value]), 'Elegí una opción.');
                return $value;
            case 'number':
            case 'percent':
            case 'zip':
                [$min, $max] = match ($field['type']) {
                    'percent' => [1, 100],
                    'zip' => [1000, 9999],
                    default => [$field['min'] ?? 0, $field['max'] ?? 100_000_000],
                };
                $number = $value === '' ? 0 : (ctype_digit($value) ? (int) $value : -1);
                $validator->check($key, ($value === '' && empty($field['required'])) || ($number >= $min && $number <= $max), "Escribí un número entre $min y $max, sin puntos.");
                return $number;
            default:
                $value = !empty($field['upper']) ? mb_strtoupper(str_replace(' ', '', $value)) : $value;
                $validator->check($key, mb_strlen($value) <= ($field['max'] ?? 5000), 'Es demasiado largo.');
                return $value;
        }
    }

    /** El filtro pedido, o vacío si no existe. */
    private function filterValue(array $definition, string $value): string
    {
        return isset($definition['filter'], $definition['fields'][$definition['filter']]['options'][$value]) ? $value : '';
    }

    /** Vuelve al listado, en la pestaña del elemento. */
    private function listPath(string $list, array $row): string
    {
        $value = (string) ($row[$this->definition($list)['filter'] ?? ''] ?? '');
        return "/admin/lista/$list" . ($value !== '' ? "?filtro=$value" : '');
    }

    private function definition(string $list): array
    {
        return $this->lists[$list] ?? throw HttpException::notFound();
    }

    private function row(string $list, int $id): array
    {
        return $this->db->one("SELECT * FROM {$this->definition($list)['table']} WHERE id = ?", [$id]) ?? throw HttpException::notFound();
    }

    private function form(string $list, array $row, array $errors = []): Response
    {
        $definition = $this->definition($list);
        return $this->page('list-form', $row['id'] ? $definition['title'] : $definition['new'], "lista-$list", [
            'list' => $list, 'definition' => $definition, 'row' => $row, 'errors' => $errors,
            'listPath' => $this->listPath($list, $row),
        ]);
    }
}
