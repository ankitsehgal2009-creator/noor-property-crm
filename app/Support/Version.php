<?php

namespace App\Support;

class Version
{
    public static function current(): string
    {
        $file = base_path('VERSION');
        return is_file($file) ? trim((string) file_get_contents($file)) : '1.0.0';
    }
}
