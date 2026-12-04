<?php
namespace common\services;
use Yii;
use yii\base\UserException;
use common\models\{TransaksiInfaqJamaah,PenyaluranInfaqBerjenjang,PosInfaq,PengeluaranInfaq};

class InfaqRoutingService
{
    private static function money($amount) {
        if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/',(string)$amount) || (float)$amount<=0) throw new UserException('Nominal harus positif, maksimal 2 digit desimal.');
        return number_format((float)$amount,2,'.','');
    }
    public static function receive($jamaahId,$posId,$amount,$period=null,$note=null,$reference=null)
    {
        ScopeAccess::requireRole('KEUANGAN'); ScopeAccess::requireJamaah($jamaahId);
        $role=ScopeAccess::currentRole();
        if($role->role_type!=='SUPERADMIN' && $role->scope_level!=='KELOMPOK') throw new \yii\web\ForbiddenHttpException('Penerimaan shodaqoh jamaah dicatat operator Kelompok.');
        $pos=ScopeAccess::requireRecord(PosInfaq::findOne($posId));
        if (!$pos->is_active) throw new UserException('Pos tidak aktif.');
        if ($period && !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/',$period)) throw new UserException('Periode tidak valid.');
        if ($reference && !preg_match('/^[A-Za-z0-9_-]{8,64}$/',$reference)) throw new UserException('Referensi transaksi tidak valid.');
        $tx=Yii::$app->db->beginTransaction();
        try {
            Yii::$app->db->createCommand('SELECT id FROM pos_infaq WHERE id=:id FOR UPDATE',[':id'=>$pos->id])->queryScalar();
            if ($reference && ($exists=TransaksiInfaqJamaah::findOne(['client_reference'=>$reference]))) { $tx->commit();return $exists; }
            $t=new TransaksiInfaqJamaah();
            $t->jamaah_id=$jamaahId;$t->pos_infaq_id=$posId;$t->nominal=self::money($amount);
            $t->periode_bulan=$period;$t->keterangan=$note;$t->client_reference=$reference;
            $t->tanggal_transaksi=date('Y-m-d H:i:s');$t->dicatat_by_jamaah_id=Yii::$app->user->id;
            if (!$t->save()) throw new UserException(json_encode($t->errors));
            if ($pos->tingkat_penerima!=='KELOMPOK') {
                $next=new PenyaluranInfaqBerjenjang();
                $next->transaksi_infaq_id=$t->id;$next->tingkat_asal='KELOMPOK';$next->tingkat_tujuan='DESA';
                $next->nominal=$t->nominal;$next->status_penyaluran='PENDING';
                if (!$next->save()) throw new UserException(json_encode($next->errors));
            }
            $tx->commit();return $t;
        } catch(\Throwable $e) { $tx->rollBack();throw $e; }
    }
    /** Acknowledgement of a handover and creation of one next hop if final recipient differs. */
    public static function handover($id,$receive=false)
    {
        ScopeAccess::requireRole('KEUANGAN');$tx=Yii::$app->db->beginTransaction();
        try {
            $pre=PenyaluranInfaqBerjenjang::findOne($id);
            if(!$pre)throw new UserException('Penyaluran tidak ditemukan.');
            $posId=$pre->transaksiInfaq->pos_infaq_id;
            Yii::$app->db->createCommand('SELECT id FROM pos_infaq WHERE id=:id FOR UPDATE',[':id'=>$posId])->queryScalar();
            Yii::$app->db->createCommand('SELECT id FROM penyaluran_infaq_berjenjang WHERE id=:id FOR UPDATE',[':id'=>$id])->queryScalar();
            $route=PenyaluranInfaqBerjenjang::findOne($id);
            ScopeAccess::requireRecord($route);
            $role=ScopeAccess::currentRole();
            $requiredLevel=$receive ? $route->tingkat_tujuan : $route->tingkat_asal;
            if($requiredLevel==='PUSAT')$requiredLevel='DAERAH';
            if($role->role_type!=='SUPERADMIN' && $role->scope_level!==$requiredLevel)
                throw new \yii\web\ForbiddenHttpException('Hanya petugas pada tingkat asal/tujuan berhak menyerahkan/menerima dana.');
            if ($receive) {
                if ($route->status_penyaluran!=='DISERAHKAN') throw new UserException('Dana belum diserahkan.');
                $route->status_penyaluran='DITERIMA';$route->diterima_by_jamaah_id=Yii::$app->user->id;
            } else {
                if ($route->status_penyaluran!=='PENDING') throw new UserException('Penyaluran tidak dapat diulang.');
                $j=$route->transaksiInfaq->jamaah;
                $region=$j->kelompok;
                $area=$route->tingkat_asal==='KELOMPOK' ? $j->kelompok_id :
                    ($route->tingkat_asal==='DESA' ? $region->desa_id : $region->desa->daerah_id);
                if(self::balance($posId,$route->tingkat_asal,$area) < (float)$route->nominal)
                    throw new UserException('Saldo kas tidak mencukupi untuk penyerahan.');
                $route->status_penyaluran='DISERAHKAN';$route->diserahkan_by_jamaah_id=Yii::$app->user->id;
                $route->tanggal_penyerahan=date('Y-m-d H:i:s');
            }
            if (!$route->save()) throw new UserException(json_encode($route->errors));
            if ($receive) {
                $goal=$route->transaksiInfaq->posInfaq->tingkat_penerima;
                $levels=['DESA'=>1,'DAERAH'=>2,'PUSAT'=>3];
                if (isset($levels[$goal],$levels[$route->tingkat_tujuan]) && $levels[$route->tingkat_tujuan] < $levels[$goal]) {
                    $nextName=array_search($levels[$route->tingkat_tujuan]+1,$levels,true);
                    $next=new PenyaluranInfaqBerjenjang([
                        'transaksi_infaq_id'=>$route->transaksi_infaq_id,
                        'tingkat_asal'=>$route->tingkat_tujuan,'tingkat_tujuan'=>$nextName,
                        'nominal'=>$route->nominal,'status_penyaluran'=>'PENDING'
                    ]);
                    if (!$next->save()) throw new UserException(json_encode($next->errors));
                }
            }
            $tx->commit();return $route;
        } catch(\Throwable $e){$tx->rollBack();throw $e;}
    }
    /** Actual available cash per pos/level/territory: received - handed over - expenses. */
    public static function balance($posId,$level,$areaId=null)
    {
        if (!in_array($level,['KELOMPOK','DESA','DAERAH','PUSAT'],true)) throw new UserException('Tingkat tidak valid.');
        $db=Yii::$app->db;
        $areaWhere='';$params=[':pos'=>$posId];
        if($level==='KELOMPOK'){$areaWhere=' AND j.kelompok_id=:area';$params[':area']=$areaId;}
        elseif($level==='DESA'){$areaWhere=' AND k.desa_id=:area';$params[':area']=$areaId;}
        elseif($level==='DAERAH'){$areaWhere=' AND d.daerah_id=:area';$params[':area']=$areaId;}
        $joins=' JOIN transaksi_infaq_jamaah t ON t.id=r.transaksi_infaq_id JOIN jamaah j ON j.id=t.jamaah_id JOIN kelompok k ON k.id=j.kelompok_id JOIN desa d ON d.id=k.desa_id';
        if($level==='KELOMPOK'){
            $incoming=$db->createCommand('SELECT COALESCE(SUM(t.nominal),0) FROM transaksi_infaq_jamaah t JOIN jamaah j ON j.id=t.jamaah_id WHERE t.pos_infaq_id=:pos'.$areaWhere,$params)->queryScalar();
        } else {
            $incoming=$db->createCommand('SELECT COALESCE(SUM(r.nominal),0) FROM penyaluran_infaq_berjenjang r'.$joins.' WHERE t.pos_infaq_id=:pos AND r.tingkat_tujuan=:level AND r.status_penyaluran=\'DITERIMA\''.$areaWhere,$params+[':level'=>$level])->queryScalar();
        }
        $outgoing=0;
        if($level!=='PUSAT'){
            $outgoing=$db->createCommand('SELECT COALESCE(SUM(r.nominal),0) FROM penyaluran_infaq_berjenjang r'.$joins.' WHERE t.pos_infaq_id=:pos AND r.tingkat_asal=:level AND r.status_penyaluran IN (\'DISERAHKAN\',\'DITERIMA\')'.$areaWhere,$params+[':level'=>$level])->queryScalar();
        }
        $expenseParams=[':pos'=>$posId,':level'=>$level];
        $expenseFilter='';
        if($level==='KELOMPOK'){$expenseFilter=' AND e.kelompok_id=:area';$expenseParams[':area']=$areaId;}
        elseif($level==='DESA'){$expenseFilter=' AND e.desa_id=:area';$expenseParams[':area']=$areaId;}
        elseif($level==='DAERAH'){$expenseFilter=' AND e.daerah_id=:area';$expenseParams[':area']=$areaId;}
        $expense=$db->createCommand('SELECT COALESCE(SUM(e.nominal),0) FROM pengeluaran_infaq e WHERE e.pos_infaq_id=:pos AND e.tingkat_wilayah=:level'.$expenseFilter,$expenseParams)->queryScalar();
        return round((float)$incoming-(float)$outgoing-(float)$expense,2);
    }
    public static function expense(array $data, $receiptPath)
    {
        ScopeAccess::requireRole('KEUANGAN');
        $pos=ScopeAccess::requireRecord(PosInfaq::findOne($data['pos_infaq_id'] ?? 0));
        $level=$data['tingkat_wilayah']??'';
        $role=ScopeAccess::currentRole();
        if($role->role_type!=='SUPERADMIN' && $role->scope_level!==$level)
            throw new \yii\web\ForbiddenHttpException('Pengeluaran hanya untuk tingkat kas yang ditugaskan.');
        $area=$level==='KELOMPOK' ? ($data['kelompok_id']??null) : ($level==='DESA' ? ($data['desa_id']??null) : ($level==='DAERAH' ? ($data['daerah_id']??null) : null));
        if($level!=='PUSAT') ScopeAccess::requireLevel($level,$data['kelompok_id']??null,$data['desa_id']??null,$data['daerah_id']??null);
        elseif($role->role_type!=='SUPERADMIN') throw new \yii\web\ForbiddenHttpException('Kas Pusat hanya dikelola admin global.');
        if (!$receiptPath) throw new UserException('Bukti nota wajib diunggah.');
        $amount=self::money($data['nominal']??'');
        $tx=Yii::$app->db->beginTransaction();
        try {
            Yii::$app->db->createCommand('SELECT id FROM pos_infaq WHERE id=:id FOR UPDATE',[':id'=>$pos->id])->queryScalar();
            if(round((float)$amount,2)>self::balance($pos->id,$level,$area))throw new UserException('Saldo kas tidak mencukupi untuk pengeluaran ini.');
        $expense=new PengeluaranInfaq();
        foreach (['pos_infaq_id','tingkat_wilayah','daerah_id','desa_id','kelompok_id','kategori_pengeluaran','judul_pengeluaran','rincian_penggunaan','tanggal_pengeluaran'] as $key) if(isset($data[$key])) $expense->$key=$data[$key];
        $expense->nominal=$amount;
        $expense->bukti_nota_path=$receiptPath;$expense->dicatat_by_jamaah_id=Yii::$app->user->id;
        if (!$expense->save()) throw new UserException(json_encode($expense->errors));
        $tx->commit();return $expense;
        } catch(\Throwable $e) { $tx->rollBack();throw $e; }
    }
}
