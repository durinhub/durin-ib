<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RemovePoweredBy
{
    /**
     * Remove o cabeçalho X-Powered-By (divulgação da versão do PHP),
     * tanto o adicionado pelo próprio PHP/SAPI quanto qualquer um que a
     * aplicação tenha definido na resposta.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Impede que o próprio PHP envie o cabeçalho (expose_php=On) em
        // qualquer resposta do processo, inclusive em aborts e erros.
        header_remove('X-Powered-By');

        $response = $next($request);

        $response->headers->remove('X-Powered-By');

        return $response;
    }
}
