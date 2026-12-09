<?php

use yii\db\Migration;
use yii\db\Query;

class m261208_000400_split_mubaligh_roles extends Migration
{
    private const CORE = "'SEKRETARIS','KURIKULUM','PRESENSI','KEUANGAN','PERNIKAHAN_TAARUF','KEMATIAN_SOSIAL','SUPERADMIN','KYAI'";
    private const LEGACY = ",'MUBALIGH'";
    private const CATEGORIES = ",'MUBALIGH_SETEMPAT','MUBALIGH_TUGASAN'";

    public function up()
    {
        $this->changeTypes(self::CORE . self::LEGACY . self::CATEGORIES);
        $this->update('{{operator_roles}}', ['role_type' => 'MUBALIGH_SETEMPAT'], ['role_type' => 'MUBALIGH']);
        $this->changeTypes(self::CORE . self::CATEGORIES);
    }

    public function down()
    {
        if ((new Query())->from('{{operator_roles}}')->where(['role_type' => 'MUBALIGH_TUGASAN'])->exists($this->db)) {
            echo "Peran Mubaligh Tugasan masih digunakan.\n";
            return false;
        }
        $this->changeTypes(self::CORE . self::LEGACY . self::CATEGORIES);
        $this->update('{{operator_roles}}', ['role_type' => 'MUBALIGH'], ['role_type' => 'MUBALIGH_SETEMPAT']);
        $this->changeTypes(self::CORE . self::LEGACY);
    }

    private function changeTypes(string $types): void
    {
        $this->alterColumn('{{operator_roles}}', 'role_type', 'ENUM(' . $types . ') NOT NULL');
    }
}
