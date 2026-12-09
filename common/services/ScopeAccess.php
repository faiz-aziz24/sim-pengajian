<?php
namespace common\services;

use Yii;
use yii\db\Query;
use yii\db\ActiveQuery;
use yii\web\ForbiddenHttpException;
use common\models\OperatorRoles;

/** Server-authoritative, fail-closed role + territorial data authorization. */
class ScopeAccess
{
    public static function assignedRoles(bool $allowEmpty = false): array
    {
        if (!Yii::$app->has('user') || Yii::$app->user->isGuest) {
            throw new ForbiddenHttpException('Harap login.');
        }
        $roles = OperatorRoles::find()->where(['jamaah_id' => Yii::$app->user->id])->orderBy(['id' => SORT_ASC])->all();
        $roles = array_values(array_filter($roles, static fn (OperatorRoles $role) => $role->scopeKey() !== null));
        if (!$roles && !$allowEmpty) {
            throw new ForbiddenHttpException('Akun belum memiliki peran operator.');
        }
        return $roles;
    }

    public static function rolesInScope(?array $roles = null): array
    {
        $roles ??= self::assignedRoles();
        $selected = Yii::$app->has('session') ? Yii::$app->session->get('active_role_id') : null;
        $scope = $roles[0]->scopeKey();
        foreach ($roles as $role) {
            if ((string) $role->id === (string) $selected) {
                $scope = $role->scopeKey();
                break;
            }
        }
        return array_values(array_filter($roles, static fn (OperatorRoles $role) => $role->scopeKey() === $scope));
    }

    public static function currentRole(): OperatorRoles
    {
        $roles = self::rolesInScope();
        foreach ($roles as $role) {
            if ($role->role_type === 'SUPERADMIN') {
                return $role;
            }
        }
        return $roles[0];
    }
    public static function requireRole($allowed)
    {
        $roles = self::rolesInScope();
        foreach ($roles as $role) {
            if ($role->role_type === 'SUPERADMIN') {
                return $role;
            }
        }
        foreach ($roles as $role) {
            if (in_array($role->role_type, (array) $allowed, true)) {
                return $role;
            }
        }
        throw new ForbiddenHttpException('Akun tidak memiliki izin untuk modul ini pada cakupan aktif.');
    }
    public static function selectRole($roleId)
    {
        $role=OperatorRoles::findOne(['id'=>(int)$roleId, 'jamaah_id'=>Yii::$app->user->id]);
        if (!$role || $role->scopeKey() === null) throw new ForbiddenHttpException('Peran tidak valid.');
        Yii::$app->session->set('active_role_id',$role->id);
        return $role;
    }
    public static function groupIds($role)
    {
        if ($role->role_type==='SUPERADMIN' && $role->scope_level==='GLOBAL') return null;
        if ($role->scope_level==='KELOMPOK') return [(int)$role->kelompok_id];
        $q=(new Query())->select('k.id')->from(['k'=>'kelompok'])->innerJoin(['d'=>'desa'],'d.id=k.desa_id');
        if ($role->scope_level==='DESA') $q->andWhere(['k.desa_id'=>$role->desa_id]);
        elseif ($role->scope_level==='DAERAH') $q->andWhere(['d.daerah_id'=>$role->daerah_id]);
        else throw new ForbiddenHttpException('Scope tidak dikenali.');
        return $q;
    }
    /** Resolve a table to territorial membership by an id-subquery; no client-supplied region trusted. */
    public static function filter(ActiveQuery $query, $table)
    {
        $role=static::currentRole();
        if ($role->role_type === 'SUPERADMIN' && $role->scope_level==='GLOBAL') return $query;
        $ids=static::groupIds($role);
        $j=(new Query())->select('id')->from('jamaah')->where(['kelompok_id'=>$ids]);
        $jad=(new Query())->select('id')->from('jadwal_pengajian')->where(['lokasi_masjid_id'=>$ids]);
        $mus=(new Query())->select('id')->from('musyawarah')->where(['kelompok_id'=>$ids]);
        $cashField=TerritoryDirectory::FIELDS[$role->scope_level];
        $receiptScope=['or', ['sumber'=>'SODAQOH','jamaah_id'=>$j], ['asal_'.$cashField=>$role->$cashField]];
        $tj=(new Query())->select('id')->from('transaksi_infaq_jamaah')->where($receiptScope);
        $reg=(new Query())->select('id')->from('desa')->where(['id'=>(new Query())->select('desa_id')->from('kelompok')->where(['id'=>$ids])]);
        $da=(new Query())->select('daerah_id')->from('desa')->where(['id'=>$reg]);
        $territory=['or',['kelompok_id'=>$ids],['desa_id'=>$reg],['daerah_id'=>$da]];
        // Every query is qualified to the explicitly known base table: unrecognized tables are denied.
        switch ($table) {
            case 'daerah': $cond=['id'=>$da];break;
            case 'desa': $cond=['id'=>$reg];break;
            case 'kelompok': $cond=['id'=>$ids];break;
            case 'keluarga':$cond=['id'=>(new Query())->select('keluarga_id')->from('jamaah')->where(['kelompok_id'=>$ids])];break;
            case 'jamaah':$cond=['kelompok_id'=>$ids];break;
            case 'operator_roles':$cond=['jamaah_id'=>$j];break;
            case 'penceramah':case 'histori_mutasi_jamaah':case 'kriteria_taaruf':case 'notification_log':case 'capaian_materi_individu':$cond=['jamaah_id'=>$j];break;
            case 'transaksi_infaq_jamaah':$cond=$receiptScope;break;
            case 'musyawarah':case 'pos_infaq':case 'pengeluaran_infaq':$cond=$territory;break;
            case 'peserta_musyawarah':case 'notulensi_musyawarah':$cond=['musyawarah_id'=>$mus];break;
            case 'penyaluran_infaq_berjenjang':$cond=['transaksi_infaq_id'=>$tj];break;
            case 'target_materi':$cond=['daerah_id'=>$da];break;
            case 'jadwal_pengajian':$cond=['or',['lokasi_masjid_id'=>$ids],['kelompok_id'=>$ids],['desa_id'=>$reg],['daerah_id'=>$da]];break;
            case 'realisasi_materi':case 'presensi_jamaah':case 'infaq_pengajian':$cond=['jadwal_id'=>$jad];break;
            case 'proses_taaruf':$cond=['pria_jamaah_id'=>$j];break;
            case 'audit_log': throw new ForbiddenHttpException('Audit lengkap hanya untuk superadmin global.');
            default: throw new ForbiddenHttpException('Tabel belum memiliki kebijakan scope.');
        }
        return $query->andWhere(self::qualify($table,$cond));
    }
    /** Qualify only identifier keys, not nested subqueries. */
    private static function qualify($table,$cond)
    {
        if (!is_array($cond)) return $cond;
        if (array_key_exists(0,$cond) && in_array($cond[0],['or','and','not'],true)) {
            $result=[$cond[0]];
            for($i=1;$i<count($cond);$i++) $result[]=self::qualify($table,$cond[$i]);
            return $result;
        }
        $result=[];
        foreach($cond as $key=>$value) $result[is_string($key) && strpos($key,'.')===false ? $table.'.'.$key : $key]=$value;
        return $result;
    }
    public static function requireRecord($model)
    {
        if (!$model) throw new \yii\web\NotFoundHttpException('Data tidak ditemukan.');
        $class=get_class($model);
        $query=$class::find()->where([$class::tableName().'.id'=>$model->id]);
        self::filter($query,$class::tableName());
        if (!$query->exists()) throw new ForbiddenHttpException('Data di luar cakupan wilayah peran aktif.');
        return $model;
    }
    public static function requireJamaah($id)
    {
        return static::requireRecord(\common\models\Jamaah::findOne((int)$id));
    }
    /** Check that scope/ownership fields on new direct-territory records are in active role scope. */
    public static function requireTerritory($kelompokId=null,$desaId=null,$daerahId=null)
    {
        $role=self::currentRole();
        $groups=self::groupIds($role);
        if(!$kelompokId && !$desaId && !$daerahId)
            throw new ForbiddenHttpException('Pemilik wilayah wajib ditentukan.');
        if($role->role_type!=='SUPERADMIN' || $role->scope_level!=='GLOBAL') {
            if ($kelompokId && !(new Query())->from('kelompok')->where(['id'=>$kelompokId])->andWhere(['id'=>$groups])->exists())
                throw new ForbiddenHttpException('Kelompok di luar wewenang.');
            if ($desaId && !(new Query())->from('kelompok')->where(['desa_id'=>$desaId])->andWhere(['id'=>$groups])->exists())
                throw new ForbiddenHttpException('Desa di luar wewenang.');
            if ($daerahId && !(new Query())->from(['k'=>'kelompok'])->innerJoin(['d'=>'desa'],'d.id=k.desa_id')->where(['d.daerah_id'=>$daerahId])->andWhere(['k.id'=>$groups])->exists())
                throw new ForbiddenHttpException('Daerah di luar wewenang.');
        }
        if ($kelompokId && $desaId && !(new Query())->from('kelompok')->where(['id'=>$kelompokId,'desa_id'=>$desaId])->exists())
            throw new ForbiddenHttpException('Kelompok bukan bagian dari Desa tersebut.');
        if ($desaId && $daerahId && !(new Query())->from('desa')->where(['id'=>$desaId,'daerah_id'=>$daerahId])->exists())
            throw new ForbiddenHttpException('Desa bukan bagian dari Daerah tersebut.');
        if ($kelompokId && $daerahId && !(new Query())->from('kelompok k')->innerJoin('desa d','d.id=k.desa_id')->where(['k.id'=>$kelompokId,'d.daerah_id'=>$daerahId])->exists())
            throw new ForbiddenHttpException('Kelompok bukan bagian dari Daerah tersebut.');
    }
    /** Require the territorial owner appropriate to an entity's hierarchy level. */
    public static function requireLevel($level,$kelompokId=null,$desaId=null,$daerahId=null)
    {
        if($level==='KELOMPOK' && (!$kelompokId || $desaId || $daerahId))
            throw new ForbiddenHttpException('Pada tingkat KELOMPOK hanya isi kelompok_id.');
        if($level==='DESA' && (!$desaId || $kelompokId || $daerahId))
            throw new ForbiddenHttpException('Pada tingkat DESA hanya isi desa_id.');
        if($level==='DAERAH' && (!$daerahId || $kelompokId || $desaId))
            throw new ForbiddenHttpException('Pada tingkat DAERAH hanya isi daerah_id.');
        if(!in_array($level,['KELOMPOK','DESA','DAERAH'],true))
            throw new ForbiddenHttpException('Tingkat wilayah tidak valid.');
        self::requireTerritory($kelompokId,$desaId,$daerahId);
    }
}
