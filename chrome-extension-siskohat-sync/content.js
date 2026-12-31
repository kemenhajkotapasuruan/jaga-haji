/**
 * content.js (ISOLATED world on SISKOHAT Gen.2)
 * Automates reading/exporting Pelunasan, Monitoring Dokumen, Istithaah, Mutasi, & Penggabungan
 * from SISKOHAT Gen.2 (ZK Framework 5/6/7/8, with or without same-origin iframes)
 * and importing them into http://localhost/mitigasi/admin.
 */
(function () {
  if (window.__SISKOHAT_MITIGASI_CONTENT_INIT__) return;
  window.__SISKOHAT_MITIGASI_CONTENT_INIT__ = true;

  // ---------------------------------------------------------------------------
  // Module Definitions (Matched to SISKOHAT Gen.2 UI & Mitigasi Importers)
  // ---------------------------------------------------------------------------
  const MODULES = {
    pelunasan: {
      key: 'pelunasan',
      label: 'Pelunasan (Sudah Melunasi)',
      shortLabel: 'Pelunasan',
      sourceType: 'PELUNASAN',
      sheetName: 'SUDAH MELUNASI',
      menuPath: ['INFORMASI', 'INFORMASI PELUNASAN HAJI REGULER', 'SUDAH MELUNASI'],
      titleMatchers: ['SUDAH MELUNASI', 'INFO SUDAH MELUNASI'],
      actionButtons: ['Tampilkan'],
      exportButtons: ['Export Ke Excel', 'Export to xls', 'Export Excel'],
      hasExport: true,
    },
    dokumen: {
      key: 'dokumen',
      label: 'Monitoring Dokumen & Paspor',
      shortLabel: 'Dokumen & Paspor',
      sourceType: 'VERIFIKASI_VISA',
      sheetName: 'MONITORING DOKUMEN PASPOR',
      menuPath: ['MONITORING', 'MONITORING DOKUMEN', 'MONITORING DATA PASPOR DAN DOKUMEN'],
      titleMatchers: ['MONITORING DATA PASPOR DAN DOKUMEN', 'MONITORING DOKUMEN PASPOR'],
      actionButtons: ['Tampilkan'],
      exportButtons: ['Export to xls', 'Export Ke Excel', 'Export Excel'],
      hasExport: true,
    },
    istithaah: {
      key: 'istithaah',
      label: 'Istithaah Kesehatan',
      shortLabel: 'Istithaah',
      sourceType: 'ISTITHAAH',
      sheetName: 'ISTITHAAH KESEHATAN',
      menuPath: ['INFORMASI', 'INFORMASI PELUNASAN HAJI REGULER', 'INFORMASI ISTITHAAH KESEHATAN'],
      titleMatchers: ['INFORMASI ISTITHAAH KESEHATAN'],
      actionButtons: ['Tampilkan'],
      exportButtons: ['Export Ke Excel', 'Export to xls', 'Export Excel'],
      hasExport: true,
    },
    mutasi_prov: {
      key: 'mutasi_prov',
      label: 'Mutasi Antar Provinsi',
      shortLabel: 'Mutasi Prov',
      sourceType: 'MUTASI',
      sheetName: 'MUTASI ANTAR PROVINSI',
      menuPath: ['MONITORING', 'MONITORING MUTASI ANTAR PROP'],
      titleMatchers: ['MONITORING MUTASI ANTAR PROP'],
      actionButtons: ['Proses', 'Tampilkan'],
      exportButtons: ['Export Ke Excel', 'Export to xls'],
      hasExport: true,
    },
    mutasi_kab_keluar: {
      key: 'mutasi_kab_keluar',
      label: 'Mutasi Kab/Kota (Usulan/Keluar)',
      shortLabel: 'Mutasi Kab Keluar',
      sourceType: 'MUTASI',
      sheetName: 'MUTASI KELUAR ANTAR KAB/KOTA',
      menuPath: ['INFORMASI', 'INFORMASI PELUNASAN HAJI REGULER', 'INFORMASI USULAN MUTASI ANTAR KAB/KOTA'],
      titleMatchers: ['INFORMASI USULAN MUTASI ANTAR KAB/KOTA', 'INFO MUTASI'],
      actionButtons: ['Tampilkan', 'Proses'],
      exportButtons: ['Export Ke Excel', 'Export to xls'],
      hasExport: true,
    },
    mutasi_kab_masuk: {
      key: 'mutasi_kab_masuk',
      label: 'Mutasi Kab/Kota (Konfirmasi/Masuk)',
      shortLabel: 'Mutasi Kab Masuk',
      sourceType: 'MUTASI',
      sheetName: 'MUTASI MASUK ANTAR KAB/KOTA',
      menuPath: ['INFORMASI', 'INFORMASI PELUNASAN HAJI REGULER', 'INFORMASI KONFIRMASI MUTASI ANTAR KAB/KOTA'],
      titleMatchers: ['INFORMASI KONFIRMASI MUTASI ANTAR KAB/KOTA', 'INFO KONFIRMASI MUTASI'],
      actionButtons: ['Tampilkan', 'Proses'],
      exportButtons: ['Export Ke Excel', 'Export to xls'],
      hasExport: true,
    },
    penggabungan: {
      key: 'penggabungan',
      label: 'Penggabungan Mahram / Lansia',
      shortLabel: 'Penggabungan',
      sourceType: 'PENGGABUNGAN',
      sheetName: 'PENGGABUNGAN MAHRAM',
      menuPath: ['MONITORING', 'MONITORING PENDAMPING MAHRAM'],
      titleMatchers: ['PENDAMPING MAHRAM', 'PENGGABUNGAN'],
      actionButtons: ['Tampilkan', 'Proses'],
      exportButtons: ['Export Ke Excel', 'Export to xls', 'Export Excel'],
      hasExport: true,
    },
  };

  const EXTRA_DETECTORS = [
    { key: 'berhak_lunas', label: 'Belum Melunasi / Berhak Lunas', sourceType: 'BERHAK_LUNAS', matchers: ['BELUM MELUNASI', 'BERHAK LUNAS'] },
    { key: 'cadangan', label: 'Jamaah Cadangan', sourceType: 'CADANGAN', matchers: ['INFO CADANGAN', 'JAMAAH CADANGAN'] },
    { key: 'dam', label: 'Monitoring DAM', sourceType: 'DAM', matchers: ['MONITORING DAM'] },
  ];

  const ALL_MODULE_ORDER = [
    'pelunasan',
    'dokumen',
    'istithaah',
    'mutasi_prov',
    'mutasi_kab_keluar',
    'mutasi_kab_masuk',
    'penggabungan',
  ];

  // ---------------------------------------------------------------------------
  // Runtime State
  // ---------------------------------------------------------------------------
  let settings = null;
  let mitigasiStatus = null;
  let isRunning = false;
  let cancelRequested = false;
  let dockExpanded = false;
  let bridgeReqSeq = 1;
  const pendingBridgeResolvers = new Map();

  // ---------------------------------------------------------------------------
  // Bridge Messaging & Background Messaging
  // ---------------------------------------------------------------------------
  window.addEventListener('message', (event) => {
    if (event.source !== window || !event.data || event.data.source !== 'SISKOHAT_SYNC_BRIDGE') {
      return;
    }
    const msg = event.data;
    const reqId = msg.requestId;
    if (reqId && pendingBridgeResolvers.has(reqId)) {
      const resolver = pendingBridgeResolvers.get(reqId);
      if (msg.type === resolver.expectType) {
        pendingBridgeResolvers.delete(reqId);
        clearTimeout(resolver.timer);
        resolver.resolve(msg);
      }
    }
  });

  function callBridge(type, payload, expectType, timeoutMs = 8000) {
    return new Promise((resolve, reject) => {
      const requestId = `req_${Date.now()}_${bridgeReqSeq++}`;
      const timer = setTimeout(() => {
        pendingBridgeResolvers.delete(requestId);
        reject(new Error(`Timeout menunggu respons bridge (${expectType})`));
      }, timeoutMs);

      pendingBridgeResolvers.set(requestId, { expectType, resolve, reject, timer });
      window.postMessage(
        {
          source: 'SISKOHAT_SYNC_CONTENT',
          type,
          requestId,
          ...payload,
        },
        '*'
      );
    });
  }

  function sendBg(message) {
    return new Promise((resolve, reject) => {
      chrome.runtime.sendMessage(message, (resp) => {
        if (chrome.runtime.lastError) {
          reject(new Error(chrome.runtime.lastError.message));
          return;
        }
        if (!resp || !resp.ok) {
          reject(new Error(resp?.error || 'Gagal berkomunikasi dengan background ekstensi.'));
          return;
        }
        resolve(resp);
      });
    });
  }

  function sleep(ms) {
    return new Promise((r) => setTimeout(r, ms));
  }

  function checkCancelled() {
    if (cancelRequested) {
      throw new Error('Proses dibatalkan oleh pengguna.');
    }
  }

  function normText(str) {
    return String(str || '')
      .replace(/\u00A0/g, ' ')
      .replace(/\s+/g, ' ')
      .trim();
  }

  function upperNorm(str) {
    return normText(str).toUpperCase();
  }

  function isVisible(el) {
    if (!el || !el.isConnected) return false;
    const win = el.ownerDocument?.defaultView || window;
    const style = win.getComputedStyle(el);
    if (style.display === 'none' || style.visibility === 'hidden' || parseFloat(style.opacity) === 0) {
      return false;
    }
    const rect = el.getBoundingClientRect();
    return rect.width > 0 && rect.height > 0;
  }

  function smartClick(el) {
    if (!el) return;
    const win = el.ownerDocument?.defaultView || window;
    try {
      el.scrollIntoView({ block: 'nearest', behavior: 'instant' });
    } catch {}
    const opts = { bubbles: true, cancelable: true, view: win };
    try {
      el.dispatchEvent(new win.MouseEvent('mousedown', opts));
      el.dispatchEvent(new win.MouseEvent('mouseup', opts));
    } catch {}
    el.click();
  }

  // ---------------------------------------------------------------------------
  // Multi-Document / Same-Origin Iframe Discovery (Crucial for ZK WndMenu.zul!)
  // ---------------------------------------------------------------------------
  function getAllSameOriginDocs(rootDoc = document, acc = []) {
    if (!rootDoc || acc.includes(rootDoc)) return acc;
    acc.push(rootDoc);
    try {
      const frames = rootDoc.querySelectorAll('iframe, frame');
      for (const fr of frames) {
        if (fr.id === 'zk_download') continue;
        try {
          if (fr.contentDocument && fr.contentDocument.body) {
            getAllSameOriginDocs(fr.contentDocument, acc);
          }
        } catch {}
      }
    } catch {}
    return acc;
  }

  /**
   * Returns all candidate content root elements where the active SISKOHAT screen
   * may live — prioritizing visible same-origin iframes inside the center pane,
   * then .z-center-body / .z-center, then top document.body (excluding our dock & sidebar).
   */
  function getActiveContentRoots() {
    const roots = [];

    // 1. Check visible same-origin iframes (sorted largest area first)
    const iframes = Array.from(document.querySelectorAll('iframe, frame')).filter((fr) => {
      if (fr.id === 'zk_download' || fr.closest('#siskohat-mitigasi-dock')) return false;
      if (!isVisible(fr)) return false;
      try {
        return Boolean(fr.contentDocument && fr.contentDocument.body);
      } catch {
        return false;
      }
    });

    iframes.sort((a, b) => {
      const ra = a.getBoundingClientRect();
      const rb = b.getBoundingClientRect();
      return rb.width * rb.height - ra.width * ra.height;
    });

    for (const fr of iframes) {
      const doc = fr.contentDocument;
      if (doc && doc.body) {
        roots.push({ doc, root: doc.body, isIframe: true, iframe: fr });
        // Also check nested iframes inside that iframe
        const nested = Array.from(doc.querySelectorAll('iframe, frame')).filter((nfr) => {
          if (nfr.id === 'zk_download' || !isVisible(nfr)) return false;
          try {
            return Boolean(nfr.contentDocument && nfr.contentDocument.body);
          } catch {
            return false;
          }
        });
        for (const nfr of nested) {
          roots.push({ doc: nfr.contentDocument, root: nfr.contentDocument.body, isIframe: true, iframe: nfr });
        }
      }
    }

    // 2. Check ZK center pane in top document
    const centerCandidates = [
      document.querySelector('.z-center-body'),
      document.querySelector('.z-center'),
    ].filter((el) => el && isVisible(el));

    for (const c of centerCandidates) {
      if (!roots.some((r) => r.root === c)) {
        roots.push({ doc: document, root: c, isIframe: false, iframe: null });
      }
    }

    // 3. Final fallback: top document.body
    if (!roots.some((r) => r.root === document.body)) {
      roots.push({ doc: document, root: document.body, isIframe: false, iframe: null });
    }

    return roots;
  }

  function isExcludedElement(el) {
    if (!el) return true;
    if (el.closest('#siskohat-mitigasi-dock')) return true;
    if (el.ownerDocument === document && el.closest('.z-west, .z-west-body, .z-north, .z-south')) {
      return true;
    }
    return false;
  }

  function getSidebarArea() {
    const candidates = [
      document.querySelector('.z-west-body'),
      document.querySelector('.z-west'),
      document.querySelector('.z-tree'),
    ].filter(Boolean);
    for (const c of candidates) {
      if (isVisible(c)) return c;
    }
    return document.body;
  }

  // ---------------------------------------------------------------------------
  // ZK Framework Helpers (Busy Wait, Screen Detection, Tree Navigation, Filters)
  // ---------------------------------------------------------------------------
  function isZkDomBusy() {
    for (const doc of getAllSameOriginDocs(document)) {
      const loaders = doc.querySelectorAll(
        '.z-apply-loading, .z-loading, .z-modal-mask, .z-apply-mask'
      );
      for (const el of loaders) {
        if (isVisible(el)) return true;
      }
    }
    return false;
  }

  async function waitForZkIdle(maxWaitMs = 30000, quietMs = 500) {
    const start = Date.now();
    let idleSince = null;

    while (Date.now() - start < maxWaitMs) {
      checkCancelled();
      let busy = isZkDomBusy();
      if (!busy) {
        try {
          const res = await callBridge('CHECK_ZK_BUSY', {}, 'ZK_BUSY_RESULT', 1200);
          busy = Boolean(res.busy);
        } catch {}
      }

      if (busy) {
        idleSince = null;
      } else {
        if (idleSince === null) idleSince = Date.now();
        if (Date.now() - idleSince >= quietMs) {
          return true;
        }
      }
      await sleep(180);
    }
    return false;
  }

  function getCurrentBannerTitle() {
    const parts = [];
    const north = document.querySelector('.z-north');
    if (north) {
      const northText = upperNorm(north.innerText);
      if (northText) parts.push(northText);
    }

    for (const scope of getActiveContentRoots()) {
      const captions = scope.root.querySelectorAll(
        '.z-window-header, .z-panel-header, .z-caption, .z-caption-label, .z-window-embedded-header, .z-groupbox-header, .z-groupbox-hm'
      );
      for (const cap of captions) {
        if (isExcludedElement(cap) || !isVisible(cap)) continue;
        const t = upperNorm(cap.innerText);
        if (t && t.length < 150 && !parts.includes(t)) parts.push(t);
      }
    }
    return parts.join(' | ');
  }

  function detectActiveModule() {
    const banner = getCurrentBannerTitle();
    for (const key of ALL_MODULE_ORDER) {
      const mod = MODULES[key];
      if (mod.titleMatchers.some((m) => banner.includes(m))) {
        return mod;
      }
    }
    for (const ex of EXTRA_DETECTORS) {
      if (ex.matchers.some((m) => banner.includes(m))) {
        return {
          ...ex,
          sheetName: ex.label.toUpperCase(),
          actionButtons: ['Tampilkan', 'Proses'],
          exportButtons: ['Export Ke Excel', 'Export to xls', 'Export Excel'],
          hasExport: true,
        };
      }
    }

    // Fallback: inspect visible table headers in active center pane / iframe
    const tableInfo = inspectMainTable();
    if (tableInfo && tableInfo.headersFlat.length > 0) {
      const h = tableInfo.headersFlat.join(' ').toUpperCase();
      if (h.includes('KD_PORSI_AWAL') || h.includes('KD PORSI AWAL') || h.includes('KD_PORSI_GABUNG')) {
        return MODULES.penggabungan;
      }
      if (h.includes('ISTITHAAH')) return MODULES.istithaah;
      if (h.includes('BIOVISA') || h.includes('TGL PASPOR')) return MODULES.dokumen;
      if (h.includes('PROP ASAL') && h.includes('KAB TUJUAN')) return MODULES.mutasi_prov;
      if (h.includes('NO SURAT') && h.includes('EMBARKASI')) {
        return banner.includes('KONFIRMASI') ? MODULES.mutasi_kab_masuk : MODULES.mutasi_kab_keluar;
      }
      if (h.includes('BIAYA BPIH') || h.includes('JUMLAH PELUNASAN')) return MODULES.pelunasan;
    }

    return null;
  }

  function findTreeRowByLabel(label) {
    const target = upperNorm(label);
    const sidebar = getSidebarArea();
    const cells = Array.from(sidebar.querySelectorAll('.z-treecell, tr.z-treerow'));

    let best = null;
    let bestScore = 0;

    for (const cell of cells) {
      const row = cell.closest('tr.z-treerow') || cell;
      if (!isVisible(row)) continue;
      const text = upperNorm(row.innerText);
      if (!text) continue;

      let score = 0;
      if (text === target) score = 100;
      else if (text.startsWith(target)) score = 80;
      else if (target.startsWith(text) && text.length >= 16) score = 70;
      else if (text.includes(target)) score = 60;

      if (score > bestScore) {
        bestScore = score;
        best = row;
      }
    }

    return best;
  }

  async function waitUntilScreenReady(mod, maxWaitMs = 12000) {
    const start = Date.now();
    while (Date.now() - start < maxWaitMs) {
      checkCancelled();
      const banner = getCurrentBannerTitle();
      const bannerMatches = !mod || !mod.titleMatchers || mod.titleMatchers.some((m) => banner.includes(m));
      const actionBtn = findButtonInContent(mod?.actionButtons || ['Tampilkan', 'Proses']);
      if (actionBtn && (bannerMatches || Date.now() - start > 3000)) {
        await waitForZkIdle(8000, 300);
        return true;
      }
      await sleep(250);
    }
    return false;
  }

  async function openMenuPath(menuPath, mod) {
    for (let i = 0; i < menuPath.length; i++) {
      checkCancelled();
      const label = menuPath[i];
      const isLeaf = i === menuPath.length - 1;
      const nextLabel = !isLeaf ? menuPath[i + 1] : null;

      if (nextLabel && findTreeRowByLabel(nextLabel)) {
        continue;
      }

      let row = findTreeRowByLabel(label);
      if (!row) {
        await sleep(400);
        row = findTreeRowByLabel(label);
      }
      if (!row) {
        throw new Error(`Menu "${label}" tidak ditemukan di sidebar SISKOHAT.`);
      }

      row.scrollIntoView({ block: 'center', behavior: 'instant' });
      await sleep(120);

      if (!isLeaf) {
        const expander = row.querySelector(
          '.z-tree-icon, .z-tree-ico, .z-tree-root-close, .z-tree-tee-close, .z-tree-last-close, [class*="close"]'
        );
        if (expander && isVisible(expander)) {
          smartClick(expander);
        } else {
          const clickTarget = row.querySelector('.z-treecell-content, .z-label') || row;
          smartClick(clickTarget);
        }
        await waitForZkIdle(8000, 300);

        if (nextLabel && !findTreeRowByLabel(nextLabel)) {
          const clickTarget = row.querySelector('.z-treecell-content, .z-label') || row;
          smartClick(clickTarget);
          await waitForZkIdle(8000, 300);
        }
      } else {
        const clickTarget = row.querySelector('.z-treecell-content, .z-label, .z-treecell') || row;
        smartClick(clickTarget);
        await sleep(450);
        await waitForZkIdle(15000, 500);
        await waitUntilScreenReady(mod, 10000);
      }
    }
  }

  // ---------------------------------------------------------------------------
  // Universal Button / Input / Combobox Discovery (ZK 5/6/7/8 + Iframe-Aware)
  // ---------------------------------------------------------------------------
  const BUTTON_SELECTOR = [
    'button',
    'input[type="button"]',
    'input[type="submit"]',
    '.z-button',
    '.z-button-os',
    '.z-button-cm',
    '.z-toolbarbutton',
    '.z-toolbarbutton-cnt',
    '[role="button"]',
  ].join(', ');

  function getButtonLabel(el) {
    if (!el) return '';
    if (el.tagName === 'INPUT') return upperNorm(el.value);
    return upperNorm(el.innerText || el.textContent || el.getAttribute('title') || '');
  }

  function findButtonInContent(labelList) {
    const targets = labelList.map((w) => upperNorm(w));
    const scopes = getActiveContentRoots();

    for (const scope of scopes) {
      const candidates = Array.from(scope.root.querySelectorAll(BUTTON_SELECTOR)).filter(
        (el) => !isExcludedElement(el) && isVisible(el)
      );

      // First pass: exact label match
      for (const target of targets) {
        const exact = candidates.find((el) => getButtonLabel(el) === target);
        if (exact) {
          return exact.closest('button, .z-button, .z-button-os, .z-toolbarbutton') || exact;
        }
      }

      // Second pass: contains match (for buttons like "Export Ke Excel " or icons + text)
      for (const target of targets) {
        const partial = candidates.find((el) => {
          const lbl = getButtonLabel(el);
          return lbl && lbl.length <= 40 && lbl.includes(target);
        });
        if (partial) {
          return partial.closest('button, .z-button, .z-button-os, .z-toolbarbutton') || partial;
        }
      }
    }

    // Third pass: ultra-broad text search for clickable elements (e.g., ZK 5 table-based buttons)
    for (const scope of scopes) {
      const allEls = Array.from(scope.root.querySelectorAll('td, span, a, div')).filter(
        (el) => !isExcludedElement(el) && isVisible(el) && el.children.length <= 2
      );
      for (const target of targets) {
        const hit = allEls.find((el) => upperNorm(el.innerText) === target);
        if (hit) {
          const btnWrap = hit.closest('button, .z-button, .z-button-os, .z-toolbarbutton, a');
          return btnWrap || hit;
        }
      }
    }

    return null;
  }

  function collectDiagnosticSummary() {
    const scopes = getActiveContentRoots();
    const iframeCount = scopes.filter((s) => s.isIframe).length;
    const btnLabels = [];
    for (const scope of scopes) {
      const els = Array.from(scope.root.querySelectorAll(BUTTON_SELECTOR)).filter(
        (el) => !isExcludedElement(el) && isVisible(el)
      );
      for (const el of els) {
        const lbl = getButtonLabel(el);
        if (lbl && lbl.length <= 30 && !btnLabels.includes(lbl)) btnLabels.push(lbl);
      }
    }
    return `iframes=${iframeCount}, banner="${getCurrentBannerTitle().slice(0, 60)}", btns=[${btnLabels.slice(0, 8).join(', ')}]`;
  }

  function findInputNearLabel(labelPatterns) {
    const patterns = labelPatterns.map((p) => upperNorm(p));
    const scopes = getActiveContentRoots();

    for (const scope of scopes) {
      const candidates = Array.from(scope.root.querySelectorAll('td, span, label, div')).filter((el) => {
        if (isExcludedElement(el) || !isVisible(el)) return false;
        if (el.closest('.z-listbox-body, .z-grid-body')) return false;
        const t = upperNorm(el.innerText);
        if (!t || t.length > 45) return false;
        return patterns.some((p) => t === p || t === `${p} :` || t === `${p}:` || t.startsWith(p));
      });

      candidates.sort((a, b) => a.innerText.length - b.innerText.length);

      for (const labelEl of candidates) {
        const td = labelEl.closest('td');
        if (td) {
          const cellsToCheck = [td, td.nextElementSibling, td.nextElementSibling?.nextElementSibling].filter(Boolean);
          for (const cell of cellsToCheck) {
            const inp = cell.querySelector(
              'input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"]):not([disabled])'
            );
            if (inp && isVisible(inp)) return inp;
          }
        }

        const parent = labelEl.parentElement;
        if (parent) {
          const inp = parent.querySelector(
            'input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"]):not([disabled])'
          );
          if (inp && isVisible(inp)) return inp;
        }
      }
    }
    return null;
  }

  function findCheckboxNearLabel(labelPatterns) {
    const patterns = labelPatterns.map((p) => upperNorm(p));
    for (const scope of getActiveContentRoots()) {
      const checkboxes = Array.from(scope.root.querySelectorAll('input[type="checkbox"]')).filter(
        (cb) => !isExcludedElement(cb) && isVisible(cb)
      );
      for (const cb of checkboxes) {
        const wrap = cb.closest('.z-checkbox, td, span, label') || cb.parentElement;
        if (!wrap) continue;
        const t = upperNorm(wrap.innerText);
        if (patterns.some((p) => t.includes(p))) return cb;
      }
    }
    return null;
  }

  async function setInputValue(inputEl, newValue) {
    if (!inputEl) return false;
    const strVal = String(newValue ?? '');
    if (inputEl.id) {
      try {
        await callBridge(
          'SET_ZK_INPUT_VALUE',
          { elementId: inputEl.id, value: strVal },
          'SET_ZK_INPUT_VALUE_RESULT',
          2000
        );
        await sleep(150);
        return true;
      } catch {}
    }

    const win = inputEl.ownerDocument?.defaultView || window;
    inputEl.focus();
    inputEl.value = strVal;
    inputEl.dispatchEvent(new win.Event('input', { bubbles: true }));
    inputEl.dispatchEvent(new win.Event('change', { bubbles: true }));
    inputEl.blur();
    await sleep(150);
    return true;
  }

  function getComboboxButton(inputEl) {
    if (!inputEl) return null;
    const combo = inputEl.closest('.z-combobox, .z-combobox-rounded, .z-bandbox, .z-datebox') || inputEl.parentElement;
    if (!combo) return null;
    return combo.querySelector(
      '.z-combobox-button, .z-combobox-btn, .z-combobox-rounded-btn, .z-combobox-icon, a, i'
    );
  }

  function getVisibleComboPopup(preferredDoc) {
    const docs = preferredDoc ? [preferredDoc, ...getAllSameOriginDocs(document).filter((d) => d !== preferredDoc)] : getAllSameOriginDocs(document);
    for (const doc of docs) {
      const popups = Array.from(
        doc.querySelectorAll('.z-combobox-popup, .z-combobox-pp, .z-combobox-rounded-pp')
      ).filter(isVisible);
      if (popups.length > 0) return popups[popups.length - 1];
    }
    return null;
  }

  async function closeAnyComboPopup(preferredDoc) {
    const popup = getVisibleComboPopup(preferredDoc);
    if (popup) {
      (popup.ownerDocument?.body || document.body).click();
      await sleep(120);
    }
  }

  async function openComboAndListOptions(inputEl) {
    const doc = inputEl.ownerDocument || document;
    await closeAnyComboPopup(doc);
    const btn = getComboboxButton(inputEl);
    if (!btn) return [];

    smartClick(btn);
    await sleep(280);
    await waitForZkIdle(5000, 150);

    const popup = getVisibleComboPopup(doc);
    if (!popup) return [];

    const items = Array.from(popup.querySelectorAll('.z-comboitem')).filter(isVisible);
    const options = items
      .map((item, idx) => ({
        index: idx,
        text: normText(item.innerText),
      }))
      .filter((o) => o.text !== '');

    await closeAnyComboPopup(doc);
    return options;
  }

  async function selectComboOption(inputEl, targetText) {
    if (!inputEl) return false;
    const wanted = upperNorm(targetText);
    if (upperNorm(inputEl.value) === wanted) return true;

    const doc = inputEl.ownerDocument || document;
    await closeAnyComboPopup(doc);
    const btn = getComboboxButton(inputEl);
    if (!btn) {
      await setInputValue(inputEl, targetText);
      return true;
    }

    smartClick(btn);
    await sleep(280);
    await waitForZkIdle(5000, 150);

    const popup = getVisibleComboPopup(doc);
    if (!popup) {
      await setInputValue(inputEl, targetText);
      return true;
    }

    const items = Array.from(popup.querySelectorAll('.z-comboitem')).filter(isVisible);
    let match = items.find((i) => upperNorm(i.innerText) === wanted);
    if (!match) {
      match = items.find((i) => upperNorm(i.innerText).includes(wanted));
    }

    if (match) {
      smartClick(match);
      await sleep(250);
      await waitForZkIdle(8000, 250);
      return true;
    }

    await closeAnyComboPopup(doc);
    return false;
  }

  // ---------------------------------------------------------------------------
  // ZK Table Scraper (Multi-Row Header + Auto-Pagination + ROD Scroll + Iframe)
  // ---------------------------------------------------------------------------
  function findMainDataWidget() {
    const widgets = [];
    for (const scope of getActiveContentRoots()) {
      const found = Array.from(scope.root.querySelectorAll('.z-listbox, .z-grid')).filter((w) => {
        if (isExcludedElement(w) || !isVisible(w)) return false;
        const hasHeaders = w.querySelector('.z-listheader, .z-column, .z-auxheader');
        return Boolean(hasHeaders);
      });
      for (const w of found) {
        if (!widgets.includes(w)) widgets.push(w);
      }
    }

    if (widgets.length === 0) return null;
    widgets.sort((a, b) => {
      const colsA = a.querySelectorAll('.z-listheader, .z-column').length;
      const colsB = b.querySelectorAll('.z-listheader, .z-column').length;
      if (colsB !== colsA) return colsB - colsA;
      const rA = a.getBoundingClientRect();
      const rB = b.getBoundingClientRect();
      return rB.width * rB.height - rA.width * rA.height;
    });
    return widgets[0];
  }

  function extractHeaderRows(widget) {
    const headContainer =
      widget.querySelector('.z-listbox-header, .z-grid-header') || widget;

    const headerTrs = Array.from(
      headContainer.querySelectorAll('tr.z-auxhead, tr.z-listhead, tr.z-columns')
    ).filter((tr) => {
      const cells = tr.querySelectorAll('th, td');
      return cells.length > 0 && Array.from(cells).some((c) => normText(c.innerText) !== '');
    });

    if (headerTrs.length === 0) {
      const headers = Array.from(widget.querySelectorAll('.z-listheader, .z-column'))
        .filter((h) => !h.classList.contains('z-listheader-faker'))
        .map((h) => normText(h.innerText));
      return headers.length > 0 ? [headers] : [];
    }

    const matrix = [];
    for (let r = 0; r < headerTrs.length; r++) {
      if (!matrix[r]) matrix[r] = [];
      let colCursor = 0;
      const cells = Array.from(headerTrs[r].children).filter(
        (c) =>
          (c.tagName === 'TH' || c.tagName === 'TD') &&
          !c.classList.contains('z-listhead-bar') &&
          !c.classList.contains('z-columns-bar') &&
          !c.classList.contains('z-auxhead-bar') &&
          !c.classList.contains('z-listheader-faker')
      );

      for (const cell of cells) {
        while (matrix[r][colCursor] !== undefined) colCursor++;
        const colSpan = Math.max(1, parseInt(cell.getAttribute('colspan') || '1', 10));
        const rowSpan = Math.max(1, parseInt(cell.getAttribute('rowspan') || '1', 10));
        const text = normText(cell.innerText);

        for (let rr = 0; rr < rowSpan; rr++) {
          if (!matrix[r + rr]) matrix[r + rr] = [];
          for (let cc = 0; cc < colSpan; cc++) {
            matrix[r + rr][colCursor + cc] = rr === 0 && cc === 0 ? text : '';
          }
        }
        colCursor += colSpan;
      }
    }

    const maxCols = Math.max(...matrix.map((row) => row.length), 0);
    const normalized = matrix.map((row) => {
      const out = [];
      for (let i = 0; i < maxCols; i++) out.push(row[i] ?? '');
      return out;
    });

    while (
      normalized.length > 0 &&
      normalized[0].length > 0 &&
      normalized.every((row) => row[row.length - 1] === '')
    ) {
      normalized.forEach((row) => row.pop());
    }

    return normalized;
  }

  function isWidgetEmpty(widget) {
    if (!widget) return true;
    const emptyEl = widget.querySelector('.z-listbox-emptybody, .z-grid-emptybody, .z-listbox-empty-body');
    if (emptyEl && isVisible(emptyEl)) {
      const txt = upperNorm(emptyEl.innerText);
      if (txt.includes('TIDAK ADA DATA')) return true;
    }
    const body = widget.querySelector('.z-listbox-body, .z-grid-body');
    if (body) {
      const rows = body.querySelectorAll('tr.z-listitem, tr.z-row');
      if (rows.length === 0) return true;
    }
    return false;
  }

  function extractVisibleDataRows(widget) {
    const body = widget.querySelector('.z-listbox-body, .z-grid-body') || widget;
    const trs = Array.from(body.querySelectorAll('tr.z-listitem, tr.z-row')).filter((tr) => {
      if (tr.classList.contains('z-listgroup')) return false;
      const txt = upperNorm(tr.innerText);
      if (!txt || txt.includes('TIDAK ADA DATA')) return false;
      return true;
    });

    const out = [];
    for (const tr of trs) {
      const cells = Array.from(tr.children).filter(
        (c) => c.tagName === 'TD' && !c.classList.contains('z-listcell-faker')
      );
      if (cells.length === 0) continue;

      const vals = cells.map((td) => {
        const txt = normText(td.innerText);
        if (txt !== '') return txt;
        const cb = td.querySelector('input[type="checkbox"]');
        if (cb) return cb.checked ? 'Sudah' : 'Belum';
        return '';
      });
      if (vals.some((v) => v !== '')) {
        out.push({ id: tr.id || '', values: vals });
      }
    }
    return out;
  }

  function inspectMainTable() {
    const widget = findMainDataWidget();
    if (!widget) return null;
    const headerRows = extractHeaderRows(widget);
    const headersFlat = headerRows.flat().filter(Boolean);
    return { widget, headerRows, headersFlat, empty: isWidgetEmpty(widget) };
  }

  function findPagingContainer(widget) {
    const doc = widget.ownerDocument || document;
    const roots = [widget, widget.parentElement, widget.parentElement?.parentElement, doc.body].filter(Boolean);
    for (const root of roots) {
      const paging = root.querySelector('.z-paging, .z-paging-os');
      if (paging && isVisible(paging)) return paging;
    }
    return null;
  }

  function getPagingState(widget) {
    const paging = findPagingContainer(widget);
    if (!paging) return null;

    const inp = paging.querySelector('input.z-paging-inp, input.z-paging-input, input[type="text"]');
    const current = inp ? parseInt(String(inp.value || '').replace(/\D+/g, ''), 10) : NaN;

    let total = NaN;
    const textEls = paging.querySelectorAll('.z-paging-text, span');
    for (const el of textEls) {
      const m = String(el.innerText || '').match(/\/\s*(\d+)/);
      if (m && m[1]) {
        total = parseInt(m[1], 10);
        break;
      }
    }
    if (Number.isNaN(total)) {
      const m = String(paging.innerText || '').match(/\/\s*(\d+)/);
      if (m && m[1]) total = parseInt(m[1], 10);
    }

    return {
      paging,
      current: Number.isNaN(current) ? null : current,
      total: Number.isNaN(total) ? null : total,
    };
  }

  function isPagingButtonDisabled(btn) {
    if (!btn) return true;
    if (btn.disabled || btn.getAttribute('disabled') !== null || btn.getAttribute('aria-disabled') === 'true') {
      return true;
    }
    let cur = btn;
    for (let depth = 0; depth < 5 && cur; depth++) {
      const cls = String(cur.className || '');
      if (/disd|disabled/i.test(cls)) return true;
      cur = cur.parentElement;
    }
    return false;
  }

  function findNextPageButton(widget) {
    const state = getPagingState(widget);
    if (state && state.current !== null && state.total !== null && state.current >= state.total) {
      return null;
    }

    const container = state?.paging || widget.parentElement || widget;
    const nextBtn = container.querySelector('.z-paging-next, button[name*="next"]');
    if (!nextBtn || !isVisible(nextBtn)) return null;
    if (isPagingButtonDisabled(nextBtn)) return null;
    return nextBtn;
  }

  async function scrapeAllPagesFromTable(logFn) {
    const info = inspectMainTable();
    if (!info || info.headerRows.length === 0) {
      throw new Error('Tabel data SISKOHAT tidak ditemukan di layar aktif.');
    }
    if (info.empty) {
      return { headerRows: info.headerRows, dataRows: [] };
    }

    const widget = info.widget;
    const allDataRows = [];
    const seenRowFingerprints = new Set();

    const collectCurrentView = () => {
      let added = 0;
      const visibleRows = extractVisibleDataRows(widget);
      for (const r of visibleRows) {
        const fp = r.values.join('||');
        if (!seenRowFingerprints.has(fp)) {
          seenRowFingerprints.add(fp);
          allDataRows.push(r.values);
          added++;
        }
      }
      return added;
    };

    // If table is currently on page > 1, jump back to page 1 first so no rows are missed
    const initialPaging = getPagingState(widget);
    if (initialPaging && initialPaging.current && initialPaging.current > 1) {
      const firstBtn = initialPaging.paging.querySelector('.z-paging-first');
      if (firstBtn && isVisible(firstBtn) && !isPagingButtonDisabled(firstBtn)) {
        firstBtn.click();
        await sleep(300);
        await waitForZkIdle(10000, 350);
      }
    }

    let pageNum = 1;
    const maxPages = 100;

    while (pageNum <= maxPages) {
      checkCancelled();
      collectCurrentView();

      const body = widget.querySelector('.z-listbox-body, .z-grid-body');
      const pagingBefore = getPagingState(widget);
      const nextBtn = findNextPageButton(widget);

      if (body && !pagingBefore && !nextBtn && body.scrollHeight > body.clientHeight + 30) {
        const step = Math.max(200, Math.floor(body.clientHeight * 0.8));
        body.scrollTop = 0;
        await sleep(150);
        collectCurrentView();

        let guard = 0;
        while (body.scrollTop + body.clientHeight < body.scrollHeight - 5 && guard < 120) {
          checkCancelled();
          body.scrollTop += step;
          await sleep(180);
          await waitForZkIdle(5000, 120);
          collectCurrentView();
          guard++;
        }
        body.scrollTop = 0;
        break;
      }

      if (!nextBtn) break;

      const prevPage = pagingBefore?.current ?? pageNum;
      const prevFirst = extractVisibleDataRows(widget)[0]?.values.join('||') || '';
      const totalLabel = pagingBefore?.total ? `/${pagingBefore.total}` : '';
      pageNum++;
      if (logFn) logFn(`Membaca halaman ${pageNum}${totalLabel} (${allDataRows.length} baris sejauh ini)...`);

      // Single native click to avoid double-advancing ZK paging widgets
      nextBtn.click();
      await sleep(300);
      await waitForZkIdle(15000, 350);

      let flipped = false;
      let waited = 0;
      while (waited < 4000) {
        const curPage = getPagingState(widget)?.current;
        const curFirst = extractVisibleDataRows(widget)[0]?.values.join('||') || '';
        if ((curPage && curPage !== prevPage) || (curFirst && curFirst !== prevFirst)) {
          flipped = true;
          break;
        }
        await sleep(200);
        waited += 200;
      }

      if (!flipped) {
        // Page did not advance (already at last page) -> stop cleanly
        break;
      }
    }

    return { headerRows: info.headerRows, dataRows: allDataRows };
  }

  // ---------------------------------------------------------------------------
  // Export XLS Capture Engine (Preferred when screen has Export button)
  // ---------------------------------------------------------------------------
  async function tryCaptureExportFile(mod, logFn) {
    const exportBtn = findButtonInContent(mod.exportButtons || ['Export Ke Excel', 'Export to xls']);
    if (!exportBtn) {
      return null;
    }

    const tableInfo = inspectMainTable();
    if (tableInfo && tableInfo.empty) {
      return { empty: true };
    }

    const requestId = `dl_${Date.now()}_${bridgeReqSeq++}`;
    logFn(`Mengklik "${normText(exportBtn.innerText || exportBtn.value)}" & menangkap file Excel...`);

    const capturePromise = new Promise((resolve, reject) => {
      const timer = setTimeout(() => {
        pendingBridgeResolvers.delete(requestId);
        window.postMessage(
          { source: 'SISKOHAT_SYNC_CONTENT', type: 'CANCEL_DOWNLOAD_CAPTURE', requestId },
          '*'
        );
        reject(new Error('Timeout menangkap download Excel (fallback ke baca tabel).'));
      }, 20000);

      pendingBridgeResolvers.set(requestId, {
        expectType: 'DOWNLOAD_CAPTURED',
        resolve,
        reject,
        timer,
      });
    });

    window.postMessage(
      {
        source: 'SISKOHAT_SYNC_CONTENT',
        type: 'ARM_DOWNLOAD_CAPTURE',
        requestId,
        timeoutMs: 20000,
      },
      '*'
    );
    await sleep(120);

    smartClick(exportBtn);

    const captured = await capturePromise;
    if (!captured.ok) {
      throw new Error(captured.error || 'Gagal menangkap file export.');
    }
    return captured;
  }

  // ---------------------------------------------------------------------------
  // Per-Module Sync Workflows
  // ---------------------------------------------------------------------------
  async function clickActionAndWait(mod, logFn) {
    let btn = findButtonInContent(mod.actionButtons || ['Tampilkan', 'Proses']);
    if (!btn) {
      // Wait briefly in case ZK is still rendering the panel
      await waitUntilScreenReady(mod, 5000);
      btn = findButtonInContent(mod.actionButtons || ['Tampilkan', 'Proses']);
    }
    if (!btn) {
      const diag = collectDiagnosticSummary();
      if (logFn) logFn(`Diagnostik DOM: ${diag}`, 'warn');
      throw new Error(`Tombol Tampilkan/Proses tidak ditemukan di layar ${mod.label}.`);
    }
    logFn(`Menekan "${normText(btn.innerText || btn.value)}"...`);
    smartClick(btn);
    await sleep(450);
    await waitForZkIdle(35000, 650);
  }

  async function extractAndUploadCurrentScreen(mod, options, logFn) {
    const { dryRun = false, runMitigation = true, customFileName = null, sheetNameOverride = null } = options;
    const sheetName = sheetNameOverride || mod.sheetName;
    const useExport = settings.extractMode !== 'table' && mod.hasExport;

    if (useExport) {
      try {
        const captured = await tryCaptureExportFile(mod, logFn);
        if (captured && captured.empty) {
          logFn(`${mod.shortLabel}: Tidak ada data untuk diimport (0 baris).`, 'warn');
          return { skippedEmpty: true, batch: null };
        }
        if (captured && captured.base64) {
          logFn(`File "${captured.fileName}" (${Math.round(captured.size / 1024)} KB) berhasil ditangkap. Mengirim ke Mitigasi...`);
          const res = await sendBg({
            type: 'MITIGASI_IMPORT_FILE',
            sourceType: mod.sourceType,
            sheetName,
            fileName: customFileName || captured.fileName,
            mimeType: captured.mimeType,
            base64: captured.base64,
            dryRun,
            runMitigation,
          });
          return { skippedEmpty: false, batch: res.data?.batch || null, via: 'XLS' };
        }
      } catch (err) {
        logFn(`Mode XLS dilewati (${err.message}). Beralih ke baca tabel langsung...`, 'warn');
      }
    }

    logFn(`Membaca tabel ${mod.shortLabel} dari layar SISKOHAT...`);
    const { headerRows, dataRows } = await scrapeAllPagesFromTable(logFn);
    if (dataRows.length === 0) {
      logFn(`${mod.shortLabel}: Tabel kosong (0 baris).`, 'warn');
      return { skippedEmpty: true, batch: null };
    }

    logFn(`Terbaca ${dataRows.length} baris. Mengirim ke Mitigasi...`);
    const res = await sendBg({
      type: 'MITIGASI_IMPORT_ROWS',
      sourceType: mod.sourceType,
      sheetName,
      fileName: customFileName || `SISKOHAT_${mod.key.toUpperCase()}_${new Date().toISOString().slice(0, 10)}`,
      rows: [...headerRows, ...dataRows],
      dryRun,
      runMitigation,
    });
    return { skippedEmpty: false, batch: res.data?.batch || null, via: 'TABLE' };
  }

  async function runPelunasanFlow(mod, options, logFn) {
    const stages = String(settings.pelunasanStages || '1')
      .split(/[,;\s]+/)
      .map((s) => s.trim())
      .filter(Boolean);
    const stageList = stages.length > 0 ? stages : ['1'];

    const tglInput = findInputNearLabel(['Tanggal']);
    if (tglInput) {
      logFn('Mengosongkan filter Tanggal (tarik seluruh data)...');
      await setInputValue(tglInput, '');
    }

    const tahunInput = findInputNearLabel(['Tahun Pelunasan', 'Tahun']);
    if (tahunInput && settings.hijriYear) {
      await setInputValue(tahunInput, settings.hijriYear);
    }

    const cadanganInput = findInputNearLabel(['Cadangan']);
    if (cadanganInput) {
      await selectComboOption(cadanganInput, 'All');
    }

    const batches = [];
    for (let i = 0; i < stageList.length; i++) {
      checkCancelled();
      const stage = stageList[i];
      const tahapInput = findInputNearLabel(['Tahap']);
      if (tahapInput) {
        logFn(`Mengatur Tahap Pelunasan = ${stage}...`);
        await setInputValue(tahapInput, stage);
      }

      await clickActionAndWait(mod, logFn);
      const isLastStage = i === stageList.length - 1;
      const res = await extractAndUploadCurrentScreen(
        mod,
        {
          ...options,
          runMitigation: options.runMitigation && isLastStage,
          customFileName: `SISKOHAT_PELUNASAN_TAHAP_${stage}.xls`,
        },
        logFn
      );
      if (res.batch) batches.push(res.batch);
    }

    return aggregateBatches(mod, batches);
  }

  async function runDokumenFlow(mod, options, logFn) {
    const tahunInput = findInputNearLabel(['Tahun']);
    if (tahunInput && settings.hijriYear) {
      await setInputValue(tahunInput, settings.hijriYear);
    }

    const berhakCb = findCheckboxNearLabel(['BERHAK LUNAS']);
    if (berhakCb && !berhakCb.checked) {
      smartClick(berhakCb);
      await sleep(150);
    }

    await clickActionAndWait(mod, logFn);
    const res = await extractAndUploadCurrentScreen(mod, options, logFn);
    return aggregateBatches(mod, res.batch ? [res.batch] : []);
  }

  async function runIstithaahFlow(mod, options, logFn) {
    const tahunInput = findInputNearLabel(['Tahun Pelunasan', 'Tahun']);
    if (tahunInput && settings.hijriYear) {
      await setInputValue(tahunInput, settings.hijriYear);
    }

    if (settings.istithaahMode === 'current') {
      await clickActionAndWait(mod, logFn);
      const res = await extractAndUploadCurrentScreen(mod, options, logFn);
      return aggregateBatches(mod, res.batch ? [res.batch] : []);
    }

    const cadanganInput = findInputNearLabel(['Cadangan']);
    const istithaahInput = findInputNearLabel(['Istithaah']);

    let cadanganOpts = cadanganInput ? await openComboAndListOptions(cadanganInput) : [];
    let istithaahOpts = istithaahInput ? await openComboAndListOptions(istithaahInput) : [];

    const isRealOption = (t) => !/^(--|pilih|select)/i.test(t.trim());
    cadanganOpts = cadanganOpts.filter((o) => isRealOption(o.text));
    istithaahOpts = istithaahOpts.filter((o) => isRealOption(o.text));

    const pickAllOrList = (opts) => {
      const allOpt = opts.find((o) => /^(all|semua)$/i.test(o.text.trim()));
      return allOpt ? [allOpt.text] : opts.map((o) => o.text);
    };

    const cadList = cadanganOpts.length > 0 ? pickAllOrList(cadanganOpts) : [null];
    const istList = istithaahOpts.length > 0 ? pickAllOrList(istithaahOpts) : [null];

    const combos = [];
    for (const c of cadList) {
      for (const s of istList) {
        combos.push({ cadangan: c, istithaah: s });
      }
    }

    logFn(`Istithaah: mendeteksi ${combos.length} kombinasi dropdown (${cadList.length} Cadangan × ${istList.length} Istithaah).`);

    const useExport = settings.extractMode !== 'table';
    const uploadedBatches = [];
    let finalHeaderRows = null;
    const mergedByPorsi = new Map();
    const extraNoPorsiRows = [];

    for (let i = 0; i < combos.length; i++) {
      checkCancelled();
      const combo = combos[i];
      const comboLabel = [combo.cadangan || '-', combo.istithaah || '-'].join(' × ');
      logFn(`Istithaah [${i + 1}/${combos.length}]: ${comboLabel}...`);

      if (cadanganInput && combo.cadangan !== null) {
        await selectComboOption(cadanganInput, combo.cadangan);
      }
      if (istithaahInput && combo.istithaah !== null) {
        await selectComboOption(istithaahInput, combo.istithaah);
      }

      await clickActionAndWait(mod, () => {});

      const tableInfo = inspectMainTable();
      if (tableInfo && tableInfo.empty) {
        logFn(`  ↳ Kosong (0 baris), dilewati.`, 'warn');
        continue;
      }

      // Preferred fast path: capture Export Ke Excel directly (contains 100% of all pages!)
      if (useExport) {
        const exportBtn = findButtonInContent(mod.exportButtons || ['Export Ke Excel', 'Export to xls']);
        if (exportBtn) {
          try {
            const safeCombo = comboLabel.replace(/[^A-Za-z0-9]+/g, '_').replace(/^_|_$/g, '').slice(0, 60);
            const res = await extractAndUploadCurrentScreen(
              mod,
              {
                ...options,
                runMitigation: false,
                customFileName: `SISKOHAT_ISTITHAAH_${safeCombo}.xls`,
              },
              logFn
            );
            if (res.batch) {
              uploadedBatches.push(res.batch);
              logFn(
                `  ↳ Terimport via ${res.via || 'XLS'}: ${res.batch.total_rows} baris (update ${res.batch.updated_rows}).`,
                'ok'
              );
            }
            continue;
          } catch (expErr) {
            logFn(`  ↳ Export XLS gagal (${expErr.message}), fallback ke baca tabel...`, 'warn');
          }
        }
      }

      // Fallback: scrape all pages from table
      const { headerRows, dataRows } = await scrapeAllPagesFromTable(logFn);
      if (!finalHeaderRows && headerRows.length > 0) {
        finalHeaderRows = headerRows;
      }

      let porsiIdx = 0;
      if (headerRows.length > 0) {
        const idx = headerRows[0].findIndex((h) => /porsi/i.test(h));
        if (idx >= 0) porsiIdx = idx;
      }

      for (const row of dataRows) {
        const porsiKey = String(row[porsiIdx] || '').replace(/\D+/g, '');
        if (porsiKey.length >= 8) {
          mergedByPorsi.set(porsiKey, row);
        } else {
          extraNoPorsiRows.push(row);
        }
      }
      logFn(`  ↳ +${dataRows.length} baris (total tabel unik: ${mergedByPorsi.size})`, 'ok');
    }

    const allRows = [...mergedByPorsi.values(), ...extraNoPorsiRows];
    if (finalHeaderRows && allRows.length > 0) {
      logFn(`Mengirim ${allRows.length} baris Istithaah gabungan ke Mitigasi...`);
      const res = await sendBg({
        type: 'MITIGASI_IMPORT_ROWS',
        sourceType: 'ISTITHAAH',
        sheetName: 'ISTITHAAH KESEHATAN',
        fileName: `SISKOHAT_ISTITHAAH_ALL_${new Date().toISOString().slice(0, 10)}`,
        rows: [...finalHeaderRows, ...allRows],
        dryRun: Boolean(options.dryRun),
        runMitigation: false,
      });
      if (res.data?.batch) uploadedBatches.push(res.data.batch);
    }

    if (uploadedBatches.length === 0) {
      logFn('Istithaah: Tidak ada data ditemukan di semua kombinasi dropdown.', 'warn');
      return aggregateBatches(mod, []);
    }

    if (!options.dryRun && options.runMitigation) {
      await sendBg({ type: 'MITIGASI_RUN_MITIGATION' });
    }

    return aggregateBatches(mod, uploadedBatches);
  }

  async function runStandardFlow(mod, options, logFn) {
    const tahunInput = findInputNearLabel(['Tahun Mutasi', 'Tahun Pelunasan', 'Tahun']);
    if (tahunInput && settings.hijriYear) {
      await setInputValue(tahunInput, settings.hijriYear);
    }

    if (mod.key === 'mutasi_prov') {
      const statusInput = findInputNearLabel(['Status Mutasi']);
      if (statusInput) {
        await selectComboOption(statusInput, 'All');
      }
    }

    await clickActionAndWait(mod, logFn);
    const res = await extractAndUploadCurrentScreen(mod, options, logFn);
    return aggregateBatches(mod, res.batch ? [res.batch] : []);
  }

  async function executeModule(mod, options, logFn) {
    if (mod.key === 'pelunasan') return runPelunasanFlow(mod, options, logFn);
    if (mod.key === 'dokumen') return runDokumenFlow(mod, options, logFn);
    if (mod.key === 'istithaah') return runIstithaahFlow(mod, options, logFn);
    return runStandardFlow(mod, options, logFn);
  }

  function aggregateBatches(mod, batches) {
    if (!batches || batches.length === 0) {
      return {
        key: mod.key,
        label: mod.shortLabel || mod.label,
        total: 0,
        inserted: 0,
        updated: 0,
        anomalies: 0,
        empty: true,
        viewUrl: null,
      };
    }
    return {
      key: mod.key,
      label: mod.shortLabel || mod.label,
      total: batches.reduce((s, b) => s + (b.total_rows || 0), 0),
      inserted: batches.reduce((s, b) => s + (b.inserted_rows || 0), 0),
      updated: batches.reduce((s, b) => s + (b.updated_rows || 0), 0),
      anomalies: batches.reduce((s, b) => s + (b.anomaly_rows || 0), 0),
      empty: false,
      viewUrl: batches[batches.length - 1]?.view_url || null,
    };
  }

  // ---------------------------------------------------------------------------
  // Floating Dock UI
  // ---------------------------------------------------------------------------
  let dom = {};

  function buildDockUi() {
    if (document.getElementById('siskohat-mitigasi-dock')) return;

    const container = document.createElement('div');
    container.id = 'siskohat-mitigasi-dock';
    container.innerHTML = `
      <button type="button" class="sm-fab" id="sm-fab-btn" title="Buka Panel Sinkronisasi SISKOHAT → Mitigasi">
        <span class="sm-fab-dot" id="sm-fab-dot"></span>
        <span>⚡ Sync Mitigasi</span>
      </button>

      <div class="sm-panel sm-hidden" id="sm-panel">
        <div class="sm-header">
          <div class="sm-title-wrap">
            <div class="sm-title">⚡ SISKOHAT → Mitigasi Sync</div>
            <div class="sm-subtitle" id="sm-conn-subtitle">Memeriksa koneksi...</div>
          </div>
          <div class="sm-header-actions">
            <button type="button" class="sm-icon-btn" id="sm-refresh-btn" title="Cek koneksi & layar">↻</button>
            <button type="button" class="sm-icon-btn" id="sm-min-btn" title="Perkecil panel">✕</button>
          </div>
        </div>

        <div class="sm-body">
          <div class="sm-card">
            <div class="sm-card-title">
              <span>Layar Aktif Saat Ini</span>
              <span class="sm-badge" id="sm-detected-badge">Deteksi...</span>
            </div>
            <div class="sm-detected-name" id="sm-detected-name">-</div>
            <div class="sm-btn-row">
              <button type="button" class="sm-btn sm-btn-secondary" id="sm-sync-current-btn">📄 Sync Halaman Ini</button>
              <button type="button" class="sm-btn sm-btn-outline" id="sm-preview-current-btn" title="Simulasi tanpa mengubah DB">👁️ Simulasi</button>
            </div>
          </div>

          <div class="sm-card">
            <div class="sm-card-title">
              <span>Auto-Sync Semua Modul</span>
              <span class="sm-badge green" id="sm-year-badge">1448 H</span>
            </div>
            <div class="sm-modules-grid" id="sm-modules-grid">
              ${ALL_MODULE_ORDER.map(
                (key) => `
                <label class="sm-check">
                  <input type="checkbox" data-mod="${key}" checked />
                  <span>${MODULES[key].shortLabel}</span>
                </label>`
              ).join('')}
            </div>
            <div class="sm-btn-row">
              <button type="button" class="sm-btn sm-btn-primary" id="sm-sync-all-btn">⚡ Sync Semua Terpilih</button>
              <button type="button" class="sm-btn sm-btn-danger sm-hidden" id="sm-stop-btn">■ Stop</button>
            </div>
            <div class="sm-progress-wrap sm-hidden" id="sm-progress-wrap">
              <div class="sm-progress-bar" id="sm-progress-bar"></div>
            </div>
          </div>

          <div class="sm-results sm-hidden" id="sm-results"></div>

          <div class="sm-log sm-hidden" id="sm-log"></div>
        </div>

        <div class="sm-footer">
          <a href="https://jaga-haji.kemenhajkotapasuruan.id/admin/import-batches" target="_blank" class="sm-link" id="sm-admin-link">Buka Riwayat Import ↗</a>
          <span id="sm-footer-mode" style="color:#64748b;">Mode: Auto XLS</span>
        </div>
      </div>
    `;

    document.body.appendChild(container);

    dom = {
      fabBtn: document.getElementById('sm-fab-btn'),
      fabDot: document.getElementById('sm-fab-dot'),
      panel: document.getElementById('sm-panel'),
      connSubtitle: document.getElementById('sm-conn-subtitle'),
      refreshBtn: document.getElementById('sm-refresh-btn'),
      minBtn: document.getElementById('sm-min-btn'),
      detectedBadge: document.getElementById('sm-detected-badge'),
      detectedName: document.getElementById('sm-detected-name'),
      syncCurrentBtn: document.getElementById('sm-sync-current-btn'),
      previewCurrentBtn: document.getElementById('sm-preview-current-btn'),
      yearBadge: document.getElementById('sm-year-badge'),
      modulesGrid: document.getElementById('sm-modules-grid'),
      syncAllBtn: document.getElementById('sm-sync-all-btn'),
      stopBtn: document.getElementById('sm-stop-btn'),
      progressWrap: document.getElementById('sm-progress-wrap'),
      progressBar: document.getElementById('sm-progress-bar'),
      results: document.getElementById('sm-results'),
      log: document.getElementById('sm-log'),
      adminLink: document.getElementById('sm-admin-link'),
      footerMode: document.getElementById('sm-footer-mode'),
    };

    dom.fabBtn.addEventListener('click', () => {
      dockExpanded = true;
      dom.fabBtn.classList.add('sm-hidden');
      dom.panel.classList.remove('sm-hidden');
      refreshUiState();
    });

    dom.minBtn.addEventListener('click', () => {
      dockExpanded = false;
      dom.panel.classList.add('sm-hidden');
      dom.fabBtn.classList.remove('sm-hidden');
    });

    dom.refreshBtn.addEventListener('click', () => refreshUiState());

    dom.modulesGrid.addEventListener('change', async (e) => {
      const cb = e.target;
      if (cb && cb.dataset && cb.dataset.mod) {
        const enabledModules = { ...(settings?.enabledModules || {}) };
        enabledModules[cb.dataset.mod] = cb.checked;
        try {
          const res = await sendBg({ type: 'SAVE_SETTINGS', settings: { enabledModules } });
          settings = res.settings;
        } catch {}
      }
    });

    dom.syncCurrentBtn.addEventListener('click', () => handleSyncCurrent(false));
    dom.previewCurrentBtn.addEventListener('click', () => handleSyncCurrent(true));
    dom.syncAllBtn.addEventListener('click', () => handleSyncAll());
    dom.stopBtn.addEventListener('click', () => {
      cancelRequested = true;
      appendLog('Meminta pembatalan proses...', 'warn');
    });
  }

  function appendLog(text, level = 'info') {
    dom.log.classList.remove('sm-hidden');
    const line = document.createElement('div');
    line.className = `sm-log-line ${level}`;
    const time = new Date().toLocaleTimeString('id-ID', { hour12: false });
    line.textContent = `[${time}] ${text}`;
    dom.log.appendChild(line);
    dom.log.scrollTop = dom.log.scrollHeight;
  }

  function clearLogAndResults() {
    dom.log.innerHTML = '';
    dom.results.innerHTML = '';
    dom.results.classList.add('sm-hidden');
  }

  function renderResultItem(summary, isError = false, errorMsg = '') {
    dom.results.classList.remove('sm-hidden');
    const item = document.createElement('div');
    item.className = 'sm-result-item';
    if (isError) {
      item.innerHTML = `
        <div>
          <strong>${summary.label}</strong>
          <div class="sm-result-meta" style="color:#b91c1c;">${errorMsg}</div>
        </div>
        <span class="sm-badge red">Gagal</span>
      `;
    } else if (summary.empty) {
      item.innerHTML = `
        <div>
          <strong>${summary.label}</strong>
          <div class="sm-result-meta">Tidak ada baris data</div>
        </div>
        <span class="sm-badge amber">0 Baris</span>
      `;
    } else {
      const badgeClass = summary.anomalies > 0 ? 'amber' : 'green';
      const badgeText = summary.anomalies > 0 ? `${summary.anomalies} Anomali` : 'OK';
      item.innerHTML = `
        <div>
          <strong>${summary.label}</strong>
          <div class="sm-result-meta">Total ${summary.total} • Baru ${summary.inserted} • Update ${summary.updated}</div>
        </div>
        ${
          summary.viewUrl
            ? `<a href="${summary.viewUrl}" target="_blank" class="sm-badge ${badgeClass}" style="text-decoration:none;">${badgeText} ↗</a>`
            : `<span class="sm-badge ${badgeClass}">${badgeText}</span>`
        }
      `;
    }
    dom.results.appendChild(item);
  }

  function setBusyUi(busy) {
    isRunning = busy;
    dom.syncCurrentBtn.disabled = busy;
    dom.previewCurrentBtn.disabled = busy;
    dom.syncAllBtn.disabled = busy;
    dom.stopBtn.classList.toggle('sm-hidden', !busy);
    dom.progressWrap.classList.toggle('sm-hidden', !busy);
    if (!busy) {
      dom.progressBar.style.width = '0%';
    }
  }

  async function refreshUiState() {
    try {
      const res = await sendBg({ type: 'GET_SETTINGS' });
      settings = res.settings;
    } catch {}

    if (settings) {
      dom.yearBadge.textContent = `${settings.hijriYear || '1448'} H`;
      dom.footerMode.textContent = `Mode: ${settings.extractMode === 'table' ? 'Baca Tabel' : 'Auto XLS'}`;
      const cleanBase = String(settings.mitigasiBaseUrl || 'https://jaga-haji.kemenhajkotapasuruan.id')
        .replace(/\/+$/, '')
        .replace(/\/admin$/i, '');
      dom.adminLink.href = `${cleanBase}/admin/import-batches`;

      for (const cb of dom.modulesGrid.querySelectorAll('input[type="checkbox"]')) {
        const key = cb.dataset.mod;
        cb.checked = settings.enabledModules?.[key] !== false;
      }
    }

    const active = detectActiveModule();
    if (active) {
      dom.detectedName.textContent = active.label;
      dom.detectedBadge.textContent = active.sourceType;
      dom.detectedBadge.className = 'sm-badge green';
      dom.syncCurrentBtn.disabled = isRunning;
      dom.previewCurrentBtn.disabled = isRunning;
    } else {
      dom.detectedName.textContent = 'Buka salah satu menu (Pelunasan / Dokumen / Istithaah / Mutasi / Penggabungan)';
      dom.detectedBadge.textContent = 'Belum terdeteksi';
      dom.detectedBadge.className = 'sm-badge';
      dom.syncCurrentBtn.disabled = true;
      dom.previewCurrentBtn.disabled = true;
    }

    try {
      const st = await sendBg({ type: 'MITIGASI_STATUS' });
      mitigasiStatus = st.data;
      const seasonName = mitigasiStatus?.active_season?.name || 'Terhubung';
      dom.connSubtitle.textContent = `Terhubung • ${seasonName}`;
      dom.fabDot.classList.remove('offline');
    } catch (err) {
      mitigasiStatus = null;
      dom.connSubtitle.textContent = `Offline: ${err.message}`;
      dom.fabDot.classList.add('offline');
    }
  }

  async function handleSyncCurrent(dryRun) {
    if (isRunning) return;
    await refreshUiState();
    const active = detectActiveModule();
    if (!active) {
      appendLog('Halaman SISKOHAT aktif tidak dikenali.', 'err');
      return;
    }

    clearLogAndResults();
    cancelRequested = false;
    setBusyUi(true);
    dom.progressBar.style.width = '30%';

    try {
      const modeText = dryRun ? 'SIMULASI (Preview)' : 'IMPORT';
      appendLog(`Memulai ${modeText} untuk layar aktif: ${active.label}`);

      const tableInfo = inspectMainTable();
      const shouldLoopIstithaah = active.key === 'istithaah' && settings.istithaahMode === 'all_dropdowns';

      let summary;
      if (!shouldLoopIstithaah && tableInfo && !tableInfo.empty) {
        appendLog('Data sudah tampil di tabel, langsung mengekstrak...');
        const res = await extractAndUploadCurrentScreen(
          active,
          { dryRun, runMitigation: !dryRun },
          appendLog
        );
        summary = aggregateBatches(active, res.batch ? [res.batch] : []);
      } else {
        summary = await executeModule(
          active,
          { dryRun, runMitigation: !dryRun },
          appendLog
        );
      }

      dom.progressBar.style.width = '100%';
      renderResultItem(summary);
      appendLog(`${modeText} ${active.shortLabel || active.label} selesai!`, 'ok');
    } catch (err) {
      renderResultItem({ label: active.shortLabel || active.label }, true, err.message);
      appendLog(`Error: ${err.message}`, 'err');
    } finally {
      setBusyUi(false);
    }
  }

  async function handleSyncAll() {
    if (isRunning) return;
    await refreshUiState();

    if (!mitigasiStatus) {
      appendLog('Tidak dapat terhubung ke server JAGA HAJI. Cek URL & Token API di popup ekstensi.', 'err');
      return;
    }

    const selectedKeys = ALL_MODULE_ORDER.filter((key) => settings?.enabledModules?.[key] !== false);
    if (selectedKeys.length === 0) {
      appendLog('Pilih minimal 1 modul untuk disinkronkan.', 'warn');
      return;
    }

    clearLogAndResults();
    cancelRequested = false;
    setBusyUi(true);

    appendLog(`Memulai Auto-Sync ${selectedKeys.length} modul ke Mitigasi...`);

    let successCount = 0;
    let importedAny = false;

    try {
      for (let i = 0; i < selectedKeys.length; i++) {
        checkCancelled();
        const key = selectedKeys[i];
        const mod = MODULES[key];
        const pct = Math.round((i / selectedKeys.length) * 90);
        dom.progressBar.style.width = `${Math.max(5, pct)}%`;

        appendLog(`━━ [${i + 1}/${selectedKeys.length}] ${mod.label} ━━`);

        try {
          appendLog(`Membuka menu: ${mod.menuPath.join(' → ')}`);
          await openMenuPath(mod.menuPath, mod);

          const summary = await executeModule(
            mod,
            { dryRun: false, runMitigation: false },
            appendLog
          );
          renderResultItem(summary);
          successCount++;
          if (!summary.empty) importedAny = true;
          appendLog(`Selesai ${mod.shortLabel}: ${summary.total} baris.`, 'ok');
        } catch (modErr) {
          if (cancelRequested) throw modErr;
          renderResultItem({ label: mod.shortLabel }, true, modErr.message);
          appendLog(`Gagal pada ${mod.shortLabel}: ${modErr.message}`, 'err');
        }
      }

      if (importedAny && !cancelRequested) {
        dom.progressBar.style.width = '95%';
        appendLog('Menjalankan Radar Mitigasi otomatis untuk seluruh data terbaru...');
        await sendBg({ type: 'MITIGASI_RUN_MITIGATION' });
        appendLog('Radar Mitigasi selesai diperbarui!', 'ok');
      }

      dom.progressBar.style.width = '100%';
      appendLog(`Auto-Sync selesai (${successCount}/${selectedKeys.length} modul sukses).`, 'ok');
    } catch (err) {
      appendLog(`Proses dihentikan: ${err.message}`, 'warn');
    } finally {
      setBusyUi(false);
    }
  }

  function startScreenWatcher() {
    let lastBanner = '';
    setInterval(() => {
      if (!dockExpanded || isRunning) return;
      const cur = getCurrentBannerTitle();
      if (cur !== lastBanner) {
        lastBanner = cur;
        const active = detectActiveModule();
        if (active) {
          dom.detectedName.textContent = active.label;
          dom.detectedBadge.textContent = active.sourceType;
          dom.detectedBadge.className = 'sm-badge green';
          dom.syncCurrentBtn.disabled = false;
          dom.previewCurrentBtn.disabled = false;
        } else {
          dom.detectedName.textContent = 'Buka menu Pelunasan / Dokumen / Istithaah / Mutasi / Penggabungan';
          dom.detectedBadge.textContent = 'Belum terdeteksi';
          dom.detectedBadge.className = 'sm-badge';
          dom.syncCurrentBtn.disabled = true;
          dom.previewCurrentBtn.disabled = true;
        }
      }
    }, 1200);
  }

  setTimeout(() => {
    buildDockUi();
    refreshUiState();
    startScreenWatcher();
  }, 800);
})();
