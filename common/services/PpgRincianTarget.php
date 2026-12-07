<?php

namespace common\services;

use yii\base\UserException;

final class PpgRincianTarget
{
    public const JENIS = [
        'TILAWATY' => 'Tilawaty',
        'AL_QURAN' => "Al-Qur’an",
        'KUMPULAN_HADIS' => 'Kumpulan Hadis',
        'KUTUBUS_SITTAH' => 'Kutubus Sittah',
        'RINCIAN' => 'Rincian Teks',
    ];

    public const COLUMNS = [
        'jenis', 'nomor_mulai', 'nomor_sampai', 'surat_mulai', 'ayat_mulai', 'surat_sampai', 'ayat_sampai',
        'jilid', 'nama_kitab', 'keterangan',
    ];

    public static function input($submitted): array
    {
        if (!is_array($submitted) || count($submitted) > 60) {
            throw new UserException('Gunakan maksimal 60 rincian per target.');
        }

        $details = [];
        foreach ($submitted as $row) {
            if (!is_array($row)) {
                throw new UserException('Format rincian target tidak valid.');
            }
            $detail = [];
            foreach ([...self::COLUMNS, 'bentuk_quran'] as $field) {
                $value = $row[$field] ?? '';
                if (!is_scalar($value)) {
                    throw new UserException('Format rincian target tidak valid.');
                }
                $detail[$field] = trim((string) $value);
            }
            $details[] = $detail;
        }
        return $details;
    }

    public static function normalize(array $input, array $previous): array
    {
        $rows = [];
        foreach ($input as $index => $detail) {
            if (implode('', $detail) === '') {
                continue;
            }
            try {
                $rows[] = self::normalizeRow($detail, $previous);
            } catch (UserException $error) {
                throw new UserException('Rincian ' . ($index + 1) . '. ' . $error->getMessage(), 0, $error);
            }
        }
        return $rows;
    }

    private static function normalizeRow(array $row, array $previous): array
    {
        $kind = $row['jenis'];
        if (!isset(self::JENIS[$kind]) && !in_array($kind, ['JUZ', 'SURAT'], true)) {
            throw new UserException('Pilih jenis rincian.');
        }
        $text = $row['keterangan'];
        if (mb_strlen($text) > 250) {
            throw new UserException('Keterangan maksimal 250 karakter.');
        }
        $values = array_fill_keys(self::COLUMNS, null);
        $values['jenis'] = $kind;
        $values['keterangan'] = $text === '' ? null : $text;

        if ($kind === 'RINCIAN') {
            if ($text === '') {
                throw new UserException('Isi rincian teks.');
            }
            return $values;
        }

        if ($kind === 'AL_QURAN' || in_array($kind, ['JUZ', 'SURAT'], true)) {
            return array_replace($values, self::quran($row, $previous));
        }

        $field = $kind === 'TILAWATY' ? 'jilid' : 'nama_kitab';
        if ($row[$field] === '' || mb_strlen($row[$field]) > ($kind === 'TILAWATY' ? 30 : 150)) {
            throw new UserException($kind === 'TILAWATY' ? 'Isi jilid Tilawaty, maksimal 30 karakter.'
                : 'Isi nama kitab, maksimal 150 karakter.');
        }
        $first = self::number($row['nomor_mulai'], 65535);
        $last = self::number($row['nomor_sampai'], 65535);
        if ($first === null || $last === null || $last < $first) {
            throw new UserException('Isi halaman awal dan akhir. Halaman akhir minimal sama dengan halaman awal.');
        }
        return array_replace($values, [$field => $row[$field], 'nomor_mulai' => $first, 'nomor_sampai' => $last]);
    }

    private static function quran(array $row, array $previous): array
    {
        $legacyForm = $row['jenis'] !== 'AL_QURAN';
        $mode = $legacyForm ? $row['jenis'] : $row['bentuk_quran'];
        if (!in_array($mode, ['JUZ', 'SURAT'], true)) {
            throw new UserException('Pilih rincian Al-Qur’an berdasarkan juz atau surat.');
        }
        $limit = $mode === 'JUZ' ? 30 : 114;
        $first = self::number($row['nomor_mulai'], $limit);
        $last = $mode === 'SURAT' && $row['nomor_sampai'] === '' ? $first : self::number($row['nomor_sampai'], $limit);
        if ($first === null || $last === null || $last < $first) {
            throw new UserException($mode === 'JUZ' ? 'Pilih rentang juz 1–30 secara berurutan.' : 'Pilih surat.');
        }
        if ($mode === 'SURAT' && $last !== $first && !self::hasSuratRange($previous, $first, $last)) {
            throw new UserException('Tambahkan satu rincian per surat.');
        }

        $startSurat = $mode === 'JUZ' ? self::number($row['surat_mulai'], 114) : $first;
        $endSurat = $mode === 'JUZ' ? self::number($row['surat_sampai'], 114) : $last;
        $startAya = self::number($row['ayat_mulai'], PpgQuran::ayatCount($startSurat ?? 0));
        $endAya = self::number($row['ayat_sampai'], PpgQuran::ayatCount($endSurat ?? 0));
        if ($legacyForm && $row['ayat_mulai'] === '' && $row['ayat_sampai'] === ''
            && $row['surat_mulai'] === '' && $row['surat_sampai'] === '') {
            [$startSurat, $startAya] = $mode === 'JUZ' ? PpgQuran::juzStart($first) : [$first, 1];
            [$endSurat, $endAya] = $mode === 'JUZ' ? PpgQuran::juzEnd($last) : [$last, PpgQuran::ayatCount($last)];
        }

        $start = [$startSurat, $startAya];
        $end = [$endSurat, $endAya];
        if (in_array(null, [...$start, ...$end], true) || $end < $start) {
            throw new UserException('Isi batas surat dan ayat yang valid. Ayat akhir harus sesudah atau sama dengan ayat awal.');
        }
        if ($mode === 'JUZ' && ($start < PpgQuran::juzStart($first) || $start > PpgQuran::juzEnd($first)
                || $end < PpgQuran::juzStart($last) || $end > PpgQuran::juzEnd($last))) {
            throw new UserException('Pastikan surat dan ayat awal berada di juz awal, serta surat dan ayat akhir di juz akhir.');
        }

        return [
            'jenis' => $mode, 'nomor_mulai' => $first, 'nomor_sampai' => $last,
            'surat_mulai' => $mode === 'JUZ' ? $startSurat : null, 'ayat_mulai' => $startAya,
            'surat_sampai' => $mode === 'JUZ' ? $endSurat : null, 'ayat_sampai' => $endAya,
        ];
    }

    private static function hasSuratRange(array $previous, int $first, int $last): bool
    {
        foreach ($previous as $row) {
            if ($row['jenis'] === 'SURAT' && (int) $row['nomor_mulai'] === $first && (int) $row['nomor_sampai'] === $last) {
                return true;
            }
        }
        return false;
    }

    private static function number(string $value, int $limit): ?int
    {
        return ctype_digit($value) && (int) $value >= 1 && (int) $value <= $limit ? (int) $value : null;
    }

    public static function label(array $row): string
    {
        $row = self::withQuranBoundaries($row);
        $kind = $row['jenis'];
        $first = (int) $row['nomor_mulai'];
        $last = (int) $row['nomor_sampai'];
        $range = self::range($first, $last);
        if ($kind === 'JUZ') {
            $start = [(int) $row['surat_mulai'], (int) $row['ayat_mulai']];
            $end = [(int) $row['surat_sampai'], (int) $row['ayat_sampai']];
            $label = 'Juz ' . $range . ' · ' . self::ayatLabel($start, $end);
        } elseif ($kind === 'SURAT') {
            $label = 'Surat ' . self::ayatLabel([$first, (int) $row['ayat_mulai']], [$last, (int) $row['ayat_sampai']]);
        } else {
            $label = match ($kind) {
                'TILAWATY' => 'Tilawaty jilid ' . $row['jilid'] . ' · hlm. ' . $range,
                'KUMPULAN_HADIS', 'KUTUBUS_SITTAH' => self::JENIS[$kind] . ' · ' . $row['nama_kitab'] . ' · hlm. ' . $range,
                default => '',
            };
        }
        return implode(' · ', array_filter([$label, $row['keterangan']], static fn ($part) => $part !== null && $part !== ''));
    }

    public static function withQuranBoundaries(array $row): array
    {
        if ($row['ayat_mulai'] !== null) {
            return $row;
        }
        $first = (int) $row['nomor_mulai'];
        $last = (int) $row['nomor_sampai'];
        if ($row['jenis'] === 'JUZ') {
            [$row['surat_mulai'], $row['ayat_mulai']] = PpgQuran::juzStart($first);
            [$row['surat_sampai'], $row['ayat_sampai']] = PpgQuran::juzEnd($last);
        } elseif ($row['jenis'] === 'SURAT') {
            $row['ayat_mulai'] = 1;
            $row['ayat_sampai'] = PpgQuran::ayatCount($last);
        }
        return $row;
    }

    private static function ayatLabel(array $start, array $end): string
    {
        [$startSurat, $startAya] = $start;
        [$endSurat, $endAya] = $end;
        if ($startSurat === $endSurat) {
            return PpgQuran::suratName($startSurat) . ' ayat ' . self::range($startAya, $endAya);
        }
        return PpgQuran::suratName($startSurat) . " ayat $startAya sampai " . PpgQuran::suratName($endSurat) . " ayat $endAya";
    }

    private static function range(int $first, int $last): string
    {
        return $first === $last ? (string) $first : "{$first}–{$last}";
    }
}
