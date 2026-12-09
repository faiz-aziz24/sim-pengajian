<?php

namespace common\services;

use common\models\{OperatorRoles, PosInfaq};
use Yii;
use yii\base\UserException;
use yii\db\{IntegrityException, Query, Transaction};
use yii\web\{ForbiddenHttpException, NotFoundHttpException};

final class MudaMudiCashTransfer
{
    private const TABLE = 'alokasi_kas_muda_mudi';

    public static function visible(OperatorRoles $role): Query
    {
        $query = (new Query())->from(['a' => self::TABLE]);
        if ($role->scope_level === 'GLOBAL') {
            return $query;
        }
        $field = TerritoryDirectory::FIELDS[$role->scope_level];
        return $query->where(['a.tingkat' => $role->scope_level, 'a.' . $field => $role->$field]);
    }

    public static function send(array $data): void
    {
        $role = InfaqRoutingService::cashRole('UMUM');
        $areas = InfaqRoutingService::expenseAreas($role, null, 'MUDA_MUDI');
        $level = $role->scope_level === 'GLOBAL' ? ($data['tingkat'] ?? null) : $role->scope_level;
        if (!is_string($level) || !isset($areas[$level])) {
            throw new UserException('Pilih tingkat dan wilayah kas yang tersedia.');
        }
        $field = TerritoryDirectory::FIELDS[$level];
        $area = $areas[$level];
        $territory = TerritoryDirectory::resolve($level, [$field => $area->id]);
        $posId = $data['pos_infaq_id'] ?? null;
        $amount = InfaqRoutingService::money($data['nominal'] ?? null);
        $note = $data['catatan'] ?? '';
        $reference = $data['referensi'] ?? null;
        if (!is_string($note) || mb_strlen($note) > 255 || !is_string($reference) || !preg_match('/^[a-f0-9]{40}$/D', $reference)) {
            throw new UserException('Catatan atau referensi alokasi tidak valid.');
        }
        $note = trim($note);
        try {
            Yii::$app->db->transaction(function () use ($posId, $level, $area, $territory, $amount, $note, $reference) {
                $pos = PosInfaq::findForUpdate($posId);
                if (!$pos) {
                    throw new UserException('Pilih pos kas sesuai tingkat dan wilayah.');
                }
                $prior = (new Query())->from(self::TABLE)->where(['referensi' => $reference])->one();
                if ($prior) {
                    if ((string) $prior['pos_infaq_id'] === (string) $posId && $prior['tingkat'] === $level
                        && (string) $prior[TerritoryDirectory::FIELDS[$level]] === (string) $area->id
                        && (string) $prior['diserahkan_by_jamaah_id'] === (string) Yii::$app->user->id
                        && $prior['nominal'] === $amount && ($prior['catatan'] ?? '') === $note) {
                        return;
                    }
                    throw new UserException('Referensi alokasi sudah digunakan.');
                }
                if (!$pos->is_active || !InfaqRoutingService::expensePositions($level, $area)->andWhere(['id' => $posId])->exists()) {
                    throw new UserException('Pilih pos kas aktif sesuai tingkat dan wilayah.');
                }
                if ((float) $amount > InfaqRoutingService::balance($posId, $level, $area->id)) {
                    throw new UserException('Saldo kas umum tidak mencukupi untuk alokasi ini.');
                }
                Yii::$app->db->createCommand()->insert(self::TABLE, $territory + [
                    'pos_infaq_id' => $posId, 'tingkat' => $level, 'nominal' => $amount,
                    'catatan' => $note === '' ? null : $note, 'referensi' => $reference,
                    'diserahkan_by_jamaah_id' => Yii::$app->user->id, 'diserahkan_at' => date('Y-m-d H:i:s'),
                ])->execute();
            }, Transaction::READ_COMMITTED);
        } catch (IntegrityException $exception) {
            if (($exception->errorInfo[1] ?? null) === 1062) {
                throw new UserException('Referensi alokasi sudah digunakan.');
            }
            throw $exception;
        }
    }

    public static function accept($id): void
    {
        $role = InfaqRoutingService::cashRole('MUDA_MUDI');
        $row = TerritoryDirectory::isId($id) ? self::visible($role)->andWhere(['a.id' => $id])->one() : false;
        if (!$row) {
            throw new NotFoundHttpException('Alokasi tidak ditemukan di kas ini.');
        }

        Yii::$app->db->transaction(function () use ($row) {
            if (!PosInfaq::findForUpdate($row['pos_infaq_id'])) {
                throw new NotFoundHttpException('Pos alokasi tidak ditemukan.');
            }
            Yii::$app->db->createCommand()->update(self::TABLE, [
                'diterima_by_jamaah_id' => Yii::$app->user->id, 'diterima_at' => date('Y-m-d H:i:s'),
            ], ['id' => $row['id'], 'diterima_at' => null])->execute();
        }, Transaction::READ_COMMITTED);
    }

    public static function balanceAdjustment($posId, string $level, $areaId, string $cash): float
    {
        $field = TerritoryDirectory::FIELDS[$level] ?? null;
        if (!$field) {
            return 0.0;
        }
        $query = (new Query())->from(self::TABLE)->where(['pos_infaq_id' => $posId, 'tingkat' => $level, $field => $areaId]);
        if ($cash === 'MUDA_MUDI') {
            return (float) $query->andWhere(['not', ['diterima_at' => null]])->sum('nominal');
        }
        return -(float) $query->sum('nominal');
    }
}
