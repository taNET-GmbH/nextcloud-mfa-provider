(function () {
  function url(p) { return OC.generateUrl(p); }
  function el(id) { return document.getElementById(id); }
  function val(id) { const e = el(id); return e ? e.value : ''; }
  function checked(id) { const e = el(id); return e && e.checked ? '1' : '0'; }
  function enable(id, on) { const e = el(id); if (e) e.disabled = !on; }

  function syncLdapField() {
    const on = el('ldap-enabled')?.checked === true;
    enable('ldap-field', on);
  }

  async function save() {
    const body = new URLSearchParams();

    body.set('provider_enabled', checked('provider_enabled'));
    body.set('sms_over_api_enabled', checked('sms_over_api_enabled'));
    body.set('sms_over_mail_enabled', checked('sms_over_mail_enabled'));
    body.set('mail_enabled', checked('mail_enabled'));
    body.set('ldap_enabled', checked('ldap-enabled'));
    body.set('sms_api_ignore_ssl', checked('sms_api_ignore_ssl'));

    body.set('token_length', String(val('token_length') || '6'));
    body.set('token_timeout', String(val('token_timeout') || '300'));
    body.set('mail_sender', String(val('mail_sender') || ''));
    body.set('sms_mail_suffix', String(val('sms_mail_suffix') || ''));
    body.set('sms_api_host', String(val('sms_api_host') || ''));
    body.set('sms_api_phone', String(val('sms_api_phone') || ''));
    body.set('sms_api_challenge', String(val('sms_api_challenge') || ''));
    body.set('ldap_field', String(val('ldap-field') || ''));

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
