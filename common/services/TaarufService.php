<?php

namespace common\services;

use common\models\{Jamaah, KriteriaTaaruf};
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

    public static function compatible(array $male, array $female): bool
    {
        return self::matchesCriteria($male, $female) && self::matchesCriteria($female, $male);
    }

    private static function matchesCriteria(array $criteria, array $candidate): bool
    {
        return $candidate['umur'] >= $criteria['min_usia'] && $candidate['umur'] <= $criteria['max_usia']
            && $candidate['score_presensi'] >= $criteria['min_presensi_pct'] && $candidate['score_materi'] >= $criteria['min_materi_pct'];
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

    public static function options(string $gender, string $term, int $offset, ?string $partnerId = null): array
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
            $query->addSelect(['kecocokan' => self::matchRank($partner)])->addOrderBy(['kecocokan' => SORT_DESC]);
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
                    $option = ['id' => (string) $row['id'], 'text' => self::optionLabel($row)];
                    if ($partner !== null) {
                        $matches = (int) $row['kecocokan'] === 2;
                        $option['disabled'] = !$matches;
                        $option['text'] .= $matches ? ' · Cocok dua arah' : ' · Kriteria belum terpenuhi';
                    }
                    $selected[] = $option;
                }
                ++$offset;
            }
        } while (count($batch) === $batchSize);

        return ['results' => $selected, 'pagination' => ['more' => $next !== null], 'nextOffset' => $next];
    }

    public static function optionLabel(array $row): string
    {
        $score = (float) $row['composite_score'];
        return "{$row['nama_lengkap']} · {$row['nama_kelompok']} · {$row['umur']} tahun · Skor $score";
    }

    private static function findCandidate(string $gender, string $id): ?array
    {
        $row = self::scored(self::directory($gender)->andWhere(['j.id' => $id]))->one();
        return $row && self::hasPhoto($row) ? $row : null;
    }

    private static function directory(string $gender): Query
    {
        $role = ScopeAccess::requireRole('PERNIKAHAN_TAARUF');
        if (!in_array($gender, ['L', 'P'], true)) {
            throw new InvalidArgumentException('Gender tidak valid.');
        }

        $query = (new Query())->select([
            'j.id', 'j.nama_lengkap', 'j.tanggal_lahir', 'j.keluarga_id', 'k.nama_masjid', 'k.nama_kelompok', 'd.daerah_id',
            'j.is_berpenghasilan', 'foto_id' => 'foto.id', 'foto_berkas' => 'foto.nama_berkas',
            'kt.min_usia', 'kt.max_usia', 'kt.min_presensi_pct', 'kt.min_materi_pct',
            'umur' => new Expression('TIMESTAMPDIFF(YEAR, j.tanggal_lahir, :hariIni)', [':hariIni' => date('Y-m-d')]),
        ])->from(['j' => 'jamaah'])
            ->innerJoin(['k' => 'kelompok'], 'k.id = j.kelompok_id')
            ->innerJoin(['d' => 'desa'], 'd.id = k.desa_id')
            ->innerJoin(['foto' => 'riwayat_foto_jamaah'], 'foto.jamaah_id = j.id AND foto.nama_berkas = j.foto_profil')
            ->innerJoin(['kt' => 'kriteria_taaruf'], 'kt.jamaah_id = j.id')
            ->where(['j.jenis_kelamin' => $gender, 'j.status_pernikahan' => 'BELUM_MENIKAH',
                'j.status_jamaah' => 'AKTIF', 'j.is_active' => 1, 'j.is_ready_taaruf' => 1])
            ->andWhere(['is not', 'j.taaruf_consent_at', null])
            ->andWhere(['<=', 'j.tanggal_lahir', date('Y-m-d', strtotime('-18 years'))])
            ->andWhere(['>=', 'kt.min_usia', 18])
            ->andWhere(new Expression('kt.max_usia BETWEEN kt.min_usia AND kt.min_usia + 70'))
            ->andWhere(['between', 'kt.min_presensi_pct', 0, 100])
            ->andWhere(['between', 'kt.min_materi_pct', 0, 100]);

        $groups = ScopeAccess::groupIds($role);
        if ($groups !== null) {
            $query->andWhere(['j.kelompok_id' => $groups]);
        }
        return $query;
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
            ->where(['t.jamaah_id' => $ids, 'pos.jenis_pos' => 'RUTIN_BULANAN'])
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

    private static function matchRank(array $partner): Expression
    {
        return new Expression(<<<'SQL'
CASE WHEN calon.umur BETWEEN :minUsia AND :maxUsia
    AND calon.score_presensi >= :minPresensi AND calon.score_materi >= :minMateri
    THEN CASE WHEN :usiaPasangan BETWEEN calon.min_usia AND calon.max_usia
        AND :presensiPasangan >= calon.min_presensi_pct AND :materiPasangan >= calon.min_materi_pct THEN 2 ELSE 1 END
    ELSE 0
END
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
