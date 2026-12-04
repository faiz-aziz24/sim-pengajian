<?php

use yii\db\Migration;
use yii\db\Query;

class m261204_000000_make_region_codes_optional extends Migration
{
    private const COLUMNS = [
        'daerah' => 'kode_daerah',
        'desa' => 'kode_desa',
        'kelompok' => 'kode_kelompok',
    ];

    public function up()
    {
        foreach (self::COLUMNS as $table => $column) {
            if (!$this->db->getTableSchema($table, true)->columns[$column]->allowNull) {
                $this->alterColumn($table, $column, $this->string(20)->null());
            }
        }
    }

    public function down()
    {
        foreach (self::COLUMNS as $table => $column) {
            if ((new Query())->from($table)->where([$column => null])->exists($this->db)) {
                echo "Kolom $table.$column memiliki data tanpa kode.\n";
                return false;
            }
        }

        foreach (self::COLUMNS as $table => $column) {
            if ($this->db->getTableSchema($table, true)->columns[$column]->allowNull) {
                $this->alterColumn($table, $column, $this->string(20)->notNull());
            }
        }
    }
}
