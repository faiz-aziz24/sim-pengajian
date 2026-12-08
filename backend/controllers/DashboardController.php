<?php

namespace backend\controllers;

use common\models\{JadwalPengajian, Jamaah, Musyawarah, TransaksiInfaqJamaah};
use common\services\ScopeAccess;
use DateTimeImmutable;
use Yii;
use yii\db\Query;

class DashboardController extends BaseController
{
    public function actionIndex()
    {
        $roles = ScopeAccess::rolesInScope();
        foreach ($roles as $role) {
            if ($role->role_type === 'KYAI') {
                return $this->kyaiDashboard($role->scopeLabel());
            }
        }
        $metrics = [];
        foreach (['Jamaah' => Jamaah::class, 'Jadwal pengajian' => JadwalPengajian::class,
            'Musyawarah' => Musyawarah::class, 'Transaksi infaq' => TransaksiInfaqJamaah::class] as $label => $class) {
            $metrics[$label] = ScopeAccess::filter($class::find(), $class::tableName())->count();
        }
        return $this->render('index', ['metrics' => $metrics]);
    }

    private function kyaiDashboard(string $scope)
    {
        $now = new DateTimeImmutable();
        $timestamp = $now->format('Y-m-d H:i:s');
        $month = $now->modify('first day of this month')->setTime(0, 0);
        $jamaah = ScopeAccess::filter(Jamaah::find(), 'jamaah');
        $schedules = ScopeAccess::filter(JadwalPengajian::find(), 'jadwal_pengajian')
            ->andWhere(['>=', 'jadwal_pengajian.waktu_selesai', $timestamp])
            ->andWhere(['jadwal_pengajian.status_kegiatan' => ['PLANNED', 'ONGOING']]);
        $invited = (new Query())->select('musyawarah_id')->from('peserta_musyawarah')
            ->where(['jamaah_id' => Yii::$app->user->id]);
        $meetings = Musyawarah::find()->where(['id' => $invited, 'status_musyawarah' => ['PLANNED', 'ONGOING']])
            ->andWhere(['>=', 'waktu_selesai', $timestamp]);
        $transactions = ScopeAccess::filter(TransaksiInfaqJamaah::find(), 'transaksi_infaq_jamaah')
            ->andWhere(['>=', 'tanggal_transaksi', $month->format('Y-m-d H:i:s')])
            ->andWhere(['<', 'tanggal_transaksi', $month->modify('+1 month')->format('Y-m-d H:i:s')]);

        return $this->render('kyai', [
            'scope' => $scope,
            'monthlyPeriod' => Yii::$app->formatter->asDate($month, 'php:F Y'),
            'metrics' => [
                'Jumlah jamaah' => $jamaah->count(),
                'Jadwal pengajian mendatang' => $schedules->count(),
                'Undangan musyawarah mendatang' => $meetings->count(),
                'Transaksi infaq bulan ini' => $transactions->count(),
            ],
            'schedules' => $schedules->with('lokasiMasjid')->orderBy(['waktu_mulai' => SORT_ASC, 'id' => SORT_ASC])->limit(5)->all(),
            'meetings' => $meetings->orderBy(['waktu_mulai' => SORT_ASC, 'id' => SORT_ASC])->limit(5)->all(),
        ]);
    }
}
