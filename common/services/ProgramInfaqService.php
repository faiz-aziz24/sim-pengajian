<?php

namespace common\services;

use common\models\{JadwalMateri, JadwalPengajian, OperatorRoles, PosInfaq, TransaksiInfaqJamaah};
use Yii;
use yii\base\UserException;
use yii\db\{Expression, Query, Transaction};
use yii\validators\DateValidator;
use yii\web\{ForbiddenHttpException, NotFoundHttpException};

final class ProgramInfaqService
{
    public const GROUPS = [
        0 => 'Tidak berpenghasilan', 1 => 'Sampai Rp10 juta', 2 => 'Di atas Rp10–25 juta',
        3 => 'Di atas Rp25–40 juta', 4 => 'Di atas Rp40–50 juta', 5 => 'Di atas Rp50 juta',
    ];
    public const CATEGORIES = ['AGNIA' => 'Agnia', 'ASN' => 'ASN', 'UMUM' => 'Umum'];
    public const SCHEMES = [
        'BOBOT' => 'Target per Kelompok, dibagi menurut golongan',
        'TETAP' => 'Nominal tetap per jamaah',
        'GOLONGAN' => 'Nominal per golongan penghasilan',
        'KATEGORI' => 'Nominal per kategori jamaah',
        'IR' => 'Nominal IR terakhir tiap jamaah',
        'SUKARELA' => 'Infaq sukarela',
    ];
    public const PAYMENT_TYPES = [
        'BAYAR' => 'Bayar tagihan', 'SUKARELA' => 'Infaq sukarela',
        'BANTUAN' => 'Tambah dana bantuan', 'ALOKASI' => 'Pakai saldo bantuan',
    ];

    public static function rupiah($value, bool $allowZero = false): int
    {
        if ((!is_string($value) && !is_int($value)) || !preg_match('/^[0-9]{1,10}$/D', (string) $value)
            || (!$allowZero && (int) $value === 0)) {
            throw new UserException('Isi nominal rupiah dengan angka bulat yang valid.');
        }
        return (int) $value;
    }

    public static function latestIr($jamaahId): ?array
    {
        $row = (new Query())->from('ir_jamaah')->where(['jamaah_id' => $jamaahId])
            ->andWhere(['<=', 'berlaku', date('Y-m-d')])->orderBy(['berlaku' => SORT_DESC, 'id' => SORT_DESC])->one();
        return $row ?: null;
    }

    public static function saveIr($jamaahId, array $input): void
    {
        $group = self::incomeGroup($input['golongan'] ?? null);
        $category = self::category($input['kategori'] ?? null);
        $amount = self::rupiah($input['nominal'] ?? null, true);
        if ($group === 0 && $amount > 0) {
            throw new UserException('Untuk status tidak berpenghasilan, isi nominal IR rutin Rp0. Infaq sukarela bisa dicatat terpisah.');
        }
        Yii::$app->db->createCommand()->insert('ir_jamaah', [
            'jamaah_id' => $jamaahId, 'berlaku' => date('Y-m-d'), 'golongan' => $group,
            'kategori' => $category, 'nominal' => $amount,
        ])->execute();
    }

    public static function createProgram(OperatorRoles $role, array $input): int
    {
        $level = self::level($input['tingkat'] ?? null);
        $territory = TerritoryDirectory::resolve($level, $input);
        self::requireCashScope($role, $level, $territory);
        $scheme = $input['skema'] ?? null;
        if (!is_string($scheme) || !isset(self::SCHEMES[$scheme])) {
            throw new UserException('Pilih skema tagihan.');
        }
        $name = self::plainText($input['nama'] ?? null, 150);
        if ($name === null) {
            throw new UserException('Isi nama program.');
        }
        $start = self::dateField($input['mulai'] ?? null);
        $due = ($input['jatuh_tempo'] ?? '') === '' ? null : self::dateField($input['jatuh_tempo']);
        if ($due !== null && $due < $start) {
            throw new UserException('Jatuh tempo harus pada atau setelah tanggal mulai.');
        }
        $period = $input['periode'] ?? '';
        if (!is_string($period) || ($period !== '' && !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $period))) {
            throw new UserException('Periode harus berupa bulan dan tahun.');
        }
        $rounding = self::rupiah($input['pembulatan'] ?? 0, true);
        if (!in_array($rounding, [0, 1000, 5000, 10000], true) || ($scheme === 'SUKARELA' && $rounding > 0)) {
            throw new UserException('Pilih kelipatan pembulatan yang sesuai dengan skema.');
        }
        $rates = [];
        $keys = match ($scheme) {
            'GOLONGAN' => [1, 2, 3, 4, 5],
            'KATEGORI' => array_keys(self::CATEGORIES),
            default => [],
        };
        foreach ($keys as $key) {
            $rates[$key] = self::rupiah($input['tarif'][$key] ?? null);
        }
        $amount = in_array($scheme, ['BOBOT', 'TETAP'], true) ? self::rupiah($input['nominal'] ?? null) : 0;
        $reference = self::reference($input['referensi'] ?? null);

        return Yii::$app->db->transaction(function () use ($input, $level, $territory, $scheme, $name, $start, $due, $period, $rounding, $rates, $amount, $reference) {
            $positions = self::lockPositions([$input['pos_infaq_id'] ?? null, ...($rounding ? [$input['pos_pembulatan_id'] ?? null] : [])]);
            $pos = $positions[$input['pos_infaq_id']];
            self::requirePosition($pos, $level, $territory);
            $roundPos = $rounding ? $positions[$input['pos_pembulatan_id']] : null;
            if ($roundPos && ($roundPos->tingkat_penerima !== 'KELOMPOK' || $roundPos->hasLegacyScope()
                || (string)$roundPos->daerah_id !== (string)$territory['daerah_id'] || !$roundPos->is_active || $roundPos->id === $pos->id)) {
                throw new UserException('Pilih pos kas Kelompok yang aktif, satu daerah, dan berbeda dari pos program.');
            }
            $config = [
                'nama' => $name, 'pos_infaq_id' => $pos->id, 'pos_pembulatan_id' => $roundPos?->id, 'tingkat' => $level,
                'skema' => $scheme, 'nominal' => $amount, 'tarif' => $rates ? json_encode($rates, JSON_THROW_ON_ERROR) : null,
                'pembulatan' => $rounding, 'mulai' => $start, 'jatuh_tempo' => $due, 'periode' => $period ?: null,
                'dicatat_by' => Yii::$app->user->id,
            ] + $territory;
            $existing = (new Query())->from('program_infaq')->where(['referensi'=>$reference])->one();
            if ($existing) {
                foreach ($config as $field => $value) {
                    if ((string)$existing[$field] !== (string)$value) {
                        throw new UserException('Referensi sudah dipakai untuk program lain. Muat ulang formulir.');
                    }
                }
                return (int)$existing['id'];
            }
            return self::insert('program_infaq', $config + ['referensi'=>$reference]);
        }, Transaction::READ_COMMITTED);
    }

    public static function programs(OperatorRoles $role): Query
    {
        $query = (new Query())->from(['p' => 'program_infaq'])->innerJoin(['pos' => 'pos_infaq'], 'pos.id = p.pos_infaq_id');
        if ($role->scope_level !== 'GLOBAL') {
            $territory = self::roleTerritory($role);
            $query->andWhere(['p.daerah_id' => $territory['daerah_id']]);
            foreach (['desa_id', 'kelompok_id'] as $field) {
                if ($territory[$field] !== null) {
                    $query->andWhere(['or', ['p.' . $field => null], ['p.' . $field => $territory[$field]]]);
                }
            }
        }
        return $query;
    }

    public static function program(OperatorRoles $role, $id): array
    {
        $row = TerritoryDirectory::isId($id) ? self::programs($role)->select(['p.*','pos' => 'pos.nama_pos', 'tujuan' => 'pos.tingkat_penerima'])
            ->andWhere(['p.id' => $id])->one() : false;
        return $row ?: throw new NotFoundHttpException('Program tidak ditemukan.');
    }

    public static function groups(OperatorRoles $role, array $program): Query
    {
        $query = (new Query())->from(['k' => 'kelompok'])->innerJoin(['d' => 'desa'], 'd.id = k.desa_id')
            ->leftJoin(['g' => 'program_infaq_kelompok'], 'g.kelompok_id = k.id AND g.program_id = :program', [':program' => $program['id']])
            ->andWhere(['d.daerah_id' => $program['daerah_id']])->andFilterWhere([
                'd.id' => $program['desa_id'], 'k.id' => $program['kelompok_id'],
            ]);
        if ($role->scope_level !== 'GLOBAL') {
            $query->andWhere(['k.id' => ScopeAccess::groupIds($role)]);
        }
        return $query;
    }

    public static function group(OperatorRoles $role, array $program, $groupId, bool $write = false): array
    {
        $row = TerritoryDirectory::isId($groupId) ? self::groups($role, $program)->select([
            'kelompok_id'=>'k.id','nama_kelompok'=>'k.nama_kelompok','desa_id'=>'d.id','daerah_id'=>'d.daerah_id','id'=>'g.id',
        ])->andWhere(['k.id'=>$groupId])->one() : false;
        if (!$row) {
            throw new NotFoundHttpException('Kelompok tidak ditemukan.');
        }
        if ($write) {
            self::requireCashScope($role, 'KELOMPOK', $row);
        }
        return $row;
    }

    public static function roster($groupId): array
    {
        return (new Query())->from(['j'=>'jamaah'])->leftJoin(['ir'=>'ir_jamaah'],
            'ir.id = (SELECT latest.id FROM ir_jamaah latest WHERE latest.jamaah_id=j.id AND latest.berlaku <= :cutoff
                ORDER BY latest.berlaku DESC, latest.id DESC LIMIT 1)', [':cutoff'=>date('Y-m-d')])
            ->select(['j.id', 'j.nama_lengkap', 'j.is_berpenghasilan', 'ir_id'=>'ir.id', 'ir.nominal', 'ir.golongan', 'ir.kategori'])
            ->where(['j.kelompok_id'=>$groupId, 'j.is_active'=>1, 'j.status_jamaah'=>'AKTIF'])
            ->orderBy(['j.nama_lengkap'=>SORT_ASC,'j.id'=>SORT_ASC])->all();
    }

    public static function issue(OperatorRoles $role, array $program, $groupId, array $choices, array $categories): void
    {
        $group = self::group($role, $program, $groupId, true);
        if ($program['mulai'] > date('Y-m-d')) {
            throw new UserException('Tagihan dapat disahkan mulai tanggal berlaku program.');
        }
        Yii::$app->db->transaction(function () use ($program, $group, $choices, $categories) {
            Yii::$app->db->createCommand('SELECT id FROM kelompok WHERE id = :id FOR UPDATE', [':id'=>$group['kelompok_id']])->queryScalar();
            if ((new Query())->from('program_infaq_kelompok')->where(['program_id'=>$program['id'], 'kelompok_id'=>$group['kelompok_id']])->exists()) {
                return;
            }
            $roster = self::roster($group['kelompok_id']);
            if (!$roster) {
                throw new UserException('Kelompok ini belum memiliki jamaah aktif.');
            }
            $members = [];
            foreach ($roster as $person) {
                $id = $person['id'];
                $groupIndex = $person['golongan'] ?? $choices[$id] ?? null;
                if ($groupIndex === null && $program['skema'] === 'SUKARELA') {
                    $groupIndex = 0;
                }
                if ($groupIndex === null) {
                    throw new UserException('Lengkapi golongan untuk jamaah yang belum punya acuan IR.');
                }
                $members[$id] = [
                    'golongan'=>self::incomeGroup($groupIndex),
                    'kategori'=>self::category($person['kategori'] ?? $categories[$id] ?? 'UMUM'),
                    'ir_id'=>$person['ir_id'], 'nominal_ir'=>$person['nominal'],
                ];
            }
            $amounts = self::assess($program, $members);
            $programGroupId = self::insert('program_infaq_kelompok', [
                'program_id'=>$program['id'], 'kelompok_id'=>$group['kelompok_id'], 'desa_id'=>$group['desa_id'],
                'daerah_id'=>$group['daerah_id'], 'disahkan_by'=>Yii::$app->user->id,
            ]);
            $rows = [];
            $round = (int)$program['pembulatan'];
            foreach ($members as $memberId => $member) {
                $amount = $amounts[$memberId];
                $difference = $round ? ($round - $amount % $round) % $round : 0;
                $rows[] = [$programGroupId, $memberId, $member['ir_id'], $member['nominal_ir'], $member['golongan'],
                    $member['kategori'], $amount, $difference];
            }
            Yii::$app->db->createCommand()->batchInsert('tagihan_infaq',
                ['program_kelompok_id','jamaah_id','ir_id','nominal_ir','golongan','kategori','pokok','pembulatan'], $rows)->execute();
        }, Transaction::READ_COMMITTED);
    }

    private static function assess(array $program, array $members): array
    {
        $mode = $program['skema'];
        if ($mode === 'BOBOT') {
            return self::byWeight((int)$program['nominal'], array_column($members, 'golongan'), array_keys($members));
        }
        $rates = $program['tarif'] ? json_decode($program['tarif'], true, 512, JSON_THROW_ON_ERROR) : [];
        $amounts = [];
        foreach ($members as $id => $member) {
            $amounts[$id] = $member['golongan'] === 0 ? 0 : match ($mode) {
                'TETAP' => (int)$program['nominal'],
                'GOLONGAN' => (int)$rates[$member['golongan']],
                'KATEGORI' => (int)$rates[$member['kategori']],
                'IR' => $member['nominal_ir'] === null ? throw new UserException('Jamaah berpenghasilan perlu menetapkan IR sebelum tagihan rutin dibuat.')
                    : (int)$member['nominal_ir'],
                'SUKARELA' => 0,
            };
        }
        return $amounts;
    }

    private static function byWeight(int $target, array $weights, array $ids): array
    {
        $total = array_sum($weights);
        if ($total === 0) {
            throw new UserException('Target Kelompok memerlukan jamaah dengan bobot kontribusi.');
        }
        $amounts = $remainders = [];
        foreach ($ids as $index => $id) {
            $product = $target * $weights[$index];
            $amounts[$id] = intdiv($product, $total);
            if ($weights[$index] > 0) {
                $remainders[$id] = $product % $total;
            }
        }
        ksort($remainders, SORT_NUMERIC);
        arsort($remainders, SORT_NUMERIC);
        foreach (array_slice(array_keys($remainders), 0, $target - array_sum($amounts)) as $id) {
            ++$amounts[$id];
        }
        foreach ($remainders as $id => $remainder) {
            if ($amounts[$id] === 0) {
                throw new UserException('Target Kelompok terlalu kecil untuk pembagian kepada semua jamaah berpenghasilan.');
            }
        }
        return $amounts;
    }

    public static function invoices(): Query
    {
        $payments = (new Query())->from('bayar_program_infaq')->select([
            'tagihan_id','bayar_pokok'=>new Expression('SUM(pokok)'), 'bayar_bulat'=>new Expression('SUM(pembulatan)'),
            'bantuan'=>new Expression("SUM(CASE WHEN jenis='ALOKASI' THEN pokok + pembulatan ELSE 0 END)"),
            'sukarela'=>new Expression('SUM(sukarela)'),
        ])->groupBy('tagihan_id');
        return (new Query())->from(['t'=>'tagihan_infaq'])->innerJoin(['g'=>'program_infaq_kelompok'],'g.id=t.program_kelompok_id')
            ->innerJoin(['p'=>'program_infaq'],'p.id=g.program_id')->innerJoin(['j'=>'jamaah'],'j.id=t.jamaah_id')
            ->leftJoin(['b'=>$payments],'b.tagihan_id=t.id')
            ->select(['t.*','p.nama','p.periode','p.jatuh_tempo','g.kelompok_id','g.desa_id','g.daerah_id','g.program_id','j.nama_lengkap',
                'bayar_pokok'=>new Expression('COALESCE(b.bayar_pokok,0)'), 'bayar_bulat'=>new Expression('COALESCE(b.bayar_bulat,0)'),
                'bantuan'=>new Expression('COALESCE(b.bantuan,0)'), 'sukarela'=>new Expression('COALESCE(b.sukarela,0)')]);
    }

    public static function paymentHistory($invoiceId): array
    {
        return (new Query())->from('bayar_program_infaq')->where(['tagihan_id'=>$invoiceId])->orderBy(['id'=>SORT_DESC])->all();
    }

    public static function assistanceBalance($groupId): int
    {
        return (int)(new Query())->from(['b'=>'bayar_program_infaq'])->innerJoin(['t'=>'tagihan_infaq'],'t.id=b.tagihan_id')
            ->where(['t.program_kelompok_id'=>$groupId])->select(new Expression("COALESCE(SUM(
                CASE WHEN b.jenis='ALOKASI' THEN -CAST(b.pokok+b.pembulatan AS SIGNED) ELSE CAST(b.dana_bantuan AS SIGNED) END),0)"))->scalar();
    }

    public static function recordPayment(OperatorRoles $role, $invoiceId, array $input): void
    {
        $invoice = TerritoryDirectory::isId($invoiceId) ? self::invoices()->andWhere(['t.id'=>$invoiceId])->one() : false;
        if (!$invoice) {
            throw new NotFoundHttpException('Tagihan tidak ditemukan.');
        }
        self::requireCashScope($role, 'KELOMPOK', $invoice);
        $type = $input['jenis'] ?? null;
        if (!is_string($type) || !isset(self::PAYMENT_TYPES[$type])) {
            throw new UserException('Pilih jenis pembayaran.');
        }
        $amount = self::rupiah($input['nominal'] ?? null);
        $reference = self::reference($input['referensi'] ?? null);
        $extra = self::rupiah(($input['tambahan_bantuan'] ?? '') === '' ? 0 : $input['tambahan_bantuan'], true);
        if ($type !== 'BAYAR' && $extra > 0) {
            throw new UserException('Tambahan bantuan dapat digabung saat membayar tagihan.');
        }
        Yii::$app->db->transaction(function () use ($role, $invoice, $type, $amount, $reference, $extra) {
            $groupId = $invoice['program_kelompok_id'];
            Yii::$app->db->createCommand('SELECT id FROM program_infaq_kelompok WHERE id=:id FOR UPDATE',[':id'=>$groupId])->queryScalar();
            $prior = (new Query())->from('bayar_program_infaq')->where(['referensi'=>$reference])->one();
            if ($prior) {
                $priorAmount = match ($prior['jenis']) {
                    'BANTUAN' => (int)$prior['dana_bantuan'],
                    'SUKARELA' => (int)$prior['sukarela'],
                    default => (int)$prior['pokok'] + (int)$prior['pembulatan'],
                };
                if ((string)$prior['tagihan_id'] !== (string)$invoice['id'] || $prior['jenis'] !== $type
                    || $priorAmount !== $amount || ($type === 'BAYAR' && (int)$prior['dana_bantuan'] !== $extra)) {
                    throw new UserException('Referensi pembayaran sudah digunakan untuk catatan lain.');
                }
                return;
            }
            $current = self::invoices()->andWhere(['t.id'=>$invoice['id']])->one();
            $program = self::program($role, $invoice['program_id']);
            $principal = $rounding = $aid = $voluntary = 0;
            if ($type === 'BAYAR' || $type === 'ALOKASI') {
                $openPrincipal = (int)$current['pokok'] - (int)$current['bayar_pokok'];
                $openRounding = (int)$current['pembulatan'] - (int)$current['bayar_bulat'];
                if ($amount > $openPrincipal + $openRounding) {
                    throw new UserException('Nominal melebihi sisa tagihan. Masukkan kelebihan sebagai bantuan atau infaq sukarela.');
                }
                if ($type === 'ALOKASI' && $amount > self::assistanceBalance($groupId)) {
                    throw new UserException('Saldo bantuan belum mencukupi.');
                }
                $principal = min($amount, $openPrincipal);
                $rounding = $amount - $principal;
                $aid = $extra;
            } elseif ($type === 'BANTUAN') {
                $aid = $amount;
            } else {
                $voluntary = $amount;
            }
            $posIds = [];
            if ($principal + $voluntary > 0) {
                $posIds[] = $program['pos_infaq_id'];
            }
            if ($rounding > 0) {
                $posIds[] = $program['pos_pembulatan_id'];
            }
            $positions = self::lockPositions($posIds);
            $paymentId = self::insert('bayar_program_infaq', [
                'tagihan_id'=>$invoice['id'], 'jenis'=>$type, 'pokok'=>$principal, 'pembulatan'=>$rounding,
                'dana_bantuan'=>$aid, 'sukarela'=>$voluntary, 'referensi'=>$reference, 'dicatat_by'=>Yii::$app->user->id,
            ]);
            foreach ([$program['pos_infaq_id']=>$principal + $voluntary, $program['pos_pembulatan_id']=>$rounding] as $posId => $nominal) {
                if ($nominal > 0) {
                    InfaqRoutingService::bookCollection($positions[$posId], 'PROGRAM', 'KELOMPOK', $invoice, $nominal,
                        (int)$invoice['jamaah_id'], $paymentId, $program['nama']);
                }
            }
        }, Transaction::READ_COMMITTED);
    }

    public static function sessionAgenda(OperatorRoles $role, $id, string $cash = 'UMUM'): array
    {
        $schedule = TerritoryDirectory::isId($id) ? JadwalPengajian::findOne($id) : null;
        if (!$schedule || $schedule->jenis_agenda !== self::sessionType($cash)) {
            throw new NotFoundHttpException('Jadwal tidak ditemukan di kas ini.');
        }
        $territory = JadwalPengajianService::selectedTerritory($schedule);
        self::requireCashScope($role, $schedule->tingkat, $territory);
        return [$schedule, $territory];
    }

    public static function sessionType(string $cash): string
    {
        return $cash === 'MUDA_MUDI' ? 'GENERUS' : 'UMUM';
    }

    public static function sessionLevels(string $level, string $cash): array
    {
        $levels = array_keys(InfaqRoutingService::CASH_LEVELS);
        if ($cash === 'MUDA_MUDI') {
            array_pop($levels);
        }
        return array_slice($levels, array_search($level, $levels, true));
    }

    public static function recordSession(OperatorRoles $role, $id, array $input, string $cash = 'UMUM'): void
    {
        [$schedule, $territory] = self::sessionAgenda($role, $id, $cash);
        $rows = $input['infaq'] ?? null;
        $reference = self::reference($input['referensi'] ?? null);
        if (!is_array($rows) || !$rows || count($rows) > 100) {
            throw new UserException('Isi minimal satu penerimaan untuk sesi pengajian.');
        }
        $entries = [];
        foreach (array_values($rows) as $row) {
            if (!is_array($row)) {
                throw new UserException('Baris penerimaan tidak valid.');
            }
            $entries[] = [
                'materi_id'=>$row['materi_id'] ?? null, 'pos_infaq_id'=>$row['pos_infaq_id'] ?? null,
                'jumlah_infaq'=>self::rupiah($row['nominal'] ?? null), 'catatan'=>self::plainText($row['catatan'] ?? null, 255),
            ];
        }
        Yii::$app->db->transaction(function () use ($role, $schedule, $territory, $entries, $reference, $cash) {
            $current = JadwalPengajian::findBySql('SELECT * FROM jadwal_pengajian WHERE id=:id FOR UPDATE',[':id'=>$schedule->id])->one();
            if (!$current || $current->status_kegiatan === 'CANCELLED') {
                throw new UserException('Pilih agenda yang masih berlaku.');
            }
            $latest = JadwalPengajianService::selectedTerritory($current);
            self::requireCashScope($role, $current->tingkat, $latest);
            if ($current->jenis_agenda !== $schedule->jenis_agenda || $current->tingkat !== $schedule->tingkat || $latest !== $territory) {
                throw new UserException('Wilayah agenda berubah. Muat ulang formulir.');
            }
            $positions = self::lockPositions(array_column($entries,'pos_infaq_id'));
            foreach ($entries as $index => $entry) {
                if (!TerritoryDirectory::isId($entry['materi_id'])
                    || !JadwalMateri::find()->where(['id'=>$entry['materi_id'],'jadwal_id'=>$schedule->id])->exists()) {
                    throw new UserException('Pilih sesi yang terdaftar pada agenda tersebut.');
                }
                $pos = $positions[$entry['pos_infaq_id']];
                self::requirePosition($pos, $schedule->tingkat, $territory);
                if (!in_array($pos->tingkat_penerima, self::sessionLevels($schedule->tingkat, $cash), true)) {
                    throw new UserException('Penerima akhir kas Muda-Mudi paling tinggi Daerah.');
                }
                $rowRef = $reference . '-s-' . $index;
                $prior = TransaksiInfaqJamaah::findOne(['client_reference'=>$rowRef]);
                if ($prior) {
                    $saved = (new Query())->from('infaq_pengajian')->where(['transaksi_id'=>$prior->id])->one();
                    if ($prior->jenis_kas !== $cash || !$saved || (string)$saved['jadwal_id'] !== (string)$schedule->id
                        || (string)$saved['materi_id'] !== (string)$entry['materi_id'] || (string)$saved['pos_infaq_id'] !== (string)$pos->id
                        || (int)$saved['jumlah_infaq'] !== $entry['jumlah_infaq'] || $saved['catatan'] !== $entry['catatan']) {
                        throw new UserException('Referensi penerimaan sudah digunakan.');
                    }
                    continue;
                }
                $receipt = InfaqRoutingService::bookCollection($pos, 'PENGAJIAN', $schedule->tingkat, $territory,
                    $entry['jumlah_infaq'], null, null, 'Infaq sesi pengajian', $rowRef, $cash);
                self::insert('infaq_pengajian', $entry + [
                    'jadwal_id'=>$schedule->id, 'transaksi_id'=>$receipt->id, 'dicatat_by_jamaah_id'=>Yii::$app->user->id,
                ]);
            }
        }, Transaction::READ_COMMITTED);
    }

    public static function requireCashScope(OperatorRoles $role, string $level, array $territory): void
    {
        $key = TerritoryDirectory::FIELDS[$level] ?? null;
        if (!$key || empty($territory[$key]) || ($role->scope_level !== 'GLOBAL'
            && ($role->scope_level !== $level || (string)$role->$key !== (string)$territory[$key]))) {
            throw new ForbiddenHttpException('Pencatatan dilakukan bendahara pada tingkat dan wilayah yang sama.');
        }
    }

    public static function roleTerritory(OperatorRoles $role): array
    {
        $field = TerritoryDirectory::FIELDS[$role->scope_level] ?? null;
        return $field ? TerritoryDirectory::resolve($role->scope_level, [$field=>$role->$field]) : array_fill_keys(TerritoryDirectory::FIELDS, null);
    }

    public static function level($value): string
    {
        if (!is_string($value) || !isset(TerritoryDirectory::FIELDS[$value])) {
            throw new UserException('Pilih tingkat wilayah.');
        }
        return $value;
    }

    private static function requirePosition(PosInfaq $pos, string $level, array $territory): void
    {
        $levels = array_keys(InfaqRoutingService::CASH_LEVELS);
        if (!$pos->is_active || ($pos->daerah_id !== null && (string)$pos->daerah_id !== (string)$territory['daerah_id'])
            || ($pos->desa_id !== null && (string)$pos->desa_id !== (string)$territory['desa_id'])
            || ($pos->kelompok_id !== null && (string)$pos->kelompok_id !== (string)$territory['kelompok_id'])
            || array_search($pos->tingkat_penerima,$levels,true) < array_search($level,$levels,true)) {
            throw new UserException('Pilih pos aktif di wilayah yang sama dengan tujuan setingkat atau lebih tinggi.');
        }
    }

    private static function lockPositions(array $ids): array
    {
        foreach ($ids as $id) {
            if (!TerritoryDirectory::isId($id)) {
                throw new UserException('Pilih Pos Infaq yang tersedia.');
            }
        }
        $ids = array_unique($ids, SORT_REGULAR);
        sort($ids, SORT_REGULAR);
        $positions = [];
        foreach ($ids as $id) {
            $positions[$id] = PosInfaq::findForUpdate($id);
            if (!$positions[$id]) {
                throw new UserException('Pilih Pos Infaq yang tersedia.');
            }
        }
        return $positions;
    }

    private static function incomeGroup($value): int
    {
        if ((!is_string($value) && !is_int($value)) || !preg_match('/^[0-5]$/D', (string)$value)) {
            throw new UserException('Pilih golongan penghasilan.');
        }
        return (int)$value;
    }

    private static function category($value): string
    {
        if (!is_string($value) || !isset(self::CATEGORIES[$value])) {
            throw new UserException('Pilih kategori jamaah.');
        }
        return $value;
    }

    private static function dateField($value): string
    {
        if (!is_string($value) || !(new DateValidator(['format'=>'php:Y-m-d','strictDateFormat'=>true]))->validate($value)) {
            throw new UserException('Tanggal tidak valid.');
        }
        return $value;
    }

    private static function plainText($value, int $length): ?string
    {
        if ($value === null) {
            return null;
        }
        if (!is_string($value) || mb_strlen(trim($value)) > $length) {
            throw new UserException('Panjang catatan tidak sesuai.');
        }
        return trim($value) === '' ? null : trim($value);
    }

    private static function reference($value): string
    {
        if (!is_string($value) || !preg_match('/^[a-f0-9]{40}$/D', $value)) {
            throw new UserException('Referensi formulir tidak valid. Muat ulang halaman.');
        }
        return $value;
    }

    private static function insert(string $table, array $values): int
    {
        $db = Yii::$app->db;
        $db->createCommand()->insert($table, $values)->execute();
        return (int)$db->lastInsertID;
    }
}
