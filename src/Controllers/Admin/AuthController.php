<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AdminAuth;
use App\Services\Maintenance;

final class AuthController extends AdminController
{
    private const MIN_PASSWORD = 10;

    public function __construct(private AdminAuth $auth, private View $view, private Session $session, private Maintenance $maintenance)
    {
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

    public function passwordForm(): Response
    {
        return $this->page('password', 'Cambiar contraseña', 'clave');
    }

    public function changePassword(Request $request): Response
    {
        $new = $request->input('new');
        $errors = match (true) {
            mb_strlen($new) < self::MIN_PASSWORD || strlen($new) > 72 => ['new' => 'Usá al menos ' . self::MIN_PASSWORD . ' caracteres.'],
            $new !== $request->input('repeat') => ['repeat' => 'Las contraseñas no coinciden.'],
            !$this->auth->changePassword($request->input('current'), $new) => ['current' => 'No es tu contraseña actual.'],
            default => [],
        };
        return $errors
            ? $this->page('password', 'Cambiar contraseña', 'clave', ['errors' => $errors])
            : $this->back('/admin/clave', 'Cambiaste la contraseña.');
    }

    private function loginPage(string $email = '', string $error = ''): Response
    {
        return Response::html($this->view->render('admin/login', compact('email', 'error'), null));
    }
}
