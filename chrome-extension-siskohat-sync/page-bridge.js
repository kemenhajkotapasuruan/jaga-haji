/**
 * page-bridge.js (MAIN world on SISKOHAT Gen.2)
 *
 * 1. Intercepts ZK Framework file downloads (`zAu.cmd0.download`, hidden iframe `src`, `window.open`)
 *    across BOTH the top window AND any same-origin child iframes inside WndMenu.zul.
 * 2. Exposes ZK helpers (checking `zAu.processing()` and triggering ZK widget input changes)
 *    across top window and child iframes via window.postMessage.
 */
(function () {
  if (window.__SISKOHAT_SYNC_BRIDGE_READY__) return;
  window.__SISKOHAT_SYNC_BRIDGE_READY__ = true;

  let captureRequestId = null;
  let captureExpiresAt = 0;

  function isCapturing() {
    if (!captureRequestId) return false;
    if (Date.now() > captureExpiresAt) {
      captureRequestId = null;
      return false;
    }
    return true;
  }

  function getAllSameOriginWindows(rootWin = window, acc = []) {
    if (!rootWin || acc.includes(rootWin)) return acc;
    acc.push(rootWin);
    try {
      const frames = rootWin.document.querySelectorAll('iframe, frame');
      for (const fr of frames) {
        try {
          const cw = fr.contentWindow;
          if (cw && cw.document) {
            getAllSameOriginWindows(cw, acc);
          }
        } catch {
          // Cross-origin frame, skip
        }
      }
    } catch {}
    return acc;
  }

  function extractFileNameFromDisposition(disposition, fallbackUrl) {
    if (disposition) {
      const utf8Match = disposition.match(/filename\*=UTF-8''([^;\n]+)/i);
      if (utf8Match && utf8Match[1]) {
        try {
          return decodeURIComponent(utf8Match[1].replace(/["']/g, ''));
        } catch {}
      }
      const basicMatch = disposition.match(/filename="?([^";\n]+)"?/i);
      if (basicMatch && basicMatch[1]) {
        return basicMatch[1].trim();
      }
    }
    try {
      const u = new URL(fallbackUrl, window.location.origin);
      const last = u.pathname.split('/').filter(Boolean).pop();
      if (last && /\.(xls|xlsx|csv)$/i.test(last)) {
        return decodeURIComponent(last);
      }
    } catch {}
    return 'SISKOHAT_EXPORT.xls';
  }

  function arrayBufferToBase64(buffer) {
    const bytes = new Uint8Array(buffer);
    const chunkSize = 0x8000;
    let binary = '';
    for (let i = 0; i < bytes.length; i += chunkSize) {
      const sub = bytes.subarray(i, Math.min(i + chunkSize, bytes.length));
      binary += String.fromCharCode.apply(null, sub);
    }
    return btoa(binary);
  }

  async function captureDownloadUrl(rawUrl, baseHref) {
    const reqId = captureRequestId;
    captureRequestId = null;
    captureExpiresAt = 0;

    try {
      const absUrl = new URL(rawUrl, baseHref || window.location.href).href;
      const resp = await fetch(absUrl, { credentials: 'include' });
      if (!resp.ok) {
        throw new Error(`HTTP ${resp.status} saat mengunduh file dari SISKOHAT`);
      }
      const buf = await resp.arrayBuffer();
      if (!buf || buf.byteLength === 0) {
        throw new Error('File hasil export SISKOHAT kosong (0 byte).');
      }
      const fileName = extractFileNameFromDisposition(
        resp.headers.get('Content-Disposition'),
        absUrl
      );
      const mimeType = resp.headers.get('Content-Type') || 'application/vnd.ms-excel';
      const base64 = arrayBufferToBase64(buf);

      window.postMessage(
        {
          source: 'SISKOHAT_SYNC_BRIDGE',
          type: 'DOWNLOAD_CAPTURED',
          requestId: reqId,
          ok: true,
          fileName,
          mimeType,
          size: buf.byteLength,
          base64,
        },
        '*'
      );
    } catch (err) {
      window.postMessage(
        {
          source: 'SISKOHAT_SYNC_BRIDGE',
          type: 'DOWNLOAD_CAPTURED',
          requestId: reqId,
          ok: false,
          error: err?.message || String(err),
        },
        '*'
      );
    }
  }

  function looksLikeZkDownloadUrl(url) {
    if (!url || typeof url !== 'string') return false;
    return /\/zkau\/view\/|dwnmed|\.(xls|xlsx|csv)(\?|$)/i.test(url);
  }

  function attachHooksToWindow(targetWin) {
    if (!targetWin) return;

    // Hook 1: zAu.cmd0.download (standard ZK Filedownload handler)
    try {
      if (targetWin.zAu && targetWin.zAu.cmd0 && typeof targetWin.zAu.cmd0.download === 'function') {
        if (!targetWin.zAu.cmd0.download.__siskohatWrapped) {
          const origDownload = targetWin.zAu.cmd0.download;
          const wrapped = function (url) {
            if (isCapturing() && looksLikeZkDownloadUrl(url)) {
              captureDownloadUrl(url, targetWin.location.href);
              return;
            }
            return origDownload.apply(this, arguments);
          };
          wrapped.__siskohatWrapped = true;
          targetWin.zAu.cmd0.download = wrapped;
        }
      }
    } catch {}

    // Hook 2: HTMLIFrameElement.prototype.src (fallback if ZK sets iframe.src directly)
    try {
      if (!targetWin.__siskohatIframeSrcHooked && targetWin.HTMLIFrameElement) {
        const srcDesc = Object.getOwnPropertyDescriptor(targetWin.HTMLIFrameElement.prototype, 'src');
        if (srcDesc && srcDesc.set) {
          Object.defineProperty(targetWin.HTMLIFrameElement.prototype, 'src', {
            configurable: true,
            enumerable: true,
            get() {
              return srcDesc.get.call(this);
            },
            set(val) {
              if (isCapturing() && looksLikeZkDownloadUrl(String(val || ''))) {
                captureDownloadUrl(String(val), targetWin.location.href);
                return;
              }
              return srcDesc.set.call(this, val);
            },
          });
          targetWin.__siskohatIframeSrcHooked = true;
        }
      }
    } catch {}

    // Hook 3: window.open fallback
    try {
      if (!targetWin.__siskohatOpenHooked && typeof targetWin.open === 'function') {
        const origOpen = targetWin.open;
        targetWin.open = function (url) {
          if (isCapturing() && looksLikeZkDownloadUrl(String(url || ''))) {
            captureDownloadUrl(String(url), targetWin.location.href);
            return null;
          }
          return origOpen.apply(this, arguments);
        };
        targetWin.__siskohatOpenHooked = true;
      }
    } catch {}
  }

  function installAllHooks() {
    const wins = getAllSameOriginWindows(window);
    for (const w of wins) {
      attachHooksToWindow(w);
    }
  }

  installAllHooks();
  setInterval(installAllHooks, 1200);

  // Listen to commands from isolated content script
  window.addEventListener('message', (event) => {
    if (event.source !== window || !event.data || event.data.source !== 'SISKOHAT_SYNC_CONTENT') {
      return;
    }

    const msg = event.data;

    if (msg.type === 'ARM_DOWNLOAD_CAPTURE') {
      installAllHooks();
      captureRequestId = msg.requestId;
      captureExpiresAt = Date.now() + (msg.timeoutMs || 15000);
      window.postMessage(
        {
          source: 'SISKOHAT_SYNC_BRIDGE',
          type: 'CAPTURE_ARMED',
          requestId: msg.requestId,
        },
        '*'
      );
      return;
    }

    if (msg.type === 'CANCEL_DOWNLOAD_CAPTURE') {
      if (!msg.requestId || captureRequestId === msg.requestId) {
        captureRequestId = null;
        captureExpiresAt = 0;
      }
      return;
    }

    if (msg.type === 'CHECK_ZK_BUSY') {
      let busy = false;
      const wins = getAllSameOriginWindows(window);
      for (const w of wins) {
        try {
          if (w.zAu && typeof w.zAu.processing === 'function' && w.zAu.processing()) {
            busy = true;
            break;
          }
        } catch {}
      }
      window.postMessage(
        {
          source: 'SISKOHAT_SYNC_BRIDGE',
          type: 'ZK_BUSY_RESULT',
          requestId: msg.requestId,
          busy,
        },
        '*'
      );
      return;
    }

    if (msg.type === 'SET_ZK_INPUT_VALUE') {
      let ok = false;
      const wins = getAllSameOriginWindows(window);
      for (const w of wins) {
        try {
          const el = w.document.getElementById(msg.elementId);
          if (el) {
            const wgt = w.zk && w.zk.Widget ? w.zk.Widget.$(el) : null;
            el.focus();
            el.value = msg.value;
            el.dispatchEvent(new w.Event('input', { bubbles: true }));
            el.dispatchEvent(new w.Event('change', { bubbles: true }));
            if (wgt && typeof wgt.fireOnChange === 'function') {
              try {
                wgt.fireOnChange({ value: msg.value, start: msg.value.length });
              } catch {}
            }
            el.blur();
            ok = true;
            break;
          }
        } catch {}
      }
      window.postMessage(
        {
          source: 'SISKOHAT_SYNC_BRIDGE',
          type: 'SET_ZK_INPUT_VALUE_RESULT',
          requestId: msg.requestId,
          ok,
        },
        '*'
      );
    }
  });
})();
