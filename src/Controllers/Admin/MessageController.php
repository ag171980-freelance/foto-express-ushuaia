<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Repositories\ContentRepository;

final class MessageController extends AdminController
{
    public function __construct(private ContentRepository $content)
    {
    }

    public function index(): Response
    {
        return $this->page('messages', 'Consultas', 'consultas', ['messages' => $this->content->messages()]);
    }

    public function toggle(Request $request, int $id): Response
    {
        $this->content->toggleMessageRead($id);
        return Response::redirect('/admin/consultas');
    }

    public function delete(Request $request, int $id): Response
    {
        $this->content->deleteMessage($id);
        return $this->back('/admin/consultas', 'Borraste la consulta.', 'info');
    }
}
