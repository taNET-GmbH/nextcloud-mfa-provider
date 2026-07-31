(function () {
  function url(p) { return OC.generateUrl(p); }
  function el(id) { return document.getElementById(id); }
  function enable(id, on) { const e = el(id); if (e) e.disabled = !on; }

  function syncLdapField() {
    const on = el('ldap_enable')?.checked === true;
    enable('ldap_field', on);
  }

  async function save() {
    const body = new URLSearchParams();

    // Every input's id is its config key; see AdminOptions.php for the schema.
    document.querySelectorAll('#mfa-provider-admin input[id]').forEach((e) => {
      body.set(e.id, e.type === 'checkbox' ? (e.checked ? '1' : '0') : e.value);
    });

    const resp = await fetch(url('/apps/mfa_provider/admin/save'), {
      method: 'POST',
      headers: {
        'requesttoken': OC.requestToken,
        'Accept': 'application/json',
        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
      },
      body,
      credentials: 'same-origin',
    });

    let ok = resp.ok;
    try {
      const ct = resp.headers.get('content-type') || '';
      const text = await resp.text();
      if (text && ct.includes('application/json')) {
        const data = JSON.parse(text);
        ok = ok && data && data.status === 'ok';
      }
    } catch (_) {
      ok = false;
    }

    OC.Notification.showTemporary(ok
      ? t('mfa_provider', 'Gespeichert')
      : t('mfa_provider', 'Fehler beim Speichern'));
  }

  document.addEventListener('DOMContentLoaded', () => {
    const btn = el('mfa-save');
    if (btn) btn.addEventListener('click', save);

    const ldapCb = el('ldap-enabled');
    if (ldapCb) ldapCb.addEventListener('change', syncLdapField);
    syncLdapField();
  });
})();
