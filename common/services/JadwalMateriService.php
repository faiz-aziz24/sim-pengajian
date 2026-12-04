<?php

namespace common\services;

use common\models\{JadwalMateri, JadwalPengajian};
use yii\base\UserException;

final class JadwalMateriService
{
    public const FIELDS = ['id', 'jenis', 'judul', 'surat', 'ayat', 'pemateri_id'];

    private const LEGACY_FIELDS = [
        'ALQURAN' => ['surat_alquran' => 'surat', 'ayat_alquran' => 'ayat', 'pemateri_alquran_id' => 'pemateri_id'],
        'HADIS' => ['materi_hadis' => 'judul', 'pemateri_hadis_id' => 'pemateri_id'],
        'CERAMAH' => ['materi_ceramah' => 'judul', 'penceramah_id' => 'pemateri_id'],
    ];

    public static function input(array $data): ?array
    {
        $json = $data['materi_json'] ?? '';
        if ($json === '' && !array_key_exists('materi', $data) && !array_key_exists('materi_dikirim', $data)) {
            return null;
        }
        if (!is_string($json)) {
            throw new UserException('Daftar materi tidak valid.');
        }
        $rows = $json === '' ? ($data['materi'] ?? []) : json_decode($json, true);
        if (!is_array($rows)) {
            throw new UserException('Daftar materi tidak valid.');
        }

        $result = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                throw new UserException('Isian materi tidak valid.');
            }
            $entry = [];
            foreach (self::FIELDS as $field) {
                $value = $row[$field] ?? '';
                if (!is_scalar($value)) {
                    throw new UserException('Isian materi tidak valid.');
                }
                $entry[$field] = trim((string) $value);
            }
            $result[] = $entry;
        }
        return $result;
    }

    public static function synchronize(JadwalPengajian $schedule, array $data): void
    {
        $submitted = self::input($data);
        $existing = $schedule->getMateri()->indexBy('id')->all();

        if ($submitted === null) {
            $submitted = self::legacyInput($existing, $data);
        }
        if ($submitted === null) {
            return;
        }

        $position = 0;
        foreach ($submitted as $index => $row) {
            $fields = array_fill_keys(self::FIELDS, '');
            $row += $fields;
            $type = $row['jenis'];
            $surah = $type === 'ALQURAN' ? $row['surat'] : '';
            $verses = $type === 'ALQURAN' ? $row['ayat'] : '';
            $speaker = $row['pemateri_id'];
            if ($row['judul'] === '' && $surah === '' && $verses === '' && $speaker === '') {
                continue;
            }
            $id = $row['id'];
            if ($id !== '' && (!TerritoryDirectory::isId($id) || !isset($existing[$id]))) {
                throw new UserException('Sesi materi tidak cocok dengan jadwal ini atau dikirim lebih dari sekali.');
            }
            $item = $id === '' ? new JadwalMateri(['jadwal_id' => $schedule->id]) : $existing[$id];
            unset($existing[$id]);
            if (strlen($row['judul']) > 65535) {
                throw new UserException('Judul atau isi materi terlalu panjang.');
            }
            $item->urutan = ++$position;
            $item->jenis = $type;
            $item->judul = $row['judul'] === '' ? null : $row['judul'];
            $item->surat = $surah === '' ? null : $surah;
            $item->ayat = $verses === '' ? null : $verses;
            $item->pemateri_id = $speaker === '' ? null : $speaker;
            if (!$item->save()) {
                throw new UserException('Sesi ' . ($index + 1) . ' — ' . implode(' ', $item->getFirstErrors()));
            }
        }
        foreach ($existing as $item) {
            if (!$item->delete()) {
                throw new UserException('Sesi materi gagal dihapus.');
            }
        }
    }

    private static function legacyInput(array $existing, array $data): ?array
    {
        $rows = array_values(array_map(
            static fn (JadwalMateri $item) => array_map(static fn ($value) => (string) $value, $item->getAttributes(self::FIELDS)),
            $existing
        ));
        $changed = false;
        foreach (self::LEGACY_FIELDS as $type => $mapping) {
            $provided = array_intersect_key($mapping, $data);
            if (!$provided) {
                continue;
            }
            $changed = true;
            $index = array_search($type, array_column($rows, 'jenis'), true);
            if ($index === false) {
                $index = count($rows);
                $rows[$index] = ['jenis' => $type];
            }
            foreach ($provided as $old => $new) {
                $rows[$index][$new] = trim((string) $data[$old]);
            }
        }
        return $changed ? $rows : null;
    }
}
