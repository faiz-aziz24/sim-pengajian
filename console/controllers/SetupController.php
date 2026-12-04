<?php
namespace console\controllers;
use Yii;
use yii\console\Controller;
use common\models\{Jamaah,OperatorRoles,Daerah,Desa,Kelompok};
class SetupController extends Controller
{
    /** Create a bootstrap operator, after creating daerah/desa/kelompok via SQL or admin. */
    public function actionAdmin($username,$kelompokId)
    {
        // Windows XAMPP: provide a one-shot password through the CLI process environment.
        // On Unix, retain the interactive no-echo terminal prompt from the original package.
        $password = getenv('SIM_BOOTSTRAP_PASSWORD');
        if ($password === false || $password === '') {
            if (PHP_OS_FAMILY === 'Windows') {
                throw new \RuntimeException('Di Windows, jalankan dari PowerShell dengan SIM_BOOTSTRAP_PASSWORD sementara (lihat docs/INSTALL-XAMPP-WINDOWS.md).');
            }
            if (!function_exists('posix_isatty') || !posix_isatty(STDIN)) {
                throw new \RuntimeException('Jalankan dengan terminal interaktif (TTY).');
            }
            $this->stdout('Kata sandi admin (min. 12 karakter): ');
            system('stty -echo');
            try {
                $password = rtrim((string)fgets(STDIN), "\r\n");
            } finally {
                system('stty echo');
                $this->stdout("\n");
            }
        }
        if(strlen($password)<12)throw new \RuntimeException('Kata sandi bootstrap minimal 12 karakter.');
        $group=Kelompok::findOne((int)$kelompokId);if(!$group)throw new \RuntimeException('Kelompok tidak ditemukan.');
        if(Jamaah::findOne(['username'=>$username]))throw new \RuntimeException('Username sudah ada.');
        $db=Yii::$app->db;$tx=$db->beginTransaction();
        try{
            $j=new Jamaah(['kelompok_id'=>$group->id,'nama_lengkap'=>'Administrator SIM-Pengajian','jenis_kelamin'=>'L','hubungan_keluarga'=>'FAMILI_LAIN','status_jamaah'=>'AKTIF','status_pernikahan'=>'BELUM_MENIKAH','is_active'=>1]);
            $j->username=$username;$j->setPassword($password);
            if(!$j->save())throw new \RuntimeException(json_encode($j->errors));
            $r=new OperatorRoles(['jamaah_id'=>$j->id,'role_type'=>'SUPERADMIN','scope_level'=>'GLOBAL']);
            if(!$r->save())throw new \RuntimeException(json_encode($r->errors));
            $tx->commit();$this->stdout("Admin user {$username} created.\n");return 0;
        }catch(\Throwable $e){$tx->rollBack();throw $e;}
    }
}
