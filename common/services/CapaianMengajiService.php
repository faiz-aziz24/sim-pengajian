<?php

namespace common\services;

use common\models\CapaianMengajiBuku;
use Yii;
use yii\base\UserException;
use yii\db\{Expression, Query};
use yii\web\{BadRequestHttpException, ForbiddenHttpException, NotFoundHttpException};

final class CapaianMengajiService
{
    public const ALQURAN = 'alquran';
    public const FILTERS = ['semua' => 'Semua', 'sudah' => 'Sudah', 'belum' => 'Belum'];
    private const PAGE_SIZE = 96;

    public static function categories(): array
    {
        return ['tilawati' => CapaianMengajiBuku::JENIS['tilawati'], self::ALQURAN => 'Al-Qur’an'] + CapaianMengajiBuku::JENIS;
    }

    public static function canManageCatalog(): bool
    {
        $roles = ScopeAccess::assignedRoles(true);
        if ($roles) {
            foreach (ScopeAccess::rolesInScope($roles) as $role) {
                if ($role->role_type === 'SUPERADMIN' && $role->scope_level === 'GLOBAL') {
                    return true;
                }
            }
        }
        return false;
    }

    public static function suratList($jamaah): array
    {
        $counts = (new Query())->from('capaian_mengaji_ayat')->where(['jamaah_id' => $jamaah])
            ->select(['selesai' => new Expression('COUNT(*)'), 'surat'])->groupBy('surat')->indexBy('surat')->column();
        $items = [];
        foreach (PpgQuran::suratOptions() as $number => $title) {
            $items[] = ['id' => $number, 'judul' => $title, 'edisi' => '', 'selesai' => (int) ($counts[$number] ?? 0),
                'jumlah' => PpgQuran::ayatCount($number)];
        }
        return $items;
    }

    public static function bukuList($jamaah, string $kind): array
    {
        $counts = (new Query())->from(['p' => 'capaian_mengaji_halaman'])
            ->where(['p.jamaah_id' => $jamaah])
            ->select(['p.buku_id', 'selesai' => new Expression('COUNT(*)')])->groupBy(['p.buku_id']);
        return (new Query())->from(['b' => CapaianMengajiBuku::tableName()])
            ->leftJoin(['p' => $counts], 'p.buku_id = b.id')->where(['b.jenis' => $kind])
            ->andWhere(['or', ['b.jamaah_id' => null], ['b.jamaah_id' => $jamaah]])
            ->select(['b.id', 'b.judul', 'b.edisi', 'jumlah' => 'b.jumlah_halaman', 'selesai' => new Expression('COALESCE(p.selesai, 0)')])
            ->orderBy(['b.judul' => SORT_ASC, 'b.edisi' => SORT_ASC, 'b.id' => SORT_ASC])->all();
    }

    public static function buku($jamaah, string $kind, $id, bool $lock = false): CapaianMengajiBuku
    {
        $book = $lock
            ? CapaianMengajiBuku::findBySql('SELECT * FROM {{capaian_mengaji_buku}}
                WHERE id = :id AND jenis = :jenis AND (jamaah_id IS NULL OR jamaah_id = :jamaah_id) LOCK IN SHARE MODE',
                [':id' => $id, ':jamaah_id' => $jamaah, ':jenis' => $kind])->one()
            : CapaianMengajiBuku::find()->where(['id' => $id, 'jenis' => $kind])
                ->andWhere(['or', ['jamaah_id' => null], ['jamaah_id' => $jamaah]])->one();
        return $book ?? throw new NotFoundHttpException('Buku mengaji tidak ditemukan.');
    }

    public static function item($jamaah, string $kind, $id, bool $lock = false): array
    {
        if ($kind === self::ALQURAN) {
            $surat = (int) $id;
            $total = PpgQuran::ayatCount($surat);
            if ($total === 0) {
                throw new NotFoundHttpException('Surat tidak ditemukan.');
            }
            return ['id' => $surat, 'judul' => PpgQuran::suratName($surat), 'edisi' => '', 'jumlah' => $total];
        }
        $book = self::buku($jamaah, $kind, $id, $lock);
        return ['id' => $book->id, 'judul' => $book->judul, 'edisi' => $book->edisi, 'jumlah' => (int) $book->jumlah_halaman];
    }

    private static function position(string $kind, $jamaah, $id): array
    {
        return $kind === self::ALQURAN
            ? ['capaian_mengaji_ayat', 'ayat', ['jamaah_id' => $jamaah, 'surat' => $id]]
            : ['capaian_mengaji_halaman', 'halaman', ['buku_id' => $id, 'jamaah_id' => $jamaah]];
    }

    public static function progress($jamaah, string $kind, array $item, string $filter, int $page): array
    {
        [$table, $field, $criteria] = self::position($kind, $jamaah, $item['id']);
        $marked = array_fill_keys((new Query())->from($table)->select($field)->where($criteria)->orderBy($field)->column(), true);
        $done = count($marked);
        $total = $item['jumlah'];
        $numbers = match ($filter) {
            'sudah' => array_keys($marked),
            'belum' => array_diff(range(1, $total), array_keys($marked)),
            default => range(1, $total),
        };
        $size = $kind === self::ALQURAN ? $total : self::PAGE_SIZE;
        $pages = max(1, (int) ceil(count($numbers) / $size));
        $page = min($page, $pages);
        return [
            'done' => $done, 'total' => $total, 'percentage' => self::percentage($done, $total), 'marked' => $marked,
            'numbers' => array_slice($numbers, ($page - 1) * $size, $size), 'page' => $page, 'pages' => $pages,
        ];
    }

    public static function percentage(int $done, int $total): float
    {
        return round(100 * $done / $total, 1);
    }

    public static function overallPercentageQuery(Query $jamaahIds): Query
    {
        $ayatCounts = PpgQuran::ayatCounts();
        $ayatLimits = [];
        foreach ($ayatCounts as $surat => $count) {
            $ayatLimits[] = "WHEN $surat THEN $count";
        }
        $ayat = (new Query())->from(['a' => 'capaian_mengaji_ayat'])
            ->select(['a.jamaah_id', 'selesai' => new Expression('COUNT(*)')])
            ->where(['a.jamaah_id' => $jamaahIds])
            ->andWhere(new Expression('a.ayat <= CASE a.surat ' . implode(' ', $ayatLimits) . ' ELSE 0 END'))
            ->groupBy('a.jamaah_id');
        $pages = (new Query())->from(['h' => 'capaian_mengaji_halaman'])
            ->innerJoin(['b' => CapaianMengajiBuku::tableName()], 'b.id = h.buku_id')
            ->select(['h.jamaah_id', 'selesai' => new Expression('COUNT(*)')])
            ->where(['h.jamaah_id' => $jamaahIds, 'b.jamaah_id' => null])
            ->andWhere('h.halaman <= b.jumlah_halaman')
            ->groupBy('h.jamaah_id');
        $done = (new Query())->from(['unit' => $ayat->union($pages, true)])
            ->select(['unit.jamaah_id', 'selesai' => new Expression('SUM(unit.selesai)')])->groupBy('unit.jamaah_id');
        $catalog = (new Query())->from(CapaianMengajiBuku::tableName())
            ->select(['halaman' => new Expression('COALESCE(SUM(jumlah_halaman), 0)')])->where(['jamaah_id' => null]);

        return (new Query())->from(['d' => $done])
            ->innerJoin(['katalog' => $catalog], '1 = 1')
            ->select([
                'd.jamaah_id',
                'persentase' => new Expression(
                    'ROUND(d.selesai * 100.000000 / (:totalAyat + katalog.halaman), 2)',
                    [':totalAyat' => array_sum($ayatCounts)]
                ),
            ]);
    }

    public static function mark($jamaah, string $kind, $id, int $number, bool $on, string $filter, int $page): array
    {
        return Yii::$app->db->transaction(function () use ($jamaah, $kind, $id, $number, $on, $filter, $page) {
            $item = self::item($jamaah, $kind, $id, true);
            if ($number < 1 || $number > $item['jumlah']) {
                throw new BadRequestHttpException('Nomor di luar batas ayat atau halaman.');
            }
            [$table, $field, $criteria] = self::position($kind, $jamaah, $id);
            $key = $criteria + [$field => $number];
            $command = Yii::$app->db->createCommand();
            ($on ? $command->upsert($table, $key, false) : $command->delete($table, $key))->execute();
            return self::progress($jamaah, $kind, $item, $filter, $page);
        });
    }

    public static function saveBuku(string $kind, ?string $id, array $fields): CapaianMengajiBuku
    {
        if (!self::canManageCatalog()) {
            throw new ForbiddenHttpException('Katalog Capaian Mengaji dikelola oleh Superadmin.');
        }
        return Yii::$app->db->transaction(function () use ($kind, $id, $fields) {
            $book = $id === null ? new CapaianMengajiBuku(['jenis' => $kind])
                : CapaianMengajiBuku::findBySql('SELECT * FROM {{capaian_mengaji_buku}}
                    WHERE id = :id AND jenis = :jenis AND jamaah_id IS NULL FOR UPDATE',
                    [':id' => $id, ':jenis' => $kind])->one();
            if (!$book) {
                throw new NotFoundHttpException('Materi katalog tidak ditemukan.');
            }
            $book->setAttributes($fields);
            if (!$book->validate()) {
                $errors = $book->getFirstErrors();
                throw new UserException(reset($errors));
            }
            if (!$book->isNewRecord && (new Query())->from('capaian_mengaji_halaman')
                ->where(['buku_id' => $book->id])->andWhere(['>', 'halaman', $book->jumlah_halaman])->exists()) {
                throw new UserException('Ada capaian jamaah pada halaman di atas jumlah halaman baru.');
            }
            if (!$book->save(false)) {
                throw new UserException('Buku mengaji belum dapat disimpan.');
            }
            return $book;
        });
    }
}
