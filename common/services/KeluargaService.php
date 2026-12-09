<?php

namespace common\services;

use common\models\{Jamaah, Keluarga};
use yii\base\UserException;

/** Writes are called within the same DB transaction as the admin form. */
final class KeluargaService
{
    public static function saveFamily(Keluarga $family): void
    {
        $current = $family->isNewRecord ? null : self::lockFamily($family->id);
        if ($current && (string) $current->kepala_keluarga_id !== (string) $family->getOldAttribute('kepala_keluarga_id')) {
            throw new UserException('Kepala keluarga baru saja diperbarui. Muat ulang formulir Keluarga.');
        }
        $head = $family->kepala_keluarga_id === null ? null : Jamaah::findForUpdate($family->kepala_keluarga_id);
        if ($family->kepala_keluarga_id !== null && (!$current || !$head || (string) $head->keluarga_id !== (string) $family->id)) {
            throw new UserException('Kepala keluarga harus dipilih dari anggota KK ini.');
        }
        if (!$family->save(false)) {
            throw new UserException('Data keluarga tidak dapat disimpan.');
        }
        if ($head && $head->hubungan_keluarga !== 'KEPALA_KELUARGA') {
            self::setRelationship($head, 'KEPALA_KELUARGA');
        }
        if ($current?->kepala_keluarga_id && (string) $current->kepala_keluarga_id !== (string) $family->kepala_keluarga_id) {
            $former = Jamaah::findForUpdate($current->kepala_keluarga_id);
            if ($former && (string) $former->keluarga_id === (string) $family->id && $former->hubungan_keluarga === 'KEPALA_KELUARGA') {
                self::setRelationship($former, 'FAMILI_LAIN');
            }
        }
    }

    public static function saveMember(Jamaah $member, ?Keluarga $newFamily, $requiredGroup = null): void
    {
        $oldId = $member->getOldAttribute('keluarga_id');
        $targetId = $member->keluarga_id;
        $ids = array_unique(array_filter([$oldId, $targetId]));
        sort($ids, SORT_REGULAR);
        $families = [];
        foreach ($ids as $id) {
            $families[$id] = self::lockFamily($id);
        }

        if (!$member->isNewRecord) {
            $current = Jamaah::findForUpdate($member->id);
            if ($requiredGroup !== null && (!$current || (string) $current->kelompok_id !== (string) $requiredGroup)) {
                throw new UserException('Wilayah jamaah berubah. Buka kembali daftar jamaah.');
            }
            if (!$current || (string) $current->keluarga_id !== (string) $oldId
                || $current->hubungan_keluarga !== $member->getOldAttribute('hubungan_keluarga')) {
                throw new UserException('Keanggotaan baru saja diperbarui. Muat ulang formulir Jamaah.');
            }
            if ($requiredGroup !== null && $member->getDirtyAttributes(['username', 'password_hash'])
                && !self::canCreateGroupLogin($current)) {
                throw new UserException('Akun login jamaah ini hanya dapat dikelola oleh Superadmin.');
            }
        }
        if ($requiredGroup !== null && $targetId !== null && !Jamaah::findBySql(
            'SELECT id FROM {{jamaah}} WHERE keluarga_id = :keluarga AND kelompok_id = :kelompok LIMIT 1 LOCK IN SHARE MODE',
            [':keluarga' => $targetId, ':kelompok' => $requiredGroup]
        )->one()) {
            throw new UserException('Pilih keluarga yang tersedia di kelompok Anda.');
        }
        if ($newFamily) {
            self::saveFamily($newFamily);
            $member->keluarga_id = $newFamily->id;
        }
        $family = $newFamily ?? ($families[$targetId] ?? null);
        $oldFamily = $families[$oldId] ?? null;
        $isHead = $member->hubungan_keluarga === 'KEPALA_KELUARGA';
        if ($isHead && $family?->kepala_keluarga_id && (string) $family->kepala_keluarga_id !== (string) $member->id) {
            throw new UserException('KK ini sudah memiliki kepala keluarga. Perubahan kepala keluarga dapat dilakukan di Master Keluarga.');
        }
        if (!$member->save(false)) {
            throw new UserException('Data jamaah tidak dapat disimpan.');
        }

        if ($oldFamily && (string) $oldFamily->kepala_keluarga_id === (string) $member->id
            && (!$isHead || (string) $oldId !== (string) $member->keluarga_id)) {
            self::setHead($oldFamily, null);
        }
        if ($isHead && $family && (string) $family->kepala_keluarga_id !== (string) $member->id) {
            self::setHead($family, $member->id);
        }
    }

    public static function canCreateGroupLogin(Jamaah $member): bool
    {
        return !$member->password_hash && ($member->isNewRecord || !$member->getRoles()->andWhere(['or',
            ['role_type' => ['KYAI', 'SUPERADMIN']], ['<>', 'scope_level', 'KELOMPOK'],
            ['kelompok_id' => null], ['<>', 'kelompok_id', $member->kelompok_id],
        ])->exists());
    }

    private static function lockFamily($id): Keluarga
    {
        $family = Keluarga::findBySql('SELECT * FROM {{keluarga}} WHERE id = :id FOR UPDATE', [':id' => $id])->one();
        if (!$family) {
            throw new UserException('KK tidak ditemukan. Pilih kembali keluarga yang tersedia.');
        }
        return $family;
    }

    private static function setHead(Keluarga $family, $memberId): void
    {
        $family->kepala_keluarga_id = $memberId;
        if (!$family->save(false, ['kepala_keluarga_id'])) {
            throw new UserException('Kepala keluarga tidak dapat diperbarui.');
        }
    }

    private static function setRelationship(Jamaah $member, string $relationship): void
    {
        $member->hubungan_keluarga = $relationship;
        if (!$member->save(false, ['hubungan_keluarga'])) {
            throw new UserException('Hubungan keluarga tidak dapat diperbarui.');
        }
    }
}
