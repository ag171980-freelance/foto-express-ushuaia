<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\ContentRepository;
use App\Repositories\OrderRepository;
use App\Services\AdminAuth;
use App\Services\Settings;

/** Lo que comparten las pantallas del panel. */
abstract class AdminController
{
    protected function page(string $template, string $title, string $section, array $data = []): Response
    {
        $counts = app(OrderRepository::class)->countByStatus();
        return Response::html(app(View::class)->render("admin/$template", $data + [
            'title' => $title,
            'section' => $section,
            'errors' => [],
            'flash' => app(Session::class)->pullFlash(),
            'user' => app(AdminAuth::class)->user(),
            'settingGroups' => app(Settings::class)->groups(),
            'openOrders' => ($counts['pago'] ?? 0) + ($counts['produccion'] ?? 0),
            'unreadMessages' => app(ContentRepository::class)->unreadMessages(),
        ], 'layouts/admin'));
    }

    protected function back(string $path, string $message, string $type = 'ok'): Response
    {
        app(Session::class)->flash($message, $type);
        return Response::redirect($path);
    }
}
