@extends('boardbase')


@section('titulo', 'Chat')

@section('conteudo')
    <div class="container-fluid" id="lista-mensagens-chat">
        <div class="div-indice" id="chat-composer">
            <b>Enviar mensagem</b>
            <form class="form-post" role="form" method="POST" action="{{ route('chat.send') }}">
                {{ csrf_field() }}
                <span class="free-text">Admin destinatário:</span><br>
                <select name="target_id" required>
                    @foreach($adminsChat as $admin)
                        @if($admin->id != Auth::id())
                        <option value="{{ $admin->id }}"> {{ $admin->name }}</option>
                        @endif
                    @endforeach
                </select><br><br>
                <span class="free-text">Mensagem (máximo de 500 caracteres):</span><br>
                <textarea rows="4" cols="70" name="body" maxlength="500" required></textarea><br><br>
                <input type="submit" class="btn btn-primary" value="Enviar"><br><br>
            </form>
        </div>
        @foreach($messages as $message)
            <div class="fio" id="msg{{ $message->id }}">
                <span class="anonpost-title">{{ $message->sender->name ?? 'Usuário removido' }}</span>
                <span class="free-text">para</span>
                <span class="anonpost-title">{{ $message->target->name ?? 'Usuário removido' }}</span>
                <i>{{ $message->created_at }} </i>
                @if($message->sender_id == Auth::id() || Auth::user()->canDo(App\Enums\AdminRightsEnum::DoAll))
                <form class="form-post" role="form" method="POST" action="{{ route('chat.destroy') }}" style="display: inline;">
                    {{ csrf_field() }}
                    <input type="hidden" name="message_id" value="{{ $message->id }}">
                    <input type="submit" class="btn btn-danger" value="Deletar">
                </form>
                @endif
                <br>
                <div class="row">
                    <div class="col-sm-12">
                        <span class="quebra-texto post-conteudo">{{ $message->body }}</span>
                    </div>
                </div>
            </div>
            <hr>
        @endforeach
    </div> <!-- container-fluid -->
@endsection
