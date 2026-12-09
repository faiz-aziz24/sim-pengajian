<?php

namespace common\services;

use common\models\{Jamaah, KriteriaTaaruf, ProsesTaaruf};
use yii\base\InvalidArgumentException;
use yii\db\{Expression, Query};
use yii\web\ForbiddenHttpException;

/** Consenting adult candidates with personal criteria. */
class TaarufService
{
    private const OPTION_PAGE_SIZE = 20;

    public static function eligible(Jamaah $jamaah): bool
    {
        return $jamaah->is_active && $jamaah->status_jamaah === 'AKTIF' && $jamaah->status_pernikahan === 'BELUM_MENIKAH'
            && $jamaah->is_ready_taaruf && $jamaah->taaruf_consent_at && $jamaah->tanggal_lahir
            && $jamaah->tanggal_lahir <= date('Y-m-d', strtotime('-18 years'))
            && FotoJamaahService::hasCurrent($jamaah)
            && (KriteriaTaaruf::findOne(['jamaah_id' => $jamaah->id])?->validate() ?? false);
    }

    public static function candidates($desiredGender, $limit = 50): array
    {
        $rows = self::scored(self::directory($desiredGender)->limit(500))
            ->orderBy(['composite_score' => SORT_DESC, 'calon.id' => SORT_ASC])->all();
        $result = array_filter($rows, [self::class, 'hasPhoto']);
        return array_slice($result, 0, min(100, max(1, (int) $limit)));
    }

    public static function candidate(Jamaah $jamaah): ?array
    {
        return self::findCandidate($jamaah->jenis_kelamin, (string) $jamaah->id);
    }

    public static function hasProcessInStatuses(array $jamaahIds, array $statuses = ProsesTaaruf::BLOCKING_STATUSES): bool
    {
        return self::processesInStatuses($statuses)->andWhere(['or',
            ['pria_jamaah_id' => $jamaahIds], ['wanita_jamaah_id' => $jamaahIds],
        ])->exists();
    }

    public static function options(string $gender, string $term, int $offset, ?string $partnerId = null): array
    {
        $page = self::candidatePage($gender, $term, $offset, $partnerId, false);
        $results = [];
        foreach ($page['rows'] as $row) {
            $option = ['id' => (string) $row['id'], 'text' => self::optionLabel($row)];
            if (isset($row['kriteria_terpenuhi'])) {
                $option['kecocokan'] = self::compatibilityLabel((int) $row['kriteria_terpenuhi']);
            }
            $results[] = $option;
        }
        return ['results' => $results, 'pagination' => ['more' => $page['nextOffset'] !== null], 'nextOffset' => $page['nextOffset']];
    }

    public static function candidatePage(?string $gender, string $term, int $offset, ?string $partnerId, bool $byScore = true): array
    {
        $directory = self::directory($gender)->andFilterWhere(['or',
            ['like', 'j.nama_lengkap', $term], ['like', 'k.nama_kelompok', $term],
        ]);
        $partner = null;
        if ($partnerId !== null) {
            $partner = self::findCandidate($gender === 'L' ? 'P' : 'L', $partnerId);
            if (!$partner) {
                throw new ForbiddenHttpException('Calon yang dipilih sudah tidak tersedia.');
            }
            if ($partner['keluarga_id'] !== null) {
                $directory->andWhere(['or', ['j.keluarga_id' => null], ['<>', 'j.keluarga_id', $partner['keluarga_id']]]);
            }
        }

        $query = self::scored($directory);
        if ($partner !== null) {
            $query->addSelect(['kriteria_terpenuhi' => self::criteriaMet($partner)])
                ->addOrderBy(['kriteria_terpenuhi' => SORT_DESC]);
        } elseif ($byScore) {
            $query->addOrderBy(['composite_score' => SORT_DESC]);
        }
        $query->addOrderBy(['calon.nama_lengkap' => SORT_ASC, 'calon.id' => SORT_ASC]);

        $batchSize = 2 * self::OPTION_PAGE_SIZE;
        $selected = [];
        $next = null;
        do {
            $batch = $query->limit($batchSize)->offset($offset)->all();
            foreach ($batch as $row) {
                if (self::hasPhoto($row)) {
                    if (count($selected) === self::OPTION_PAGE_SIZE) {
                        $next = $offset;
                        break 2;
                    }
                    $selected[] = $row;
                }
                ++$offset;
            }
        } while (count($batch) === $batchSize);

        return ['rows' => $selected, 'nextOffset' => $next];
    }

    public static function optionLabel(array $row): string
    {
        $score = (float) $row['composite_score'];
        return "{$row['nama_lengkap']} · {$row['nama_kelompok']} · {$row['umur']} tahun · Skor $score";
    }

    public static function compatibilityLabel(int $criteriaMet): string
    {
        $percentage = number_format($criteriaMet * 100 / 6, 1, ',', '');
        return 'Kecocokan ' . rtrim(rtrim($percentage, '0'), ',') . '%';
    }

    private static function findCandidate(string $gender, string $id): ?array
    {
        $row = self::scored(self::directory($gender)->andWhere(['j.id' => $id]))->one();
        return $row && self::hasPhoto($row) ? $row : null;
    }

    private static function directory(?string $gender): Query
    {
        $role = ScopeAccess::requireRole('PNKB');
        if ($gender !== null && !in_array($gender, ['L', 'P'], true)) {
            throw new InvalidArgumentException('Gender tidak valid.');
        }

        $query = (new Query())->select([
            'j.id', 'j.nama_lengkap', 'j.jenis_kelamin', 'j.tanggal_lahir', 'j.keluarga_id', 'k.nama_masjid', 'k.nama_kelompok', 'd.daerah_id',
            'j.is_berpenghasilan', 'foto_id' => 'foto.id', 'foto_berkas' => 'foto.nama_berkas',
            'kt.min_usia', 'kt.max_usia', 'kt.min_presensi_pct', 'kt.min_materi_pct',
            'umur' => new Expression('TIMESTAMPDIFF(YEAR, j.tanggal_lahir, :hariIni)', [':hariIni' => date('Y-m-d')]),
        ])->from(['j' => 'jamaah'])
            ->innerJoin(['k' => 'kelompok'], 'k.id = j.kelompok_id')
            ->innerJoin(['d' => 'desa'], 'd.id = k.desa_id')
            ->innerJoin(['foto' => 'riwayat_foto_jamaah'], 'foto.jamaah_id = j.id AND foto.nama_berkas = j.foto_profil')
            ->innerJoin(['kt' => 'kriteria_taaruf'], 'kt.jamaah_id = j.id')
            ->where(['j.status_pernikahan' => 'BELUM_MENIKAH',
                'j.status_jamaah' => 'AKTIF', 'j.is_active' => 1, 'j.is_ready_taaruf' => 1])
            ->andFilterWhere(['j.jenis_kelamin' => $gender])
            ->andWhere(['is not', 'j.taaruf_consent_at', null])
            ->andWhere(['<=', 'j.tanggal_lahir', date('Y-m-d', strtotime('-18 years'))])
            ->andWhere(['>=', 'kt.min_usia', 18])
            ->andWhere(new Expression('kt.max_usia BETWEEN kt.min_usia AND kt.min_usia + 70'))
            ->andWhere(['between', 'kt.min_presensi_pct', 0, 100])
            ->andWhere(['between', 'kt.min_materi_pct', 0, 100])
            ->andWhere(['not exists', self::processesInStatuses(ProsesTaaruf::BLOCKING_STATUSES)->andWhere('pria_jamaah_id = j.id')])
            ->andWhere(['not exists', self::processesInStatuses(ProsesTaaruf::BLOCKING_STATUSES)->andWhere('wanita_jamaah_id = j.id')]);

        $groups = ScopeAccess::groupIds($role);
        if ($groups !== null) {
            $query->andWhere(['j.kelompok_id' => $groups]);
        }
        return $query;
    }

    private static function processesInStatuses(array $statuses): Query
    {
        return (new Query())->select(new Expression('1'))->from(ProsesTaaruf::tableName())
            ->where(['status_proses' => $statuses]);
    }

    private static function scored(Query $directory): Query
    {
        $candidates = (new Query())->from('kandidat_taaruf');
        $ids = (clone $candidates)->select('id');
        $firstMonth = date('Y-m-d', strtotime('-11 months', strtotime(date('Y-m-01'))));
        $today = date('Y-m-d');

        // Aggregate each source independently so joined records cannot multiply candidate totals.
        $presence = (new Query())->select(['p.jamaah_id', 'total' => 'COUNT(*)', 'hadir' => "SUM(p.status_kehadiran = 'HADIR')"])
            ->from(['p' => 'presensi_jamaah'])->innerJoin(['jd' => 'jadwal_pengajian'], 'jd.id = p.jadwal_id')
            ->where(['p.jamaah_id' => $ids])
            ->andWhere(['between', 'jd.waktu_mulai', $firstMonth . ' 00:00:00', $today . ' 23:59:59'])
            ->groupBy('p.jamaah_id');
        $materi = CapaianMengajiService::overallPercentageQuery($ids);
        $infaq = (new Query())->select(['t.jamaah_id', 'periods' => 'COUNT(DISTINCT t.periode_bulan)'])
            ->from(['t' => 'transaksi_infaq_jamaah'])->innerJoin(['pos' => 'pos_infaq'], 'pos.id = t.pos_infaq_id')
            ->where(['t.jamaah_id' => $ids, 't.sumber' => 'SODAQOH', 'pos.jenis_pos' => 'RUTIN_BULANAN'])
            ->andWhere(['between', 't.periode_bulan', substr($firstMonth, 0, 7), substr($today, 0, 7)])
            ->groupBy('t.jamaah_id');
        $scores = (new Query())->from(['k' => 'kandidat_taaruf'])
            ->leftJoin(['p' => $presence], 'p.jamaah_id = k.id')
            ->leftJoin(['m' => $materi], 'm.jamaah_id = k.id')
            ->leftJoin(['i' => $infaq], 'i.jamaah_id = k.id')
            ->select([
                'k.*',
                'score_presensi' => new Expression('LEAST(100, ROUND(COALESCE(p.hadir * 100.000000 / NULLIF(p.total, 0), 0), 2))'),
                'score_materi' => new Expression('COALESCE(m.persentase, 0)'),
                'score_shodaqoh' => new Expression('CASE WHEN k.is_berpenghasilan
                    THEN LEAST(100, ROUND(COALESCE(i.periods, 0) * 100.000000 / 12, 2)) ELSE 100 END'),
            ]);

        return (new Query())->withQuery($directory, 'kandidat_taaruf')->from(['calon' => $scores])->select([
            'calon.*', 'composite_score' => new Expression('ROUND(calon.score_presensi * .35 + calon.score_materi * .35 + calon.score_shodaqoh * .30, 2)'),
        ]);
    }

    private static function criteriaMet(array $partner): Expression
    {
        return new Expression(<<<'SQL'
(CASE WHEN calon.umur BETWEEN :minUsia AND :maxUsia THEN 1 ELSE 0 END
    + CASE WHEN calon.score_presensi >= :minPresensi THEN 1 ELSE 0 END
    + CASE WHEN calon.score_materi >= :minMateri THEN 1 ELSE 0 END
    + CASE WHEN :usiaPasangan BETWEEN calon.min_usia AND calon.max_usia THEN 1 ELSE 0 END
    + CASE WHEN :presensiPasangan >= calon.min_presensi_pct THEN 1 ELSE 0 END
    + CASE WHEN :materiPasangan >= calon.min_materi_pct THEN 1 ELSE 0 END)
SQL, [
            ':minUsia' => $partner['min_usia'], ':maxUsia' => $partner['max_usia'],
            ':minPresensi' => $partner['min_presensi_pct'], ':minMateri' => $partner['min_materi_pct'],
            ':usiaPasangan' => $partner['umur'], ':presensiPasangan' => $partner['score_presensi'],
            ':materiPasangan' => $partner['score_materi'],
        ]);
    }

    private static function hasPhoto(array $row): bool
    {
        return FotoJamaahService::available($row['foto_berkas']);
    }
}
