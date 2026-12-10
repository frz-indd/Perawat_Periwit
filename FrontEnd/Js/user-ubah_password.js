(function () {
  var KEY = 'user_reset_token';
  var MIN_KARAKTER = 8;
  var MAKS_BYTE = 72;
  var PESAN_EMAIL = 'Email wajib diisi dengan format yang valid';
  var POLA_EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
  var PESAN_BARU_KOSONG = 'Password baru wajib diisi';
  var PESAN_MAKS = 'Password baru maksimal 255 karakter';
  var PESAN_KONF_KOSONG = 'Konfirmasi password wajib diisi';
  var PESAN_KONF = 'Konfirmasi password tidak sesuai';
  var JUDUL_KEDALUWARSA = 'Tautan Reset Kadaluarsa';
  var INFO_KEDALUWARSA = 'Maaf, tautan reset password sudah tidak berlaku atau telah melewati batas waktu penggunaan.';
  var JUDUL_GAGAL_VERIFIKASI = 'Tautan Belum Dapat Diverifikasi';
  var INFO_GAGAL_VERIFIKASI = 'Periksa koneksi internet lalu muat ulang halaman, atau minta tautan reset baru.';

  var $ = function (id) { return document.getElementById(id); };
  var form = $('form-password'), stInvalid = $('state-tidak-valid'), btn = $('btn-simpan');
  var ok = $('modal-sukses'), fail = $('modal-gagal');
  var aksiOk = $('aksi-ok'), aksiCoba = $('aksi-coba');
  var emailInput = $('email'), pw = $('password_baru'), cf = $('konfirmasi_password');
  var field = { email: [emailInput, $('error-email')], baru: [pw, $('error-baru')], konf: [cf, $('error-konfirmasi')] };
  var siap = { email: false, baru: false, konf: false };
  var timer, srv = '', srvEmail = '', busy = false, token = '';

  function simpanToken(v) {
    try { if (v) sessionStorage.setItem(KEY, v); else sessionStorage.removeItem(KEY); } catch (e) {}
  }

  function post(url, body) {
    return fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
      body: JSON.stringify(body)
    })
      .then(function (r) {
        return r.json().catch(function () { return {}; }).then(function (d) {
          return { ok: r.ok, status: r.status, data: d || {} };
        });
      })
      .catch(function () { return null; });
  }

  function ditolak(r) {
    return !!r && (r.data.status === 'invalid_token' || [401, 403, 404, 410].indexOf(r.status) > -1);
  }

  function tidakValid(judul, pesan) {
    if (!pesan) { token = ''; simpanToken(''); }
    form.hidden = true;
    fail.hidden = true;
    ok.hidden = true;
    $('judul-tidak-valid').textContent = judul || JUDUL_KEDALUWARSA;
    $('info-tidak-valid').textContent = pesan || INFO_KEDALUWARSA;
    stInvalid.hidden = false;
    $('aksi-minta-baru').focus();
  }

  function bytes(s) {
    return new TextEncoder().encode(s).length;
  }

  function kekuranganPassword(p) {
    var k = [];
    if (Array.from(p).length < MIN_KARAKTER) k.push('Minimal 8 karakter');
    if (!/\p{Lu}/u.test(p)) k.push('1 huruf besar');
    if (!/\p{Ll}/u.test(p)) k.push('1 huruf kecil');
    if (!/[0-9]/.test(p)) k.push('1 angka');
    if (!/[^\p{L}\p{N}\s]/u.test(p)) k.push('1 simbol');
    return k;
  }

  function galat(paksa) {
    var g = {}, em = emailInput.value.trim(), b = pw.value, k = cf.value;

    if (!em) { if (paksa) g.email = PESAN_EMAIL; }
    else if (em.length > 254 || !POLA_EMAIL.test(em)) g.email = PESAN_EMAIL;
    else if (srvEmail) g.email = srvEmail;

    if (!b) { if (paksa) g.baru = PESAN_BARU_KOSONG; }
    else if (Array.from(b).length > 255) g.baru = PESAN_MAKS;
    else {
      var kurang = kekuranganPassword(b);
      if (kurang.length) g.baru = kurang.join(', ');
      else if (srv) g.baru = srv;
    }

    if (!k) { if (paksa) g.konf = PESAN_KONF_KOSONG; }
    else if (k !== b) g.konf = PESAN_KONF;
    return g;
  }

  function render(paksa) {
    var g = galat(paksa);
    Object.keys(field).forEach(function (n) {
      var m = paksa || siap[n] ? g[n] || '' : '';
      field[n][1].textContent = m;
      field[n][1].hidden = !m;
      if (m) field[n][0].setAttribute('aria-invalid', 'true');
      else field[n][0].removeAttribute('aria-invalid');
    });
  }

  function tandai() {
    siap.email = !!emailInput.value.trim();
    siap.baru = !!pw.value;
    siap.konf = !!cf.value;
    render(false);
  }

  function buka(modal, fokus) {
    form.setAttribute('inert', '');
    modal.hidden = false;
    fokus.focus();
  }

  function tutupGagal() {
    fail.hidden = true;
    form.removeAttribute('inert');
    if (!field.email[1].hidden) emailInput.focus();
    else if (!field.baru[1].hidden) pw.focus();
    else if (!field.konf[1].hidden) cf.focus();
    else emailInput.focus();
  }

  [emailInput, pw, cf].forEach(function (el) {
    el.addEventListener('input', function () {
      clearTimeout(timer);
      if (el === emailInput) srvEmail = '';
      if (el === pw) srv = '';
      siap.email = siap.email && el !== emailInput;
      siap.baru = siap.baru && el !== pw;
      siap.konf = false;
      render(false);
      timer = setTimeout(tandai, 600);
    });
    el.addEventListener('blur', function () {
      clearTimeout(timer);
      if (el.value) tandai();
    });
  });

  Array.prototype.forEach.call(document.querySelectorAll('.ub-mata'), function (b) {
    b.addEventListener('click', function () {
      var el = $(b.getAttribute('data-target')), lihat = el.type === 'password';
      el.type = lihat ? 'text' : 'password';
      b.setAttribute('aria-pressed', lihat);
      b.setAttribute('aria-label', lihat ? 'Sembunyikan password' : 'Tampilkan password');
      el.focus();
    });
  });

  aksiCoba.addEventListener('click', tutupGagal);

  document.addEventListener('keydown', function (e) {
    var aktif = !fail.hidden ? fail : !ok.hidden ? ok : null;
    if (!aktif) return;
    if (e.key === 'Escape' && aktif === fail) { tutupGagal(); return; }
    if (e.key === 'Tab') {
      e.preventDefault();
      (aktif === fail ? aksiCoba : aksiOk).focus();
    }
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (busy) return;
    clearTimeout(timer);
    srv = '';
    srvEmail = '';
    siap.email = siap.baru = siap.konf = true;

    if (Object.keys(galat(true)).length) {
      render(true);
      buka(fail, aksiCoba);
      return;
    }

    busy = true;
    btn.disabled = true;

    post(form.getAttribute('data-api-url'), {
      email: emailInput.value.trim(),
      new_password: pw.value,
      confirm_password: cf.value
    }).then(function (r) {
      busy = false;
      btn.disabled = false;

      if (r && r.ok) {
        try { sessionStorage.removeItem('user_reset_email'); } catch (e) {}
        buka(ok, aksiOk);
        return;
      }
      if (r && r.status === 422) {
        srvEmail = (r.data.errors && r.data.errors.email) || '';
        srv = (r.data.errors && r.data.errors.new_password) || (!srvEmail ? (r.data.message || '') : '');
      }
      render(true);
      buka(fail, aksiCoba);
    });
  });

  window.addEventListener('pageshow', function (e) {
    if (e.persisted) location.reload();
  });

  var email = new URLSearchParams(location.search).get('email') || '';
  if (!email) {
    try { email = sessionStorage.getItem('user_reset_email') || ''; } catch (e) {}
  }
  if (email) {
    emailInput.value = email;
  }
  form.hidden = false;
  (email ? pw : emailInput).focus();
})();

