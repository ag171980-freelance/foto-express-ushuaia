<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Response;
use App\Core\Session;
use App\Services\GoogleReviews;

/** Reseñas de Google para el inicio. La clave queda en el servidor. */
final class ReviewController
{
    public function __construct(private GoogleReviews $google, private Session $session)
    {
    }

    public function index(): Response
    {
        $this->session->release();   // Google puede tardar: que no frene otras páginas
        return Response::json($this->google->fetch() ?? throw new HttpException(503, 'Ahora no se pueden mostrar las reseñas.'));
    }
}
