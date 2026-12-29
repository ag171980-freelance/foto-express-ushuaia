<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Core\View;
use App\Repositories\ContentRepository;
use App\Services\CustomerAuth;
use App\Services\Mailer;
use App\Services\ShopData;
use App\Services\Throttle;

final class ContactController
{
    public function __construct(
        private View $view,
        private ShopData $shopData,
        private ContentRepository $content,
        private Mailer $mailer,
        private Throttle $throttle,
        private CustomerAuth $auth
    ) {
    }

    public function show(): Response
    {
        return Response::html($this->view->render('shop/contact', [
            'title' => 'Contacto',
            'description' => 'Escribinos, llamanos o dejanos tu consulta.',
            'page' => 'contact',
            'customer' => $this->auth->user(),
            'shopData' => $this->shopData->basic(),
        ]));
    }

    public function send(Request $request): Response
    {
        $input = array_map(static fn ($v) => is_string($v) ? trim($v) : '', $request->json());
        $message = [
            'name' => $input['name'] ?? '',
            'email' => $input['email'] ?? '',
            'phone' => $input['phone'] ?? '',
            'reason' => $input['reason'] ?? '',
            'order_number' => mb_substr($input['order_number'] ?? '', 0, 20),
            'body' => $input['body'] ?? '',
        ];
        $validator = (new Validator())
            ->check('name', $message['name'] !== '' && mb_strlen($message['name']) <= 120, 'Escribí tu nombre.')
            ->check('email', Validator::isEmail($message['email']), 'Revisá el mail.')
            ->check('phone', $message['phone'] === '' || Validator::isPhone($message['phone']), 'Revisá el teléfono.')
            ->check('reason', isset(ContentRepository::REASONS[$message['reason']]), 'Elegí el motivo.')
            ->check('body', mb_strlen($message['body']) >= 10 && mb_strlen($message['body']) <= 5000, 'Contanos un poco más.');
        if ($validator->fails()) {
            throw new HttpException(422, implode(' ', $validator->errors()), ['fields' => $validator->errors()]);
        }
        $this->throttle->hit('contact', 5, 60);
        $this->content->addMessage($message);
        $this->mailer->send((string) setting('notify_email'), "Consulta de {$message['name']}", 'contact', ['message' => $message], $message['email']);
        return Response::json(['ok' => true], 201);
    }
}
