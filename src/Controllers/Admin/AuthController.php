<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Services\AdminAuth;
use App\Services\Mailer;
use App\Services\Maintenance;
use App\Services\Throttle;

final class AuthController extends AdminController
{
    public function __construct(
        private AdminAuth $auth,
        private View $view,
        private Session $session,
        private Maintenance $maintenance,
        private Mailer $mailer,
        private Throttle $throttle
    ) {
    }

    public function form(): Response
    {
        return $this->auth->user() ? Response::redirect('/admin') : $this->loginPage();
    }

    public function login(Request $request): Response
    {
        if (!$this->auth->attempt($request->input('email'), $request->input('password'))) {
            return $this->loginPage($request->input('email'), 'El correo o la contraseña no coinciden.');
        }
        $this->maintenance->runDaily();
        return Response::redirect('/admin');
    }

    public function logout(): Response
    {
        $this->auth->logout();
        return Response::redirect('/admin/ingresar');
    }

    public function forgotForm(): Response
    {
        return $this->forgotPage();
    }

    /** Responde lo mismo exista o no la cuenta, para no revelar quién entra al panel. */
    public function forgot(Request $request): Response
    {
        $this->throttle->hit('admin-forgot', 5, 60);
        $email = $request->input('email');
        if (!Validator::isEmail($email)) {
            return $this->forgotPage($email, 'Revisá el correo: parece incompleto.');
        }
        $token = $this->auth->createResetToken($email);
        if ($token !== null) {
            $this->mailer->send($email, 'Creá una contraseña nueva para el panel', 'password-reset', [
                'link' => absolute_url("/admin/recuperar/$token"),
                'lead' => 'Es la que usás para entrar al panel del local. El enlace vence en una hora y sirve una sola vez.',
            ]);
        }
        return $this->guestPage('forgot-sent', 'Revisá tu correo', ['email' => $email]);
    }

    public function resetForm(Request $request, string $token): Response
    {
        return $this->resetPage($this->auth->isValidResetToken($token));
    }

    public function reset(Request $request, string $token): Response
    {
        if (!$this->auth->isValidResetToken($token)) {
            return $this->resetPage(false);
        }
        $new = $request->input('new');
        $errors = self::newPasswordErrors($new, $request->input('repeat'));
        if ($errors) {
            return $this->resetPage(true, $errors);
        }
        return $this->auth->resetPassword($token, $new)
            ? $this->back($this->auth->home(), 'Guardaste tu contraseña nueva.')
            : $this->resetPage(false);
    }

    public function passwordForm(): Response
    {
        return $this->page('password', 'Cambiar contraseña', 'clave');
    }

    public function changePassword(Request $request): Response
    {
        $new = $request->input('new');
        $errors = self::newPasswordErrors($new, $request->input('repeat'));
        if (!$errors && !$this->auth->changePassword($request->input('current'), $new)) {
            $errors = ['current' => 'No es tu contraseña actual.'];
        }
        return $errors
            ? $this->page('password', 'Cambiar contraseña', 'clave', ['errors' => $errors])
            : $this->back('/admin/clave', 'Cambiaste la contraseña.');
    }

    private function loginPage(string $email = '', string $error = ''): Response
    {
        return $this->guestPage('login', 'Ingresar al panel', compact('email', 'error'));
    }

    private function forgotPage(string $email = '', string $error = ''): Response
    {
        return $this->guestPage('forgot', 'Recuperar contraseña', compact('email', 'error'));
    }

    private function resetPage(bool $isValid, array $errors = []): Response
    {
        return $this->guestPage('reset', 'Contraseña nueva', compact('isValid', 'errors'));
    }

    private function guestPage(string $template, string $title, array $data): Response
    {
        return Response::html($this->view->render("admin/$template", $data + ['title' => $title], 'layouts/admin-guest'));
    }

    private static function newPasswordErrors(string $new, string $repeat): array
    {
        return match (true) {
            !AdminAuth::isValidPassword($new) => ['new' => AdminAuth::PASSWORD_RULE],
            $new !== $repeat => ['repeat' => 'Las contraseñas no coinciden.'],
            default => [],
        };
    }
}
