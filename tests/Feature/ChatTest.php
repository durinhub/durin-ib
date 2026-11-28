<?php

namespace Tests\Feature;

use App\Enums\AdminRightsEnum;
use App\Models\ActivityLog;
use App\Models\AdminRight;
use App\Models\ChatMessage;
use App\Models\Configuracao;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class ChatTest extends TestCase
{
    private int $counter = 0;

    protected function setUp(): void
    {
        parent::setUp();

        // As migrações de views de estatística usam SQL exclusivo do MySQL,
        // então migramos apenas o subconjunto de tabelas usado pelo chat.
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => false,
        ]);

        Artisan::call('migrate', [
            '--realpath' => true,
            '--path' => [
                base_path('database/migrations/0001_01_01_000000_create_users_table.php'),
                base_path('database/migrations/2017_05_20_223046_create_anaos_table.php'),
                base_path('database/migrations/2017_05_20_223046_create_boards_table.php'),
                base_path('database/migrations/2017_05_20_223047_create_posts_table.php'),
                base_path('database/migrations/2017_06_10_022138_create_reports_table.php'),
                base_path('database/migrations/2017_10_22_235837_create_configuracaos_table.php'),
                base_path('database/migrations/2024_09_19_203632_create_activity_logs_table.php'),
                base_path('database/migrations/2024_09_24_001510_create_admin_rights_table.php'),
                base_path('database/migrations/2026_11_27_120000_create_chat_messages_table.php'),
            ],
        ]);

        Configuracao::forceCreate([
            'captcha_ativado' => false,
            'biscoito_admin' => 'biscoito de teste',
            'tempero_biscoito' => 'tempero de teste',
        ]);
    }

    private function novoAdmin(array $direitos = []): User
    {
        $this->counter++;
        $user = User::create([
            'name' => 'admin' . $this->counter,
            'email' => 'admin' . $this->counter . '@example.com',
            'password' => 'senha12345',
        ]);

        foreach ($direitos as $direito) {
            AdminRight::create(['user_id' => $user->id, 'right' => $direito->value]);
        }

        return $user->fresh('rights');
    }

    public function test_visitante_recebe_403(): void
    {
        $this->get('/chat')->assertForbidden();
        $this->post('/chat', ['target_id' => 1, 'body' => 'oi'])->assertForbidden();
        $this->post('/chat/delete', ['message_id' => 1])->assertForbidden();
    }

    public function test_admin_sem_direito_chat_recebe_403(): void
    {
        $semChat = $this->novoAdmin();
        $comChat = $this->novoAdmin([AdminRightsEnum::Chat]);

        $this->actingAs($semChat)->get('/chat')->assertForbidden();
        $this->actingAs($semChat)
            ->post('/chat', ['target_id' => $comChat->id, 'body' => 'oi'])
            ->assertForbidden();
        $this->actingAs($semChat)->post('/chat/delete', ['message_id' => 1])->assertForbidden();
    }

    public function test_pagina_de_chat_carrega_apenas_mensagens_do_admin_atual(): void
    {
        $a = $this->novoAdmin([AdminRightsEnum::Chat]);
        $b = $this->novoAdmin([AdminRightsEnum::Chat]);
        $terceiro = $this->novoAdmin([AdminRightsEnum::Chat]);

        ChatMessage::create(['sender_id' => $a->id, 'target_id' => $b->id, 'body' => 'oi b, aqui e do a']);

        $this->actingAs($a)->get('/chat')->assertOk()->assertSee('oi b, aqui e do a');
        $this->actingAs($b)->get('/chat')->assertOk()->assertSee('oi b, aqui e do a');
        $this->actingAs($terceiro)->get('/chat')->assertOk()->assertDontSee('oi b, aqui e do a');
    }

    public function test_botao_de_chat_aparece_na_pagina_admin_apenas_para_admins_com_direito(): void
    {
        $comChat = $this->novoAdmin([AdminRightsEnum::Chat]);
        $this->actingAs($comChat)->get('/admin')
            ->assertOk()
            ->assertSee('href="http://localhost/chat"', false);

        $semChat = $this->novoAdmin();
        $this->actingAs($semChat)->get('/admin')
            ->assertOk()
            ->assertDontSee('href="http://localhost/chat"', false);
    }

    public function test_mensagem_de_ate_500_caracteres_e_aceita_e_maior_rejeitada(): void
    {
        $a = $this->novoAdmin([AdminRightsEnum::Chat]);
        $b = $this->novoAdmin([AdminRightsEnum::Chat]);

        $this->actingAs($a)->post('/chat', ['target_id' => $b->id, 'body' => str_repeat('a', 500)])
            ->assertRedirect('/chat');
        $this->assertDatabaseCount('chat_messages', 1);

        $this->actingAs($a)->post('/chat', ['target_id' => $b->id, 'body' => str_repeat('a', 501)])
            ->assertSessionHasErrors('body');
        $this->actingAs($a)->post('/chat', ['target_id' => $b->id, 'body' => str_repeat('ã', 501)])
            ->assertSessionHasErrors('body');
        $this->assertDatabaseCount('chat_messages', 1);
    }

    public function test_mensagem_com_caracteres_de_controle_e_rejeitada(): void
    {
        $a = $this->novoAdmin([AdminRightsEnum::Chat]);
        $b = $this->novoAdmin([AdminRightsEnum::Chat]);

        $this->actingAs($a)->post('/chat', ['target_id' => $b->id, 'body' => "mensagem \x07 invalida"])
            ->assertSessionHasErrors('body');
        $this->actingAs($a)->post('/chat', ['target_id' => $b->id, 'body' => "linha1\nlinha2"])
            ->assertSessionHasErrors('body');
        $this->actingAs($a)->post('/chat', ['target_id' => $b->id, 'body' => "tab\text"])
            ->assertSessionHasErrors('body');

        $this->assertDatabaseCount('chat_messages', 0);
    }

    public function test_mensagem_com_utf8_invalido_e_rejeitada(): void
    {
        $a = $this->novoAdmin([AdminRightsEnum::Chat]);
        $b = $this->novoAdmin([AdminRightsEnum::Chat]);

        $this->actingAs($a)->post('/chat', ['target_id' => $b->id, 'body' => "\xC3\x28 texto invalido"])
            ->assertSessionHasErrors('body');

        $this->assertDatabaseCount('chat_messages', 0);
    }

    public function test_destinatario_precisa_existir_e_ter_direito_chat(): void
    {
        $a = $this->novoAdmin([AdminRightsEnum::Chat]);
        $semChat = $this->novoAdmin();
        $comDoAll = $this->novoAdmin([AdminRightsEnum::DoAll]);

        $this->actingAs($a)->post('/chat', ['target_id' => 999999, 'body' => 'oi'])
            ->assertSessionHasErrors('target_id');
        $this->actingAs($a)->post('/chat', ['target_id' => $semChat->id, 'body' => 'oi'])
            ->assertSessionHasErrors('target_id');
        $this->assertDatabaseCount('chat_messages', 0);

        // DoAll implica o direito chat, então pode receber mensagens
        $this->actingAs($a)->post('/chat', ['target_id' => $comDoAll->id, 'body' => 'oi'])
            ->assertRedirect('/chat');
        $this->assertDatabaseCount('chat_messages', 1);
    }

    public function test_xss_e_renderizado_como_texto_puro(): void
    {
        $a = $this->novoAdmin([AdminRightsEnum::Chat]);
        $b = $this->novoAdmin([AdminRightsEnum::Chat]);

        $this->actingAs($a)->post('/chat', ['target_id' => $b->id, 'body' => '<script>alert(1)</script>'])
            ->assertRedirect('/chat');

        $this->actingAs($a)->get('/chat')
            ->assertOk()
            ->assertSee('<script>alert(1)</script>')
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_remetente_pode_deletar_sua_mensagem(): void
    {
        $a = $this->novoAdmin([AdminRightsEnum::Chat]);
        $b = $this->novoAdmin([AdminRightsEnum::Chat]);

        $mensagem = ChatMessage::create(['sender_id' => $a->id, 'target_id' => $b->id, 'body' => 'apague me']);

        $this->actingAs($a)->post('/chat/delete', ['message_id' => $mensagem->id])
            ->assertRedirect('/chat');
        $this->assertDatabaseMissing('chat_messages', ['id' => $mensagem->id]);
    }

    public function test_admin_chat_que_nao_e_remetente_nao_pode_deletar_e_nao_ve_o_botao(): void
    {
        $a = $this->novoAdmin([AdminRightsEnum::Chat]);
        $b = $this->novoAdmin([AdminRightsEnum::Chat]);

        $mensagem = ChatMessage::create(['sender_id' => $a->id, 'target_id' => $b->id, 'body' => 'a b só lê']);

        $this->actingAs($b)->get('/chat')->assertOk()->assertDontSee('value="Deletar"', false);

        $this->actingAs($b)->post('/chat/delete', ['message_id' => $mensagem->id])
            ->assertForbidden();
        $this->assertDatabaseHas('chat_messages', ['id' => $mensagem->id]);
    }

    public function test_admin_com_doall_pode_deletar_qualquer_mensagem(): void
    {
        $a = $this->novoAdmin([AdminRightsEnum::Chat]);
        $b = $this->novoAdmin([AdminRightsEnum::Chat]);
        $doAll = $this->novoAdmin([AdminRightsEnum::DoAll]);

        $mensagem = ChatMessage::create(['sender_id' => $a->id, 'target_id' => $b->id, 'body' => 'corrigir']);

        $this->actingAs($doAll)->post('/chat/delete', ['message_id' => $mensagem->id])
            ->assertRedirect('/chat');
        $this->assertDatabaseMissing('chat_messages', ['id' => $mensagem->id]);
    }

    public function test_envio_e_delecao_sao_registrados_no_log_de_atividade(): void
    {
        $a = $this->novoAdmin([AdminRightsEnum::Chat]);
        $b = $this->novoAdmin([AdminRightsEnum::Chat]);

        $this->actingAs($a)->post('/chat', ['target_id' => $b->id, 'body' => 'logue me'])
            ->assertRedirect('/chat');

        $this->assertDatabaseHas('activity_logs', [
            'autor_id' => $a->id,
            'message' => 'Enviou a mensagem de chat número 1 para o admin de id ' . $b->id,
        ]);

        $this->actingAs($a)->post('/chat/delete', ['message_id' => 1])->assertRedirect('/chat');

        $this->assertDatabaseHas('activity_logs', [
            'autor_id' => $a->id,
            'message' => 'Deletou a mensagem de chat número 1 enviada pelo admin de id ' . $a->id
                . ' ao admin de id ' . $b->id,
        ]);

        $this->assertSame(2, ActivityLog::where('autor_id', '=', $a->id)->count());
    }

    public function test_envio_e_delecao_sao_limitados_por_taxa(): void
    {
        $a = $this->novoAdmin([AdminRightsEnum::Chat]);
        $b = $this->novoAdmin([AdminRightsEnum::Chat]);

        for ($i = 1; $i <= 30; $i++) {
            $this->actingAs($a)->post('/chat', ['target_id' => $b->id, 'body' => 'msg ' . $i])
                ->assertRedirect('/chat');
        }

        $this->actingAs($a)->post('/chat', ['target_id' => $b->id, 'body' => 'msg 31'])
            ->assertStatus(429);

        $this->assertDatabaseCount('chat_messages', 30);
    }
}
