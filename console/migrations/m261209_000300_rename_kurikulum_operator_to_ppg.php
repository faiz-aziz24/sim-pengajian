<?php

use yii\db\Migration;

class m261209_000300_rename_kurikulum_operator_to_ppg extends Migration
{
    private const OTHER_ROLES = "'SEKRETARIS','BENDAHARA','KEMATIAN_SOSIAL','SUPERADMIN','KYAI','MUBALIGH_SETEMPAT','MUBALIGH_TUGASAN','PENEROBOS','KETUA_MUDA_MUDI','SEKRETARIS_MUDA_MUDI','BENDAHARA_MUDA_MUDI','PNKB'";

    public function up()
    {
        $this->renameRole('KURIKULUM', 'PPG');
    }

    public function down()
    {
        $this->renameRole('PPG', 'KURIKULUM');
    }

    private function renameRole(string $from, string $to): void
    {
        $this->alterColumn('operator_roles', 'role_type', 'ENUM(' . self::OTHER_ROLES . ",'$from','$to') NOT NULL");
        $this->update('operator_roles', ['role_type' => $to], ['role_type' => $from]);
        $this->alterColumn('operator_roles', 'role_type', 'ENUM(' . self::OTHER_ROLES . ",'$to') NOT NULL");
    }
}
