# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [Unreleased]

## [0.1.4] - 2026-12-03

### Added

- `routes.signup` (default `true`) turns new signups off while no newsletter is being sent. When it is `false` the public signup page sends the visitor to `routes.closed_redirect` (default `/`), the form takes nothing, and `Subscribers::signupsOpen()` answers it so a host can hide its own opt-ins. The confirm, unsubscribe and click links keep working, so mail already sent is not broken and people can still leave. The packaged unsubscribed and confirm pages stop offering a new signup. A host that lists its own pages should hide its signup link the same way. Campaign mail's "manage" link points at the signup page, so turn signups back on before sending a campaign.

## [0.1.3] - 2026-12-01

### Changed

- A confirmation link now shows a page with a button, and pressing it subscribes (new route `newsletter.confirm.store`, new view `routes.views.confirm`; a host that lists its own views and omits it gets the packaged page). A host with its own tests or links that expect a `GET` to confirm must change them.
- A request from the public form no longer changes a subscription that is already held. Its status, suppression and consent record stay until the request is confirmed. Each confirmation link works once, and stops working when a newer one is sent or the status changes.
- The confirmation mail has no unsubscribe link: nothing is sent until the address is confirmed.
- A delivery event is matched to a send only by the send's tag or the provider's message id, no longer by the recipient's address, so events about other mail are left to the host. `ProviderEvents::recipient()` is gone.
- Requires `symfony/html-sanitizer`.

### Added

- Limits on the public signup form (`signup_limits`): confirmations per address, requests per client in an hour, and confirmations in all.

### Fixed

- Rich text in campaigns and library blocks is limited to email markup when it is rendered, and a button links only to web, mail and phone addresses. The campaign preview and its frames are sandboxed.
- CSV exports show a value that starts like a spreadsheet formula as text, and a quote in a value can no longer end its cell early.
- The plain-text version of a campaign no longer shows HTML character codes.

## [0.1.2] - 2026-11-28

### Changed

- The package registers a privacy contributor with core (`newsletters`): data exports and erasures cover a person's subscriptions and delivery history.
- `unlinkUserForEmailChange()` records the account a subscription belonged to (`former_user_id` in its metadata), so exports and erasures cover addresses the account had before. Addresses unlinked earlier carry no record.
- `anonymizeForErasure()` also covers deliveries to earlier addresses of a subscription, and empties their `error` and `metadata`.

## [0.1.1] - 2026-11-27

### Fixed

- An image placed in a text block, from the editor or a host's media library button, now shrinks to the width of the email instead of showing at its natural size. An image that sets its own `max-width` is left alone.

## [0.1.0] - 2026-11-14

### Added

- The six newsletter tables (subscribers, newsletters, sends, events, content blocks, link clicks) with a schema snapshot equal to the live tables of the site the package was extracted from, so `filagora:adopt` accepts them.
- Models, swappable through `filagora-newsletters.models`, and the five status and type enums.
- Subscribers: the `Subscribers` service (profile and public subscription, confirmation, unsubscribe, email-change unlinking, erasure that keeps a suppression hash), the `ConfirmSubscription` mail, and optional public routes (`routes.enabled`) for the signup page and the signed confirm and unsubscribe links, with a honeypot and a rate limit. Consent wording and the newsletter name are configurable.
- Rendering: `ContentRenderer` (header, text, image, button and footer blocks and live reusable-block references), `BrandingSettings`, `CampaignMail` and its views, signed click tracking (`LinkClick` route, `LinkTracker`) for buttons and tracked links in rich text, `DeliveryTransport`, and the `NewsletterMedia` contract for images (default: none).
- Sending: `CampaignSender` (queue a campaign, release recipients up to a daily limit), `CampaignMailer` (one recipient, or a preview), the `SendCampaignEmail` job, and the `filagora:newsletters:queue-scheduled` and `filagora:newsletters:export-subscribers` commands (also under their old names `newsletter:queue-scheduled` and `newsletter:export-subscribers`). The package schedules the queue command every minute unless `schedule.enabled` is false.
- Delivery events: `DeliveryEvents` and the `MailgunEvents` and `MailtrapEvents` handlers (one shared base, `ProviderEvents`, so a provider only says how to read its own event shape), behind the `EventHandler` contract and the `events.handlers` config.
- Filament: the `NewslettersPlugin`, the subscriber and block resources (with the system blocks protected from deletion), the tracked-link rich-text button and the `editor` config for host plugins, the `filagora.newsletters.manage` ability (`gates` config, declared with the entitlements package), and the *Newsletters* navigation group.
- Filament, campaigns: the `NewsletterResource` (wizard form, view page with delivery and engagement figures, sends and link-click relation managers, send test, schedule, reschedule, cancel and queue actions), the settings page for the shared branding, and the staff preview route (`newsletters.preview`, `preview` in the config).
