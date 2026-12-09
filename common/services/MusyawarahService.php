<?php
namespace common\services;
use Yii;
use common\models\{Jamaah, Musyawarah, NotulensiMusyawarah, OperatorRoles, PesertaMusyawarah, PresensiJamaah};
use yii\base\UserException;
use yii\db\{ActiveQuery, IntegrityException};
use yii\web\{ForbiddenHttpException, NotFoundHttpException};

class MusyawarahService
{
    private const LEVEL_FIELDS = TerritoryDirectory::FIELDS;

    public static function role(bool $mudaMudi, bool $manage = true): OperatorRoles
    {
        if (!$mudaMudi) {
            return ScopeAccess::requireRole('SEKRETARIS');
        }
        return ScopeAccess::requireRole($manage ? ['SEKRETARIS_MUDA_MUDI'] : ['SEKRETARIS_MUDA_MUDI', 'KETUA_MUDA_MUDI']);
    }

    public static function canManage(bool $mudaMudi): bool
    {
        $manager = $mudaMudi ? 'SEKRETARIS_MUDA_MUDI' : 'SEKRETARIS';
        return (bool) array_intersect([$manager, 'SUPERADMIN'], array_column(ScopeAccess::rolesInScope(), 'role_type'));
    }

    public static function levels(bool $mudaMudi = false): array
    {
        $role = self::role($mudaMudi);
        if ($mudaMudi && $role->scope_level !== 'GLOBAL') {
            return [$role->scope_level => self::LEVEL_FIELDS[$role->scope_level]];
        }
        return TerritoryDirectory::levelsForScope($role->scope_level);
    }

    public static function filter(ActiveQuery $query, bool $mudaMudi): ActiveQuery
    {
        $role = self::role($mudaMudi, false);
        if (!$mudaMudi) {
            return ScopeAccess::filter($query, 'musyawarah')->andWhere(['<>', 'musyawarah.jenis_musyawarah', Musyawarah::MUDA_MUDI]);
        }
        $query->andWhere(['musyawarah.jenis_musyawarah' => Musyawarah::MUDA_MUDI]);
        if ($role->scope_level !== 'GLOBAL') {
            $field = self::LEVEL_FIELDS[$role->scope_level];
            $query->andWhere(['musyawarah.tingkat_wilayah' => $role->scope_level, 'musyawarah.' . $field => $role->$field]);
        }
        return $query;
    }

    public static function agenda($id, bool $mudaMudi): Musyawarah
    {
        $agenda = TerritoryDirectory::isId($id) ? Musyawarah::findOne($id) : null;
        return self::requireAgenda($agenda, $mudaMudi);
    }

    private static function requireAgenda(?Musyawarah $agenda, bool $mudaMudi): Musyawarah
    {
        if (!$agenda || ($agenda->jenis_musyawarah === Musyawarah::MUDA_MUDI) !== $mudaMudi) {
            throw new NotFoundHttpException('Agenda musyawarah tidak ditemukan.');
        }
        if (!self::filter(Musyawarah::find()->where(['musyawarah.id' => $agenda->id]), $mudaMudi)->exists()) {
            throw new ForbiddenHttpException('Agenda di luar wilayah penugasan.');
        }
        return $agenda;
    }

    public static function canEdit(string $level, ?string $status, array $levels): bool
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
        $roles = $selection['role_types'] ?? [];
        if (!is_array($roles) || !array_is_list($roles) || count($roles) > count(OperatorRoles::ROLE_TYPES)) {
            throw new UserException('Pilihan peran operator tidak valid.');
        }
        foreach ($roles as $role) {
            if (!in_array($role, OperatorRoles::ROLE_TYPES, true)) {
                throw new UserException('Pilihan peran operator tidak valid.');
            }
        }
        return self::operatorParticipants($level, $territory, $roles);
    }

    private static function operatorParticipants(string $level, array $territory, array $roles = []): ActiveQuery
    {
        // One jamaah can match several assignments, so filter by membership instead of joining the role rows.
        $operators = OperatorRoles::find()->select('jamaah_id')->andFilterWhere(['role_type' => $roles]);
        return TerritoryDirectory::jamaah($level, $territory)
            ->andWhere(['jamaah.id' => $operators, 'jamaah.is_active' => 1]);
    }

    private static function validateTerritory(array $selection, bool $mudaMudi = false): array
    {
        $role = self::role($mudaMudi);
        $level = $selection['tingkat_wilayah'] ?? ($mudaMudi ? $role->scope_level : null);
        if (!is_string($level) || !isset(self::LEVEL_FIELDS[$level])) {
            throw new UserException('Pilih tingkat musyawarah.');
        }
        if (!isset(self::levels($mudaMudi)[$level])) {
            throw new ForbiddenHttpException('Tingkat agenda di luar wewenang peran aktif.');
        }

        if ($mudaMudi && $role->scope_level !== 'GLOBAL') {
            $field = self::LEVEL_FIELDS[$level];
            $selection[$field] ??= $role->$field;
            if (!TerritoryDirectory::isId($selection[$field]) || (string) $selection[$field] !== (string) $role->$field) {
                throw new ForbiddenHttpException('Wilayah agenda mengikuti penugasan Sekretaris Muda-Mudi.');
            }
        }
        $territory = TerritoryDirectory::resolve($level, $selection);
        if (!$mudaMudi) {
            ScopeAccess::requireTerritory($territory['kelompok_id'], $territory['desa_id'], $territory['daerah_id']);
        }
        return [$level, $territory];
    }

    private static function automaticParticipants(string $level, array $territory): array
    {
        if ($level === 'KELOMPOK') {
            return PresensiGenerusService::candidates($level, $territory)
                ->andWhere(['j.fase_kode' => ['PRAREMAJA', 'REMAJA', 'PRA_NIKAH']])
                ->select('jamaah.id')->distinct()->column();
        }

        $branch = $level === 'DESA'
            ? ['or', ['r.scope_level' => 'DESA', 'r.desa_id' => $territory['desa_id']],
                ['r.scope_level' => 'KELOMPOK', 'k.desa_id' => $territory['desa_id']]]
            : ['or', ['r.scope_level' => 'DAERAH', 'r.daerah_id' => $territory['daerah_id']],
                ['r.scope_level' => 'DESA', 'd.daerah_id' => $territory['daerah_id']],
                ['r.scope_level' => 'KELOMPOK', 'dk.daerah_id' => $territory['daerah_id']]];
        return OperatorRoles::find()->alias('r')->select('r.jamaah_id')->distinct()
            ->innerJoin(['j' => 'jamaah'], 'j.id = r.jamaah_id')
            ->leftJoin(['d' => 'desa'], 'd.id = r.desa_id')
            ->leftJoin(['k' => 'kelompok'], 'k.id = r.kelompok_id')
            ->leftJoin(['dk' => 'desa'], 'dk.id = k.desa_id')
            ->where(['r.role_type' => ['KETUA_MUDA_MUDI', 'SEKRETARIS_MUDA_MUDI', 'BENDAHARA_MUDA_MUDI'],
                'j.is_active' => 1, 'j.status_jamaah' => 'AKTIF'])
            ->andWhere($branch)->column();
    }

    public static function create(array $data, array $participantIds, bool $mudaMudi = false): Musyawarah
    {
        return self::saveAgenda(null, $data, $participantIds, $mudaMudi);
    }

    public static function update($id, array $data, array $participantIds, bool $mudaMudi = false): Musyawarah
    {
        return self::saveAgenda($id, $data, $participantIds, $mudaMudi);
    }

    private static function saveAgenda($id, array $data, array $participantIds, bool $mudaMudi): Musyawarah
    {
        [$level, $territory] = self::validateTerritory($data, $mudaMudi);
        if ($mudaMudi) {
            $data['jenis_musyawarah'] = Musyawarah::MUDA_MUDI;
            $participantIds = [];
        } elseif (($data['jenis_musyawarah'] ?? null) === Musyawarah::MUDA_MUDI) {
            throw new ForbiddenHttpException('Gunakan menu Musyawarah Muda-Mudi.');
        }
        foreach ($participantIds as $participantId) {
            if (!TerritoryDirectory::isId($participantId)) {
                throw new UserException('Pilihan peserta tidak valid.');
            }
        }
        $participantIds = array_values(array_unique($participantIds, SORT_STRING));

        return Yii::$app->db->transaction(function () use ($id, $level, $territory, $data, $participantIds, $mudaMudi) {
            $oldParticipants = [];
            if ($id === null) {
                $agenda = new Musyawarah([
                    'created_by_jamaah_id' => Yii::$app->user->id,
                    'status_musyawarah' => 'PLANNED',
                ]);
                $sameTerritory = false;
            } else {
                $agenda = self::lockAgenda($id, $mudaMudi);
                if (!self::canEdit($agenda->tingkat_wilayah, $agenda->status_musyawarah, self::levels($mudaMudi))) {
                    throw new ForbiddenHttpException('Agenda ini tidak dapat diedit.');
                }
                $owner = self::LEVEL_FIELDS[$level];
                $sameTerritory = $agenda->tingkat_wilayah === $level && (string) $agenda->$owner === (string) $territory[$owner];
                $oldParticipants = PesertaMusyawarah::findBySql(
                    'SELECT * FROM {{peserta_musyawarah}} WHERE [[musyawarah_id]] = :id FOR UPDATE',
                    [':id' => $id]
                )->indexBy('jamaah_id')->all();
            }

            if ($mudaMudi) {
                // Save invitations with the agenda. An edit in the same territory keeps that roster.
                $participantIds = $sameTerritory ? array_keys($oldParticipants) : self::automaticParticipants($level, $territory);
                if (!$participantIds) {
                    throw new UserException($level === 'KELOMPOK'
                        ? 'Belum ada jamaah Praremaja sampai Pra Nikah dalam kelas PPG aktif di kelompok ini.'
                        : 'Belum ada pengurus Muda-Mudi aktif di wilayah ini.');
                }
            }
            $wanted = array_fill_keys($participantIds, true);
            $added = array_diff_key($wanted, $oldParticipants);
            $removed = array_diff_key($oldParticipants, $wanted);
            $toCheck = array_keys($sameTerritory ? $added : $wanted);
            if (!$mudaMudi && $toCheck
                && (int) self::operatorParticipants($level, $territory)->andWhere(['jamaah.id' => $toCheck])->count() !== count($toCheck)) {
                throw new UserException('Peserta baru harus merupakan operator aktif di wilayah musyawarah.');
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

    private static function lockAgenda($id, bool $mudaMudi): Musyawarah
    {
        if (!TerritoryDirectory::isId($id)) {
            throw new NotFoundHttpException('Agenda musyawarah tidak ditemukan.');
        }
        return self::requireAgenda(
            Musyawarah::findBySql('SELECT * FROM {{musyawarah}} WHERE [[id]] = :id FOR UPDATE', [':id' => $id])->one(), $mudaMudi
        );
    }

    public static function saveDraft($id,$pembahasan,$keputusan,$rtl,bool $mudaMudi = false)
    {
        self::role($mudaMudi);
        $m=self::agenda($id, $mudaMudi);
        $n=NotulensiMusyawarah::findOne(['musyawarah_id'=>$m->id]) ?: new NotulensiMusyawarah();
        if ($n->status_pengesahan==='APPROVED') throw new UserException('Notulensi sudah disahkan; tidak dapat diedit.');
        $n->musyawarah_id=$m->id;$n->pembahasan=$pembahasan;$n->keputusan=$keputusan;
        $n->rencana_tindak_lanjut=$rtl;$n->notulis_jamaah_id=Yii::$app->user->id;
        $n->status_pengesahan='DRAFT';
        if (!$n->save()) throw new UserException(json_encode($n->errors));
        return $n;
    }
    public static function attendanceOptions(Musyawarah $agenda): ActiveQuery
    {
        return Jamaah::find()
            ->innerJoin(['p' => 'peserta_musyawarah'], 'p.jamaah_id = jamaah.id')
            ->innerJoin(['k' => 'kelompok'], 'k.id = jamaah.kelompok_id')
            ->innerJoin(['d' => 'desa'], 'd.id = k.desa_id')
            ->where(['p.musyawarah_id' => $agenda->id, 'p.status_kehadiran' => 'UNDANGAN', 'jamaah.is_active' => 1]);
    }

    public static function recordQr($id, $token, $status = 'HADIR', $eventId = null): array
    {
        if (!is_string($token) || $status !== 'HADIR') {
            throw new UserException('Scan QR hanya untuk mencatat Hadir.');
        }
        return self::recordAttendance($id, QrCardService::jamaahId(trim($token)), $status, $eventId);
    }

    public static function recordAttendance($id, $jamaahId, $status, $eventId = null): array
    {
        self::role(true, false);
        if (!TerritoryDirectory::isId($jamaahId) || !is_string($status) || !isset(PresensiJamaah::STATUS_LABELS[$status])) {
            throw new UserException('Pilih peserta dan status presensi yang valid.');
        }
        if ($eventId !== null && (!is_string($eventId) || !preg_match('/^[a-zA-Z0-9_-]{8,64}$/D', $eventId))) {
            throw new UserException('ID antrean offline tidak valid.');
        }

        try {
            return Yii::$app->db->transaction(function () use ($id, $jamaahId, $status, $eventId) {
                $agenda = self::lockAgenda($id, true);
                if ($agenda->status_musyawarah === 'CANCELLED') {
                    throw new UserException('Agenda ini dibatalkan.');
                }
                $participant = PesertaMusyawarah::findOne(['musyawarah_id' => $agenda->id, 'jamaah_id' => $jamaahId]);
                if (!$participant || !$participant->jamaah?->is_active) {
                    throw new ForbiddenHttpException('Jamaah bukan peserta aktif musyawarah ini.');
                }
                if ($participant->status_kehadiran !== 'UNDANGAN') {
                    return ['status' => 'already-recorded', 'id' => $participant->id];
                }
                $participant->status_kehadiran = $status;
                $participant->waktu_presensi = $status === 'HADIR' ? date('Y-m-d H:i:s') : null;
                $participant->offline_event_id = $eventId;
                if (!$participant->save()) {
                    throw new UserException(implode(' ', $participant->getFirstErrors()));
                }
                return ['status' => 'created', 'id' => $participant->id];
            });
        } catch (IntegrityException $error) {
            if ($eventId !== null && PesertaMusyawarah::find()->where(['offline_event_id' => $eventId])->exists()) {
                throw new UserException('ID antrean sudah dipakai untuk presensi lain.');
            }
            throw $error;
        }
    }

    /** Queues broadcasts atomically with approval; network sends happen separately via worker. */
    public static function approveAndQueue($id, bool $mudaMudi = false)
    {
        self::role($mudaMudi);
        $tx=Yii::$app->db->beginTransaction();
        try {
            $m=self::lockAgenda($id, $mudaMudi);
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
