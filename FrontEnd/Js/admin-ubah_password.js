(function () {
  'use strict';
  var MIN = 8, MAX = 255;
  var $ = function (id) { return document.getElementById(id); };
  var form = $('form-password'), btn = $('btn-simpan');
  var username = $('admin_username'), pw = $('password_baru'), cf = $('konfirmasi_password');
  var ok = $('modal-sukses'), fail = $('modal-gagal');
  var aksiOk = $('aksi-ok'), aksiCoba = $('aksi-coba');
  var field = {
    username: [username, $('error-username')],
    baru: [pw, $('error-baru')],
    konf: [cf, $('error-konfirmasi')]
  };
  var siap = { username: false, baru: false, konf: false };
  var busy = false, timer = null, serverError = '';

  function request(url, body) {
    return fetch(url, {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
      body: JSON.stringify(body)
    }).then(function (response) {
      return response.json().catch(function () { return {}; }).then(function (data) {
        return { ok: response.ok, status: response.status, data: data || {} };
      });
    }).catch(function () { return null; });
  }

  function passwordRules(value) {
    var errors = [];
    if (Array.from(value).length < MIN) errors.push('Minimal 8 karakter');
    if (!/\p{Lu}/u.test(value)) errors.push('1 huruf besar');
    if (!/\p{Ll}/u.test(value)) errors.push('1 huruf kecil');
    if (!/[0-9]/.test(value)) errors.push('1 angka');
    if (!/[^\p{L}\p{N}\s]/u.test(value)) errors.push('1 simbol');
    return errors;
  }

  function validate(force) {
    var errors = {}, u = username.value.trim(), p = pw.value, c = cf.value;
    if (!u) { if (force) errors.username = 'Username wajib diisi'; }
    else if (u.length > 100) errors.username = 'Username tidak valid';
    if (!p) { if (force) errors.baru = 'Password baru wajib diisi'; }
    else if (Array.from(p).length > MAX) errors.baru = 'Password baru maksimal 255 karakter';
    else {
      var rules = passwordRules(p);
      if (rules.length) errors.baru = rules.join(', ');
      else if (serverError) errors.baru = serverError;
    }
    if (!c) { if (force) errors.konf = 'Konfirmasi password wajib diisi'; }
    else if (c !== p) errors.konf = 'Konfirmasi password tidak sesuai';
    return errors;
  }

  function render(force) {
    var errors = validate(force);
    Object.keys(field).forEach(function (key) {
      var message = (force || siap[key]) ? (errors[key] || '') : '';
      field[key][1].textContent = message;
      field[key][1].hidden = !message;
      if (message) field[key][0].setAttribute('aria-invalid', 'true');
      else field[key][0].removeAttribute('aria-invalid');
    });
  }

  function showModal(modal, focusTarget) {
    form.setAttribute('inert', '');
    modal.hidden = false;
    focusTarget.focus();
  }
  function closeFailure() {
    fail.hidden = true;
    form.removeAttribute('inert');
    if (!field.username[1].hidden) username.focus();
    else if (!field.baru[1].hidden) pw.focus();
    else if (!field.konf[1].hidden) cf.focus();
    else username.focus();
  }

  [username, pw, cf].forEach(function (element) {
    element.addEventListener('input', function () {
      clearTimeout(timer);
      if (element === pw) serverError = '';
      siap.username = siap.username && element !== username;
      siap.baru = siap.baru && element !== pw;
      siap.konf = false;
      render(false);
      timer = setTimeout(function () {
        siap.username = !!username.value.trim();
        siap.baru = !!pw.value;
        siap.konf = !!cf.value;
        render(false);
      }, 600);
    });
    element.addEventListener('blur', function () {
      clearTimeout(timer);
      if (element.value) {
        siap.username = !!username.value.trim();
        siap.baru = !!pw.value;
        siap.konf = !!cf.value;
        render(false);
      }
    });
  });

  Array.prototype.forEach.call(document.querySelectorAll('.ub-mata'), function (button) {
    button.addEventListener('click', function () {
      var input = $(button.getAttribute('data-target'));
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      button.setAttribute('aria-pressed', String(show));
      button.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
      input.focus();
    });
  });

  aksiCoba.addEventListener('click', closeFailure);
  document.addEventListener('keydown', function (event) {
    if (!fail.hidden && event.key === 'Escape') { closeFailure(); return; }
    if (event.key === 'Tab' && (!fail.hidden || !ok.hidden)) {
      event.preventDefault();
      (!fail.hidden ? aksiCoba : aksiOk).focus();
    }
  });

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    if (busy) return;
    clearTimeout(timer);
    serverError = '';
    siap.username = siap.baru = siap.konf = true;
    if (Object.keys(validate(true)).length) {
      render(true);
      showModal(fail, aksiCoba);
      return;
    }

    busy = true;
    btn.disabled = true;
    request(form.getAttribute('data-api-url'), {
      username: username.value.trim(),
      new_password: pw.value,
      confirm_password: cf.value
    }).then(function (result) {
      busy = false;
      btn.disabled = false;
      if (result && result.ok && result.data.status === 'success') {
        showModal(ok, aksiOk);
        return;
      }
      if (result && result.data && result.data.errors) {
        if (result.data.errors.username) {
          field.username[1].textContent = result.data.errors.username;
          field.username[1].hidden = false;
        }
        serverError = result.data.errors.new_password || '';
      } else if (result && result.status === 422) {
        serverError = result.data.message || '';
      }
      render(true);
      if (result && result.data && result.data.errors && result.data.errors.username) {
        field.username[1].textContent = result.data.errors.username;
        field.username[1].hidden = false;
      }
      showModal(fail, aksiCoba);
    });
  });

  window.addEventListener('pageshow', function (event) {
    if (event.persisted) window.location.reload();
  });
  form.hidden = false;
  username.focus();
})();
