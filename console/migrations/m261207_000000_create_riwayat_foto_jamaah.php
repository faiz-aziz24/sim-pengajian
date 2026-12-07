<?php

use yii\db\Migration;
use yii\db\Query;

class m261207_000000_create_riwayat_foto_jamaah extends Migration
{
    public function up()
    {
        $this->createTable('riwayat_foto_jamaah', [
            'id' => $this->bigPrimaryKey(),
            'jamaah_id' => $this->bigInteger()->notNull(),
            'nama_berkas' => $this->string(60)->notNull()->unique(),
            'diunggah_at' => $this->dateTime()->notNull(),
            'INDEX idx_foto_jamaah (jamaah_id, id)',
            'CONSTRAINT fk_foto_jamaah FOREIGN KEY (jamaah_id) REFERENCES jamaah(id) ON DELETE CASCADE',
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }

    public function down()
    {
        if ((new Query())->from('riwayat_foto_jamaah')->exists($this->db)) {
            echo "Riwayat foto Jamaah masih berisi data.\n";
            return false;
        }
        $this->dropTable('riwayat_foto_jamaah');
    }
}
