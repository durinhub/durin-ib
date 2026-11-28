<?php

namespace App\Http\Middleware;

use App\Helpers\Funcoes;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AllowedHosts
{
    /**
     * Rejeita requisições cujo cabeçalho Host não está na lista de hosts
     * permitidos (config('app.allowed_hosts')), impedindo host header
     * poisoning em redirecionamentos e URLs geradas pela aplicação.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower($request->getHost());

        if (! $this->hostPermitido($host)) {
            Funcoes::consolelog('AllowedHosts::handle Host não permitido: '.$request->getHttpHost());
            abort(400);
        }

        return $next($request);
    }

    private function hostPermitido(string $host): bool
    {
        foreach ($this->hostsPermitidos() as $permitido) {
            if (str_starts_with($permitido, '*.')) {
                if (str_ends_with($host, substr($permitido, 1))) {
                    return true;
                }
            } elseif ($host === $permitido) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return string[] hosts permitidos, em minúsculas e sem porta
     */
    private function hostsPermitidos(): array
    {
        $configurados = config('app.allowed_hosts', []);
        if ($configurados) {
            return array_map('strtolower', $configurados);
        }

        // Sem configuração explícita: aceita o host de APP_URL e loopbacks de desenvolvimento.
        $hosts = ['localhost', '127.0.0.1', '::1', '0.0.0.0'];

        $appHost = parse_url(config('app.url'), PHP_URL_HOST);
        if ($appHost) {
            $hosts[] = strtolower($appHost);
        }

        return $hosts;
    }
}
