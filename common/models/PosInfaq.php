<?php
namespace common\models;

use yii\base\InvalidConfigException;

/** Model for `pos_infaq`. Generated from the v14 schema, not editable by Gii. */
class PosInfaq extends BaseModel
{
    private const CODE_PREFIXES = ['KELOMPOK' => 'KLP', 'DESA' => 'DS', 'DAERAH' => 'DRH', 'PUSAT' => 'PST'];

    public static function tableName() { return 'pos_infaq'; }
    public function rules() { return [
            [['nama_pos', 'jenis_pos', 'tingkat_penerima'], 'required'],
            ['daerah_id', 'required', 'when' => static fn (self $pos) => $pos->isNewRecord || $pos->getOldAttribute('daerah_id') !== null],
            [['daerah_id', 'desa_id', 'kelompok_id', 'is_active'], 'integer'],
            ['daerah_id', 'exist', 'targetClass' => Daerah::class, 'targetAttribute' => 'id'],
            [['nama_pos'], 'string', 'max' => 150],
            [['jenis_pos'], 'in', 'range' => ['RUTIN_BULANAN','INSIDENTAL_PROGRAM']],
            [['tingkat_penerima'], 'in', 'range' => array_keys(self::CODE_PREFIXES)],
            [['created_at'], 'safe'],
            [['deskripsi'], 'string']
    ]; }
    public function attributeLabels() { return ['id' => 'Id', 'kode_pos' => 'Kode Pos', 'nama_pos' => 'Nama Pos', 'jenis_pos' => 'Jenis Pos', 'tingkat_penerima' => 'Tingkat Penerima Akhir', 'daerah_id' => 'Daerah', 'desa_id' => 'Desa Id', 'kelompok_id' => 'Kelompok Id', 'deskripsi' => 'Deskripsi', 'is_active' => 'Is Active', 'created_at' => 'Created At']; }
    public function getDaerah() { return $this->hasOne(Daerah::class, ['id' => 'daerah_id']); }
    public function getDesa() { return $this->hasOne(Desa::class, ['id' => 'desa_id']); }
    public function getKelompok() { return $this->hasOne(Kelompok::class, ['id' => 'kelompok_id']); }

    public function hasLegacyScope(): bool
    {
        return $this->desa_id !== null || $this->kelompok_id !== null;
    }

    public static function findForUpdate($id): ?self
    {
        if ((!is_int($id) && !is_string($id)) || !preg_match('/^[1-9][0-9]{0,18}$/D', (string) $id)) {
            return null;
        }
        return self::findBySql('SELECT * FROM {{pos_infaq}} WHERE id = :id FOR UPDATE', [':id' => $id])->one();
    }

    public function transactions()
    {
        return [self::SCENARIO_DEFAULT => self::OP_INSERT | self::OP_UPDATE];
    }

    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }
        if ($insert) {
            if (!$this->daerah_id) {
                $this->addError('daerah_id', 'Daerah wajib dipilih.');
                return false;
            }
            $this->desa_id = $this->kelompok_id = null;
            $this->kode_pos = $this->nextCode();
            return true;
        }

        $current = self::findForUpdate($this->getOldPrimaryKey());
        if (!$current) {
            $this->addError('id', 'Pos infaq tidak ditemukan.');
            return false;
        }
        $levelChanged = $this->isAttributeChanged('tingkat_penerima', false)
            && $this->tingkat_penerima !== $current->tingkat_penerima;
        $areaChanged = $this->isAttributeChanged('daerah_id', false)
            && (string) $this->daerah_id !== (string) $current->daerah_id;
        if ($areaChanged && $current->hasLegacyScope()) {
            $this->addError('daerah_id', 'Cakupan pos lama yang terikat ke Desa atau Kelompok tetap mengikuti wilayah semula.');
            return false;
        }
        // Receipt and expense writers use the same row lock before committing finance records.
        if ($levelChanged || $areaChanged) {
            $condition = ['pos_infaq_id' => $current->id];
            if (TransaksiInfaqJamaah::find()->where($condition)->exists() || PengeluaranInfaq::find()->where($condition)->exists()
                || (new \yii\db\Query())->from('program_infaq')->where(['or', $condition, ['pos_pembulatan_id' => $current->id]])->exists()) {
                $this->addError($levelChanged ? 'tingkat_penerima' : 'daerah_id',
                    'Daerah dan tingkat penerima akhir dikunci setelah pos digunakan untuk transaksi.');
                return false;
            }
        }

        $this->desa_id = $current->desa_id;
        $this->kelompok_id = $current->kelompok_id;
        $this->kode_pos = $levelChanged ? $this->nextCode() : $current->kode_pos;
        return true;
    }

    private function nextCode(): string
    {
        $db = self::getDb();
        $prefix = self::CODE_PREFIXES[$this->tingkat_penerima];
        $params = [':level' => $this->tingkat_penerima];
        do {
            $updated = $db->createCommand('UPDATE {{pos_infaq_sequence}} SET nomor_terakhir = nomor_terakhir + 1
                WHERE tingkat_penerima = :level', $params)->execute();
            if ($updated !== 1) {
                throw new InvalidConfigException('Urutan kode Pos Infaq belum tersedia. Jalankan migrasi basis data.');
            }
            $number = $db->createCommand('SELECT nomor_terakhir FROM {{pos_infaq_sequence}} WHERE tingkat_penerima = :level',
                $params)->queryScalar();
            $code = $prefix . '-' . str_pad((string) $number, 3, '0', STR_PAD_LEFT);
        } while (self::find()->where(['kode_pos' => $code])->exists());

        return $code;
    }
}
