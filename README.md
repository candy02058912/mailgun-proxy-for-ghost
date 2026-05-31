# Mailgun Proxy for Ghost

This is Mailgun-compatible proxy built specifically for Ghost newsletters. Ghost sends newsletter mail through the proxy as if it were Mailgun; the proxy sends through Laravel and exposes Mailgun-shaped events back to Ghost analytics.

## Supported Providers

Built-in Laravel mail transports work out of the box:

- SMTP
- Sendmail
- Postmark
- Amazon SES
- Resend
- [Mailbox](https://github.com/RedberryProducts/mailbox-for-laravel) (faking a mailbox without sending it for real, great for local testing)

## Community mail transports

Community Laravel mail transport packages can be installed by the application owner and declared through `MAIL_EXTRA_MAILERS`. The proxy still sends through Laravel's selected `MAIL_MAILER`, so custom providers can also be used with Laravel's `roundrobin` and `failover` transports.

For example, to use Emailit:

```bash
composer require emailit/emailit-laravel
```

```dotenv
MAIL_MAILER=emailit
OUTBOX_PROVIDER=emailit
MAIL_EXTRA_MAILERS='{"emailit":{"transport":"emailit"}}'
EMAILIT_API_KEY=...
```

To spread sends across multiple community transports:

```dotenv
MAIL_MAILER=roundrobin
OUTBOX_PROVIDER=roundrobin
MAIL_EXTRA_MAILERS='{"emailit":{"transport":"emailit"},"maileroo":{"transport":"maileroo"}}'
MAIL_ROUNDROBIN_MAILERS=emailit,maileroo
```

Use `MAIL_FAILOVER_MAILERS=emailit,maileroo` with `MAIL_MAILER=failover` when you want Laravel to try providers in order instead.

## What it does

- Accepts Ghost's Mailgun `POST /v3/{domain}/messages` requests.
- Sends each recipient through Laravel's configured mailer.
- Records per-recipient deliveries and webhook events.
- Accepts Resend webhooks at `POST /api/webhook/resend`.
- Exposes Ghost-compatible Mailgun events at `GET /v3/{domain}/events`.

## Laravel environment

Add these values to the proxy `.env`:

```dotenv
APP_URL=https://newsletter-proxy.domain.tld

MAIL_MAILER=resend
OUTBOX_PROVIDER=resend

MAILGUN_API_KEY=change-this-shared-api-key
RESEND_API_KEY=re_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
RESEND_WEBHOOK_SECRET=whsec_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
```

Notes:

- `MAILGUN_API_KEY` is the shared key Ghost uses as its Mailgun API key.
- `RESEND_API_KEY` is used by Laravel's Resend mailer.
- `RESEND_WEBHOOK_SECRET` is the Svix/Resend webhook signing secret.
- Set the Resend webhook URL to:

```text
https://newsletter-proxy.domain.tld/api/webhook/resend
```

Enable Resend domain tracking for opens and clicks:

```text
https://resend.com/docs/dashboard/domains/tracking
```

## Ghost configuration

In Ghost's config file, point bulk email Mailgun settings to this proxy:

```json
{
  "bulkEmail": {
    "mailgun": {
      "baseUrl": "https://newsletter-proxy.domain.tld/",
      "apiKey": "change-this-shared-api-key",
      "domain": "domain.tld"
    }
  }
}
```

Notes:

- `baseUrl` must be the proxy URL and should include the trailing slash.
- `apiKey` must match `MAILGUN_API_KEY` in the proxy `.env`.
- `domain` should be the Ghost newsletter sending domain.

## Docker Compose setup

```bash
cp .env.example .env
# Edit .env with your configuration

docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
```

The app will be available at `http://localhost:8080`.

## Local setup

```bash
composer install
bun install
cp .env.example .env
php artisan key:generate
php artisan migrate
```

Run the app and queue worker:

```bash
composer run dev
php artisan queue:work
```

## Ghost analytics flow

Ghost polls Mailgun events from this proxy. The proxy returns stored delivery events in the shape Ghost expects, including:

- `delivered`
- `opened`
- `clicked`
- `failed`
- `rejected`
- `complained`

`email.sent` webhooks from Resend are ignored because Laravel's `MessageSent` event records the initial `accepted` state.

## Dashboard

The proxy includes a Laravel/Inertia dashboard for inspecting newsletter requests, attempts, deliveries, webhook events, and retrying failed requests.

```text
/dashboard
```
