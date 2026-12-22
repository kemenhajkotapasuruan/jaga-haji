const CURRENT_SETTINGS_VERSION = 2;

const DEFAULT_SETTINGS = {
  settingsVersion: CURRENT_SETTINGS_VERSION,
  mitigasiBaseUrl: 'https://jaga-haji.kemenhajkotapasuruan.id',
  syncToken: '',
  hijriYear: '1448',
  pelunasanStages: '1',
  extractMode: 'auto', // 'auto' (Export XLS dulu, fallback tabel) | 'table' (baca tabel langsung)
  istithaahMode: 'all_dropdowns', // 'all_dropdowns' | 'current'
  overwriteIdentity: false,
  enabledModules: {
    pelunasan: true,
    dokumen: true,
    istithaah: true,
    mutasi_prov: true,
    mutasi_kab_keluar: true,
    mutasi_kab_masuk: true,
    penggabungan: true,
  },
};

function normalizeBaseUrl(rawUrl) {
  let clean = String(rawUrl || DEFAULT_SETTINGS.mitigasiBaseUrl).trim().replace(/\/+$/, '');
  clean = clean.replace(/\/admin$/i, '');
  return clean || DEFAULT_SETTINGS.mitigasiBaseUrl;
}

async function getSettings() {
  const stored = await chrome.storage.local.get('settings');
  const raw = stored.settings || {};
  const merged = {
    ...DEFAULT_SETTINGS,
    ...raw,
    enabledModules: {
      ...DEFAULT_SETTINGS.enabledModules,
      ...(raw.enabledModules || {}),
    },
  };

  // Auto-migrate v1 default localhost URL to production jaga-haji domain once
  if (!raw.settingsVersion || raw.settingsVersion < CURRENT_SETTINGS_VERSION) {
    if (!raw.mitigasiBaseUrl || /^https?:\/\/(localhost|127\.0\.0\.1)\/mitigasi(\/admin)?\/?$/i.test(raw.mitigasiBaseUrl)) {
      merged.mitigasiBaseUrl = DEFAULT_SETTINGS.mitigasiBaseUrl;
    }
    merged.settingsVersion = CURRENT_SETTINGS_VERSION;
    await chrome.storage.local.set({ settings: merged });
  }

  merged.mitigasiBaseUrl = normalizeBaseUrl(merged.mitigasiBaseUrl);
  return merged;
}

async function saveSettings(partial) {
  const current = await getSettings();
  const next = {
    ...current,
    ...partial,
    settingsVersion: CURRENT_SETTINGS_VERSION,
    enabledModules: {
      ...current.enabledModules,
      ...(partial.enabledModules || {}),
    },
  };
  next.mitigasiBaseUrl = normalizeBaseUrl(next.mitigasiBaseUrl);
  await chrome.storage.local.set({ settings: next });
  return next;
}

function buildApiUrl(baseUrl, path) {
  const cleanBase = normalizeBaseUrl(baseUrl);
  return `${cleanBase}/api/siskohat-sync${path}`;
}

function buildHeaders(settings, extra = {}) {
  const headers = {
    Accept: 'application/json',
    ...extra,
  };
  if (settings.syncToken && settings.syncToken.trim() !== '') {
    headers['X-Siskohat-Sync-Token'] = settings.syncToken.trim();
  }
  return headers;
}

async function parseJsonResponse(resp) {
  const text = await resp.text();
  let data = null;
  try {
    data = JSON.parse(text);
  } catch {
    data = { ok: false, message: text.slice(0, 300) || `HTTP ${resp.status}` };
  }
  if (!resp.ok) {
    const errMsg = data?.message || `Gagal (HTTP ${resp.status})`;
    throw new Error(errMsg);
  }
  return data;
}

function base64ToBlob(base64, mimeType) {
  const binaryString = atob(base64);
  const len = binaryString.length;
  const bytes = new Uint8Array(len);
  for (let i = 0; i < len; i++) {
    bytes[i] = binaryString.charCodeAt(i);
  }
  return new Blob([bytes], { type: mimeType || 'application/vnd.ms-excel' });
}

chrome.runtime.onMessage.addListener((msg, _sender, sendResponse) => {
  (async () => {
    try {
      if (msg.type === 'GET_SETTINGS') {
        const settings = await getSettings();
        sendResponse({ ok: true, settings });
        return;
      }

      if (msg.type === 'SAVE_SETTINGS') {
        const settings = await saveSettings(msg.settings || {});
        sendResponse({ ok: true, settings });
        return;
      }

      const settings = await getSettings();

      if (msg.type === 'MITIGASI_STATUS') {
        const url = buildApiUrl(msg.baseUrl || settings.mitigasiBaseUrl, '/status');
        const customSettings = {
          ...settings,
          syncToken: msg.syncToken !== undefined ? msg.syncToken : settings.syncToken,
        };
        const resp = await fetch(url, {
          method: 'GET',
          headers: buildHeaders(customSettings),
        });
        const data = await parseJsonResponse(resp);
        sendResponse({ ok: true, data });
        return;
      }

      if (msg.type === 'MITIGASI_IMPORT_ROWS') {
        const url = buildApiUrl(settings.mitigasiBaseUrl, '/import-rows');
        const resp = await fetch(url, {
          method: 'POST',
          headers: buildHeaders(settings, { 'Content-Type': 'application/json' }),
          body: JSON.stringify({
            source_type: msg.sourceType,
            rows: msg.rows,
            file_name: msg.fileName || null,
            sheet_name: msg.sheetName || null,
            dry_run: Boolean(msg.dryRun),
            overwrite_identity: Boolean(
              msg.overwriteIdentity !== undefined ? msg.overwriteIdentity : settings.overwriteIdentity
            ),
            run_mitigation: msg.runMitigation !== undefined ? Boolean(msg.runMitigation) : true,
          }),
        });
        const data = await parseJsonResponse(resp);
        sendResponse({ ok: true, data });
        return;
      }

      if (msg.type === 'MITIGASI_IMPORT_FILE') {
        const url = buildApiUrl(settings.mitigasiBaseUrl, '/import-file');
        const blob = base64ToBlob(msg.base64, msg.mimeType);
        const formData = new FormData();
        formData.append('source_type', msg.sourceType);
        formData.append('file', blob, msg.fileName || `SISKOHAT_${msg.sourceType}.xls`);
        if (msg.sheetName) formData.append('sheet_name', msg.sheetName);
        formData.append('dry_run', msg.dryRun ? '1' : '0');
        formData.append(
          'overwrite_identity',
          (msg.overwriteIdentity !== undefined ? msg.overwriteIdentity : settings.overwriteIdentity) ? '1' : '0'
        );
        formData.append(
          'run_mitigation',
          (msg.runMitigation !== undefined ? msg.runMitigation : true) ? '1' : '0'
        );

        const resp = await fetch(url, {
          method: 'POST',
          headers: buildHeaders(settings),
          body: formData,
        });
        const data = await parseJsonResponse(resp);
        sendResponse({ ok: true, data });
        return;
      }

      if (msg.type === 'MITIGASI_RUN_MITIGATION') {
        const url = buildApiUrl(settings.mitigasiBaseUrl, '/run-mitigation');
        const resp = await fetch(url, {
          method: 'POST',
          headers: buildHeaders(settings, { 'Content-Type': 'application/json' }),
          body: JSON.stringify({}),
        });
        const data = await parseJsonResponse(resp);
        sendResponse({ ok: true, data });
        return;
      }

      sendResponse({ ok: false, error: `Unknown message type: ${msg.type}` });
    } catch (err) {
      sendResponse({ ok: false, error: err?.message || String(err) });
    }
  })();

  return true;
});
