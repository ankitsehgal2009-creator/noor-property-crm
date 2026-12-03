<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stores the original privately, then serves a resized, watermarked WebP/JPEG copy publicly.
 * Watermark text, logo, position, opacity and size come from Admin → Watermark.
 */
class ImageService
{
    public function storePropertyImage(UploadedFile $file, string $folder = 'properties'): array
    {
        $name = Str::random(24);
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $original = $file->storeAs('originals/'.$folder, $name.'.'.$ext, 'local');

        $src = $this->load(Storage::disk('local')->path($original));
        if (! $src) {
            // Not an image GD can read: keep a public copy as-is.
            $public = $file->storeAs($folder, $name.'.'.$ext, 'public');
            return ['original_path' => $original, 'path' => $public, 'thumb_path' => $public];
        }

        $large = $this->resize($src, 1600);
        if (Setting::get('watermark_enabled', true)) {
            $this->watermark($large);
        }
        $thumb = $this->resize($large, 520);

        $publicPath = $folder.'/'.$name.$this->extension();
        $thumbPath = $folder.'/thumbs/'.$name.$this->extension();
        $this->save($large, Storage::disk('public')->path($publicPath));
        $this->save($thumb, Storage::disk('public')->path($thumbPath));
        imagedestroy($src);
        imagedestroy($large);
        imagedestroy($thumb);

        return ['original_path' => $original, 'path' => $publicPath, 'thumb_path' => $thumbPath];
    }

    public function load(string $path): \GdImage|false
    {
        $info = @getimagesize($path);
        if (! $info) {
            return false;
        }
        $img = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            IMAGETYPE_GIF => @imagecreatefromgif($path),
            default => false,
        };
        if ($img && $info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($path);
            $o = $exif['Orientation'] ?? 1;
            $img = match ((int) $o) { 3 => imagerotate($img, 180, 0), 6 => imagerotate($img, -90, 0), 8 => imagerotate($img, 90, 0), default => $img };
        }
        return $img;
    }

    public function resize(\GdImage $src, int $maxW): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);
        $scale = min(1, $maxW / max($w, 1));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagealphablending($dst, true);
        return $dst;
    }

    public function watermark(\GdImage $img): void
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $opacity = max(5, min(100, (int) Setting::get('watermark_opacity', 60)));
        $position = Setting::get('watermark_position', 'bottom_right');
        $sizePct = max(8, min(60, (int) Setting::get('watermark_size', 22)));
        $logo = Setting::get('watermark_logo');

        if ($logo && Storage::disk('public')->exists($logo) && ($mark = $this->load(Storage::disk('public')->path($logo)))) {
            $mw = (int) round($w * $sizePct / 100);
            $mark = $this->resize($mark, $mw);
            $this->place($img, $mark, $position, $opacity);
            imagedestroy($mark);
            return;
        }

        $text = (string) Setting::get('watermark_text', Setting::get('business_name', 'NOOR Property'));
        $font = $this->font();
        $fontSize = max(12, (int) round($w * $sizePct / 100 / max(4, mb_strlen($text)) * 1.6));
        if ($font) {
            $box = imagettfbbox($fontSize, 0, $font, $text);
            $tw = abs($box[2] - $box[0]) + 24;
            $th = abs($box[7] - $box[1]) + 18;
        } else {
            $tw = imagefontwidth(5) * strlen($text) + 24;
            $th = imagefontheight(5) + 18;
        }
        $mark = imagecreatetruecolor($tw, $th);
        imagesavealpha($mark, true);
        imagefill($mark, 0, 0, imagecolorallocatealpha($mark, 255, 255, 255, 40));
        $ink = imagecolorallocate($mark, 30, 27, 24);
        if ($font) {
            imagettftext($mark, $fontSize, 0, 12, $th - 10, $ink, $font, $text);
        } else {
            imagestring($mark, 5, 12, 9, $text, $ink);
        }

        if ($position === 'tiled') {
            for ($y = (int) ($th / 2); $y < $h; $y += $th * 4) {
                for ($x = ($y / $th) % 2 ? 0 : (int) ($tw / 2); $x < $w; $x += $tw * 2) {
                    $this->merge($img, $mark, $x, $y, $opacity);
                }
            }
        } else {
            $this->place($img, $mark, $position, $opacity);
        }
        imagedestroy($mark);
    }

    private function place(\GdImage $img, \GdImage $mark, string $position, int $opacity): void
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $mw = imagesx($mark);
        $mh = imagesy($mark);
        $pad = (int) round($w * 0.025);
        [$x, $y] = match ($position) {
            'top_left' => [$pad, $pad],
            'top_right' => [$w - $mw - $pad, $pad],
            'bottom_left' => [$pad, $h - $mh - $pad],
            'center' => [(int) (($w - $mw) / 2), (int) (($h - $mh) / 2)],
            default => [$w - $mw - $pad, $h - $mh - $pad],
        };
        $this->merge($img, $mark, $x, $y, $opacity);
    }

    /** imagecopymerge ignores alpha, so blend by hand for PNG logos. */
    private function merge(\GdImage $dst, \GdImage $src, int $x, int $y, int $opacity): void
    {
        $sw = imagesx($src);
        $sh = imagesy($src);
        $tmp = imagecreatetruecolor($sw, $sh);
        imagecopy($tmp, $dst, 0, 0, $x, $y, $sw, $sh);
        imagecopy($tmp, $src, 0, 0, 0, 0, $sw, $sh);
        imagecopymerge($dst, $tmp, $x, $y, 0, 0, $sw, $sh, $opacity);
        imagedestroy($tmp);
    }

    public function font(): ?string
    {
        foreach ([resource_path('fonts/NotoSans-Bold.ttf'), '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf'] as $f) {
            if (is_file($f)) {
                return $f;
            }
        }
        return null;
    }

    private function extension(): string
    {
        return function_exists('imagewebp') ? '.webp' : '.jpg';
    }

    public function save(\GdImage $img, string $path, int $quality = 82): void
    {
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }
        str_ends_with($path, '.webp') ? imagewebp($img, $path, $quality) : (str_ends_with($path, '.png') ? imagepng($img, $path) : imagejpeg($img, $path, $quality));
    }
}
