<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\MercadoPagoAccount;
use App\Services\MercadoPagoApi;
use App\Services\MercadoPagoException;
use App\Services\MercadoPagoPayments;

/** Conectar y desconectar la cuenta de Mercado Pago del local. Solo el superadmin. */
final class MercadoPagoController extends AdminController
{
    private const PAGE = '/admin/pagos';
    private const RETURN_PATH = '/admin/mercadopago/vuelta';   // igual que en la aplicación de Mercado Pago

    public function __construct(
        private MercadoPagoApi $api,
        private MercadoPagoAccount $account,
        private MercadoPagoPayments $payments,
        private Session $session
    ) {
    }

    public function connect(): Response
    {
        if (!$this->api->isConfigured()) {
            throw HttpException::notFound();
        }
        $state = bin2hex(random_bytes(16));
        $verifier = MercadoPagoApi::base64Url(random_bytes(48));
        $this->session->set('mercadopago_connect', ['state' => $state, 'verifier' => $verifier]);
        return Response::external($this->api->authUrl($state, $verifier, absolute_url(self::RETURN_PATH)));
    }

    /** Mercado Pago devuelve al dueño acá, con un código que se cambia por el permiso. */
    public function callback(Request $request): Response
    {
        $started = (array) $this->session->get('mercadopago_connect');
        $this->session->forget('mercadopago_connect');
        $code = $request->query('code');
        if ($code === '' || !hash_equals((string) ($started['state'] ?? ''), $request->query('state')) || empty($started['state'])) {
            return $this->back(self::PAGE, 'No se conectó la cuenta. Tocá Conectar cuenta y aceptá el permiso en Mercado Pago.', 'error');
        }
        try {
            $grant = $this->api->exchangeCode($code, $started['verifier'], absolute_url(self::RETURN_PATH));
            if ((string) ($grant['user_id'] ?? '') !== $this->account->userId()) {
                $this->payments->closeAll();   // cambia de cuenta: los cobros abiertos eran de la otra
            }
            $this->account->connect($grant);
        } catch (HttpException $e) {
            return $this->back(self::PAGE, $e->getMessage(), 'error');
        } catch (MercadoPagoException $e) {
            error_log($e->getMessage());
            return $this->back(self::PAGE, 'Mercado Pago no confirmó la conexión. Probá de nuevo en unos minutos.', 'error');
        }
        return $this->back(self::PAGE, 'Conectaste la cuenta. Ya podés cobrar con Mercado Pago.');
    }

    public function disconnect(): Response
    {
        $this->payments->closeAll();
        $this->account->disconnect();
        return $this->back(self::PAGE, 'Desconectaste la cuenta de Mercado Pago.', 'info');
    }
}
