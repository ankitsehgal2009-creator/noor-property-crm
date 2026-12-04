<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class InboxNotification extends Model
{
    use BelongsToTenant;
    protected $table = 'notifications_inbox';
    protected $fillable = ['user_id', 'title', 'body', 'url', 'read_at'];

    protected function casts(): array { return ['read_at' => 'datetime']; }

    public static function send(int|User|null $user, string $title, ?string $body = null, ?string $url = null): void
    {
        $id = $user instanceof User ? $user->id : $user;
        if ($id) {
            static::create(['user_id' => $id, 'title' => $title, 'body' => $body, 'url' => $url]);
        }
    }

    public static function toOwners(string $title, ?string $body = null, ?string $url = null): void
    {
        User::whereIn('role', ['owner'])->where('active', true)->pluck('id')->each(fn ($id) => static::send($id, $title, $body, $url));
    }
}
