<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Services\Settings;

/** Condiciones de venta: recibir pedidos, compra mínima y retiro urgente. Cada sección se guarda por separado. */
final class SaleTermsController extends AdminController
{
    private const SWITCHES = ['pedidos' => 'store_open', 'urgente' => 'urgent_enabled'];
    private const FIELDS = [
        'pedidos' => ['closed_title', 'closed_text'],
        'minima' => ['min_order'],
        'urgente' => ['urgent_price', 'urgent_time'],
    ];
    private const NUMBERS = ['min_order', 'urgent_price'];

    public function __construct(private Settings $settings)
    {
    }

    public function index(): Response
    {
        return $this->show();
    }

    public function toggle(Request $request, string $section): Response
    {
        $key = self::SWITCHES[$section] ?? throw HttpException::notFound();
        $this->settings->save([$key => $request->input('activo') === '1']);
        return Response::redirect('/admin/condiciones');
    }

    public function save(Request $request, string $section): Response
    {
        $values = [];
        $validator = new Validator();
        foreach (self::FIELDS[$section] ?? throw HttpException::notFound() as $key) {
            if (in_array($key, self::NUMBERS, true)) {
                $values[$key] = $request->inputInt($key, -1);
                $validator->check($key, $values[$key] >= 0, 'Escribí un número, sin puntos.');
            } else {
                $values[$key] = str_replace("\r", '', $request->input($key));
                $validator->check($key, $values[$key] !== '' || $key === 'closed_text', 'Completá este dato.');
            }
        }
        if ($validator->fails()) {
            return $this->show($values, $validator->errors());
        }
        $this->settings->save($values);
        return $this->back('/admin/condiciones', 'Guardaste los cambios. Ya se ven en la web.');
    }

    private function show(array $values = [], array $errors = []): Response
    {
        $keys = array_merge(...array_values(self::FIELDS));
        return $this->page('sale-terms', 'Condiciones de venta', 'contenido-ventas', [
            'values' => $values + array_combine($keys, array_map($this->settings->get(...), $keys)),
            'errors' => $errors,
            'storeOpen' => $this->settings->get('store_open'),
            'urgent' => $this->settings->get('urgent_enabled'),
            'minOrder' => $this->settings->get('min_order'),
        ]);
    }
}
