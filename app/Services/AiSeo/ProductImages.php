<?php

namespace App\Services\AiSeo;

final class ProductImages
{
    public function path(?string $thumbnail): ?string
    {
        if (!$thumbnail || preg_match('~(^/|://|\\.\\.|[\\\\?#])~', $thumbnail)) {
            return null;
        }

        return str_starts_with($thumbnail, 'uploads/')
            ? $thumbnail : 'uploads/products/images/'.$thumbnail;
    }

    public function key(string $path): string
    {
        return hash('sha256', 'primary:'.$path);
    }

    public function data(?string $path): ?array
    {
        if (!$path) {
            return null;
        }

        foreach ([base_path('public/uploads'), base_path('uploads')] as $root) {
            $base = realpath($root);
            $file = $base ? realpath($base.DIRECTORY_SEPARATOR.substr($path, strlen('uploads/'))) : false;
            if (!$file || !str_starts_with($file, $base.DIRECTORY_SEPARATOR) || !is_file($file)) {
                continue;
            }

            $size = filesize($file);
            $dimensions = @getimagesize($file);
            if (!$size || $size > 4_000_000 || !$dimensions || $dimensions[0] * $dimensions[1] > 12_000_000) {
                return null;
            }

            $mime = $dimensions['mime'];
            if ($mime === 'image/avif' && function_exists('imagecreatefromavif')) {
                $image = @imagecreatefromavif($file);
                $stream = $image ? fopen('php://memory', 'w+b') : false;
                if (!$stream) {
                    return null;
                }

                try {
                    if (!imagejpeg($image, $stream, 80) || ftell($stream) > 4_000_000) {
                        return null;
                    }
                    rewind($stream);
                    $bytes = stream_get_contents($stream);
                    return $bytes ? ['mime' => 'image/jpeg', 'base64' => base64_encode($bytes)] : null;
                } finally {
                    fclose($stream);
                }
            }

            if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
                return null;
            }

            $bytes = file_get_contents($file);
            return $bytes ? ['mime' => $mime, 'base64' => base64_encode($bytes)] : null;
        }

        return null;
    }
}
