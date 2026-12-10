(function () {
  'use strict';
  if (window.__exploreMajakuServerHealthLoaded) return;
  window.__exploreMajakuServerHealthLoaded = true;

  var shown = false;
  var serverErrors = 0;
  var resetTimer = null;

  function showNotice(reason) {
    if (shown || document.getElementById('emServerNotice')) return;
    shown = true;
    var overlay = document.createElement('div');
    overlay.id = 'emServerNotice';
    overlay.setAttribute('role', 'alertdialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-labelledby', 'emServerNoticeTitle');
    overlay.style.cssText = 'position:fixed;inset:0;z-index:2147483000;background:rgba(10,25,16,.62);display:grid;place-items:center;padding:20px;font-family:Arial,sans-serif;';
    var panel = document.createElement('section');
    panel.style.cssText = 'width:min(100%,440px);background:#fff;border-radius:20px;padding:28px;text-align:center;box-shadow:0 20px 60px rgba(0,0,0,.24);color:#173326;';
    var title = document.createElement('h2');
    title.id = 'emServerNoticeTitle';
    title.textContent = 'Server Sedang Sibuk';
    title.style.cssText = 'font-size:23px;margin:0 0 12px;';
    var message = document.createElement('p');
    message.textContent = reason || 'Layanan sedang mengalami gangguan. Silakan coba beberapa saat lagi.';
    message.style.cssText = 'font-size:15px;line-height:1.6;color:#5e6d64;margin:0 0 20px;';
    var retry = document.createElement('button');
    retry.type = 'button';
    retry.textContent = 'Coba Lagi';
    retry.style.cssText = 'border:0;border-radius:10px;background:#16834a;color:#fff;padding:12px 22px;font-weight:700;cursor:pointer;';
    retry.addEventListener('click', function () { window.location.reload(); });
    var close = document.createElement('button');
    close.type = 'button';
    close.textContent = 'Tutup';
    close.style.cssText = 'border:0;background:transparent;color:#53665a;padding:12px 18px;margin-left:6px;cursor:pointer;';
    close.addEventListener('click', function () { overlay.remove(); shown = false; });
    panel.appendChild(title); panel.appendChild(message); panel.appendChild(retry); panel.appendChild(close);
    overlay.appendChild(panel);
    document.body.appendChild(overlay);
  }

  function recordServerError(status) {
    serverErrors += 1;
    clearTimeout(resetTimer);
    resetTimer = setTimeout(function () { serverErrors = 0; }, 12000);
    // A single failing request can be caused by an endpoint-specific issue.
    if (serverErrors >= 2) {
      showNotice('Server mengirim respons ' + status + ' berulang kali. Website mungkin sedang sibuk. Silakan coba kembali.');
    }
  }

  if (typeof window.fetch === 'function') {
    var originalFetch = window.fetch.bind(window);
    window.fetch = function () {
      return originalFetch.apply(null, arguments).then(function (response) {
        if ([500, 502, 503, 504, 508].indexOf(response.status) !== -1) {
          recordServerError(response.status);
        } else if (response.ok) {
          serverErrors = 0;
        }
        return response;
      }).catch(function (error) {
        // Avoid treating explicit browser offline state as a hosting capacity signal.
        if (navigator.onLine !== false) {
          showNotice('Koneksi ke server terputus. Periksa koneksi internet atau coba lagi beberapa saat.');
        }
        throw error;
      });
    };
  }

  window.addEventListener('offline', function () {
    showNotice('Perangkat sedang offline. Periksa koneksi internet Anda.');
  });
})();
