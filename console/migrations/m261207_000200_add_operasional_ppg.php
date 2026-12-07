<?php

use yii\db\Migration;

class m261207_000200_add_operasional_ppg extends Migration
{
    public function up()
    {
        $sql = file_get_contents(__DIR__ . '/ppg/operasional.sql');
        foreach (preg_split('/;[ \t]*(?:\r?\n|\z)/', $sql) as $statement) {
            if (trim($statement) !== '') {
                $this->db->createCommand(trim($statement))->execute();
            }
        }
    }

    public function down()
    {
        echo "Skema operasional PPG menyimpan jurnal, progres, dan nilai per semester.\n";
        return false;
    }
}
