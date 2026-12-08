<?php

use yii\db\Migration;
use yii\db\Query;

class m261208_000000_add_kyai_role extends Migration
{
    private const ORIGINAL = "'SEKRETARIS','KURIKULUM','PRESENSI','KEUANGAN','PERNIKAHAN_TAARUF','KEMATIAN_SOSIAL','SUPERADMIN'";

    public function up()
    {
        $this->alterColumn('{{operator_roles}}', 'role_type', 'ENUM(' . self::ORIGINAL . ",'KYAI') NOT NULL");
    }

    public function down()
    {
        if ((new Query())->from('operator_roles')->where(['role_type' => 'KYAI'])->exists($this->db)) {
            echo "Peran KYAI masih digunakan.\n";
            return false;
        }
        $this->alterColumn('{{operator_roles}}', 'role_type', 'ENUM(' . self::ORIGINAL . ') NOT NULL');
    }
}
