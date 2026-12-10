<?php
namespace App\Services;

/**
 * Optimize JPEG/PNG/WebP uploads in-place without changing the stored filename.
 * Requires PHP GD; if absent or unsupported, safely retains the original.
 * AVIF uploads are converted to WebP via finalize(); GIF, ICO and SVG are left alone.
 */
final class StorefrontImageOptimizer
{
    public function optimize(string $path, int $maxWidth = 1920, int $maxHeight = 1920): bool
    {
        if (!extension_loaded('gd') || !is_file($path) || !is_writable($path)) return false;
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','webp'], true)) return false;
        $info = @getimagesize($path);
        if (!$info || $info[0] < 1 || $info[1] < 1 || (float)$info[0] * $info[1] > 40000000) return false;
        [$width,$height] = $info;
        $mime = $info['mime'] ?? '';
        $fn = match ($mime) {
            'image/jpeg' => 'imagecreatefromjpeg',
            'image/png' => 'imagecreatefrompng',
            'image/webp' => 'imagecreatefromwebp',
            default => null,
        };
        if (!$fn || !function_exists($fn)) return false;
        $src = @$fn($path);
        if (!$src) return false;
        $scale = min(1, $maxWidth / $width, $maxHeight / $height);
        $nw = max(1, (int) round($width * $scale));
        $nh = max(1, (int) round($height * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        if (!$dst) { imagedestroy($src); return false; }
        if ($mime !== 'image/jpeg') {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst,0,0,0,127);
            imagefilledrectangle($dst,0,0,$nw,$nh,$transparent);
        }
        imagecopyresampled($dst,$src,0,0,0,0,$nw,$nh,$width,$height);
        $temp = tempnam(dirname($path), '.opt-');
        if (!$temp) { imagedestroy($src); imagedestroy($dst); return false; }
        $ok = match ($mime) {
            'image/jpeg' => imagejpeg($dst,$temp,82),
            'image/png' => imagepng($dst,$temp,8),
            'image/webp' => function_exists('imagewebp') && imagewebp($dst,$temp,82),
            default => false,
        };
        imagedestroy($src); imagedestroy($dst);
        if (!$ok || !is_file($temp) || filesize($temp) === 0 || filesize($temp) >= filesize($path)) {
            @unlink($temp); return false;
        }
        // Preserve the original if write permission or atomic replacement fails.
        $perms = @fileperms($path);
        if (!@rename($temp,$path)) { @unlink($temp); return false; }
        if ($perms !== false) @chmod($path,$perms & 0777);
        return true;
    }
    /**
     * Post-process a freshly saved upload and return the filename to store.
     * AVIF files are converted to WebP (the .avif copy is deleted); every other
     * type goes through optimize() and keeps its filename. If AVIF conversion
     * is not possible on this server, the original AVIF is kept untouched.
     */
    public function finalize(string $dir, string $filename, int $maxWidth = 1600, int $maxHeight = 1600): string
    {
        $path = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . $filename;
        $ext  = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if ($ext === 'avif') {
            $webpName = pathinfo($filename, PATHINFO_FILENAME) . '.webp';
            $webpPath = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . $webpName;
            if ($this->convertAvifToWebp($path, $webpPath, $maxWidth, $maxHeight)) {
                @unlink($path);
                return $webpName;
            }
            return $filename; // conversion unavailable: keep the AVIF as uploaded
        }

        $this->optimize($path, $maxWidth, $maxHeight);
        return $filename;
    }

    /** Convert one AVIF file to WebP (quality 82, max size respected, alpha kept). */
    public function convertAvifToWebp(string $src, string $dest, int $maxWidth = 1600, int $maxHeight = 1600): bool
    {
        if (!is_file($src) || filesize($src) === 0) return false;

        // 1) GD (PHP 8.1+ built with AVIF support)
        if (extension_loaded('gd') && function_exists('imagecreatefromavif') && function_exists('imagewebp')) {
            $img = @imagecreatefromavif($src);
            if ($img) {
                $w = imagesx($img); $h = imagesy($img);
                $scale = min(1, $maxWidth / max(1, $w), $maxHeight / max(1, $h));
                if ($scale < 1) {
                    $scaled = imagescale($img, max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale)));
                    if ($scaled) { imagedestroy($img); $img = $scaled; }
                }
                imagepalettetotruecolor($img);
                imagealphablending($img, true);
                imagesavealpha($img, true);
                $ok = @imagewebp($img, $dest, 82);
                imagedestroy($img);
                if ($ok && is_file($dest) && filesize($dest) > 0) return true;
                @unlink($dest);
            }
        }

        // 2) Imagick fallback (needs an ImageMagick build with AVIF/HEIF support)
        if (extension_loaded('imagick')) {
            try {
                $im = new \Imagick();
                $im->readImage($src);
                $im->setImageFormat('webp');
                $im->setImageCompressionQuality(82);
                if ($im->getImageWidth() > $maxWidth || $im->getImageHeight() > $maxHeight) {
                    $im->thumbnailImage($maxWidth, $maxHeight, true);
                }
                $im->stripImage();
                $ok = $im->writeImage($dest);
                $im->clear();
                if ($ok && is_file($dest) && filesize($dest) > 0) return true;
                @unlink($dest);
            } catch (\Throwable $e) {
                @unlink($dest);
            }
        }

        return false;
    }
}
