<?php

namespace common\services;

use common\models\{Jamaah, RiwayatFotoJamaah};
use Yii;
use yii\base\UserException;
use yii\web\UploadedFile;

final class FotoJamaahService
{
    public const MAX_UPLOAD_MB = 1;
    public const MAX_UPLOAD_BYTES = self::MAX_UPLOAD_MB * 1024 * 1024;

    public static function path(?string $filename): ?string
    {
        return $filename !== null && preg_match('/^[a-f0-9]{48}\.(?:jpg|png)$/D', $filename)
            ? Yii::$app->runtimePath . '/private-foto-jamaah/' . $filename : null;
    }

    public static function available(?string $filename): bool
    {
        $path = self::path($filename);
        return $path !== null && is_file($path) && is_readable($path);
    }

    public static function hasCurrent(Jamaah $jamaah): bool
    {
        return self::available($jamaah->foto_profil)
            && RiwayatFotoJamaah::find()->where(['jamaah_id' => $jamaah->id, 'nama_berkas' => $jamaah->foto_profil])->exists();
    }

    public static function stage(UploadedFile $upload): string
    {
        if ($upload->error !== UPLOAD_ERR_OK || $upload->size > self::MAX_UPLOAD_BYTES) {
            throw new UserException('Pilih foto berukuran maksimal ' . self::MAX_UPLOAD_MB . ' MB.');
        }
        $info = @getimagesize($upload->tempName);
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            throw new UserException('Foto harus berupa gambar JPG atau PNG yang valid.');
        }
        if ($info[0] * $info[1] > 16000000) {
            throw new UserException('Resolusi foto maksimal 16 megapiksel.');
        }
        $jpeg = $info[2] === IMAGETYPE_JPEG;
        $image = $jpeg ? @imagecreatefromjpeg($upload->tempName) : @imagecreatefrompng($upload->tempName);
        if (!$image) {
            throw new UserException('Foto tidak bisa dibaca.');
        }
        if ($jpeg && function_exists('exif_read_data')) {
            $orientation = (int) (@exif_read_data($upload->tempName)['Orientation'] ?? 1);
            if (in_array($orientation, [2, 4, 5, 7], true)) {
                imageflip($image, $orientation === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
            }
            $angle = match ($orientation) {
                3 => 180, 5, 8 => 90, 6, 7 => 270, default => 0,
            };
            if ($angle) {
                $image = imagerotate($image, $angle, 0) ?: $image;
            }
        }
        if (!$jpeg) {
            imagesavealpha($image, true);
        }

        $filename = bin2hex(random_bytes(24)) . ($jpeg ? '.jpg' : '.png');
        $path = self::path($filename);
        $directory = dirname($path);
        if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new UserException('Folder foto tidak dapat dibuat.');
        }
        $saved = $jpeg ? @imagejpeg($image, $path, 90) : @imagepng($image, $path, 6);
        if (!$saved || !is_file($path) || filesize($path) === 0 || !chmod($path, 0600)) {
            self::discard($filename);
            throw new UserException('Foto tidak dapat disimpan.');
        }
        return $filename;
    }

    public static function record(Jamaah $jamaah, string $filename): void
    {
        $photo = new RiwayatFotoJamaah([
            'jamaah_id' => $jamaah->id, 'nama_berkas' => $filename, 'diunggah_at' => date('Y-m-d H:i:s'),
        ]);
        if (!$photo->insert(false)) {
            throw new UserException('Riwayat foto tidak dapat disimpan.');
        }
    }

    public static function discard(?string $filename): void
    {
        $path = self::path($filename);
        if ($path !== null && is_file($path) && !@unlink($path)) {
            Yii::warning('Berkas foto jamaah tidak dapat dibersihkan.', __METHOD__);
        }
    }
}
