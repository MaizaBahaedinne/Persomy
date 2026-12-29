<?php

namespace App\Site;

use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Images du site vitrine (public/uploads/{dossier} du site), mêmes règles que l'ancien /admin : type réel
 * JPEG, PNG ou WebP, 5 Mo et 6000 px au plus, nom aléatoire généré côté serveur.
 */
final class SiteUploader
{
    public const FOLDERS = ['projects', 'blog', 'clients', 'certifications'];
    private const MIMES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    private const MAX_DIMENSION = 6000;

    public static function maxBytes(): int
    {
        return (int) config('app.site_upload_max_mb', 5) * 1048576;
    }

    public static function dir(string $folder): string
    {
        if (!in_array($folder, self::FOLDERS, true)) {
            throw new \InvalidArgumentException('Unknown upload folder.');
        }
        return rtrim((string) config('app.site_public_path'), '/\\') . '/uploads/' . $folder;
    }

    /** @return string nom du fichier enregistré */
    public static function store(UploadedFile $file, string $folder): string
    {
        if (!$file->isValid()) {
            throw new RuntimeException(__('site.errors.upload_failed'));
        }
        if ($file->getSize() > self::maxBytes()) {
            throw new RuntimeException(__('site.errors.upload_too_big', ['mb' => (int) (self::maxBytes() / 1048576)]));
        }
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
        if (!isset(self::MIMES[$mime])) {
            throw new RuntimeException(__('site.errors.upload_type'));
        }
        $info = @getimagesize($file->getRealPath());
        if ($info === false || ($info['mime'] ?? '') !== $mime) {
            throw new RuntimeException(__('site.errors.upload_not_image'));
        }
        if ($info[0] > self::MAX_DIMENSION || $info[1] > self::MAX_DIMENSION) {
            throw new RuntimeException(__('site.errors.upload_dimensions', ['px' => self::MAX_DIMENSION]));
        }
        $dir = self::dir($folder);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException(__('site.errors.upload_dir'));
        }
        $name = bin2hex(random_bytes(16)) . '.' . self::MIMES[$mime];
        $file->move($dir, $name);
        @chmod($dir . '/' . $name, 0644);
        return $name;
    }

    public static function delete(?string $name, string $folder): void
    {
        if ($name !== null && self::isValidName($name)) {
            $path = self::dir($folder) . '/' . $name;
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    public static function isValidName(string $name): bool
    {
        return (bool) preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $name);
    }

    public static function path(string $folder, string $name): ?string
    {
        if (!in_array($folder, self::FOLDERS, true) || !self::isValidName($name)) {
            return null;
        }
        $path = self::dir($folder) . '/' . $name;
        return is_file($path) ? $path : null;
    }
}
