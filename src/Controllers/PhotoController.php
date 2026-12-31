<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\PhotoStorage;
use App\Services\Throttle;

/** Subida de fotos de los clientes, de a una. */
final class PhotoController
{
    public function __construct(private PhotoStorage $photos, private Throttle $throttle, private Session $session)
    {
    }

    public function upload(Request $request): Response
    {
        $this->session->release();
        $this->throttle->hit('upload', 1000, 60);
        $file = $request->file('photo') ?? throw new HttpException(400, 'No llegó ninguna foto.');
        $token = $this->photos->store($file, $request->file('thumb'));
        return Response::json(['token' => $token, 'src' => url("/foto/$token")], 201);
    }

    /** De las fotos de un carrito guardado, cuáles siguen en el servidor. */
    public function available(Request $request): Response
    {
        $tokens = $request->json()['tokens'] ?? [];
        return Response::json(['tokens' => array_keys($this->photos->loose(is_array($tokens) ? $tokens : []))]);
    }

    /** La foto en su tamaño, para seguir editando un diseño. Solo mientras está en un carrito. */
    public function original(Request $request, string $token): Response
    {
        $this->session->release();
        $photo = $this->photos->loose([$token])[$token] ?? throw HttpException::notFound();
        $file = PhotoStorage::originalPath($photo);
        return is_file($file) ? Response::inline($file, mime_content_type($file)) : throw HttpException::notFound();
    }

    public function thumb(Request $request, string $token): Response
    {
        $this->session->release();
        $photo = $this->photos->byToken($token) ?? throw HttpException::notFound();
        $file = PhotoStorage::thumbPath($photo);
        return is_file($file)
            ? Response::inline($file, 'image/jpeg')
            : Response::inline(PUBLIC_DIR . '/assets/img/foto-sin-vista.svg', 'image/svg+xml');
    }
}
