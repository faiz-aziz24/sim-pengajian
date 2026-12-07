<?php

namespace common\services;

use common\models\{OperatorRoles, PpgKelas};
use yii\db\{Expression, Query};
use yii\web\ForbiddenHttpException;

final class PpgMonitoringService
{
    public const COMPONENTS = ['BACAAN' => 'Bacaan', 'MAKNA' => 'Makna', 'HAFALAN' => 'Hafalan'];

    private static function groupDirectory(OperatorRoles $role): Query
    {
        $query = (new Query())->from(['k' => 'kelompok'])->innerJoin(['d' => 'desa'], 'd.id=k.desa_id')
            ->innerJoin(['a' => 'daerah'], 'a.id=d.daerah_id');
        if ($role->scope_level === 'GLOBAL') {
            return $query;
        }
        return $query->where(match ($role->scope_level) {
            'DAERAH' => ['a.id' => $role->daerah_id],
            'DESA' => ['d.id' => $role->desa_id],
            'KELOMPOK' => ['k.id' => $role->kelompok_id],
        });
    }

    public static function territoryOptions(OperatorRoles $role): array
    {
        $options = [];
        $types = match ($role->scope_level) {
            'GLOBAL' => ['Daerah', 'Desa', 'Kelompok'],
            'DAERAH' => ['Desa', 'Kelompok'],
            'DESA' => ['Kelompok'],
            default => [],
        };
        if (!$types) {
            return $options;
        }
        $rows = self::groupDirectory($role)
            ->select(['daerah_id' => 'a.id', 'desa_id' => 'd.id', 'kelompok_id' => 'k.id',
                'a.nama_daerah', 'd.nama_desa', 'k.nama_kelompok'])
            ->orderBy(['a.nama_daerah' => SORT_ASC, 'd.nama_desa' => SORT_ASC, 'k.nama_kelompok' => SORT_ASC])->all();
        foreach ($rows as $row) {
            $labels = [
                'Daerah' => ['A' . $row['daerah_id'], $row['nama_daerah']],
                'Desa' => ['D' . $row['desa_id'], $row['nama_daerah'] . ' / ' . $row['nama_desa']],
                'Kelompok' => ['K' . $row['kelompok_id'], $row['nama_daerah'] . ' / ' . $row['nama_desa'] . ' / ' . $row['nama_kelompok']],
            ];
            foreach ($types as $type) {
                [$key, $name] = $labels[$type];
                $options[$type][$key] = $name;
            }
        }
        return $options;
    }

    public static function classes(OperatorRoles $role, array $periodIds, string $territory, array $territories): Query
    {
        $groups = self::groupDirectory($role)->select('k.id');
        if ($territory !== '') {
            if (!isset($territories['Daerah'][$territory]) && !isset($territories['Desa'][$territory])
                && !isset($territories['Kelompok'][$territory])) {
                throw new ForbiddenHttpException('Wilayah berada di luar cakupan monitoring.');
            }
            $column = ['A' => 'a.id', 'D' => 'd.id', 'K' => 'k.id'][$territory[0]];
            $groups->andWhere([$column => substr($territory, 1)]);
        }
        return (new Query())->from(['c' => PpgKelas::tableName()])->innerJoin(['j' => 'mst_ppg_jenjang'], 'j.kode=c.jenjang_kode')
            ->select(['c.id', 'c.periode_id', 'jenjang' => 'j.kode', 'fase' => 'j.fase_kode'])
            ->where(['c.kelompok_id' => $groups, 'c.periode_id' => $periodIds]);
    }

    public static function groups(string $mode): array
    {
        $table = $mode === 'jenjang' ? 'mst_ppg_jenjang' : 'mst_ppg_fase';
        return (new Query())->from($table)->select(['nama', 'kode'])->orderBy(['urutan' => SORT_ASC])->indexBy('kode')->column();
    }

    public static function domains(): array
    {
        return (new Query())->from('mst_ppg_domain_rapor')->select(['nama', 'kode'])->orderBy(['urutan' => SORT_ASC])->indexBy('kode')->column();
    }

    public static function completion(Query $classes, $periodId, string $mode): array
    {
        $category = new Expression("CASE WHEN t.komponen_kode IN ('MAKNA_QURAN','MAKNA_HADITS') THEN 'MAKNA' ELSE t.komponen_kode END");
        $scope = (new Query())->from(['b' => 'ppg_butir_progres'])
            ->innerJoin(['c' => $classes], 'c.id=b.kelas_id')
            ->innerJoin(['t' => 'ppg_target_kelas'], 't.kelas_id=b.kelas_id AND t.id=b.target_kelas_id')
            ->where(['c.periode_id' => $periodId, 't.komponen_kode' => ['BACAAN', 'MAKNA_QURAN', 'MAKNA_HADITS', 'HAFALAN']]);
        $expected = (clone $scope)->select(['c.id', 'kode' => "c.$mode", 'kategori' => $category, 'butir' => new Expression('COUNT(*)'),
            'anggota' => new Expression('(SELECT COUNT(*) FROM {{ppg_anggota_kelas}} a WHERE a.kelas_id=c.id)')])
            ->groupBy(['c.id', "c.$mode", $category])->all();
        $done = $scope->innerJoin(['p' => 'ppg_progres_individu'], 'p.kelas_id=b.kelas_id AND p.butir_id=b.id')
            ->andWhere(['p.status' => 2])
            ->select(['kode' => "c.$mode", 'kategori' => $category, 'jumlah' => new Expression('COUNT(*)')])
            ->groupBy(["c.$mode", $category])->all();

        $result = [];
        foreach ($expected as $row) {
            $key = $row['kode'];
            $component = $row['kategori'];
            $result[$key][$component]['target'] = ($result[$key][$component]['target'] ?? 0) + $row['butir'] * $row['anggota'];
        }
        foreach ($done as $row) {
            $result[$row['kode']][$row['kategori']]['tuntas'] = (int) $row['jumlah'];
        }
        return $result;
    }

    private static function grades(Query $classes): Query
    {
        return (new Query())->from(['n' => 'ppg_nilai_prestasi'])->innerJoin(['c' => $classes], 'c.id=n.kelas_id')
            ->innerJoin(['i' => 'ppg_indikator_kelas'], 'i.kelas_id=n.kelas_id AND i.id=n.indikator_id');
    }

    public static function scores(Query $classes, string $mode): array
    {
        $rows = self::grades($classes)->select(['c.periode_id', 'kode' => "c.$mode", 'i.domain_kode',
            'rerata' => new Expression('AVG(n.nilai)'), 'jumlah' => new Expression('COUNT(*)')])
            ->groupBy(['c.periode_id', "c.$mode", 'i.domain_kode'])->all();
        $scores = [];
        foreach ($rows as $row) {
            $scores[$row['domain_kode']][$row['kode']][$row['periode_id']] = $row;
        }
        return $scores;
    }

    public static function lowScores(Query $classes, $periodId): Query
    {
        $summary = self::grades($classes)->andWhere(['c.periode_id' => $periodId])
            ->select(['c.jenjang', 'i.domain_kode', 'i.kode_indikator', 'i.indikator',
                'rendah' => new Expression('SUM(CASE WHEN n.nilai <= 2 THEN 1 ELSE 0 END)'),
                'skor1' => new Expression('SUM(CASE WHEN n.nilai = 1 THEN 1 ELSE 0 END)'),
                'skor2' => new Expression('SUM(CASE WHEN n.nilai = 2 THEN 1 ELSE 0 END)'),
                'jumlah' => new Expression('COUNT(*)'), 'rerata' => new Expression('AVG(n.nilai)'),
            ])->groupBy(['c.jenjang', 'i.domain_kode', 'i.kode_indikator', 'i.indikator', new Expression('SHA2(i.indikator, 256)')])
            ->having(new Expression('SUM(CASE WHEN n.nilai <= 2 THEN 1 ELSE 0 END) > 0'));

        return (new Query())->from(['s' => $summary])
            ->innerJoin(['j' => 'mst_ppg_jenjang'], 'j.kode=s.jenjang')
            ->innerJoin(['d' => 'mst_ppg_domain_rapor'], 'd.kode=s.domain_kode')
            ->select(['s.*', 'nama_jenjang' => 'j.nama', 'nama_domain' => 'd.nama'])
            ->orderBy([new Expression('CASE WHEN s.skor1 > 0 THEN 1 ELSE 2 END'), 's.rerata' => SORT_ASC,
                's.rendah' => SORT_DESC, 'j.urutan' => SORT_ASC, 'd.urutan' => SORT_ASC,
                's.kode_indikator' => SORT_ASC, 's.indikator' => SORT_ASC]);
    }
}
