<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappTemplate extends Model
{
    protected $fillable = ['name', 'language', 'category', 'body', 'meta_status', 'rejection_reason'];

    /** Fill {name}, {property}, {price}, {link}, {broker}, {time} placeholders for click-to-chat messages. */
    public function render(array $vars): string
    {
        $out = $this->body;
        foreach ($vars as $k => $v) {
            $out = str_replace('{'.$k.'}', (string) $v, $out);
        }
        return $out;
    }
}
