<?php

use yii\db\Migration;

class m261209_000200_rename_taaruf_operator_to_pnkb extends Migration
{
    private const OTHER_ROLES = "'SEKRETARIS','KURIKULUM','BENDAHARA','KEMATIAN_SOSIAL','SUPERADMIN','KYAI','MUBALIGH_SETEMPAT','MUBALIGH_TUGASAN','PENEROBOS','KETUA_MUDA_MUDI','SEKRETARIS_MUDA_MUDI','BENDAHARA_MUDA_MUDI'";

    public function up()
    {
        $this->renameRole('PERNIKAHAN_TAARUF', 'PNKB');
    }

    public function down()
    {
        $this->renameRole('PNKB', 'PERNIKAHAN_TAARUF');
    }

    private function renameRole(string $from, string $to): void
    {
        $this->alterColumn('operator_roles', 'role_type', 'ENUM(' . self::OTHER_ROLES . ",'$from','$to') NOT NULL");
        $this->update('operator_roles', ['role_type' => $to], ['role_type' => $from]);
        $this->alterColumn('operator_roles', 'role_type', 'ENUM(' . self::OTHER_ROLES . ",'$to') NOT NULL");
    }
}
