(()=>{'use strict';
  const cfg=window.PRESENSI_CFG;if(!cfg)return;
  const video=document.querySelector('#qr-video'),input=document.querySelector('#qr_token'),form=document.querySelector('#presensi-form');
  const state=document.querySelector('#sync-state'),btnSync=document.querySelector('#sync-now');
  const dbPromise=new Promise((resolve,reject)=>{const req=indexedDB.open(cfg.queueName || 'sim-pengajian-offline-v14',1);
    req.onupgradeneeded=()=>{const db=req.result;if(!db.objectStoreNames.contains('presensi'))db.createObjectStore('presensi',{keyPath:'event_id'});};
    req.onsuccess=()=>resolve(req.result);req.onerror=()=>reject(req.error);});
  async function store(event){const db=await dbPromise;return new Promise((resolve,reject)=>{const tx=db.transaction('presensi','readwrite');tx.objectStore('presensi').put(event);tx.oncomplete=resolve;tx.onerror=()=>reject(tx.error);});}
  async function getAll(){const db=await dbPromise;return new Promise((resolve,reject)=>{const tx=db.transaction('presensi','readonly');const req=tx.objectStore('presensi').getAll();req.onsuccess=()=>resolve(req.result);req.onerror=()=>reject(req.error);});}
  async function remove(id){const db=await dbPromise;return new Promise((resolve,reject)=>{const tx=db.transaction('presensi','readwrite');tx.objectStore('presensi').delete(id);tx.oncomplete=resolve;tx.onerror=()=>reject(tx.error);});}
  let syncing = Promise.resolve();
  function sync(submittedId = null) {
    const next = syncing.then(() => syncPending(submittedId));
    syncing = next.catch(() => {});
    return next;
  }

  async function syncPending(submittedId) {
    try {
      if (!navigator.onLine) {
        await update();
        return;
      }
      const pending = await getAll();
      const submitted = submittedId === null ? null : pending.find((item) => item.event_id === submittedId);
      if (submittedId !== null && !submitted) {
        window.location.reload();
        return;
      }
      if (pending.length === 0) {
        await update();
        return;
      }

      const items = submitted
        ? [submitted, ...pending.filter((item) => item.event_id !== submittedId).slice(0, 99)]
        : pending.slice(0, 100);
      const response = await fetch(cfg.syncUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': cfg.csrfToken },
        body: JSON.stringify({ events: items }),
      });
      if (!response.ok) throw new Error('HTTP ' + response.status + ' — periksa sesi login');

      const data = await response.json();
      let submittedSaved = false;
      let rejected = null;
      for (const result of data.results || []) {
        const item = items[result.index];
        if (!item) continue;
        if (result.status === 'created' || result.status === 'already-recorded') {
          await remove(item.event_id);
          submittedSaved ||= item.event_id === submittedId;
        } else if (result.status === 'error') {
          rejected ||= result.message;
        }
      }
      await update();
      if (submittedSaved) {
        window.location.reload();
      } else if (rejected) {
        state.textContent = 'Antrean belum tersimpan. ' + rejected;
      }
    } catch (error) {
      state.textContent = 'Belum dapat sinkron: ' + error.message;
    }
  }
  async function update(){const n=(await getAll()).length;state.textContent=(navigator.onLine?'Online':'Offline')+' · '+n+' presensi tertunda. Data disimpan di perangkat ini sampai server menerima.';}
  let submitting = false;
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (submitting) return;

    const token = input.value.trim();
    if (!token) return;
    const id = 'evt_' + (crypto.randomUUID ? crypto.randomUUID().replaceAll('-', '') : Date.now() + '_' + Math.random().toString(36).slice(2));
    submitting = true;
    try {
      try {
        await store({ event_id: id, jadwal_id: cfg.jadwalId, qr_token: token, status: 'HADIR' });
      } catch {
        if (navigator.onLine) {
          form.submit();
        } else {
          state.textContent = 'Antrean offline tidak tersedia. Simpan ulang setelah koneksi pulih.';
        }
        return;
      }
      input.value = '';
      if (navigator.onLine) {
        await sync(id);
      } else {
        await update();
      }
    } finally {
      submitting = false;
    }
  });
  btnSync?.addEventListener('click', () => sync());
  window.addEventListener('online', () => sync());

  const startCamera = document.querySelector('#start-camera');
  startCamera?.addEventListener('click', async () => {
    if (submitting) return;
    if (!('BarcodeDetector' in window) || !navigator.mediaDevices?.getUserMedia) {
      alert('Pemindaian kamera tidak tersedia. Gunakan pemindai QR eksternal atau Presensi Manual.');
      return;
    }

    startCamera.disabled = true;
    try {
      const scanner = new BarcodeDetector({ formats: ['qr_code'] });
      const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
      video.srcObject = stream;

      const tick = async () => {
        let codes = [];
        try {
          codes = await scanner.detect(video);
        } catch {
          // The first frame may not yet be available.
        }
        const token = codes.map((code) => code.rawValue.trim()).find((value) => /^SP14:[1-9][0-9]*:[a-f0-9]{64}$/.test(value));
        if (!token || submitting) {
          setTimeout(tick, 300);
          return;
        }

        stream.getTracks().forEach((track) => track.stop());
        video.srcObject = null;
        startCamera.disabled = false;
        input.value = token;
        form.requestSubmit();
      };
      tick();
    } catch (error) {
      startCamera.disabled = false;
      alert('Kamera gagal dibuka: ' + error.message);
    }
  });
  if('serviceWorker' in navigator && location.protocol==='https:')navigator.serviceWorker.register('/service-worker.js').catch(()=>{});
  update().then(() => {
    if (navigator.onLine) return sync();
  }).catch(() => {
    state.textContent = 'Antrean offline tidak tersedia. Presensi QR dapat dikirim saat online.';
  });
})();
