<?php
namespace common\services;
use Yii;
use yii\base\UserException;
use common\models\{BaseModel, Desa, Kelompok, OperatorRoles, TransaksiInfaqJamaah, PenyaluranInfaqBerjenjang, PosInfaq, PengeluaranInfaq};
use yii\db\ActiveQuery;
use yii\validators\DateValidator;
use yii\web\{ForbiddenHttpException, NotFoundHttpException};

class InfaqRoutingService
{
    private static function money($amount) {
        if (!is_scalar($amount) || !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D',(string)$amount) || (float)$amount<=0) throw new UserException('Nominal harus positif, maksimal 2 digit desimal.');
        return number_format((float)$amount,2,'.','');
    }
    public static function receive($jamaahId,$posId,$amount,$period=null,$note=null,$reference=null)
    {
        self::requireReceiptOperator();
        if (!TerritoryDirectory::isId($posId)) {
            throw new UserException('Pilih Pos Infaq.');
        }
        if ($reference !== null && $reference !== '' && (!is_string($reference) || !preg_match('/^[A-Za-z0-9_-]{8,64}$/D', $reference))) {
            throw new UserException('Referensi transaksi tidak valid.');
        }
        return Yii::$app->db->transaction(function () use ($jamaahId, $posId, $amount, $period, $note, $reference) {
            $pos = ScopeAccess::requireRecord(PosInfaq::findForUpdate($posId));
            if ($reference && ($existing = TransaksiInfaqJamaah::findOne(['client_reference' => $reference]))) {
                return ScopeAccess::requireRecord($existing);
            }
            $receipt = new TransaksiInfaqJamaah([
                'client_reference' => $reference ?: null,
                'tanggal_transaksi' => date('Y-m-d H:i:s'),
                'dicatat_by_jamaah_id' => Yii::$app->user->id,
            ]);
            self::fillReceipt($receipt, $pos, $jamaahId, $amount, $period, $note);
            self::save($receipt);
            self::syncPendingRoute($receipt, $pos);
            return $receipt;
        });
    }

    public static function canRecord(OperatorRoles $role): bool
    {
        return in_array($role->scope_level, ['KELOMPOK', 'GLOBAL'], true);
    }

    private static function requireReceiptOperator(): void
    {
        if (!self::canRecord(ScopeAccess::requireRole('KEUANGAN'))) {
            throw new ForbiddenHttpException('Penerimaan sodaqoh dicatat oleh operator Kelompok.');
        }
    }

    public static function updateReceipt($id, array $data): void
    {
        self::requireReceiptOperator();
        self::changeRecord(TransaksiInfaqJamaah::class, $id, $data['pos_infaq_id'] ?? null,
            function (TransaksiInfaqJamaah $receipt, ?PosInfaq $pos) use ($data) {
                $oldGroup = $receipt->jamaah->kelompok_id;
                $oldPos = $receipt->pos_infaq_id;
                $oldAmount = (float) $receipt->nominal;
                self::fillReceipt($receipt, $pos, $data['jamaah_id'] ?? null, $data['nominal'] ?? null,
                    $data['periode_bulan'] ?? null, $data['keterangan'] ?? null);

                $changed = $receipt->isAttributeChanged('jamaah_id', false)
                    || $receipt->isAttributeChanged('pos_infaq_id', false) || $receipt->isAttributeChanged('nominal', false);
                if ($changed) {
                    self::requirePendingReceipt($receipt);
                    $sameCash = (string) $oldPos === (string) $receipt->pos_infaq_id
                        && (string) $oldGroup === (string) $receipt->jamaah->kelompok_id;
                    self::requireAvailableCash($oldPos, 'KELOMPOK', $oldGroup,
                        $oldAmount - ($sameCash ? (float) $receipt->nominal : 0));
                }
                self::save($receipt);
                if ($changed) {
                    self::syncPendingRoute($receipt, $pos);
                }
            });
    }

    public static function deleteReceipt($id): void
    {
        self::requireReceiptOperator();
        self::changeRecord(TransaksiInfaqJamaah::class, $id, null, function (TransaksiInfaqJamaah $receipt) {
            self::requirePendingReceipt($receipt);
            self::requireAvailableCash($receipt->pos_infaq_id, 'KELOMPOK', $receipt->jamaah->kelompok_id, (float) $receipt->nominal);
            self::delete($receipt);
        });
    }

    private static function fillReceipt(TransaksiInfaqJamaah $receipt, ?PosInfaq $pos, $jamaahId, $amount, $period, $note): void
    {
        if (!$pos || !TerritoryDirectory::isId($jamaahId)) {
            throw new UserException('Pilih Jamaah dan Pos Infaq.');
        }
        if ($period !== null && $period !== '' && (!is_string($period) || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $period))) {
            throw new UserException('Periode tidak valid.');
        }
        $jamaah = ScopeAccess::requireJamaah($jamaahId);
        $posChanged = (string) $receipt->pos_infaq_id !== (string) $pos->id;
        if ($posChanged && !$pos->is_active) {
            throw new UserException('Pos tidak aktif.');
        }
        if (($posChanged || (string) $receipt->jamaah_id !== (string) $jamaah->id) && $pos->daerah_id !== null
            && !$pos->hasLegacyScope() && (string) $pos->daerah_id !== (string) $jamaah->kelompok?->desa?->daerah_id) {
            throw new UserException('Pos infaq harus sesuai Daerah jamaah.');
        }
        $receipt->setAttributes([
            'jamaah_id' => $jamaah->id, 'pos_infaq_id' => $pos->id, 'nominal' => self::money($amount),
            'periode_bulan' => $period ?: null, 'keterangan' => $note === '' ? null : $note,
        ]);
        $receipt->populateRelation('jamaah', $jamaah);
    }

    private static function requirePendingReceipt(TransaksiInfaqJamaah $receipt): void
    {
        if (self::hasHandover($receipt->id)) {
            throw new UserException('Dana sudah diserahkan. Hanya periode dan keterangan yang dapat diubah.');
        }
    }

    public static function hasHandover($receiptId): bool
    {
        return PenyaluranInfaqBerjenjang::find()->where(['transaksi_infaq_id' => $receiptId])
            ->andWhere(['or', ['<>', 'status_penyaluran', 'PENDING'], ['status_penyaluran' => null]])->exists();
    }

    private static function syncPendingRoute(TransaksiInfaqJamaah $receipt, PosInfaq $pos): void
    {
        $route = PenyaluranInfaqBerjenjang::findOne(['transaksi_infaq_id' => $receipt->id, 'status_penyaluran' => 'PENDING']);
        if ($pos->tingkat_penerima === 'KELOMPOK') {
            if ($route) {
                self::delete($route);
            }
            return;
        }
        $route ??= new PenyaluranInfaqBerjenjang([
            'transaksi_infaq_id' => $receipt->id, 'tingkat_asal' => 'KELOMPOK',
            'tingkat_tujuan' => 'DESA', 'status_penyaluran' => 'PENDING',
        ]);
        $route->nominal = $receipt->nominal;
        self::save($route);
    }
    /** Acknowledgement of a handover and creation of one next hop if final recipient differs. */
    public static function handover($id,$receive=false)
    {
        $role = ScopeAccess::requireRole('KEUANGAN');
        $pre = TerritoryDirectory::isId($id) ? PenyaluranInfaqBerjenjang::findOne($id) : null;
        $posId = $pre?->transaksiInfaq?->pos_infaq_id;
        if ($posId === null) {
            throw new NotFoundHttpException('Penyaluran tidak ditemukan.');
        }
        $tx=Yii::$app->db->beginTransaction();
        try {
            $pos = PosInfaq::findForUpdate($posId);
            $route = ScopeAccess::requireRecord(PenyaluranInfaqBerjenjang::findBySql(
                'SELECT * FROM {{penyaluran_infaq_berjenjang}} WHERE id = :id FOR UPDATE', [':id' => $id]
            )->one());
            if (!$pos || (string) $route->transaksiInfaq->pos_infaq_id !== (string) $posId) {
                throw new UserException('Pos transaksi telah berubah. Muat ulang daftar penyaluran.');
            }
            $requiredLevel=$receive ? $route->tingkat_tujuan : $route->tingkat_asal;
            if($requiredLevel==='PUSAT')$requiredLevel='DAERAH';
            if($role->scope_level!=='GLOBAL' && $role->scope_level!==$requiredLevel)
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
                $goal=$pos->tingkat_penerima;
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
    public const CASH_LEVELS = ['KELOMPOK' => 'Kelompok', 'DESA' => 'Desa', 'DAERAH' => 'Daerah', 'PUSAT' => 'Pusat'];

    public static function expenseAreas(OperatorRoles $role, ?PengeluaranInfaq $existing = null): array
    {
        if ($role->scope_level === 'GLOBAL') {
            $kelompok = Yii::$app->user->identity->kelompok;
            $desa = $kelompok?->desa;
            $areas = ['KELOMPOK' => $kelompok, 'DESA' => $desa, 'DAERAH' => $desa?->daerah, 'PUSAT' => null];
            if ($existing && $existing->tingkat_wilayah !== 'PUSAT') {
                // Keep the recorded area when an administrator edits an earlier expense.
                $areas[$existing->tingkat_wilayah] = $existing->{strtolower($existing->tingkat_wilayah)};
            }
        } else {
            $areas = [$role->scope_level => $role->{strtolower($role->scope_level)}];
        }
        return array_filter($areas, static fn ($area, $level) => $area !== null || $level === 'PUSAT', ARRAY_FILTER_USE_BOTH);
    }

    public static function expenseAccess(OperatorRoles $role): array
    {
        if ($role->scope_level === 'GLOBAL') {
            return [];
        }
        $field = TerritoryDirectory::FIELDS[$role->scope_level];
        return ['pengeluaran_infaq.tingkat_wilayah' => $role->scope_level, 'pengeluaran_infaq.' . $field => $role->$field];
    }

    public static function expensePositions(string $level, ?BaseModel $area): ActiveQuery
    {
        $query = PosInfaq::find()->where(['tingkat_penerima' => $level]);
        if ($level === 'PUSAT') {
            return $query;
        }

        $desa = match ($level) {
            'KELOMPOK' => $area->desa_id,
            'DESA' => $area->id,
            'DAERAH' => Desa::find()->select('id')->where(['daerah_id' => $area->id]),
        };
        $kelompok = $level === 'KELOMPOK' ? $area->id : Kelompok::find()->select('id')->where(['desa_id' => $desa]);
        $daerah = match ($level) {
            'KELOMPOK' => $area->desa->daerah_id,
            'DESA' => $area->daerah_id,
            'DAERAH' => $area->id,
        };
        return $query->andWhere(['or', ['kelompok_id' => $kelompok], ['desa_id' => $desa], ['daerah_id' => $daerah]]);
    }

    public static function expense(array $data, $receiptPath): PengeluaranInfaq
    {
        $role = ScopeAccess::requireRole('KEUANGAN');
        if (!TerritoryDirectory::isId($data['pos_infaq_id'] ?? null)) {
            throw new UserException('Pilih Pos Infaq.');
        }
        return Yii::$app->db->transaction(function () use ($data, $receiptPath, $role) {
            $pos = ScopeAccess::requireRecord(PosInfaq::findForUpdate($data['pos_infaq_id'] ?? null));
            $expense = new PengeluaranInfaq(['dicatat_by_jamaah_id' => Yii::$app->user->id]);
            self::saveExpense($expense, $pos, $role, $data, $receiptPath);
            return $expense;
        });
    }

    public static function updateExpense($id, array $data, ?string $receiptPath): void
    {
        $role = ScopeAccess::requireRole('KEUANGAN');
        self::changeRecord(PengeluaranInfaq::class, $id, $data['pos_infaq_id'] ?? '',
            function (PengeluaranInfaq $expense, ?PosInfaq $pos) use ($data, $receiptPath, $role) {
                self::requireExpenseAccess($expense, $role);
                self::saveExpense($expense, $pos, $role, $data, $receiptPath);
            });
    }

    public static function deleteExpense($id): void
    {
        $role = ScopeAccess::requireRole('KEUANGAN');
        self::changeRecord(PengeluaranInfaq::class, $id, null, function (PengeluaranInfaq $expense) use ($role) {
            self::requireExpenseAccess($expense, $role);
            self::delete($expense);
        });
    }

    private static function requireExpenseAccess(PengeluaranInfaq $expense, OperatorRoles $role): void
    {
        if ($role->scope_level !== 'GLOBAL') {
            $field = TerritoryDirectory::FIELDS[$role->scope_level];
            if ($expense->tingkat_wilayah !== $role->scope_level || (string) $expense->$field !== (string) $role->$field) {
                throw new ForbiddenHttpException('Pengeluaran di luar kas yang ditugaskan.');
            }
        }
    }

    private static function saveExpense(PengeluaranInfaq $expense, ?PosInfaq $pos, OperatorRoles $role, array $data, ?string $receiptPath): void
    {
        if (!$pos) {
            throw new UserException('Pilih Pos Infaq.');
        }
        $posChanged = (string) $expense->pos_infaq_id !== (string) $pos->id;
        if ($posChanged && !$pos->is_active) {
            throw new UserException('Pos tidak aktif.');
        }
        $existing = $expense->isNewRecord ? null : $expense;
        $areas = self::expenseAreas($role, $existing);
        $level = $data['tingkat_wilayah'] ?? $existing?->tingkat_wilayah ?? $role->scope_level;
        if (!is_string($level) || !array_key_exists($level, $areas)) {
            throw new UserException('Pilih tingkat kas sesuai cakupan akun.');
        }
        $owner = $areas[$level];
        $area = $owner?->id;
        $field = TerritoryDirectory::FIELDS[$level] ?? null;
        $sameCash = !$posChanged && $expense->tingkat_wilayah === $level
            && ($field === null || (string) $expense->$field === (string) $area);

        $receiptPath ??= $expense->bukti_nota_path;
        if ($expense->isNewRecord && !$receiptPath) {
            throw new UserException('Bukti nota wajib diunggah.');
        }
        $date = $data['tanggal_pengeluaran'] ?? null;
        if (!is_string($date) || !(new DateValidator(['format' => 'php:Y-m-d']))->validate($date)) {
            throw new UserException('Tanggal pengeluaran tidak valid.');
        }
        $amount = self::money($data['nominal'] ?? null);
        if ((!$sameCash || (float) $amount > (float) $expense->nominal)
            && !self::expensePositions($level, $owner)->andWhere(['id' => $pos->id])->exists()) {
            throw new UserException('Pilih Pos Infaq yang sesuai dengan tingkat dan wilayah kas.');
        }
        self::requireAvailableCash($pos->id, $level, $area, (float) $amount - ($sameCash ? (float) $expense->nominal : 0));
        $expense->setAttributes([
            'pos_infaq_id' => $pos->id, 'tingkat_wilayah' => $level, 'nominal' => $amount,
            'kategori_pengeluaran' => $data['kategori_pengeluaran'] ?? null,
            'judul_pengeluaran' => $data['judul_pengeluaran'] ?? null,
            'rincian_penggunaan' => $data['rincian_penggunaan'] ?? null, 'tanggal_pengeluaran' => $date,
            'bukti_nota_path' => $receiptPath,
        ] + ($sameCash ? [] : array_fill_keys(array_values(TerritoryDirectory::FIELDS), null)));
        if ($field !== null) {
            $expense->$field = $area;
        }
        self::save($expense);
    }

    private static function requireAvailableCash($pos, string $level, $area, float $amount): void
    {
        if ($amount > 0 && round($amount, 2) > self::balance($pos, $level, $area)) {
            throw new UserException('Saldo kas tidak mencukupi untuk perubahan ini.');
        }
    }

    private static function changeRecord(string $class, $id, $newPosId, callable $change): void
    {
        $record = TerritoryDirectory::isId($id) ? $class::findOne($id) : null;
        if (!$record) {
            throw new NotFoundHttpException('Transaksi tidak ditemukan.');
        }
        if ($newPosId !== null && !TerritoryDirectory::isId($newPosId)) {
            throw new UserException('Pilih Pos Infaq.');
        }
        $oldPosId = $record->pos_infaq_id;
        Yii::$app->db->transaction(function () use ($class, $id, $oldPosId, $newPosId, $change) {
            // Serialize against handovers and other balance changes, locking both positions in ID order.
            $ids = array_unique(array_filter([$oldPosId, $newPosId]));
            sort($ids, SORT_REGULAR);
            $positions = [];
            foreach ($ids as $posId) {
                $positions[$posId] = PosInfaq::findForUpdate($posId);
            }
            $table = $class::tableName();
            $record = $class::findBySql(
                'SELECT * FROM {{' . $table . '}} WHERE id = :id FOR UPDATE', [':id' => $id]
            )->one();
            if (!$record) {
                throw new NotFoundHttpException('Transaksi tidak ditemukan.');
            }
            if ($record instanceof TransaksiInfaqJamaah) {
                ScopeAccess::requireRecord($record);
            }
            if ((string) $record->pos_infaq_id !== (string) $oldPosId) {
                throw new UserException('Transaksi baru saja diubah. Muat ulang halaman sebelum melanjutkan.');
            }
            $pos = $newPosId === null ? null : $positions[$newPosId];
            if ($newPosId !== null && ($record instanceof TransaksiInfaqJamaah || (string) $newPosId !== (string) $oldPosId)) {
                ScopeAccess::requireRecord($pos);
            }
            $change($record, $pos);
        });
    }

    private static function save(\common\models\BaseModel $record): void
    {
        if (!$record->save()) {
            throw new UserException(implode(' ', $record->getFirstErrors()));
        }
    }

    private static function delete(\common\models\BaseModel $record): void
    {
        if (!$record->delete()) {
            throw new UserException('Transaksi tidak dapat dihapus.');
        }
    }
}
