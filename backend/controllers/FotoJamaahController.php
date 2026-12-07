<?php

namespace backend\controllers;

use common\models\RiwayatFotoJamaah;
use common\services\{FotoJamaahService, ScopeAccess, TaarufService, TerritoryDirectory};
use Yii;
use yii\web\{Controller, ForbiddenHttpException, NotFoundHttpException};

class FotoJamaahController extends Controller
{
    public function actionLihat($id)
    {
        $photo = !Yii::$app->user->isGuest && TerritoryDirectory::isId($id) ? RiwayatFotoJamaah::findOne($id) : null;
        if (!$photo) {
            throw new NotFoundHttpException('Foto tidak ditemukan.');
        }

        if ((string) Yii::$app->user->id !== (string) $photo->jamaah_id) {
            try {
                $role = ScopeAccess::requireRole('PERNIKAHAN_TAARUF');
                if ($role->role_type !== 'SUPERADMIN' || $role->scope_level !== 'GLOBAL') {
                    $jamaah = ScopeAccess::requireRecord($photo->jamaah);
                    if ($role->role_type !== 'PERNIKAHAN_TAARUF' || $photo->nama_berkas !== $jamaah->foto_profil
                        || !TaarufService::eligible($jamaah)) {
                        throw new NotFoundHttpException('Foto tidak ditemukan.');
                    }
                }
            } catch (ForbiddenHttpException) {
                throw new NotFoundHttpException('Foto tidak ditemukan.');
            }
        }
        if (!FotoJamaahService::available($photo->nama_berkas)) {
            throw new NotFoundHttpException('Foto tidak ditemukan.');
        }

        $response = Yii::$app->response;
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        return $response->sendFile(FotoJamaahService::path($photo->nama_berkas), null, [
            'inline' => true, 'mimeType' => str_ends_with($photo->nama_berkas, '.png') ? 'image/png' : 'image/jpeg',
        ]);
    }
}
