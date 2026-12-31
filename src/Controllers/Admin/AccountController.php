<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Repositories\AdminRepository;
use App\Services\AdminAuth;
use App\Services\Permission;

/** Cuentas de rol admin, que administra el superadmin. No se borran: se desactivan, así queda quién confirmó cada pago. */
final class AccountController extends AdminController
{
    public function __construct(private AdminRepository $admins)
    {
    }

    public function index(): Response
    {
        return $this->page('accounts', 'Cuentas', 'cuentas', ['accounts' => $this->admins->all()]);
    }

    public function create(): Response
    {
        return $this->form(['id' => 0, 'name' => '', 'email' => '', 'permissions' => Permission::join(Permission::DEFAULTS)]);
    }

    public function edit(Request $request, int $id): Response
    {
        return $this->form($this->account($id));
    }

    public function save(Request $request, int $id): Response
    {
        $account = $id ? $this->account($id) : ['id' => 0];
        $name = $request->input('name');
        $email = mb_strtolower($request->input('email'));
        $password = $request->input('password');
        $permissions = Permission::clean($request->inputArray('permissions'));
        $validator = (new Validator())
            ->check('name', $name !== '' && mb_strlen($name) <= 80, 'Escribí el nombre.')
            ->check('email', Validator::isEmail($email) && mb_strlen($email) <= 190, 'Revisá el correo.')
            ->check('email', !$this->admins->emailTaken($email, $id), 'Ya hay una cuenta con ese correo.')
            ->check('permissions', $permissions !== [], 'Marcá al menos una sección.');
        if (!$id) {
            $validator->check('password', AdminAuth::isValidPassword($password), AdminAuth::PASSWORD_RULE);
        }
        if ($validator->fails()) {
            return $this->form(['name' => $name, 'email' => $email, 'permissions' => Permission::join($permissions)] + $account, $validator->errors());
        }
        if ($id) {
            $this->admins->update($id, $name, $email, $permissions);
            return $this->back('/admin/cuentas', "Guardaste los datos de $name.");
        }
        $this->admins->create($name, $email, $password, $permissions);
        return $this->back('/admin/cuentas', "Creaste la cuenta de $name. Pasale el correo y la contraseña para que ingrese.");
    }

    public function password(Request $request, int $id): Response
    {
        $account = $this->account($id);
        $password = $request->input('password');
        if (!AdminAuth::isValidPassword($password)) {
            return $this->form($account, ['password' => AdminAuth::PASSWORD_RULE]);
        }
        $this->admins->setPassword($id, $password);
        return $this->back('/admin/cuentas', "Cambiaste la contraseña de {$account['name']}. Si tenía el panel abierto, va a tener que ingresar de nuevo.");
    }

    public function setActive(Request $request, int $id): Response
    {
        $account = $this->account($id);
        $active = $request->input('activo') === '1';
        $this->admins->setActive($id, $active);
        return $active
            ? $this->back('/admin/cuentas', "{$account['name']} ya puede ingresar al panel.")
            : $this->back('/admin/cuentas', "Desactivaste la cuenta de {$account['name']}. Ya no puede entrar al panel.", 'info');
    }

    private function form(array $account, array $errors = []): Response
    {
        return $this->page('account', $account['id'] ? 'Editar cuenta' : 'Nueva cuenta', 'cuentas', [
            'account' => $account,
            'errors' => $errors,
            'granted' => Permission::parse($account['permissions']),
        ]);
    }

    private function account(int $id): array
    {
        return $this->admins->findAdmin($id) ?? throw HttpException::notFound();
    }
}
