<?php
declare(strict_types=1);
namespace App\Core;

use DomainException;
use RuntimeException;

final class ProductImage
{
    public const MAX_BYTES = 2 * 1024 * 1024;
    private const TYPES = [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'
    ];

    /** Use only after checking the admin and the CSRF token. Returns a basename. */
    public static function store(array $file, string $directory): string
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            throw new DomainException('File exceeds the server upload limit.');
        }
        $tmp = $file['tmp_name'] ?? '';
        if ($error !== UPLOAD_ERR_OK || !is_string($tmp) || !is_uploaded_file($tmp)) {
            throw new DomainException('Select an image and try uploading it again.');
        }
        $bytes = filesize($tmp);
        if ($bytes === false || $bytes < 1 || $bytes > self::MAX_BYTES) {
            throw new DomainException('Image must be 1 to ' . self::MAX_BYTES . ' bytes.');
        }
        $info = @getimagesize($tmp);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if (!$info || !isset(self::TYPES[$mime]) || ($info['mime'] ?? '') !== $mime) {
            throw new DomainException('Use a genuine JPG, PNG or WebP image.');
        }

        // Reject very large decoded bitmaps before allocating GD memory.
        if ($info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 12000000) {
            throw new DomainException('Choose an image with at most 12 megapixels.');
        }
        $image = @imagecreatefromstring((string)file_get_contents($tmp));
        if ($image === false) {
            throw new DomainException('Image data could not be decoded.');
        }

        // Re-encode only decoded pixels. Never publish the raw temporary file.
        $name = bin2hex(random_bytes(16)) . '.' . self::TYPES[$mime];
        $path = $directory . DIRECTORY_SEPARATOR . $name;
        $stream = @fopen($path, 'xb');
        if (!$stream) {
            throw new RuntimeException('Image storage unavailable.');
        }
        try {
            imagesavealpha($image, true);
            $ok = match ($mime) {
                'image/jpeg' => imagejpeg($image, $stream, 90),
                'image/png'  => imagepng($image, $stream, 6),
                'image/webp' => imagewebp($image, $stream, 90),
            };
            if (!$ok || !fflush($stream) || ftell($stream) < 1) {
                throw new RuntimeException('Image processing failed.');
            }
        } catch (\Throwable $e) {
            fclose($stream);
            @unlink($path);
            throw $e;
        }
        fclose($stream);
        return $name;
    }
}
