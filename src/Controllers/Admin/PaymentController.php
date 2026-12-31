<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Services\AdminAuth;
use App\Services\MercadoPagoAccount;
use App\Services\MercadoPagoApi;
use App\Services\Settings;

/** Métodos de pago: cuáles se aceptan y los datos de la cuenta para transferencias. */
final class PaymentController extends AdminController
{
    private const SWITCHES = ['mercadopago' => 'pay_mercadopago', 'transferencia' => 'pay_transfer', 'local' => 'pay_store'];
    private const BANK_FIELDS = ['bank_alias', 'bank_cbu', 'bank_name', 'bank_holder'];

    public function __construct(
        private Settings $settings,
        private MercadoPagoAccount $mercadoPago,
        private MercadoPagoApi $api,
        private AdminAuth $auth
    ) {
    }

    public function index(): Response
    {
        return $this->show(array_combine(self::BANK_FIELDS, array_map($this->settings->get(...), self::BANK_FIELDS)));
    }

    public function toggle(Request $request, string $method): Response
    {
        $key = self::SWITCHES[$method] ?? throw HttpException::notFound();
        $this->settings->save([$key => $request->input('activo') === '1']);
        return Response::redirect('/admin/pagos');
    }

    public function saveTransfer(Request $request): Response
    {
        $bank = array_combine(self::BANK_FIELDS, array_map($request->input(...), self::BANK_FIELDS));
        $bank['bank_cbu'] = (string) preg_replace('/[\s.-]+/', '', $bank['bank_cbu']);
        $validator = (new Validator())
            ->check('bank_alias', $bank['bank_alias'] !== '' || $bank['bank_cbu'] !== '', 'Completá el alias o el CBU.')
            ->check('bank_alias', $bank['bank_alias'] === '' || preg_match('/^[a-z0-9.-]{6,20}$/i', $bank['bank_alias']) === 1, 'Revisalo: lleva de 6 a 20 letras, números, puntos o guiones.')
            ->check('bank_cbu', $bank['bank_cbu'] === '' || preg_match('/^\d{22}$/', $bank['bank_cbu']) === 1, 'Revisalo: son 22 números.');
        if ($validator->fails()) {
            return $this->show($bank, $validator->errors());
        }
        $this->settings->save($bank);
        return $this->back('/admin/pagos', 'Guardaste los datos de la cuenta.');
    }

    private function show(array $bank, array $errors = []): Response
    {
        return $this->page('payments', 'Métodos de pago', 'contenido-pagos', [
            'bank' => $bank,
            'errors' => $errors,
            'hasAccount' => $this->settings->get('bank_alias') || $this->settings->get('bank_cbu'),
            'mercadoPago' => [
                'account' => $this->mercadoPago->info(),
                'isConnected' => $this->mercadoPago->isConnected(),
                'isOn' => $this->settings->get('pay_mercadopago') && $this->mercadoPago->isConnected(),
                'canConnect' => $this->api->isConfigured(),
                'isOwner' => $this->auth->isSuper(),
                'isTest' => $this->api->isTest(),
            ],
            'transfer' => $this->settings->get('pay_transfer'),
            'store' => $this->settings->get('pay_store'),
        ]);
    }
}
