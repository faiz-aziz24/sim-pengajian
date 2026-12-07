<?php
namespace common\services;
use common\models\Jamaah;
use Yii;
use yii\db\Query;
/** Consenting adult candidates only. Treat this as self-development metrics, never coercive eligibility. */
class TaarufService
{
    public static function eligible(Jamaah $jamaah): bool
    {
        return $jamaah->is_active && $jamaah->status_jamaah === 'AKTIF' && $jamaah->status_pernikahan === 'BELUM_MENIKAH'
            && $jamaah->is_ready_taaruf && $jamaah->taaruf_consent_at && $jamaah->tanggal_lahir
            && $jamaah->tanggal_lahir <= date('Y-m-d', strtotime('-18 years')) && FotoJamaahService::hasCurrent($jamaah);
    }

    /** Reciprocal personal criteria must be satisfied; mismatches are not eligible. */
    public static function compatible($male, $female, array $maleScore, array $femaleScore)
    {
        foreach ([[$male,$female,$femaleScore],[$female,$male,$maleScore]] as $pair) {
            [$owner,$candidate,$score]=$pair;
            $rule=\common\models\KriteriaTaaruf::findOne(['jamaah_id'=>$owner->id]);
            if(!$rule)continue;
            if(!$candidate->tanggal_lahir)return false;
            $age=(int)date('Y')-(int)substr($candidate->tanggal_lahir,0,4);
            if(date('md')<substr($candidate->tanggal_lahir,5,2).substr($candidate->tanggal_lahir,8,2))$age--;
            if($age<$rule->min_usia || $age>$rule->max_usia)return false;
            if($score['score_presensi']<$rule->min_presensi_pct || $score['score_materi']<$rule->min_materi_pct)return false;
        }
        return true;
    }
    public static function candidates($desiredGender, $limit=50)
    {
        ScopeAccess::requireRole('PERNIKAHAN_TAARUF');
        if (!in_array($desiredGender,['L','P'],true)) throw new \yii\base\InvalidArgumentException('Gender tidak valid.');
        $end=date('Y-m-d');$start=date('Y-m-d',strtotime('-11 months',strtotime(date('Y-m-01'))));
        // Capped independent aggregates avoid multiplications caused by JOIN of many presensi + infaq + materi rows.
        $presence=(new Query())->select(['p.jamaah_id','total'=>'COUNT(*)','hadir'=>'SUM(p.status_kehadiran = \'HADIR\')'])
            ->from(['p'=>'presensi_jamaah'])->innerJoin(['jd'=>'jadwal_pengajian'],'jd.id=p.jadwal_id')
            ->where(['between','jd.waktu_mulai',$start.' 00:00:00',$end.' 23:59:59'])->groupBy('p.jamaah_id');
        $materi=(new Query())->select(['c.jamaah_id','tercapai'=>'SUM(LEAST(c.volume_tercapai,tm.total_volume))'])
            ->from(['c'=>'capaian_materi_individu'])->innerJoin(['tm'=>'target_materi'],'tm.id=c.target_materi_id')
            ->where(['not',['c.verified_by_jamaah_id'=>null]])->groupBy('c.jamaah_id');
        $infaq=(new Query())->select(['t.jamaah_id','periods'=>'COUNT(DISTINCT t.periode_bulan)'])
            ->from(['t'=>'transaksi_infaq_jamaah'])->innerJoin(['pos'=>'pos_infaq'],'pos.id=t.pos_infaq_id')
            ->where(['pos.jenis_pos'=>'RUTIN_BULANAN'])->andWhere(['between','t.periode_bulan',substr($start,0,7),substr($end,0,7)])->groupBy('t.jamaah_id');
        $role=ScopeAccess::currentRole();
        $totalTarget=(new Query())->select(['daerah_id','volume'=>'SUM(total_volume)'])->from('target_materi')->groupBy('daerah_id')->indexBy('daerah_id')->all();
        $query=(new Query())->select(['j.id','j.nama_lengkap','j.tanggal_lahir','j.keluarga_id','k.nama_masjid','d.daerah_id','j.is_berpenghasilan',
            'foto_id'=>'foto.id', 'foto_berkas'=>'foto.nama_berkas',
            'total_presensi'=>'COALESCE(p.total,0)','hadir'=>'COALESCE(p.hadir,0)',
            'materi'=>'COALESCE(m.tercapai,0)','months'=>'COALESCE(s.periods,0)'])
            ->from(['j'=>'jamaah'])->innerJoin(['k'=>'kelompok'],'k.id=j.kelompok_id')->innerJoin(['d'=>'desa'],'d.id=k.desa_id')
            ->innerJoin(['foto'=>'riwayat_foto_jamaah'], 'foto.jamaah_id=j.id AND foto.nama_berkas=j.foto_profil')
            ->leftJoin(['p'=>$presence],'p.jamaah_id=j.id')->leftJoin(['m'=>$materi],'m.jamaah_id=j.id')
            ->leftJoin(['s'=>$infaq],'s.jamaah_id=j.id')
            ->where(['j.jenis_kelamin'=>$desiredGender,'j.status_pernikahan'=>'BELUM_MENIKAH',
                'j.status_jamaah'=>'AKTIF','j.is_active'=>1,'j.is_ready_taaruf'=>1])
            ->andWhere(['is not','j.taaruf_consent_at',null])
            ->andWhere(['<=','j.tanggal_lahir',date('Y-m-d',strtotime('-18 years'))]);
        $groups=ScopeAccess::groupIds($role);
        if ($groups!==null) $query->andWhere(['j.kelompok_id'=>$groups]);
        $result=[];
        foreach($query->limit(500)->all() as $r) {
            if (!FotoJamaahService::available($r['foto_berkas'])) {
                continue;
            }
            $pres=$r['total_presensi'] ? min(100,round($r['hadir']/$r['total_presensi']*100,2)) : 0;
            $target=max(1,(float)($totalTarget[$r['daerah_id']]['volume']??1));
            $mat=min(100,round($r['materi']/$target*100,2));
            $shodaqoh=$r['is_berpenghasilan'] ? min(100,round($r['months']/12*100,2)) : 100;
            $r['score_presensi']=$pres;$r['score_materi']=$mat;$r['score_shodaqoh']=$shodaqoh;
            $r['composite_score']=round($pres*.35+$mat*.35+$shodaqoh*.30,2);
            unset($r['months'],$r['is_berpenghasilan'],$r['hadir'],$r['total_presensi'],$r['materi'],$r['daerah_id'],$r['foto_berkas']);
            $result[]=$r;
        }
        usort($result,static function($a,$b){return $b['composite_score']<=>$a['composite_score'];});
        return array_slice($result,0,min(100,max(1,(int)$limit)));
    }
}
