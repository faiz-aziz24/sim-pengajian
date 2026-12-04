<?php

use yii\db\Migration;
use yii\db\Query;

class m261204_000200_add_jadwal_pengajian_materials extends Migration
{
    private const SPEAKER_KEYS = [
        'fk_jadwal_pemateri_alquran' => 'pemateri_alquran_id',
        'fk_jadwal_pemateri_hadis' => 'pemateri_hadis_id',
    ];

    private function columns(): array
    {
        return [
            'surat_alquran' => $this->string(120)->null(),
            'ayat_alquran' => $this->string(100)->null(),
            'materi_hadis' => $this->text()->null(),
            'materi_ceramah' => $this->text()->null(),
            'pemateri_alquran_id' => $this->bigInteger()->null(),
            'pemateri_hadis_id' => $this->bigInteger()->null(),
        ];
    }

    public function up()
    {
        foreach ($this->columns() as $column => $type) {
            if (!$this->db->getTableSchema('jadwal_pengajian', true)->getColumn($column)) {
                $this->addColumn('jadwal_pengajian', $column, $type);
            }
        }
        foreach (self::SPEAKER_KEYS as $key => $column) {
            if (!isset($this->db->getTableSchema('jadwal_pengajian', true)->foreignKeys[$key])) {
                $this->addForeignKey($key, 'jadwal_pengajian', $column, 'penceramah', 'id', 'SET NULL');
            }
        }
    }

    public function down()
    {
        $schema = $this->db->getTableSchema('jadwal_pengajian', true);
        $columns = array_keys(array_intersect_key($this->columns(), $schema->columns));
        foreach ($columns as $column) {
            if ((new Query())->from('jadwal_pengajian')->where(['not', [$column => null]])->exists($this->db)) {
                echo "Masih ada materi atau pemateri jadwal yang tersimpan.\n";
                return false;
            }
        }
        foreach (self::SPEAKER_KEYS as $key => $column) {
            if (isset($schema->foreignKeys[$key])) {
                $this->dropForeignKey($key, 'jadwal_pengajian');
            }
        }
        foreach ($columns as $column) {
            $this->dropColumn('jadwal_pengajian', $column);
        }
    }
}
