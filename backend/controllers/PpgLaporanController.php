<?php

namespace backend\controllers;

use common\models\{PpgCatatanRapor, PpgPeriode};
use common\services\{PpgAksesKelas, PpgMonitoringService, PpgRaporService, TerritoryDirectory};
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Yii;
use yii\base\UserException;
use yii\data\Pagination;
use yii\web\{BadRequestHttpException, ForbiddenHttpException, HttpException};

class PpgLaporanController extends BaseController
{
    public function actionMonitoring()
    {
        $role = PpgAksesKelas::role();
        if (!$role) {
            throw new ForbiddenHttpException('Monitoring wilayah tersedia untuk operator Kurikulum sesuai cakupannya.');
        }
        $periods = PpgPeriode::find()->orderBy(['is_active' => SORT_DESC, 'tahun_ajaran' => SORT_DESC, 'semester' => SORT_DESC])->indexBy('id')->all();
        $requestedPeriod = Yii::$app->request->get('periode');
        $compare = Yii::$app->request->get('banding');
        $requestedTerritory = Yii::$app->request->get('wilayah', '');
        if (!is_string($requestedTerritory)) {
            throw new BadRequestHttpException('Format wilayah tidak valid.');
        }
        $period = TerritoryDirectory::isId($requestedPeriod) && isset($periods[$requestedPeriod])
            ? $periods[$requestedPeriod] : (reset($periods) ?: null);
        $comparison = TerritoryDirectory::isId($compare) ? ($periods[$compare] ?? null) : null;
        if ($compare === null && $period) {
            foreach ($periods as $other) {
                if ($other->tahun_ajaran === $period->tahun_ajaran && $other->semester !== $period->semester) {
                    $comparison = $other;
                    break;
                }
            }
        }
        if ($comparison && $period && (string) $comparison->id === (string) $period->id) {
            $comparison = null;
        }

        $territories = PpgMonitoringService::territoryOptions($role);
        $periodIds = $period ? [$period->id] : [];
        if ($comparison) {
            $periodIds[] = $comparison->id;
        }
        $mode = Yii::$app->request->get('grup') === 'jenjang' ? 'jenjang' : 'fase';
        $classes = PpgMonitoringService::classes($role, $periodIds, $requestedTerritory, $territories);
        $groups = PpgMonitoringService::groups($mode);
        $domains = PpgMonitoringService::domains();
        $completion = $scores = $low = [];
        $pages = null;
        if ($period) {
            $completion = PpgMonitoringService::completion($classes, $period->id, $mode);
            $scores = PpgMonitoringService::scores($classes, $mode);
            $lowQuery = PpgMonitoringService::lowScores($classes, $period->id);
            $pages = new Pagination([
                'totalCount' => (int) $lowQuery->count(), 'defaultPageSize' => 15, 'pageSizeLimit' => false,
                'params' => ['periode' => $period->id, 'banding' => $comparison?->id ?? '', 'wilayah' => $requestedTerritory, 'grup' => $mode]
                    + Yii::$app->request->queryParams,
            ]);
            $low = $lowQuery->offset($pages->offset)->limit($pages->limit)->all();
        }
        Yii::$app->response->headers->set('Cache-Control', 'private, no-store');
        return $this->render('monitoring', compact('role', 'periods', 'period', 'comparison', 'mode', 'territories',
            'requestedTerritory', 'groups', 'domains', 'completion', 'scores', 'low', 'pages'));
    }

    public function actionRapor($kelas, $anggota)
    {
        $role = PpgAksesKelas::role();
        $class = PpgAksesKelas::find($kelas, $role);
        $member = PpgRaporService::member($class, $anggota);
        $editable = $class->periode->is_active && PpgAksesKelas::teaches($class, $role);
        $note = $this->note($class, $member);
        $revision = (int) $note->revisi;
        $route = ['ppg-laporan/rapor', 'kelas' => $class->id, 'anggota' => $member['id']];

        if (Yii::$app->request->isPost) {
            if (!$editable) {
                throw new ForbiddenHttpException('Catatan rapor tersedia untuk pengampu atau pengelola kelas pada periode aktif.');
            }
            $inputRevision = Yii::$app->request->post('revisi');
            if ($inputRevision !== '0' && !TerritoryDirectory::isId($inputRevision)) {
                throw new BadRequestHttpException('Versi catatan tidak valid.');
            }
            $revision = (int) $inputRevision;
            foreach ($note->attributeLabels() as $field => $label) {
                $value = Yii::$app->request->post($field, '');
                if (!is_string($value)) {
                    throw new BadRequestHttpException('Format catatan rapor tidak valid.');
                }
                $note->$field = trim($value) === '' ? null : trim($value);
            }
            if ($note->validate()) {
                try {
                    PpgRaporService::saveNote($class, $note, $revision, $role);
                    return $this->ok('Catatan dan nama penanda tangan disimpan.', $route);
                } catch (UserException $exception) {
                    if ($exception instanceof HttpException) {
                        throw $exception;
                    }
                    $note->addError('catatan', $exception->getMessage());
                }
            }
        }
        $report = PpgRaporService::report($class, $member);
        Yii::$app->response->headers->set('Cache-Control', 'private, no-store');
        return $this->render('rapor', compact('class', 'member', 'editable', 'note', 'revision', 'report', 'route'));
    }

    public function actionRaporPdf($kelas, $anggota)
    {
        $class = PpgAksesKelas::find($kelas, PpgAksesKelas::role());
        $member = PpgRaporService::member($class, $anggota);
        $note = $this->note($class, $member);
        $report = PpgRaporService::report($class, $member);

        $html = $this->renderPartial('rapor-pdf', compact('class', 'member', 'note', 'report'));
        $pdf = new Mpdf([
            'format' => 'A4', 'tempDir' => Yii::$app->runtimePath, 'default_font' => 'dejavusans',
            'margin_left' => 13, 'margin_right' => 13, 'margin_top' => 12, 'margin_bottom' => 14,
        ]);
        $pdf->SetTitle('Lembar Prestasi Pencapaian Target Pembinaan Generus');
        $pdf->SetHTMLFooter('<div style="font-size:8pt;text-align:right">Halaman {PAGENO} dari {nbpg}</div>');
        $pdf->WriteHTML($html);

        $response = Yii::$app->response;
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('Pragma', 'no-cache');
        $filename = 'lembar-prestasi-ppg-' . $member['id'] . '-semester-' . $class->periode->semester . '.pdf';
        return $response->sendContentAsFile($pdf->Output('', Destination::STRING_RETURN), $filename, ['mimeType' => 'application/pdf']);
    }

    private function note($class, array $member): PpgCatatanRapor
    {
        return PpgCatatanRapor::findOne(['kelas_id' => $class->id, 'anggota_id' => $member['id']])
            ?? new PpgCatatanRapor(['kelas_id' => $class->id, 'anggota_id' => $member['id']]);
    }
}
