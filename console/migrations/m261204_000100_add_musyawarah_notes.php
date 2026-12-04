<?php

use yii\db\Migration;
use yii\db\Query;

class m261204_000100_add_musyawarah_notes extends Migration
{
    public function up()
    {
        if (!$this->db->getTableSchema('musyawarah', true)->getColumn('catatan')) {
            $this->addColumn('musyawarah', 'catatan', $this->text()->null());
        }
    }

    public function down()
    {
        if ($this->db->getTableSchema('musyawarah', true)->getColumn('catatan')) {
            if ((new Query())->from('musyawarah')->where(['not', ['catatan' => null]])->exists($this->db)) {
                echo "Masih ada catatan agenda yang tersimpan.\n";
                return false;
            }
            $this->dropColumn('musyawarah', 'catatan');
        }
    }
}
