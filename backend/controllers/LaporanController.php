<?php
namespace backend\controllers;
use Yii;
use common\services\{ScopeAccess,QrCardService};
use common\models\{PresensiJamaah,Musyawarah,TransaksiInfaqJamaah,Jamaah};
use yii\helpers\Html;
use yii\web\BadRequestHttpException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
class LaporanController extends BaseController
{
    private function dataset($type)
    {
        switch($type){
            case 'presensi':$class=PresensiJamaah::class;$cols=['jadwal_id','jamaah_id','status_kehadiran','waktu_presensi','is_offline_sync'];break;
            case 'musyawarah':$class=Musyawarah::class;$cols=['judul_musyawarah','jenis_musyawarah','waktu_mulai','lokasi_tempat','status_musyawarah'];break;
            case 'infaq':ScopeAccess::requireRole('KEUANGAN');$class=TransaksiInfaqJamaah::class;$cols=['tanggal_transaksi','jamaah_id','pos_infaq_id','nominal','periode_bulan'];break;
            default:throw new BadRequestHttpException('Jenis laporan tidak tersedia.');
        }
        if($type==='musyawarah')ScopeAccess::requireRole(['SEKRETARIS','KURIKULUM']);
        elseif($type==='presensi')ScopeAccess::requireRole(['PRESENSI','KURIKULUM']);
        $q=$class::find();ScopeAccess::filter($q,$class::tableName());
        $start=Yii::$app->request->get('start');$end=Yii::$app->request->get('end');
        $field=['presensi'=>'waktu_presensi','musyawarah'=>'waktu_mulai','infaq'=>'tanggal_transaksi'][$type];
        if($start && $end){
            if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$start)||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$end)||$start>$end)
                throw new BadRequestHttpException('Rentang tanggal tidak valid.');
            $q->andWhere(['between',$class::tableName().'.'.$field,$start.' 00:00:00',$end.' 23:59:59']);
        }
        $rows=$q->orderBy([$class::tableName().'.id'=>SORT_DESC])->limit(10000)->asArray()->all();
        return [$cols,$rows];
    }
    public function actionIndex(){return $this->render('index');}
    public function actionExport($type,$format)
    {
        list($cols,$rows)=$this->dataset($type);
        if($format==='pdf'){
            $html='<h2>SIM-Pengajian · '.Html::encode(strtoupper($type)).'</h2><p>Dicetak '.date('d-m-Y H:i').'</p><table style="width:100%;border-collapse:collapse" border="1" cellpadding="5"><thead><tr>';
            foreach($cols as $col)$html.='<th>'.Html::encode(str_replace('_',' ',$col)).'</th>';
            $html.='</tr></thead><tbody>';
            foreach($rows as $r){$html.='<tr>';foreach($cols as $col)$html.='<td>'.Html::encode((string)($r[$col]??'-')).'</td>';$html.='</tr>';}
            $html.='</tbody></table>';
            $pdf=new \Mpdf\Mpdf(['format'=>'A4-L','tempDir'=>Yii::getAlias('@runtime')]);
            $pdf->WriteHTML($html);
            Yii::$app->response->format=\yii\web\Response::FORMAT_RAW;
            Yii::$app->response->headers->set('Content-Type','application/pdf');
            Yii::$app->response->headers->set('Content-Disposition','attachment; filename="laporan-'.$type.'.pdf"');
            return $pdf->Output('','S');
        }
        if($format==='xlsx'){
            $sheet=new Spreadsheet();$tab=$sheet->getActiveSheet();
            foreach($cols as $i=>$name)$tab->setCellValueExplicit(Coordinate::stringFromColumnIndex($i+1).'1',$name,DataType::TYPE_STRING);
            foreach($rows as $i=>$row)foreach($cols as $j=>$col){
                $value=(string)($row[$col]??'');
                $tab->setCellValueExplicit(Coordinate::stringFromColumnIndex($j+1).($i+2),$value,DataType::TYPE_STRING);
            }
            $writer=new Xlsx($sheet);$stream=fopen('php://temp','w+b');$writer->save($stream);rewind($stream);$bytes=stream_get_contents($stream);fclose($stream);$sheet->disconnectWorksheets();unset($sheet);
            Yii::$app->response->format=\yii\web\Response::FORMAT_RAW;
            Yii::$app->response->headers->set('Content-Type','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            Yii::$app->response->headers->set('Content-Disposition','attachment; filename="laporan-'.$type.'.xlsx"');
            return $bytes;
        }
        throw new BadRequestHttpException('Format tidak tersedia.');
    }
    public function actionKartu($id)
    {
        ScopeAccess::requireRole(['PRESENSI','SEKRETARIS']);
        $jamaah=ScopeAccess::requireJamaah($id);
        $qr=new \Endroid\QrCode\QrCode(QrCardService::token($jamaah->id));
        $writer=new \Endroid\QrCode\Writer\PngWriter();$result=$writer->write($qr);
        $png='data:image/png;base64,'.base64_encode($result->getString());
        return $this->render('kartu',['j'=>$jamaah,'qr'=>$png]);
    }
}
