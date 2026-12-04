<?php
namespace backend\controllers;
use common\services\ScopeAccess;
use common\models\{Jamaah,JadwalPengajian,Musyawarah,TransaksiInfaqJamaah};
class DashboardController extends BaseController
{
    public function actionIndex(){
        $metrics=[];
        foreach(['Jamaah'=>Jamaah::class,'Jadwal pengajian'=>JadwalPengajian::class,'Musyawarah'=>Musyawarah::class,'Transaksi infaq'=>TransaksiInfaqJamaah::class] as $label=>$class){
            $q=$class::find();ScopeAccess::filter($q,$class::tableName());$metrics[$label]=$q->count();
        }
        return $this->render('index',['metrics'=>$metrics]);
    }
}
