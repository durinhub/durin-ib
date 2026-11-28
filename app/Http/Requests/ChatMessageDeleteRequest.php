<?php

namespace App\Http\Requests;

use App\Enums\AdminRightsEnum;
use App\Models\ChatMessage;
use Auth;
use Illuminate\Foundation\Http\FormRequest;

class ChatMessageDeleteRequest extends FormRequest
{
    /**
     * Somente o remetente pode deletar a mensagem, exceto admins com o direito DoAll,
     * que podem deletar qualquer mensagem. Ambos também precisam do direito chat.
     */
    public function authorize(): bool
    {
        if (!Auth::check() || !Auth::user()->canDo(AdminRightsEnum::Chat)) {
            return false;
        }

        $mensagem = ChatMessage::find($this->input('message_id'));

        if (!$mensagem) {
            return false;
        }

        return (int) $mensagem->sender_id === (int) Auth::id()
            || Auth::user()->canDo(AdminRightsEnum::DoAll);
    }

    public function rules(): array
    {
        return [
            'message_id' => ['required', 'integer', 'exists:chat_messages,id'],
        ];
    }
}
