<?php

declare(strict_types=1);

script('mfa_provider', 'admin');
style('mfa_provider', 'admin');
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES);

?>
<div id="mfa-provider-admin" class="form section">
  <h2>MFA Provider</h2>

  <!-- Allgemeine Optionen -->
  <div class="card">
    <h3 class="card-title">Allgemein</h3>
    <p class="desc">Grundlegende Einstellungen für die Token-Erzeugung und -Gültigkeit.</p>

    <div class="form-row">
      <label class="form-label" for="provider_enabled">MFA-Anbieter aktivieren</label>
      <div class="form-control">
        <input id="provider_enabled" type="checkbox" <?= !empty($_['provider_enabled']) ? 'checked' : '' ?>>
        <p class="hint">Solange deaktiviert, wird bei der Anmeldung kein zweiter Faktor über diese App verlangt.</p>
      </div>
    </div>

    <div class="form-row">
      <label class="form-label" for="token_length">Token-Länge</label>
      <div class="form-control">
        <input id="token_length" type="number" min="4" step="1" value="<?= $h($_['token_length'] ?? '6') ?>">
      </div>
    </div>

    <div class="form-row">
      <label class="form-label" for="token_timeout">Token-Timeout (Sekunden)</label>
      <div class="form-control">
        <input id="token_timeout" type="number" min="10" step="1" value="<?= $h($_['token_timeout'] ?? '300') ?>">
      </div>
    </div>

    <div class="form-row">
      <label class="form-label" for="resend_cooldown">Wartezeit für neuen Code (Sekunden)</label>
      <div class="form-control">
        <input id="resend_cooldown" type="number" min="1" step="1" value="<?= $h($_['resend_cooldown'] !== '' ? $_['resend_cooldown'] : '30') ?>">
      </div>
    </div>
  </div>

  <!-- E-Mail -->
  <div class="card">
    <h3 class="card-title">E-Mail</h3>
    <p class="desc">Versendet den Bestätigungscode an die E-Mail-Adresse des Benutzers.</p>

    <div class="form-row">
      <label class="form-label" for="mail_enabled">E-Mail aktivieren</label>
      <div class="form-control">
        <input id="mail_enabled" type="checkbox" <?= !empty($_['mail_enabled']) ? 'checked' : '' ?>>
      </div>
    </div>

    <div class="form-row">
      <label class="form-label" for="mail_sender">Absender-Adresse</label>
      <div class="form-control">
        <input id="mail_sender" type="text" value="<?= $h($_['mail_sender'] ?? '') ?>" placeholder="z.B. noreply@domain.tld">
      </div>
    </div>
  </div>

  <!-- SMS via API -->
  <div class="card">
    <h3 class="card-title">SMS über API</h3>
    <p class="desc">Sendet den Token über ein externes SMS-Gateway (HTTP API).</p>

    <div class="form-row">
      <label class="form-label" for="sms_over_api_enabled">Aktivieren</label>
      <div class="form-control">
        <input id="sms_over_api_enabled" type="checkbox" <?= !empty($_['sms_over_api_enabled']) ? 'checked' : '' ?>>
      </div>
    </div>

    <div class="form-row">
      <label class="form-label" for="sms_api_host">API-Host</label>
      <div class="form-control">
        <input id="sms_api_host" type="text" value="<?= $h($_['sms_api_host'] ?? '') ?>" placeholder="z.B. https://api.domain.tld/send">
      </div>
    </div>

    <div class="form-row">
      <label class="form-label" for="sms_api_phone">Parameter für Telefonnummer</label>
      <div class="form-control">
        <input id="sms_api_phone" type="text" value="<?= $h($_['sms_api_phone'] ?? '') ?>" placeholder="z.B. phone">
      </div>
    </div>

    <div class="form-row">
      <label class="form-label" for="sms_api_challenge">Parameter für Nachricht</label>
      <div class="form-control">
        <input id="sms_api_challenge" type="text" value="<?= $h($_['sms_api_challenge'] ?? '') ?>" placeholder="z.B. message">
      </div>
    </div>

    <div class="form-row">
      <label class="form-label" for="sms_api_ignore_ssl">Zertifikat nicht prüfen</label>
      <div class="form-control">
        <input id="sms_api_ignore_ssl" type="checkbox" <?= !empty($_['sms_api_ignore_ssl']) ? 'checked' : '' ?>>
      </div>
    </div>
  </div>

  <!-- SMS via Mail -->
  <div class="card">
    <h3 class="card-title">SMS über Mail</h3>
    <p class="desc">Sendet den Token über ein Mail zu SMS Gateway (z.&nbsp;B. <code>+417812345678@sms.domain.tld</code>).</p>

    <div class="form-row">
      <label class="form-label" for="sms_over_mail_enabled">Aktivieren</label>
      <div class="form-control">
        <input id="sms_over_mail_enabled" type="checkbox" <?= !empty($_['sms_over_mail_enabled']) ? 'checked' : '' ?>>
      </div>
    </div>

    <div class="form-row">
      <label class="form-label" for="sms_mail_suffix">Mail-Suffix</label>
      <div class="form-control">
        <input id="sms_mail_suffix" type="text" value="<?= $h($_['sms_mail_suffix'] ?? '') ?>" placeholder="z.B. @sms.domain.tld">
      </div>
    </div>
  </div>

  <!-- LDAP -->
  <div class="card">
    <h3 class="card-title">LDAP</h3>
    <p class="desc">Wenn die LDAP-App aktiv ist, kann die Mobilnummer direkt aus einem LDAP-Feld gelesen werden.</p>

    <div class="form-row">
      <label class="form-label" for="ldap_enable">LDAP verwenden</label>
      <div class="form-control">
        <input id="ldap_enable" type="checkbox"
          <?= (!empty($_['ldap_available']) && !empty($_['ldap_enable'])) ? 'checked' : '' ?>
          <?= empty($_['ldap_available']) ? 'disabled' : '' ?>>
        <?php if (empty($_['ldap_available'])): ?>
          <p class="hint">LDAP nicht verfügbar. Bitte „LDAP user and group backend“ aktivieren.</p>
        <?php endif; ?>
      </div>
    </div>

    <div class="form-row">
      <label class="form-label" for="ldap_field">LDAP-Attribut</label>
      <div class="form-control">
        <input id="ldap_field" type="text" value="<?= $h($_['ldap_field'] ?? 'otherMobile') ?>"
          placeholder="z.B. otherMobile"
          <?= (!empty($_['ldap_available']) && !empty($_['ldap_enable'])) ? '' : 'disabled' ?>>
      </div>
    </div>
  </div>

  <div class="form-actions">
    <button id="mfa-save" class="primary" type="button">Speichern</button>
  </div>
</div>
