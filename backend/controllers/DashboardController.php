<?php

namespace backend\controllers;

use common\models\{Desa, JadwalMateri, JadwalPengajian, Jamaah, Kelompok, Musyawarah, PesertaMusyawarah, TransaksiInfaqJamaah};
use common\services\{PresensiGenerusService, ScopeAccess};
use DateTimeImmutable;
use DateTimeZone;
use Yii;
use yii\db\{Expression, Query};

class DashboardController extends BaseController
{
    public function actionIndex()
    {
        Yii::$app->response->headers->set('Cache-Control', 'private, no-store');
        $now = new DateTimeImmutable('now', new DateTimeZone(Yii::$app->timeZone));
        $month = $now->modify('first day of this month')->setTime(0, 0);
        $monthEnd = $month->modify('+1 month')->format('Y-m-d H:i:s');
        $timestamp = $now->format('Y-m-d H:i:s');
        $period = Yii::$app->formatter->asDate($month, 'LLLL yyyy');
        $account = Yii::$app->user->identity;

        $agenda = [
            'period' => $period,
            'schedules' => $this->personalSchedules($account, $timestamp, $monthEnd),
            'meetings' => Musyawarah::find()->where([
                'id' => PesertaMusyawarah::find()->select('musyawarah_id')->where(['jamaah_id' => $account->id]),
                'status_musyawarah' => ['PLANNED', 'ONGOING'],
            ])->andWhere(['>=', 'waktu_selesai', $timestamp])
                ->andWhere(['<', 'waktu_mulai', $monthEnd])
                ->orderBy(['waktu_mulai' => SORT_ASC, 'id' => SORT_ASC])->all(),
        ];

        $assignments = ScopeAccess::assignedRoles(true);
        foreach ($assignments ? ScopeAccess::rolesInScope($assignments) : [] as $role) {
            if ($role->role_type === 'KYAI') {
                return $this->kyaiDashboard($role->scopeLabel(), $agenda, $timestamp, $month, $monthEnd);
            }
        }

        $metrics = [];
        if ($assignments) {
            foreach (['Jamaah' => Jamaah::class, 'Jadwal pengajian' => JadwalPengajian::class,
                'Musyawarah' => Musyawarah::class, 'Transaksi infaq' => TransaksiInfaqJamaah::class] as $label => $class) {
                $metrics[$label] = ScopeAccess::filter($class::find(), $class::tableName())->count();
            }
        }
        return $this->render('index', compact('agenda', 'metrics'));
    }

    private function personalSchedules(Jamaah $account, string $now, string $monthEnd): array
    {
        $group = $account->kelompok;
        $village = $group?->desa;
        // Legacy schedules fall back to the mosque's territory when the agenda owner was not stored.
        $territories = ['or'];
        foreach ([
            'KELOMPOK' => [$group?->id, 'COALESCE(j.kelompok_id, j.lokasi_masjid_id)'],
            'DESA' => [$village?->id, 'COALESCE(j.desa_id, lokasi.desa_id)'],
            'DAERAH' => [$village?->daerah_id, 'COALESCE(j.daerah_id, desa_lokasi.daerah_id)'],
        ] as $level => [$id, $owner]) {
            if ($id !== null) {
                $territories[] = ['and', ['j.tingkat' => $level], ['=', new Expression($owner), $id]];
            }
        }
        $speaking = JadwalMateri::find()->select('jadwal_id')->where(['pemateri_jamaah_id' => $account->id]);
        $audience = ['or', ['j.id' => $speaking]];
        if (count($territories) > 1) {
            $generus = (new Query())->from(PresensiGenerusService::TABLE)->select('jadwal_id')->where(['jamaah_id' => $account->id]);
            $audience[] = ['and', $territories, ['or',
                ['j.jenis_agenda' => 'UMUM'],
                ['j.jenis_agenda' => 'GENERUS', 'j.id' => $generus],
            ]];
        }

        return JadwalPengajian::find()->alias('j')->with('lokasiMasjid')
            ->leftJoin(['lokasi' => Kelompok::tableName()], 'lokasi.id = j.lokasi_masjid_id')
            ->leftJoin(['desa_lokasi' => Desa::tableName()], 'desa_lokasi.id = lokasi.desa_id')
            ->where(['j.status_kegiatan' => ['PLANNED', 'ONGOING']])
            ->andWhere($audience)
            ->andWhere(['>=', 'j.waktu_selesai', $now])
            ->andWhere(['<', 'j.waktu_mulai', $monthEnd])
            ->orderBy(['j.waktu_mulai' => SORT_ASC, 'j.id' => SORT_ASC])->all();
    }

    private function kyaiDashboard(string $scope, array $agenda, string $now, DateTimeImmutable $month, string $monthEnd)
    {
        $jamaah = ScopeAccess::filter(Jamaah::find(), 'jamaah');
        $schedules = ScopeAccess::filter(JadwalPengajian::find(), 'jadwal_pengajian')
            ->andWhere(['>=', 'jadwal_pengajian.waktu_selesai', $now])
            ->andWhere(['<', 'jadwal_pengajian.waktu_mulai', $monthEnd])
            ->andWhere(['jadwal_pengajian.status_kegiatan' => ['PLANNED', 'ONGOING']]);
        $transactions = ScopeAccess::filter(TransaksiInfaqJamaah::find(), 'transaksi_infaq_jamaah')
            ->andWhere(['>=', 'tanggal_transaksi', $month->format('Y-m-d H:i:s')])
            ->andWhere(['<', 'tanggal_transaksi', $monthEnd]);

        return $this->render('kyai', [
            'scope' => $scope,
            'agenda' => $agenda,
            'metrics' => [
                'Jumlah jamaah' => $jamaah->count(),
                'Pengajian wilayah bulan ini' => $schedules->count(),
                'Undangan musyawarah bulan ini' => count($agenda['meetings']),
                'Transaksi infaq bulan ini' => $transactions->count(),
            ],
            'schedules' => $schedules->with('lokasiMasjid')->orderBy(['waktu_mulai' => SORT_ASC, 'id' => SORT_ASC])->all(),
        ]);
    }
}
