<?php

use yii\db\Migration;

class m261204_000400_create_pos_infaq_sequences extends Migration
{
    public function up()
    {
        if ($this->db->getTableSchema('pos_infaq_sequence', true) === null) {
            $this->createTable('pos_infaq_sequence', [
                'tingkat_penerima' => $this->string(8)->notNull(),
                'nomor_terakhir' => $this->decimal(26, 0)->unsigned()->notNull()->defaultValue(0),
                'PRIMARY KEY (tingkat_penerima)',
            ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        }

        foreach (['KELOMPOK' => 'KLP', 'DESA' => 'DS', 'DAERAH' => 'DRH', 'PUSAT' => 'PST'] as $level => $prefix) {
            $start = strlen($prefix) + 2;
            $suffix = "SUBSTRING([[kode_pos]], $start)";
            $this->execute("INSERT INTO {{pos_infaq_sequence}} (tingkat_penerima, nomor_terakhir)
                SELECT :level, COALESCE(MAX(CAST($suffix AS DECIMAL(26,0))), 0)
                FROM {{pos_infaq}}
                WHERE UPPER([[kode_pos]]) REGEXP :pattern
                  AND CHAR_LENGTH(TRIM(LEADING '0' FROM $suffix)) <= 26
                ON DUPLICATE KEY UPDATE nomor_terakhir = GREATEST(nomor_terakhir, VALUES(nomor_terakhir))", [
                ':level' => $level,
                ':pattern' => '^' . $prefix . '-[0-9]+$',
            ]);
        }
    }

    public function down()
    {
        echo "Urutan kode pos diperlukan untuk mencegah penggunaan kembali kode yang sudah diterbitkan.\n";
        return false;
    }
}
