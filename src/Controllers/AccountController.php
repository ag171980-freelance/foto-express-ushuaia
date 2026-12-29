<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Repositories\OrderRepository;
use App\Services\CustomerAuth;
use App\Services\Mailer;
use App\Services\OrderMailer;
use App\Services\ShopData;
use App\Services\Throttle;

/** Cuenta del cliente: ingreso, registro, contraseña, datos y pedidos. */
final class AccountController
{
    private const MIN_PASSWORD = 8;
    private const RETURN_PATHS = ['/datos', '/carrito', '/cuenta', '/contacto'];

    public function __construct(
        private View $view,
        private ShopData $shopData,
        private CustomerAuth $auth,
        private OrderRepository $orders,
        private OrderMailer $orderMailer,
        private Mailer $mailer,
        private Session $session,
        private Throttle $throttle
    ) {
    }

    public function loginForm(Request $request): Response
    {
        return $this->auth->user() ? Response::redirect('/cuenta') : $this->guestPage('login', 'Ingresar', [
            'returnTo' => $this->returnPath($request->query('volver')),
        ]);
    }

    public function login(Request $request): Response
    {
        $returnTo = $this->returnPath($request->input('volver'));
        if ($this->auth->attempt($request->input('email'), $request->input('password'))) {
            return Response::redirect($returnTo);
        }
        return $this->guestPage('login', 'Ingresar', [
            'returnTo' => $returnTo,
            'old' => ['email' => $request->input('email')],
            'errors' => ['password' => 'El correo o la contraseña no coinciden.'],
        ]);
    }

    public function registerForm(Request $request): Response
    {
        return $this->auth->user() ? Response::redirect('/cuenta') : $this->guestPage('register', 'Crear cuenta', [
            'returnTo' => $this->returnPath($request->query('volver')),
        ]);
    }

    public function register(Request $request): Response
    {
        $this->throttle->hit('register', 10, 60);
        $data = $this->profile($request) + ['email' => $request->input('email')];
        $password = $request->input('password');
        $returnTo = $this->returnPath($request->input('volver'));
        $validator = $this->validateProfile($data)
            ->check('email', Validator::isEmail($data['email']) && mb_strlen($data['email']) <= 190, 'Revisá el correo: parece incompleto.')
            ->check('password', $this->isStrong($password), 'La contraseña tiene que tener al menos ' . self::MIN_PASSWORD . ' caracteres.');
        if (!$validator->fails()) {
            $validator->check('email', !$this->auth->emailExists($data['email']), 'Ya hay una cuenta con ese correo. Ingresá o recuperá la contraseña.');
        }
        if ($validator->fails()) {
            return $this->guestPage('register', 'Crear cuenta', ['returnTo' => $returnTo, 'old' => $data, 'errors' => $validator->errors()]);
        }
        $this->auth->register($data, $password);
        $this->session->flash("Listo, {$data['first_name']}: ya creaste tu cuenta.");
        return Response::redirect($returnTo);
    }

    public function forgotForm(): Response
    {
        return $this->guestPage('forgot', 'Recuperar contraseña');
    }

    /** Responde lo mismo exista o no la cuenta, para no revelar quién es cliente. */
    public function forgot(Request $request): Response
    {
        $this->throttle->hit('forgot', 5, 60);
        $email = $request->input('email');
        if (!Validator::isEmail($email)) {
            return $this->guestPage('forgot', 'Recuperar contraseña', ['old' => ['email' => $email], 'errors' => ['email' => 'Revisá el correo: parece incompleto.']]);
        }
        $token = $this->auth->createResetToken($email);
        if ($token !== null) {
            $this->mailer->send($email, 'Creá una contraseña nueva', 'password-reset', ['link' => absolute_url("/recuperar/$token")]);
        }
        return $this->guestPage('forgot-sent', 'Revisá tu correo', ['email' => $email]);
    }

    public function resetForm(Request $request, string $token): Response
    {
        return $this->guestPage('reset', 'Contraseña nueva', ['isValid' => $this->auth->isValidResetToken($token)]);
    }

    public function reset(Request $request, string $token): Response
    {
        $password = $request->input('password');
        if (!$this->isStrong($password)) {
            return $this->guestPage('reset', 'Contraseña nueva', [
                'isValid' => $this->auth->isValidResetToken($token),
                'errors' => ['password' => 'Usá al menos ' . self::MIN_PASSWORD . ' caracteres.'],
            ]);
        }
        if (!$this->auth->resetPassword($token, $password)) {
            return $this->guestPage('reset', 'Contraseña nueva', ['isValid' => false]);
        }
        $this->session->flash('Guardamos tu contraseña nueva.');
        return Response::redirect('/cuenta');
    }

    public function show(): Response
    {
        $customer = $this->auth->user();
        return $customer ? $this->accountPage($customer) : Response::redirect('/ingresar?volver=/cuenta');
    }

    public function update(Request $request): Response
    {
        $customer = $this->auth->user();
        if (!$customer) {
            return Response::redirect('/ingresar?volver=/cuenta');
        }
        $data = $this->profile($request);
        $validator = $this->validateProfile($data);
        if ($validator->fails()) {
            return $this->accountPage($data + $customer, $validator->errors());
        }
        $this->auth->updateProfile($data);
        $this->session->flash('Guardamos tus datos.');
        return Response::redirect('/cuenta');
    }

    public function logout(): Response
    {
        $this->auth->logout();
        $this->session->flash('Cerraste sesión.', 'info');
        return Response::redirect('/');
    }

    private function profile(Request $request): array
    {
        $limits = ['first_name' => 80, 'last_name' => 80, 'phone' => 40, 'dni' => 12, 'address' => 190, 'city' => 120, 'zip' => 4, 'province' => 60];
        $data = [];
        foreach ($limits as $key => $max) {
            $data[$key] = mb_substr($request->input($key), 0, $max);
        }
        $data['dni'] = str_replace('.', '', $data['dni']);
        $data['wants_promos'] = $request->inputBool('wants_promos');
        return $data;
    }

    private function validateProfile(array $data): Validator
    {
        return (new Validator())
            ->check('first_name', $data['first_name'] !== '', 'Escribí tu nombre.')
            ->check('last_name', $data['last_name'] !== '', 'Escribí tu apellido.')
            ->check('phone', Validator::isPhone($data['phone']), 'Revisá el teléfono: faltan números.')
            ->check('dni', $data['dni'] === '' || Validator::isDni($data['dni']), 'El DNI tiene 7 u 8 números.')
            ->check('zip', $data['zip'] === '' || preg_match('/^\d{4}$/', $data['zip']) === 1, 'Son 4 números.');
    }

    /** Límite alto por las dudas: bcrypt ignora lo que pasa de 72 bytes. */
    private function isStrong(string $password): bool
    {
        return mb_strlen($password) >= self::MIN_PASSWORD && strlen($password) <= 72;
    }

    /** Solo se vuelve a páginas propias conocidas. */
    private function returnPath(string $path): string
    {
        return in_array($path, self::RETURN_PATHS, true) ? $path : '/cuenta';
    }

    private function accountPage(array $customer, array $errors = []): Response
    {
        $orders = array_map(
            fn ($order) => $order + ['message' => $this->orderMailer->message($order, $order['state'])],
            $this->orders->forCustomer((int) $customer['id'])
        );
        return Response::html($this->view->render('account/show', [
            'title' => 'Mi cuenta',
            'page' => 'account',
            'noIndex' => true,
            'customer' => $customer,
            'orders' => $orders,
            'errors' => $errors,
            'shopData' => $this->shopData->basic(),
        ]));
    }

    private function guestPage(string $template, string $title, array $data = []): Response
    {
        return Response::html($this->view->render("account/$template", $data + [
            'title' => $title,
            'page' => 'auth',
            'noIndex' => true,
            'hideFooter' => true,
            'old' => [],
            'errors' => [],
            'shopData' => $this->shopData->basic(),
        ]));
    }
}
