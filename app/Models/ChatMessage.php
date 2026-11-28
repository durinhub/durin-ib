<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChatMessage extends Model
{
    use HasFactory;
    protected $table = 'chat_messages';

    const UPDATED_AT = null;

    protected $fillable = [
        'sender_id', 'target_id', 'body'
    ];

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function target()
    {
        return $this->belongsTo(User::class, 'target_id');
    }
}
