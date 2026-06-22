<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/*
 * A controller is a plain class. No base class, no framework magic — it just
 * receives a Request and returns a Response. The front controller calls this.
 */
final class HelloController
{
    public function hello(Request $request): Response
    {
        return new Response('hello world', Response::HTTP_OK, [
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }
}
