<?php
// Static structural smoke test. Does not replace a database integration suite.
$root=dirname(__DIR__);
$names=['Jamaah','PosInfaq','TransaksiInfaqJamaah','PenyaluranInfaqBerjenjang','PengeluaranInfaq',
    'Musyawarah','PesertaMusyawarah','NotulensiMusyawarah','Penceramah','CapaianMateriIndividu',
    'Keluarga','HistoriMutasiJamaah','Kelompok','Desa','Daerah','OperatorRoles','TargetMateri',
    'JadwalPengajian','RealisasiMateri','PresensiJamaah','InfaqPengajian','KriteriaTaaruf','ProsesTaaruf',
    'NotificationLog','AuditLog'];
$fail=[];
foreach($names as $name){
    foreach(['common/models/'.$name.'.php','common/search/'.$name.'Search.php'] as $file)
        if(!is_file($root.'/'.$file))$fail[]='Missing: '.$file;
}
foreach(['backend/assets/TablerAsset.php','backend/views/layouts/main.php','common/services/MusyawarahService.php',
    'common/services/InfaqRoutingService.php','common/services/TaarufService.php','common/services/WaGatewayService.php',
    'common/services/PresensiSyncService.php','backend/web/service-worker.js',
    'console/migrations/m261021_000000_init_sim_pengajian.php'] as $file)
        if(!is_file($root.'/'.$file))$fail[]='Missing: '.$file;
$migration=file_get_contents($root.'/console/migrations/m261021_000000_init_sim_pengajian.php');
preg_match_all('/CREATE TABLE ([a-z_]+) \\(/',$migration,$tables);
if(count($tables[1])!==25)$fail[]='Migration has '.count($tables[1]).' CREATE TABLE statements instead of 25';
$files=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS));
$count=0;
foreach($files as $f)if($f->getExtension()==='php'){$count++;$out=[];$code=0;exec('php -l '.escapeshellarg($f->getRealPath()).' 2>&1',$out,$code);if($code)$fail[]=implode(' ',$out);}
if($fail){fwrite(STDERR,"FAILED:\n- ".implode("\n- ",$fail)."\n");exit(1);}
echo 'OK — 25 models, 25 SearchModels, 25 table migrations, '.$count." PHP files lint-clean.\n";
