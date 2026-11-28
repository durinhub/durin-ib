<?php

namespace App\Http\Requests;

use App\Enums\AdminRightsEnum;
use App\Models\User;
use Auth;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChatMessageStoreRequest extends FormRequest
{
    /**
     * Somente admins autenticados com o direito chat podem enviar mensagens.
     */
    public function authorize(): bool
    {
        return Auth::check() && Auth::user()->canDo(AdminRightsEnum::Chat);
    }

    public function rules(): array
    {
        return [
            'target_id' => ['required', 'integer', 'min:1', 'max:10000', Rule::exists('users', 'id')],
            // A regex com o modificador u também rejeita strings com UTF-8 inválido,
            // e \p{C} rejeita caracteres de controle (incluindo quebras de linha).
            'body' => ['required', 'string', 'max:500', 'regex:/\A[^\p{C}]*\z/u'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->has('target_id')) {
                return;
            }

            $target = User::find($this->input('target_id'));

            if (!$target || !$target->canDo(AdminRightsEnum::Chat)) {
                $validator->errors()->add('target_id', 'O admin selecionado não existe ou não possui o direito chat.');
            }
        });
    }
}
