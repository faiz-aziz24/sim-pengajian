<?php
namespace common\search;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\services\ScopeAccess;
/** Generic whitelisted filter/search; callers set region policy explicitly. */
class BaseSearch extends Model
{
    public $modelClass;
    public $q;
    public function rules() { return [['q','string','max'=>150]]; }
    public function search($params, $regionAware = true) {
        $class=$this->modelClass; $query=$class::find();
        if ($regionAware) { ScopeAccess::filter($query,$class::tableName()); }
        $this->load($params);
        if ($this->validate() && $this->q !== null && $this->q !== '') {
            $schema=$class::getTableSchema();
            $parts=[];
            foreach (['nama_lengkap','judul_musyawarah','judul_materi','judul_kegiatan','nama_pos','kode_pos','nama_kelompok'] as $field) {
                if (isset($schema->columns[$field])) $parts[]=['like',$class::tableName().'.'.$field,$this->q];
            }
            if ($parts) $query->andWhere(array_merge(['or'],$parts));
        }
        return new ActiveDataProvider(['query'=>$query,'pagination'=>['pageSize'=>20], 'sort'=>['defaultOrder'=>['id'=>SORT_DESC]]]);
    }
}
