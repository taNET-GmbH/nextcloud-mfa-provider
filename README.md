# Nextcloud MFA Provider

A two-factor authentication provider for Nextcloud that sends one-time login codes via **email** or **SMS**. Includes an enterprise-friendly LDAP integration to read the user's mobile number directly from a directory attribute.

## Features

- One-time numeric login codes with configurable length and validity
- Three delivery channels, individually switchable and combinable:
  - **Email** — sends the code to the user's account email address
  - **SMS via HTTP API** — calls an external SMS gateway with configurable parameter names
  - **SMS via mail gateway** — sends the code to `<phonenumber>@<suffix>` for mail-to-SMS gateways
- **LDAP integration** — reads the mobile number from a configurable LDAP attribute (e.g. `otherMobile`) via the `user_ldap` app instead of the Nextcloud profile
- Codes are single-use, stored in the distributed cache with a TTL, and compared timing-safe
- Reloading the challenge page does **not** resend the code; users can actively request a new code, rate-limited by a configurable cooldown
- Global on/off switch, so the app can be fully configured before enforcing MFA
- Send failures are logged to the Nextcloud log with user and channel context

## Requirements

- Nextcloud 34
- PHP 8.2 or newer
- A working mail server configuration (for the email channels)
- Optional: the *LDAP user and group backend* app (`user_ldap`) for the LDAP feature

## Installation

1. Clone this repository into your Nextcloud apps directory:

   ```bash
   cd /path/to/nextcloud/apps
   git clone https://github.com/taNET-GmbH/nextcloud-mfa-provider.git mfa_provider
   ```

2. Enable the app:

   ```bash
   occ app:enable mfa_provider
   ```

3. Configure the app under **Administration settings → MFA Provider**, then check **Enable MFA provider**. The provider is disabled by default so users are not locked out before a delivery channel is configured.

## Configuration

All settings live under **Administration settings → MFA Provider**.

### General

| Setting | Default | Description |
| --- | --- | --- |
| Enable MFA provider | off | Global switch. While off, no second factor is requested by this app. |
| Token length | 6 | Number of digits of the login code. |
| Token timeout | 120 s | How long a code stays valid. |
| Resend cooldown | 30 s | Minimum wait before a new code can be sent to the same user. |

### Email

Sends the code to the email address of the Nextcloud account. Optionally set a dedicated sender address; otherwise the system default is used.

### SMS via API

Calls an HTTP GET endpoint of your SMS gateway:

```
https://<api-host>?<phone-param>=<number>&<message-param>=<text>
```

Configure the API host and the names of the phone and message query parameters to match your gateway. Certificate verification can be disabled for gateways with self-signed certificates (not recommended).

### SMS via mail

For mail-to-SMS gateways: the code is mailed to the user's phone number combined with a configurable suffix, e.g. `+41781234567@sms.example.com`.

### LDAP (enterprise)

When the `user_ldap` app is enabled, the mobile number can be read from a directory attribute (e.g. `otherMobile` in Active Directory) instead of the user's Nextcloud profile. This lets organizations manage MFA phone numbers centrally in their directory, out of the user's own control.

## How it works

1. After the first login factor, Nextcloud shows the challenge page of this provider.
2. A random numeric code is generated, stored server-side in the distributed cache with a TTL, and sent over all enabled channels.
3. The user enters the code; it is validated timing-safe and invalidated on success.
4. Reloading the page never resends. The **Request new code** button generates and sends a fresh code, at most once per cooldown interval.

Failed or skipped sends (missing phone number, incomplete channel configuration, gateway errors) are logged to the Nextcloud log — check there first when a user reports not receiving codes.

## License

[AGPL-3.0](https://www.gnu.org/licenses/agpl-3.0.html)

## Credits

Written by Marius Preuss. Developed with the help of [Claude Code](https://claude.com/claude-code).
