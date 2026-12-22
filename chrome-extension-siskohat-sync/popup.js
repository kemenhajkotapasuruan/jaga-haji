const SOURCE_LABELS = {
  PELUNASAN: 'Pelunasan',
  VERIFIKASI_VISA: 'Monitoring Dokumen',
  ISTITHAAH: 'Istithaah',
  MUTASI: 'Mutasi',
  PENGGABUNGAN: 'Penggabungan',
};

function sendBg(msg) {
  return new Promise((resolve, reject) => {
    chrome.runtime.sendMessage(msg, (resp) => {
      if (chrome.runtime.lastError) {
        reject(new Error(chrome.runtime.lastError.message));
        return;
      }
      if (!resp || !resp.ok) {
        reject(new Error(resp?.error || 'Gagal memproses permintaan'));
        return;
      }
      resolve(resp);
    });
  });
}

function normalizeBaseUrl(rawUrl) {
  return String(rawUrl || 'https://jaga-haji.kemenhajkotapasuruan.id')
    .trim()
    .replace(/\/+$/, '')
    .replace(/\/admin$/i, '');
}

function updateLinks(baseUrl) {
  const clean = normalizeBaseUrl(baseUrl);
  document.getElementById('openAdminLink').href = `${clean}/admin`;
  document.getElementById('openBatchesLink').href = `${clean}/admin/import-batches`;
}

async function loadSettings() {
  const res = await sendBg({ type: 'GET_SETTINGS' });
  const s = res.settings;
  document.getElementById('mitigasiBaseUrl').value = s.mitigasiBaseUrl || 'https://jaga-haji.kemenhajkotapasuruan.id';
  document.getElementById('syncToken').value = s.syncToken || '';
  document.getElementById('hijriYear').value = s.hijriYear || '1448';
  document.getElementById('pelunasanStages').value = s.pelunasanStages || '1';
  document.getElementById('extractMode').value = s.extractMode || 'auto';
  document.getElementById('istithaahMode').value = s.istithaahMode || 'all_dropdowns';
  document.getElementById('overwriteIdentity').checked = Boolean(s.overwriteIdentity);
  updateLinks(s.mitigasiBaseUrl);
}

async function checkConnection() {
  const statusLine = document.getElementById('status-line');
  const statusPill = document.getElementById('status-pill');
  const latestList = document.getElementById('latest-list');

  const baseUrl = document.getElementById('mitigasiBaseUrl').value.trim();
  const syncToken = document.getElementById('syncToken').value.trim();
  updateLinks(baseUrl);

  statusPill.textContent = 'Cek...';
  statusPill.className = 'pill';

  try {
    const res = await sendBg({ type: 'MITIGASI_STATUS', baseUrl, syncToken });
    const data = res.data;
    const season = data.active_season ? `${data.active_season.name}` : 'Musim belum aktif';
    statusLine.textContent = `Terhubung • ${season}`;
    statusPill.textContent = 'Online';
    statusPill.className = 'pill ok';

    const latest = data.latest_batches || {};
    latestList.innerHTML = Object.entries(SOURCE_LABELS)
      .map(([code, label]) => {
        const b = latest[code];
        if (!b) {
          return `<div class="latest-row"><strong>${label}</strong><span class="latest-meta">Belum pernah import</span></div>`;
        }
        return `
          <div class="latest-row">
            <strong>${label}</strong>
            <span class="latest-meta">${b.total_rows} brs • ${b.created_at?.slice(5, 16) || ''}</span>
          </div>
        `;
      })
      .join('');
  } catch (err) {
    statusLine.textContent = err.message;
    statusPill.textContent = 'Offline';
    statusPill.className = 'pill err';
    latestList.innerHTML = `<div class="muted">Pastikan URL benar, perubahan sudah di-deploy ke server, & Token API cocok.</div>`;
  }
}

document.getElementById('saveBtn').addEventListener('click', async () => {
  const msgEl = document.getElementById('save-msg');
  msgEl.className = 'save-msg';
  msgEl.textContent = 'Menyimpan...';

  try {
    const payload = {
      mitigasiBaseUrl: normalizeBaseUrl(document.getElementById('mitigasiBaseUrl').value),
      syncToken: document.getElementById('syncToken').value.trim(),
      hijriYear: document.getElementById('hijriYear').value.trim() || '1448',
      pelunasanStages: document.getElementById('pelunasanStages').value.trim() || '1',
      extractMode: document.getElementById('extractMode').value,
      istithaahMode: document.getElementById('istithaahMode').value,
      overwriteIdentity: document.getElementById('overwriteIdentity').checked,
    };

    await sendBg({ type: 'SAVE_SETTINGS', settings: payload });
    msgEl.textContent = 'Pengaturan tersimpan!';
    await checkConnection();
  } catch (err) {
    msgEl.className = 'save-msg err';
    msgEl.textContent = err.message;
  }
});

document.getElementById('testBtn').addEventListener('click', () => {
  checkConnection();
});

(async () => {
  await loadSettings();
  await checkConnection();
})();
