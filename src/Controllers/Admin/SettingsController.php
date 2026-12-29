<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Services\MediaUploader;
use App\Services\Settings;
use DomainException;

/** Contenido del sitio: un formulario por grupo de config/settings.php. */
final class SettingsController extends AdminController
{
    public function __construct(private Settings $settings, private MediaUploader $media)
    {
    }

    public function form(Request $request, string $group): Response
    {
        return $this->show($group, $this->currentValues($group));
    }

    public function save(Request $request, string $group): Response
    {
        $values = [];
        $oldImages = [];
        $validator = new Validator();
        foreach ($this->group($group)['fields'] as $key => $field) {
            if ($field['type'] === 'image') {
                $image = $this->readImage($request, $key, $validator);
                if ($image !== null) {
                    $oldImages[] = (string) $this->settings->get($key);
                    $values[$key] = $image;
                }
                continue;
            }
            $values[$key] = $this->read($request, $key, $field['type']);
            $this->validate($validator, $key, $field['type'], $values[$key]);
        }
        if ($validator->fails()) {
            foreach ($this->group($group)['fields'] as $key => $field) {
                if ($field['type'] === 'image' && isset($values[$key])) {
                    $this->media->delete((string) $values[$key]);
                    unset($values[$key]);
                }
            }
            return $this->show($group, $values + $this->currentValues($group), $validator->errors());
        }
        $this->settings->save($values);
        array_map($this->media->delete(...), $oldImages);
        return $this->back("/admin/contenido/$group", 'Guardaste los cambios. Ya se ven en la web.');
    }

    private function read(Request $request, string $key, string $type): string|int|bool
    {
        return match ($type) {
            'bool' => $request->inputBool($key),
            'number' => $request->inputInt($key, -1),
            default => str_replace("\r", '', $request->input($key)),
        };
    }

    /** Imagen nueva, '' si se quitó, o null si no se tocó. */
    private function readImage(Request $request, string $key, Validator $validator): ?string
    {
        $file = $request->file($key);
        if ($file) {
            try {
                return $this->media->store($file);
            } catch (DomainException $e) {
                $validator->check($key, false, $e->getMessage());
                return null;
            }
        }
        return $request->inputBool("remove_$key") ? '' : null;
    }

    private function validate(Validator $validator, string $key, string $type, string|int|bool $value): void
    {
        match ($type) {
            'number' => $validator->check($key, $value >= 0, 'Escribí un número, sin puntos.'),
            'email' => $validator->check($key, $value === '' || Validator::isEmail((string) $value), 'Revisá el mail.'),
            'url' => $validator->check($key, $value === '' || preg_match('#^https?://\S+$#', (string) $value) === 1, 'Pegá el enlace completo, con https://.'),
            'color' => $validator->check($key, preg_match('/^#[0-9a-f]{6}$/i', (string) $value) === 1, 'Elegí un color.'),
            default => null,
        };
        if ($key === 'whatsapp') {
            $validator->check($key, $value === '' || preg_match('/^\d{11,15}$/', (string) $value) === 1, 'Solo números, con país y área: 5492901403484.');
        }
        if ($key === 'name') {
            $validator->check($key, $value !== '', 'Escribí el nombre del local.');
        }
    }

    private function currentValues(string $group): array
    {
        $keys = array_keys($this->group($group)['fields']);
        return array_combine($keys, array_map($this->settings->get(...), $keys));
    }

    private function group(string $key): array
    {
        $group = $this->settings->groups()[$key] ?? throw HttpException::notFound();
        return isset($group['path']) ? throw HttpException::notFound() : $group;
    }

    private function show(string $group, array $values, array $errors = []): Response
    {
        $definition = $this->group($group);
        return $this->page('settings', $definition['title'], "contenido-$group", [
            'groupKey' => $group, 'group' => $definition, 'values' => $values, 'errors' => $errors,
        ]);
    }
}
