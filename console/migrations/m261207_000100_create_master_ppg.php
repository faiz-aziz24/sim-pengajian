<?php

use yii\db\Migration;
use yii\db\Query;

class m261207_000100_create_master_ppg extends Migration
{
    public function up()
    {
        $this->runSql('schema.sql');
        if (!(new Query())->from('mst_ppg_kurikulum')->where(['kode_versi' => 'PPG-2022-DRAF-1'])->exists($this->db)) {
            $this->db->transaction(fn () => $this->runSql('seed.sql'));
        }
    }

    private function runSql(string $file): void
    {
        $sql = file_get_contents(__DIR__ . '/ppg/' . $file);
        foreach (preg_split('/;[ \t]*(?:\r?\n|\z)/', $sql) as $statement) {
            if (trim($statement) !== '') {
                $this->execute(trim($statement));
            }
        }
    }

    public function down()
    {
        echo "Master PPG dapat berisi penyesuaian dan indikator. Cadangkan data sebelum menghapus skema.\n";
        return false;
    }
}
