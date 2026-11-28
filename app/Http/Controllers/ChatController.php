<?php

namespace App\Http\Controllers;

use App\Enums\ActivityLogClass;
use App\Enums\AdminRightsEnum;
use App\Helpers\Funcoes;
use App\Http\Requests\ChatMessageDeleteRequest;
use App\Http\Requests\ChatMessageStoreRequest;
use App\Models\ChatMessage;
use App\Models\User;
use Auth;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function getIndex(Request $request)
    {
        $this->verificaDireitoChat();

        Funcoes::consolelog('ChatController::getIndex');
        $this->logAuthActivity("Acessou a página de chat", ActivityLogClass::Info);

        $mensagens = ChatMessage::with(['sender', 'target'])
            ->where('sender_id', '=', Auth::id())
            ->orWhere('target_id', '=', Auth::id())
            ->orderBy('created_at', 'desc')
            ->get();

        return view('pages.chat')
            ->withMessages($mensagens)
            ->withAdminsChat($this->adminsComDireitoChat())
            ->withSecretas(true);
    }

    public function store(ChatMessageStoreRequest $request)
    {
        $mensagem = ChatMessage::create([
            'sender_id' => Auth::id(),
            'target_id' => $request->integer('target_id'),
            'body' => $request->input('body'),
        ]);

        Funcoes::consolelog('ChatController::store enviou a mensagem ' . $mensagem->id . ' do admin ' . Auth::id()
            . ' para o admin ' . $mensagem->target_id . ' em ' . $mensagem->created_at);
        $this->logAuthActivity('Enviou a mensagem de chat número ' . $mensagem->id
            . ' para o admin de id ' . $mensagem->target_id, ActivityLogClass::Info);

        return $this->redirecionaComMsg('sucesso_admin', 'Mensagem enviada', '/chat');
    }

    public function destroy(ChatMessageDeleteRequest $request)
    {
        $mensagem = ChatMessage::findOrFail($request->integer('message_id'));

        $mensagem->delete();

        Funcoes::consolelog('ChatController::destroy deletou a mensagem ' . $mensagem->id . ' enviada pelo admin '
            . $mensagem->sender_id . ' ao admin ' . $mensagem->target_id . ' em ' . $mensagem->created_at);
        $this->logAuthActivity('Deletou a mensagem de chat número ' . $mensagem->id
            . ' enviada pelo admin de id ' . $mensagem->sender_id
            . ' ao admin de id ' . $mensagem->target_id, ActivityLogClass::Info);

        return $this->redirecionaComMsg('sucesso_admin', 'Mensagem deletada', '/chat');
    }

    public static function adminsComDireitoChat()
    {
        return User::with(['rights'])
            ->whereHas('rights', function ($query) {
                $query->whereIn('right', [AdminRightsEnum::Chat->value, AdminRightsEnum::DoAll->value]);
            })
            ->orderBy('name')
            ->get();
    }

    private function verificaDireitoChat()
    {
        if (!Auth::check() || !Auth::user()->canDo(AdminRightsEnum::Chat)) {
            Funcoes::consolelog('ChatController::verificaDireitoChat erro: não autenticado ou não tem o direito chat');
            abort(403);
        }
    }
}
