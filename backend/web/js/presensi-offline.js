(()=>{'use strict';
  const cfg=window.PRESENSI_CFG;if(!cfg)return;
  const video=document.querySelector('#qr-video'),input=document.querySelector('#qr_token'),form=document.querySelector('#presensi-form');
  const state=document.querySelector('#sync-state'),btnSync=document.querySelector('#sync-now');
  const dbPromise=new Promise((resolve,reject)=>{const req=indexedDB.open('sim-pengajian-offline-v14',1);
    req.onupgradeneeded=()=>{const db=req.result;if(!db.objectStoreNames.contains('presensi'))db.createObjectStore('presensi',{keyPath:'event_id'});};
    req.onsuccess=()=>resolve(req.result);req.onerror=()=>reject(req.error);});
  async function store(event){const db=await dbPromise;return new Promise((resolve,reject)=>{const tx=db.transaction('presensi','readwrite');tx.objectStore('presensi').put(event);tx.oncomplete=resolve;tx.onerror=()=>reject(tx.error);});}
  async function getAll(){const db=await dbPromise;return new Promise((resolve,reject)=>{const tx=db.transaction('presensi','readonly');const req=tx.objectStore('presensi').getAll();req.onsuccess=()=>resolve(req.result);req.onerror=()=>reject(req.error);});}
  async function remove(id){const db=await dbPromise;return new Promise((resolve,reject)=>{const tx=db.transaction('presensi','readwrite');tx.objectStore('presensi').delete(id);tx.oncomplete=resolve;tx.onerror=()=>reject(tx.error);});}
  async function sync(submittedId=null){if(!navigator.onLine){await update();return;}
    const items=await getAll();if(!items.length){await update();return;}
    try{const response=await fetch(cfg.syncUrl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':cfg.csrfToken},body:JSON.stringify({events:items})});
      if(!response.ok)throw new Error('HTTP '+response.status+' — periksa sesi login');const data=await response.json();
      let submittedSaved=false,rejected=null;
      for(const result of data.results||[]){
        const item=items[result.index];if(!item)continue;
        if(result.status==='created'||result.status==='already-recorded'){
          await remove(item.event_id);
          submittedSaved ||= item.event_id===submittedId;
        }else if(result.status==='error'){
          rejected ||= result.message;
        }
      }
      await update();
      if(submittedSaved)window.location.reload();
      if(rejected)state.textContent='Antrean belum tersimpan. '+rejected;
    }catch(err){state.textContent='Belum dapat sinkron: '+err.message;}}
  async function update(){const n=(await getAll()).length;state.textContent=(navigator.onLine?'Online':'Offline')+' · '+n+' presensi tertunda. Data disimpan di perangkat ini sampai server menerima.';}
  form?.addEventListener('submit',async e=>{
    e.preventDefault();const token=input.value.trim();if(!token){alert('Token QR wajib diisi');return;}
    const id='evt_'+(crypto.randomUUID?crypto.randomUUID().replaceAll('-',''):String(Date.now())+'_'+Math.random().toString(36).slice(2));
    await store({event_id:id,jadwal_id:cfg.jadwalId,qr_token:token,status:document.querySelector('#status').value});input.value='';await update();
    if(navigator.onLine)await sync(id);
  });
  btnSync?.addEventListener('click',()=>sync());window.addEventListener('online',()=>sync());
  let scanner=null,stream=null;
  document.querySelector('#start-camera')?.addEventListener('click',async()=>{
    if(!('BarcodeDetector' in window)){alert('Pemindaian kamera tidak tersedia. Gunakan Presensi Manual atau pemindai QR eksternal.');return;}
    try{scanner=new BarcodeDetector({formats:['qr_code']});stream=await navigator.mediaDevices.getUserMedia({video:{facingMode:'environment'}});video.srcObject=stream;
      const tick=async()=>{if(!stream)return;try{const codes=await scanner.detect(video);if(codes.length){input.value=codes[0].rawValue;stream.getTracks().forEach(t=>t.stop());stream=null;return;}}catch(e){}setTimeout(tick,300);};tick();
    }catch(err){alert('Kamera gagal dibuka: '+err.message);}
  });
  if('serviceWorker' in navigator && location.protocol==='https:')navigator.serviceWorker.register('/service-worker.js').catch(()=>{});
  update().then(()=>{if(navigator.onLine)sync();});
})();
