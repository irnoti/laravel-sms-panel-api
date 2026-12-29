# Reliability and API guarantees

What you can and cannot rely on. Reviewed 2026-12-29; gaps are stated as gaps.

## Versioning

- The API has one version, `v1`: `https://api.irnoti.com/v1/…`.
- There is **no published deprecation or sunset policy** yet: no minimum notice period, and no `Deprecation`, `Sunset` or version response headers.
- The SDKs are versioned separately from the API, with [Semantic Versioning](https://semver.org/). See `CHANGELOG.md`.

## Contract tests

- **Platform:** a test checks that every route an access key can call is in the API reference, and that the reference lists no route that does not exist.
- **SDKs:** tests with a fake transport run on every pull request and push to `main`.
- **Not covered:** request and response **schemas** are not contract-tested, and the SDK tests do not call a live server.

## Breaking changes

There is no formal, published breaking-change process yet. To protect your integration:

- Pin a version (or a compatible range) of the SDK.
- Read `CHANGELOG.md` before upgrading.
- Ignore fields you do not know in responses and webhook payloads, and handle unknown values (statuses, error codes, event names) without failing.
- Try upgrades with an `irn_test_…` key first.

## Retry policy

**This package:** **no automatic retry by default** (`IRNOTI_API_RETRY_TIMES=1` is the total number of attempts). Default timeout: 15 seconds.

> **Warning:** if you raise it, Laravel's `Http::retry` repeats **any** failed request, including `4xx` answers and writes that have no idempotency key, so a message can be sent twice. Keep it at `1` unless every call you make is safe to repeat. (`429` does not wait for `Retry-After`; the pause is the fixed `IRNOTI_API_RETRY_SLEEP`.)

The policy is **not identical** across irnoti clients: the other server SDKs retry once on network errors and `5xx` (safe calls only), the mobile SDKs queue their reports, and webhooks sent by irnoti are retried with backoff (see Webhooks).

### Which calls can be repeated safely

The server de-duplicates an idempotency key **only** on these calls:

- `POST /sms/send`, `/sms/pattern`, `/sms/sos`
- `POST /project-sms/send`, `/project-sms/pattern`
- `POST /email/send`
- `POST /botbuilder/bots/{id}/send`, `/botbuilder/bots/{id}/otp`
- `POST /number-banks/send`
- `POST /video/jobs`

On any other write, the key is ignored by the server but still switches the SDK's automatic retry on, so **do not pass one there**: a retry could repeat the action. Keep keys short (60 characters or fewer) and derive them from your own data (order id and event), so your own retries reuse them.

## Rate limits

| Limit | Counted per | Value |
|---|---|---|
| Default | client IP, per endpoint | 120 requests/min |
| `POST /sms/send`, `POST /project-sms/send` | client IP | 600 requests/min |
| `POST /sms/pattern`, `POST /project-sms/pattern` | client IP | 1200 requests/min |
| `POST /sms/sos` | client IP | 60 requests/min |
| Other endpoints | client IP | some are higher or lower than the default, see [irnoti.com/docs](https://irnoti.com/docs) |
| Daily API quota (only if one is set for your account) | account, all `irn_…` keys together | resets at midnight Tehran time; sandbox keys are exempt |

- The per-minute limits are **not** separated by account or by access key: servers or keys that share one public IP share the same allowance.
- Each endpoint has its own counter.
- A `429` from a per-minute limit carries `Retry-After` (seconds); normal responses carry `X-RateLimit-Limit`, `X-RateLimit-Remaining` and `X-RateLimit-Reset`.
- A `429` from the daily quota has the code `usage_limit_exceeded` and a `Retry-After` header.
- Some services also have their own quotas (for example daily text-to-speech characters).

## Webhooks

- **Success** is any `2xx` within **8 seconds**. Redirects are not followed; the URL must be `https`.
- **Retries:** after a failed attempt the delivery is retried after 1 min, 5 min, 30 min, 2 h and 6 h (6 attempts in total, about 8.5 hours), then marked `failed`.
- **Automatic disable:** 20 failed deliveries in a row switch the endpoint off. Turn it on again in the panel.
- **Duplicates:** a retry has the same `X-Irnoti-Delivery` id. A slow handler can receive an event twice, so store the id and ignore repeats. Do not rely on ordering.
- **Signature:** `X-Irnoti-Signature: t=<unix>,v1=<hex>`, signed again on every attempt.
- **Replay:** **not available.** The panel lists the last 50 deliveries and can send a test event, but a past or failed delivery cannot be sent again. To recover, read the current state from the API (for example `GET /sms/messages/{id}`).

## SLA and response time

- **No SLA and no response-time or uptime commitment is published.**
- Live service status, with the last measured response time, is at [irnoti.com/server-status](https://irnoti.com/server-status) (checked every 5 minutes). It is information, not a guarantee.
