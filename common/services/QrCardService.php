<?php
namespace common\services;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Yii;
use yii\web\BadRequestHttpException;
class QrCardService
{
    private static function key(){
        $key=Yii::$app->params['qrKey'] ?? '';
        if(strlen($key)<32)throw new \RuntimeException('QR_SIGNING_KEY harus minimal 32 karakter acak.');
        return $key;
    }
    public static function token($jamaahId)
    {
        $payload='SP14:'.(int)$jamaahId;
        return $payload.':'.hash_hmac('sha256',$payload,self::key());
    }

    public static function imageDataUri($jamaahId): string
    {
        $qr = new QrCode(self::token($jamaahId), margin: 40);
        return (new PngWriter())->write($qr)->getDataUri();
    }

    public static function jamaahId($token)
    {
        if (!preg_match('/^SP14:([1-9][0-9]*):([a-f0-9]{64})$/',(string)$token,$m))
            throw new BadRequestHttpException('QR tidak dikenali.');
        $base='SP14:'.$m[1];
        if (!hash_equals(hash_hmac('sha256',$base,self::key()),$m[2]))
            throw new BadRequestHttpException('Tanda tangan QR tidak sah.');
        return (int)$m[1];
    }
}
