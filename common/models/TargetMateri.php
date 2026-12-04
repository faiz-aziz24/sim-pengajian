<?php
namespace common\models;

/** Model for `target_materi`. Generated from the v14 schema, not editable by Gii. */
class TargetMateri extends BaseModel
{
    public static function tableName() { return 'target_materi'; }
    public function rules() { return [
            [['daerah_id', 'kategori', 'judul_materi', 'satuan_target', 'total_volume'], 'required'],
            [['daerah_id', 'total_volume'], 'integer'],
            [['judul_materi'], 'string', 'max' => 150],
            [['kategori'], 'in', 'range' => ['ALQURAN','HADITS','FIQIH','AKHLAK','LAINNYA']],
            [['satuan_target'], 'in', 'range' => ['AYAT','HALAMAN','BAB','HADITS']],
            [['target_deadline', 'created_at'], 'safe'],
            [['deskripsi'], 'string']
    ]; }
    public function attributeLabels() { return ['id' => 'Id', 'daerah_id' => 'Daerah Id', 'kategori' => 'Kategori', 'judul_materi' => 'Judul Materi', 'deskripsi' => 'Deskripsi', 'satuan_target' => 'Satuan Target', 'total_volume' => 'Total Volume', 'target_deadline' => 'Target Deadline', 'created_at' => 'Created At']; }
    public function getDaerah() { return $this->hasOne(Daerah::class, ['id' => 'daerah_id']); }


}
