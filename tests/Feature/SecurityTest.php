<?php

namespace Tests\Feature;

use App\Models\Configuracao;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Views de estatística exigem MySQL; migramos só o necessário para o
        // Handler de exceções (configurações e boards) consultado nas páginas de erro.
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => false,
            'app.allowed_hosts' => ['localhost', '127.0.0.1', '*.canais.example'],
        ]);

        Artisan::call('migrate', [
            '--realpath' => true,
            '--path' => [
                base_path('database/migrations/2017_05_20_223046_create_anaos_table.php'),
                base_path('database/migrations/2024_10_04_221251_create_anao_ips_table.php'),
                base_path('database/migrations/2017_05_20_223046_create_boards_table.php'),
                base_path('database/migrations/2017_10_22_235837_create_configuracaos_table.php'),
            ],
        ]);

        Configuracao::forceCreate([
            'captcha_ativado' => false,
            'biscoito_admin' => 'biscoito de teste',
            'tempero_biscoito' => 'tempero de teste',
        ]);
    }

    public function test_host_header_forjado_eh_rejeitado(): void
    {
        // Host header poisoning: GET /admin com Host externo não pode gerar
        // redirect para o host forjado (achado do scan de 2026-11-26).
        $response = $this->get('http://evil.example.com/admin');

        $response->assertStatus(400);
        $this->assertStringNotContainsString(
            'evil.example.com',
            $response->headers->get('Location') ?? ''
        );
    }

    public function test_host_permitido_continua_funcionando(): void
    {
        $response = $this->get('/admin');

        // Rota autenticada continua redirecionando para a home normalmente.
        $response->assertRedirect('/');
    }

    public function test_curinga_em_allowed_hosts(): void
    {
        $this->get('http://a.canais.example/admin')->assertRedirect('/');

        $this->get('http://canais.example/admin')->assertStatus(400);
    }

    public function test_cabecalho_powered_by_nao_divulgado(): void
    {
        $response = $this->withServerVariables([
            'HTTP_ACCEPT_ENCODING' => 'gzip',
            'HTTP_ACCEPT_LANGUAGE' => 'pt-BR',
            'HTTP_USER_AGENT' => 'Mozilla/5.0',
        ])->get('/login');

        $this->assertNull($response->headers->get('X-Powered-By'));
    }
}
