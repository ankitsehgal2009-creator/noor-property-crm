<?php

namespace App\Services;

use App\Models\Property;
use App\Models\Setting;
use App\Support\Money;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Builds branded posters (1:1 post and 9:16 story) from a listing's watermarked photo using GD.
 */
class CreativeService
{
    public const TEMPLATES = ['just_listed' => 'Just listed', 'price_drop' => 'Price drop', 'visit_day' => 'Site visit day', 'sold' => 'Sold', 'festive' => 'Festive greeting'];

    private const LABELS = [
        'en' => ['just_listed' => 'JUST LISTED', 'price_drop' => 'PRICE DROP', 'visit_day' => 'SITE VISIT DAY', 'sold' => 'SOLD', 'festive' => 'WARM WISHES'],
        'hi' => ['just_listed' => 'नई लिस्टिंग', 'price_drop' => 'कीमत कम', 'visit_day' => 'साइट विज़िट', 'sold' => 'बिक गया', 'festive' => 'शुभकामनाएँ'],
    ];

    public function make(Property $p, string $template = 'just_listed', string $lang = 'en'): array
    {
        $images = app(ImageService::class);
        $cover = $p->images()->first();
        $photo = $cover ? $images->load(Storage::disk('public')->path($cover->path)) : false;
        $name = 'creatives/'.$p->id.'-'.$template.'-'.$lang.'-'.Str::random(6);

        $post = $this->canvas(1080, 1080, $photo, $p, $template, $lang);
        $story = $this->canvas(1080, 1920, $photo, $p, $template, $lang);
        $images->save($post, Storage::disk('public')->path($name.'.jpg'), 88);
        $images->save($story, Storage::disk('public')->path($name.'-story.jpg'), 88);
        imagedestroy($post);
        imagedestroy($story);
        if ($photo) {
            imagedestroy($photo);
        }
        return ['image' => $name.'.jpg', 'story' => $name.'-story.jpg'];
    }

    private function canvas(int $w, int $h, \GdImage|false $photo, Property $p, string $template, string $lang): \GdImage
    {
        $img = imagecreatetruecolor($w, $h);
        $accent = $this->hex(Setting::get('brand_color', '#E8792B'));
        if ($photo) {
            $pw = imagesx($photo);
            $ph = imagesy($photo);
            $scale = max($w / $pw, $h / $ph);
            $sw = (int) ($w / $scale);
            $sh = (int) ($h / $scale);
            imagecopyresampled($img, $photo, 0, 0, (int) (($pw - $sw) / 2), (int) (($ph - $sh) / 2), $w, $h, $sw, $sh);
        } else {
            for ($y = 0; $y < $h; $y++) {
                $t = $y / $h;
                $c = imagecolorallocate($img, (int) (233 - 110 * $t), (int) (217 - 120 * $t), (int) (198 - 125 * $t));
                imageline($img, 0, $y, $w, $y, $c);
            }
        }
        // dark gradient at the bottom for text
        $start = (int) ($h * 0.5);
        for ($y = $start; $y < $h; $y++) {
            $alpha = (int) (127 - 105 * (($y - $start) / ($h - $start)));
            imageline($img, 0, $y, $w, $y, imagecolorallocatealpha($img, 20, 16, 12, max(0, $alpha)));
        }

        $font = $this->font($lang);
        $white = imagecolorallocate($img, 255, 255, 255);
        $dark = imagecolorallocate($img, 30, 27, 24);
        $acc = imagecolorallocate($img, ...$accent);
        $pad = (int) ($w * 0.06);

        $tag = self::LABELS[$lang][$template] ?? self::LABELS['en'][$template];
        $this->pill($img, $font, $tag, $pad, $pad, (int) ($w * 0.034), $acc, $dark);

        $title = $lang === 'hi' && $p->title_hi ? $p->title_hi : $p->title;
        $line2 = trim(($p->sector ? $p->sector.', ' : '').$p->city.($p->area ? ' · '.$p->areaLabel() : ''));
        $price = $p->rate ? Money::inr($p->rate).' / '.\App\Support\Area::label($p->area_unit) : ($p->total_price ? Money::short($p->total_price) : '');
        $contact = Setting::get('business_name', 'NOOR Property').'  ·  '.Setting::get('business_phone', '');

        $y = $h - $pad - (int) ($w * 0.04);
        $this->text($img, $font, (int) ($w * 0.026), $pad, $y, $contact, $white);
        $y -= (int) ($w * 0.075);
        if ($price) {
            $this->text($img, $font, (int) ($w * 0.045), $pad, $y, $price, $white);
            $y -= (int) ($w * 0.06);
        }
        $this->text($img, $font, (int) ($w * 0.03), $pad, $y, $line2, $white);
        $y -= (int) ($w * 0.075);
        foreach (array_reverse($this->wrap($font, (int) ($w * 0.055), $title, $w - 2 * $pad)) as $line) {
            $this->text($img, $font, (int) ($w * 0.055), $pad, $y, $line, $white);
            $y -= (int) ($w * 0.07);
        }
        return $img;
    }

    private function pill(\GdImage $img, ?string $font, string $text, int $x, int $y, int $size, int $bg, int $fg): void
    {
        $tw = $font ? abs(imagettfbbox($size, 0, $font, $text)[2]) : strlen($text) * 9;
        imagefilledrectangle($img, $x, $y, $x + $tw + $size * 1.6, $y + (int) ($size * 2.2), $bg);
        $this->text($img, $font, $size, $x + (int) ($size * 0.8), $y + (int) ($size * 1.6), $text, $fg);
    }

    private function text(\GdImage $img, ?string $font, int $size, int $x, int $y, string $text, int $color): void
    {
        $font ? imagettftext($img, $size, 0, $x, $y, $color, $font, $text) : imagestring($img, 5, $x, $y - 14, $text, $color);
    }

    private function wrap(?string $font, int $size, string $text, int $max): array
    {
        if (! $font) {
            return [$text];
        }
        $lines = [];
        $line = '';
        foreach (preg_split('/\s+/u', $text) as $word) {
            $try = trim($line.' '.$word);
            if (abs(imagettfbbox($size, 0, $font, $try)[2]) > $max && $line !== '') {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $try;
            }
        }
        $lines[] = $line;
        return array_slice($lines, 0, 3);
    }

    private function font(string $lang): ?string
    {
        $candidates = $lang === 'hi'
            ? [resource_path('fonts/NotoSansDevanagari-Bold.ttf'), '/usr/share/fonts/truetype/noto/NotoSansDevanagari-Bold.ttf', '/usr/share/fonts/truetype/lohit-devanagari/Lohit-Devanagari.ttf']
            : [resource_path('fonts/NotoSans-Bold.ttf'), '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf'];
        foreach ($candidates as $f) {
            if (is_file($f)) {
                return $f;
            }
        }
        return app(ImageService::class)->font();
    }

    private function hex(string $hex): array
    {
        $hex = ltrim($hex, '#');
        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }
}
