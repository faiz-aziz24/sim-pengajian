<?php
namespace common\services;
use Yii;
use common\models\{Musyawarah, NotulensiMusyawarah, PesertaMusyawarah};
use yii\base\UserException;
use yii\db\ActiveQuery;
use yii\web\{ForbiddenHttpException, NotFoundHttpException};

class MusyawarahService
{
    private const LEVEL_FIELDS = TerritoryDirectory::FIELDS;

    public static function levels(): array
    {
        $role = ScopeAccess::requireRole('SEKRETARIS');
        return TerritoryDirectory::levelsForScope($role->scope_level);
    }

    public static function canEdit(string $level, string $status, array $levels): bool
    {
        return isset($levels[$level])
            && in_array($status, ['PLANNED', 'ONGOING'], true);
    }

    public static function selectedTerritory(Musyawarah $agenda): array
    {
        $kelompok = $agenda->kelompok;
        $desa = $kelompok ? $kelompok->desa : $agenda->desa;
        return [
            'daerah_id' => $desa?->daerah_id ?? $agenda->daerah_id,
            'desa_id' => $desa?->id,
            'kelompok_id' => $kelompok?->id,
        ];
    }

    public static function participantQuery(array $selection): ActiveQuery
    {
        [$level, $territory] = self::validateTerritory($selection);
        return TerritoryDirectory::jamaah($level, $territory);
    }

    private static function validateTerritory(array $selection): array
    {
        $level = $selection['tingkat_wilayah'] ?? null;
        if (!is_string($level) || !isset(self::LEVEL_FIELDS[$level])) {
            throw new UserException('Pilih tingkat musyawarah.');
        }
        if (!isset(self::levels()[$level])) {
            throw new ForbiddenHttpException('Tingkat agenda di luar wewenang peran aktif.');
        }

        $territory = TerritoryDirectory::resolve($level, $selection);
        ScopeAccess::requireTerritory($territory['kelompok_id'], $territory['desa_id'], $territory['daerah_id']);
        return [$level, $territory];
    }

    public static function create(array $data, array $participantIds): Musyawarah
    {
        return self::saveAgenda(null, $data, $participantIds);
    }

    public static function update($id, array $data, array $participantIds): Musyawarah
    {
        return self::saveAgenda($id, $data, $participantIds);
    }

    private static function saveAgenda($id, array $data, array $participantIds): Musyawarah
    {
        [$level, $territory] = self::validateTerritory($data);
        foreach ($participantIds as $participantId) {
            if (!TerritoryDirectory::isId($participantId)) {
                throw new UserException('Pilihan peserta tidak valid.');
            }
        }
        $participantIds = array_values(array_unique($participantIds, SORT_STRING));

        return Yii::$app->db->transaction(function () use ($id, $level, $territory, $data, $participantIds) {
            $oldParticipants = [];
            if ($id === null) {
                $agenda = new Musyawarah([
                    'created_by_jamaah_id' => Yii::$app->user->id,
                    'status_musyawarah' => 'PLANNED',
                ]);
                $sameTerritory = false;
            } else {
                $agenda = self::lockAgenda($id);
                if (!self::canEdit($agenda->tingkat_wilayah, $agenda->status_musyawarah, self::levels())) {
                    throw new ForbiddenHttpException('Agenda ini tidak dapat diedit.');
                }
                $owner = self::LEVEL_FIELDS[$level];
                $sameTerritory = $agenda->tingkat_wilayah === $level && (string) $agenda->$owner === (string) $territory[$owner];
                $oldParticipants = PesertaMusyawarah::findBySql(
                    'SELECT * FROM {{peserta_musyawarah}} WHERE [[musyawarah_id]] = :id FOR UPDATE',
                    [':id' => $id]
                )->indexBy('jamaah_id')->all();
            }

            $wanted = array_fill_keys($participantIds, true);
            $added = array_diff_key($wanted, $oldParticipants);
            $removed = array_diff_key($oldParticipants, $wanted);
            $toCheck = array_keys($sameTerritory ? $added : $wanted);
            if ($toCheck && (int) TerritoryDirectory::jamaah($level, $territory)->andWhere(['jamaah.id' => $toCheck])->count() !== count($toCheck)) {
                throw new UserException('Ada peserta di luar wilayah musyawarah yang dipilih.');
            }
            foreach ($removed as $participant) {
                if ($participant->status_kehadiran !== 'UNDANGAN') {
                    throw new UserException('Peserta dengan presensi tercatat tidak dapat dihapus dari agenda.');
                }
            }

            foreach (['jenis_musyawarah', 'judul_musyawarah', 'waktu_mulai', 'waktu_selesai', 'lokasi_tempat'] as $field) {
                $value = $data[$field] ?? null;
                $agenda->$field = is_string($value) ? trim($value) : null;
            }
            if (array_key_exists('catatan', $data)) {
                $note = $data['catatan'];
                if ($note !== null && !is_string($note)) {
                    throw new UserException('Catatan agenda harus berupa teks.');
                }
                $note = trim($note ?? '');
                if (strlen($note) > 65535) {
                    throw new UserException('Catatan agenda terlalu panjang.');
                }
                $agenda->catatan = $note === '' ? null : $note;
            }
            foreach (self::LEVEL_FIELDS as $field) {
                $agenda->$field = $field === self::LEVEL_FIELDS[$level] ? $territory[$field] : null;
            }
            $agenda->tingkat_wilayah = $level;
            $agenda->waktu_mulai = self::dateTime($agenda->waktu_mulai);
            $agenda->waktu_selesai = self::dateTime($agenda->waktu_selesai);
            if ($agenda->waktu_selesai <= $agenda->waktu_mulai) {
                throw new UserException('Waktu selesai harus setelah waktu mulai.');
            }
            if (!$agenda->save()) {
                throw new UserException(implode(' ', $agenda->getFirstErrors()));
            }
            foreach ($removed as $participant) {
                if (!$participant->delete()) {
                    throw new \RuntimeException('Gagal memperbarui peserta musyawarah.');
                }
            }
            foreach (array_keys($added) as $participantId) {
                $participant = new PesertaMusyawarah([
                    'musyawarah_id' => $agenda->id,
                    'jamaah_id' => $participantId,
                    'status_kehadiran' => 'UNDANGAN',
                ]);
                if (!$participant->save()) {
                    throw new UserException(implode(' ', $participant->getFirstErrors()));
                }
            }
            return $agenda;
        });
    }

    private static function dateTime(?string $value): string
    {
        $value = str_replace('T', ' ', $value ?? '');
        if (strlen($value) === 16) {
            $value .= ':00';
        }
        $date = preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D', $value)
            ? \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value) : false;
        if (!$date || $date->format('Y-m-d H:i:s') !== $value) {
            throw new UserException('Isi waktu mulai dan selesai dengan tanggal serta jam yang valid.');
        }
        return $value;
    }

    private static function lockAgenda($id): Musyawarah
    {
        if (!TerritoryDirectory::isId($id)) {
            throw new NotFoundHttpException('Agenda musyawarah tidak ditemukan.');
        }
        return ScopeAccess::requireRecord(Musyawarah::findBySql('SELECT * FROM {{musyawarah}} WHERE [[id]] = :id FOR UPDATE', [':id' => $id])->one());
    }

    public static function saveDraft($id,$pembahasan,$keputusan,$rtl)
    {
        ScopeAccess::requireRole('SEKRETARIS');
        $m=ScopeAccess::requireRecord(Musyawarah::findOne($id));
        $n=NotulensiMusyawarah::findOne(['musyawarah_id'=>$m->id]) ?: new NotulensiMusyawarah();
        if ($n->status_pengesahan==='APPROVED') throw new UserException('Notulensi sudah disahkan; tidak dapat diedit.');
        $n->musyawarah_id=$m->id;$n->pembahasan=$pembahasan;$n->keputusan=$keputusan;
        $n->rencana_tindak_lanjut=$rtl;$n->notulis_jamaah_id=Yii::$app->user->id;
        $n->status_pengesahan='DRAFT';
        if (!$n->save()) throw new UserException(json_encode($n->errors));
        return $n;
    }
    /** Queues broadcasts atomically with approval; network sends happen separately via worker. */
    public static function approveAndQueue($id)
    {
        ScopeAccess::requireRole('SEKRETARIS');
        $tx=Yii::$app->db->beginTransaction();
        try {
            $m=self::lockAgenda($id);
            $db=Yii::$app->db;
            $db->createCommand('SELECT id FROM notulensi_musyawarah WHERE musyawarah_id=:id FOR UPDATE',[':id'=>$m->id])->queryScalar();
            $n=NotulensiMusyawarah::findOne(['musyawarah_id'=>$m->id]);
            if (!$n) throw new UserException('Simpan draf notulensi sebelum pengesahan.');
            if ($n->status_pengesahan==='APPROVED') { $tx->commit(); return $n; }
            if (!trim($n->keputusan) || !trim($n->rencana_tindak_lanjut)) throw new UserException('Keputusan dan RTL wajib diisi.');
            $n->status_pengesahan='APPROVED';$n->disahkan_by_jamaah_id=Yii::$app->user->id;$n->disahkan_at=date('Y-m-d H:i:s');
            $m->status_musyawarah='COMPLETED';
            if (!$n->save() || !$m->save()) throw new UserException('Gagal mengesahkan.');
            $message="*RINGKASAN HASIL MUSYAWARAH*\nAgenda: {$m->judul_musyawarah}\nTingkat: {$m->tingkat_wilayah}\nKeputusan:\n{$n->keputusan}\n\nRTL:\n{$n->rencana_tindak_lanjut}";
            foreach (PesertaMusyawarah::find()->with('jamaah')->where(['musyawarah_id'=>$id])->each() as $participant) {
                $j=$participant->jamaah;
                if ($j && $j->is_active && $j->no_telepon) {
                    WaGatewayService::enqueue($j->id,'SYSTEM_BROADCAST',$j->no_telepon,$message,'musy-'.$m->id.'-j-'.$j->id);
                }
            }
            $n->broadcast_at=date('Y-m-d H:i:s');
            if (!$n->save(false,['broadcast_at'])) throw new UserException('Gagal mencatat antrian.');
            $tx->commit(); return $n;
        } catch(\Throwable $e){$tx->rollBack();throw $e;}
    }
}
