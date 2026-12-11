# Changelog

All notable changes to `linqelio/linqelio-laravel` are documented here.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and
this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- Contract fixture synced with Linqelio's restored attachments (Linqelio #519,
  ADR-0141) and work chats (Linqelio #494, ADR-0140).
  - A `message.updated` webhook can now carry `change: attachment_restored`: a
    message that arrived without its file (the `attachment_unavailable` note)
    has the file now, and its `type` and `content` changed — read it again with
    `messages()->find()`. It arrives through `WebhookReceived` like every other
    change.
  - **`ErrorCode::ConversationWorkChat`** (`conversation.work_chat`): a send to
    a chat the cabinet marked as a work chat is refused. Also
    `WorkChatNotFound`, `WorkChatDisabled` and `WorkChatUnsupportedChannel`.
    The work chat operations themselves are not wrapped yet.
- Contract fixture synced with Linqelio's failure reason in feeds (Linqelio
  #491) and the Instagram-via-Facebook app settings (Linqelio #483).
  - **`Message::failureReason()`** now answers for a message read from a
    conversation or contact feed too: the platform hands the reason of a failed
    send out there as `failureReason` (a code such as
    `viber_web: recipient_not_found`).
- Contract fixture synced with Linqelio's Telegram chat roster and access alert
  (Linqelio #474, #475; ADR-0134).
  - **`chats()->members()`** (`listChatMembers`): who is in a chat the account
    administers, owner and admins first — also a chat nobody has written in.
    `ChatMemberRoster` of `ChatRosterMember`; when Telegram hides the list,
    `complete` is false and `hiddenReason` (`ChatRosterHiddenReason`) says why.
    New enum `ChatRosterRole` (`owner`, `admin`, `member`).
  - **`AlertType::ChatAccessLost`** (`chat.access_lost`): another admin took the
    account's admin rights in a chat away or removed it from the chat. The
    matching `chat.admin_rights_changed` webhook arrives through
    `WebhookReceived`.
- Contract fixture synced with Linqelio's Telegram chat members (#319, #320,
  #337, #338; ADR-0134, ADR-0138), Google Chat channels (#325–#329, ADR-0135)
  and Telegram archive import (#330–#334, ADR-0137).
  - **New wrapper `chats()`** for the Telegram chats a Telegram account channel
    (`tg_client`) administers, by phone number: `list()` (`listChannelChats`,
    `ChannelChats` of `ChannelChat`), `addMembers()` / `removeMembers()`
    (`addChatMembers`, `removeChatMembers` — `ChatMember` or a phone,
    per-person `ChatMembersResult`, optional `idempotencyKey`) and
    `removeEverywhere()` (`removeMemberFromChats`, per-chat `ChatRemoval`;
    repeat until `complete`). New enums `ChatType`, `ChatRole`,
    `ChatMemberOutcome`, `ChatRemovalOutcome`. The wire gates drive all four.
  - **Not wrapped, with a reason in `Contract::EXCLUDED`:** the inbound
    addresses for chat member commands (`listChatMemberHooks`,
    `createChatMemberHook`, `rotateChatMemberHook`, `revokeChatMemberHook` —
    they mint secret URLs, credential management like the API keys) and
    `runChatMemberCommand` (an outside system calls it with the secret address,
    no key); the archive import wizard of the console (seven
    `*ChannelArchiveImport*` operations: a multi-gigabyte upload in 8 MiB parts
    a person confirms after the preview); the Google app settings
    (`getGoogleChatAppSettings`, `updateGoogleChatAppSettings`,
    platform:admin) and the Google sign-in (`startGoogleChatConnect`,
    `completeGoogleChatConnect`), as for the Meta channels.
  - **New channel kind** `google_chat` (`ChannelKind::GoogleChat`, connected by
    signing in, so `isLoggedIn()` and no token).
  - **New error codes** (now `ErrorCode` cases): `chat.not_found`,
    `chat.admin_required` (both a `ConversationException`),
    `chat_member_hook.not_found`, `google_chat.app_not_configured`,
    `google_chat.grant_invalid`, `google_chat.account_connected_elsewhere`
    and thirteen `archive.*`.
  - **New webhook events** `chat.member_added`, `chat.member_removed`,
    `chat.member_joined`, `chat.member_left` (payload `ChatMemberEvent`) reach
    `WebhookReceived`; the package does not model them further.
  - Also in the contract: uploaded media up to 100 MiB (a recorded `note` from
    at most 32 MiB, else 422 `note_too_large`), and `syncChannel` /
    `getChannelHistoryImport` / `groups.enabled` for `google_chat`.
- Contract fixture synced with Linqelio's webhooks behind OAuth 2.0 (#316,
  ADR-0133) and its failure reasons for a recipient nobody is behind (#322).
  - **New fields:** `registerWebhook` takes an optional `oauth`
    (`WebhookOAuthClient`: `tokenUrl`, `clientId`, `clientSecret`, `scope`) — the
    platform then obtains a token with the client credentials grant and adds
    `Authorization: Bearer` to every delivery; a registered or listed
    subscription answers `oauth` (`WebhookOAuth`, never the secret).
    `webhooks()->register()` does not take `oauth` yet.
  - **Meaning of a `failed` reason** (`message.status`, `meta.error`):
    `<kind>: recipient_not_found` now also comes from a Telegram account
    (`tg_client`) — a phone that is not on Telegram or hides itself from a
    lookup by number, a username nobody holds, a person who blocked the
    account; it used to be `tg_client: rejected`. `tg_client: rate_limited` on a
    message that failed at once means Telegram limited the sending account.
    The reason stays a free string: nothing to change in code that only stores
    or shows it.
  - No new operations or error codes.
- Contract fixture synced with Linqelio's kept avatars (#293, ADR-0131).
  - **New operations:** `getContactAvatar`, `getChannelAvatar` and `getConversationAvatar` (groups) stream the photo Linqelio keeps of a contact, of a channel's own account or bot, and of a group. They are binary reads for the console, classified as not wrapped.
  - **New fields:** `Channel.avatarUrl` and `ConversationSummary.avatarUrl`.
  - **Meaning of `profile.avatarUrl` / `identities[].avatarUrl` for `wa_web`, `tg_client`, `tg_bot`:** now the relative API path `/v1/contacts/{id}/avatar`. Messenger links (Facebook, Viber) stay as they were.
  - No new error codes.
- Contract fixture synced with Linqelio's one-channel-per-number rule (#287,
  ADR-0124 amended 2026-11-10): `createChannel` takes an optional `phone`
  (`wa_web`, `tg_client`); a kind and number that are already a channel are
  refused with 409 `channel.already_exists` (the cabinet's own channel, named
  by the new `Problem.channelId`) or `channel.account_in_use` (another
  cabinet's proven or connected number, not named); `updateChannelSettings`
  checks a `viber_web` `device.phone` the same way; a +380 number has exactly
  12 digits. New error code `channel.already_exists` (now an `ErrorCode`
  case). `channels()->create()` does not take a phone yet.
- Contract fixture synced with Linqelio's device provisioning:
  `provisionChannelDevice` and `getChannelProvisioning` (a personal Viber
  account's Android device is built on the operator host from the console), plus
  the new `provisioning.*` error codes. Both operations are classified as not
  wrapped — renting hardware is not an integration call.
- Contract fixture synced with Linqelio's viber_web device settings (personal
  Viber channels): `ChannelSettings.device` / `ChannelDeviceSettings`
  (`adbTarget`, `containerName`, `pairingAuto`, `phone`) and
  `CreateChannelRequest.settings`, so a channel is created with the device it
  runs on. No new operations or error codes.
- Contract fixture synced with Linqelio's egress wiring (ADR-0130 Phase E):
  additive `ChannelStatus.egress` + `ChannelEgressExit` schema (the effective
  exit an adapter reports). No new operations or error codes.
- Contract fixture synced with Linqelio's egress-proxy health/rotation slice
  (ADR-0130 Phase C): `rebindChannelEgress` and `getChannelEgressRebindJob` are
  classified as not wrapped — the controlled reconnect is an operator action in
  the console. No new error codes.
- Contract fixture synced with Linqelio's tenant egress-proxy management
  (ADR-0130): platform-pool proxy administration (`/platform/proxies`, grants to
  cabinets, synchronous checks), cabinet proxies (`/proxies`, usage) and channel
  binding (`/channels/{id}/egress`, optional `egressProxyId` on `createChannel`).
  The 19 new operations are classified as not wrapped — network configuration and
  platform-operator plumbing, not a send-path call. New error codes:
  `egress.proxy_not_found`, `egress.proxy_not_platform`,
  `egress.proxy_not_active`, `egress.proxy_not_granted`,
  `egress.proxy_channel_limit`, `egress.proxy_in_use`, `egress.grant_in_use`,
  `egress.grant_exists`, `egress.quota_exceeded`,
  `egress.rebind_requires_disconnect`, `egress.check_failed` (now `ErrorCode`
  cases; `egress.check_failed` is retryable).
- `media()->download($mediaId)` reads back a file uploaded with `media()->upload()`
  (`getUploadedMedia`, ADR-0126). Contract fixture synced with Linqelio's cabinet
  encryption (ADR-0126); new error codes `tenancy.cabinet_not_empty`,
  `media.not_found`, `media.unreadable` (now `ErrorCode` cases).
- Contract fixture synced with Linqelio's operator support access (ADR-0125:
  every cabinet operation carries `x-platform-support`; support access windows
  `listSupportAccessGrants`, `createSupportAccessGrant`,
  `revokeSupportAccessGrant`; platform operators' `listPlatformSupportAccess`,
  `requestEmergencyAccess`, `approveEmergencyAccess`, `inviteOrganizationOwner`).
  New error codes: `platform.support_access_required`,
  `platform.organization_has_members`, `platform.owner_is_operator`,
  `support.grant_not_found`, `support.emergency_self_approval`,
  `support.emergency_not_pending`, `support.emergency_not_revocable` (now
  `ErrorCode` cases). No new SDK methods: the 7 new operations are classified as
  not wrapped (console session or platform:admin).
- Contract fixture synced with Linqelio's channel account check (ADR-0124:
  `expectedPhone` on `connectChannel`, `account` and `lastError` on
  `getChannelStatus`). New error codes: `channel.account_mismatch`,
  `channel.account_in_use` (now `ErrorCode` cases). No new operations.
  `setChannelCredentials` may now answer 409 `channel.not_connected` (a
  Telegram account with no login waiting for its password).
- Contract fixture synced with Linqelio's platform mail settings (ADR-0123:
  `getMailSettings`, `updateMailSettings`, `testMailSettings`) and caught up
  with the apps/auth surface (Linqelio #229: organization app connections,
  sign-up, email confirmation, app registry, `moveCabinet`, `updatePlan`). New
  error codes: `mail.not_configured`, `mail.auth`, `mail.connect`, `mail.tls`,
  `mail.rejected`, `mail.timeout`, `mail.secret_unavailable`,
  `apps.already_connected`, `apps.app_not_found`, `apps.app_in_use`,
  `apps.connection_not_found`, `auth.email_unverified`, `auth.account_exists`
  (now `ErrorCode` cases). No new SDK methods: the 16 new operations are
  classified as not wrapped (human session or platform:admin).
- Contract fixture synced with Linqelio's Telegram forum topics (ADR-0121):
  new operation `listConversationThreads` (`GET /conversations/{id}/threads`,
  schemas `ConversationThread` / `ConversationThreadList`), `threadId` on
  sends, scheduled sends, feed items and messages and as a feed query
  parameter, `isForum` on a conversation, the `threads` channel capability and
  the `thread.not_found` error (now `ErrorCode::ThreadNotFound`). The package
  does not wrap topics yet: the operation is classified as not wrapped and
  `threadId` is not a client argument.
- Contract fixture synced with Linqelio's ADR-0120 amendment: a `tg_client`
  send by phone is keyed by the numeric id only from a Telegram-confirmed,
  same-channel mapping; `conversation.rekeyed` documents that a fold keeps a
  freeze and moves findings, read markers and desk/CRM links, and that
  `previousChatId` / `mergedConversationId` are tombstones (deliveries are
  at-least-once and unordered). No payload or operation change.
- Contract fixture synced with Linqelio's `conversation.rekeyed` webhook
  event (ADR-0120, payload `ConversationRekeyedEvent`): a conversation opened
  by a send to a phone got the chat's real id (`chatId`, was
  `previousChatId`), or was folded into the conversation that already had it
  (`mergedConversationId`, now gone; `conversationId` holds the chat). Re-key
  what you store by chat id or conversation id. It reaches listeners as
  `WebhookReceived`; the package does not model it as a message.
- Contract fixture synced with Linqelio's `contact.invite_redeemed` webhook
  event (ADR-0117, payload `ContactInviteRedeemedEvent`): sent once when a
  person follows a `contacts()->invite()` link, with `contactId`, `channelId`,
  `kind`, `chatId` (the account that was bound), `conversationId` (that
  account's conversation, or null), `inviteTokenHash` (SHA-256 of the link's
  token), `consentSource` and `occurredAt`. A link opened in another channel
  is not redeemed there. It reaches listeners as `WebhookReceived`; the
  package does not model it as a message.
- **Telegram account history import progress**: `channels()->historyImport($id)`
  returns a `ChannelHistoryImport` (status `none`, `pending`, `running`,
  `paused`, `done` or `failed`, limits and counters) for the run `sync()`
  started on a `tg_client` channel.
- Error codes `oauth.token_invalid`, `oauth.request_invalid` and
  `oauth.grant_not_found` (MCP OAuth, Linqelio #210). The OAuth consent and
  grant operations are session/console-only and deliberately not wrapped.
- **Linking WhatsApp Web by a code**: `channels()->pairingCode($id, $phone)`
  returns the `pairingCode` the account's owner types on the phone instead of
  scanning the QR. One code per channel per 20 seconds (`policy.rate_limited`
  sooner).
- **Check → confirm → send** (#9, ADR-0082). `messages()->check()` asks send
  policy about a message without sending it and returns a `SendPolicyCheck` —
  verdict, every finding, the current limits, and the `warningKeys` to
  confirm. `messages()->send()` takes `acknowledgedWarnings` for a confirmed
  send and `template` for a WhatsApp Business template (`sendTemplate()` is the
  shortcut); the returned `Message` carries the `policyWarnings` it went out
  with. A confirmation that went stale raises `PolicyException` with
  `needsConfirmation()` and the new `findings()`. A verdict newer than the
  package reads as `deny`, as the contract requires.
- **Consent** (#9, ADR-0084): `contacts()->consents()`, `grantConsent()` and
  `revokeConsent()`. Recorded through an API key, the platform stores the source
  as `host_api`.
- **Typed contact fields** (#9, ADR-0061): `contacts()->fields()`,
  `setFields()` (written as `host`; `kept` reports values a person set, which a
  host write does not overwrite) and `fieldDefinitions()` for the schema.
- The AI questionnaire: `contacts()->aiProfile()` and `fillAiProfile()`.
- Conversations: `conversations()->send()` (the way into a group),
  `check()` and `participants()`; groups under `Linqelio::groups()` — create,
  add / remove participants, rename, leave, and the groups a number ignores.
- WhatsApp Business templates: `channels()->templates()` and `syncTemplates()`.
- `Linqelio::campaigns()` — drafts, audience, dry run, audience preview,
  launch, pause, resume, cancel, recipients — with typed inputs
  (`CampaignInput`, `CampaignContent`, `CampaignAudience`,
  `CampaignTemplateParam`).
- `Linqelio::scheduledSends()` — one message held until a later moment, with a
  pinnable idempotency key.
- `Linqelio::health()` (channel health, explained, and its history) and
  `Linqelio::alerts()` (alerts, acknowledge / resolve, and subscriptions —
  including routing alerts to a webhook).
- `Linqelio::contactImports()` and `Linqelio::contactExports()` — CSV jobs,
  mapping preview, per-row report and file download.
- `Linqelio::analytics()` — overview, timeseries, breakdown, heatmap, campaign
  funnel, and CSV / XLSX exports with download.
- Exception families for the new domains: `CampaignException` (campaigns and
  scheduled sends), `AlertException`, `TemplateException`,
  `AnalyticsException`, `AiException`, `ConversationException` (conversations
  and groups). Each extends `LinqelioException`, so existing `catch` blocks
  keep catching them. `ContactException` and `CampaignException` carry
  `errors()` like `ValidationException` does.
- `channels()->delete()` retires a channel with everything it carried —
  conversations, their messages and attachments, outbound work still queued, and
  the inbox the channel owns on the operator desk. The platform grew the
  operation and this package neither wrapped nor excluded it, so the one way to
  retire a channel was to leave the package and call the API by hand. It is
  deliberately not `disconnect()`, which keeps the channel so it can be
  reconnected; and it is idempotent, so an id that names nothing answers
  `wasAlreadyDeleted()` rather than failing a retry.

- `MediaContent::$note` marks a message RECORDED in the client — a voice message
  or a video note ("кружечок") — and is both read from an incoming message and
  sent with an outgoing one. Such a message arrives as ordinary `audio`/`video`,
  because that is what it is; without this flag an incoming round note was
  indistinguishable from a clip somebody attached, and an outgoing one could not
  be asked for at all. It stays a flag rather than a message type deliberately: a
  type of its own would make every channel that has not learned it refuse the
  message outright, while an unread flag costs only the shape. Telegram honours
  both forms over a user account and the voice form over a bot; a round frame
  degrades to a plain video there, because the Bot API will not take a URL for a
  video note.

- **Idempotency replay** (Linqelio issue #140, ADR-0103). The platform now
  replays 22 creating operations under an `Idempotency-Key`. Every wrapped one
  takes an optional `$idempotencyKey` (last argument, so existing calls are
  untouched): `campaigns()->create()` / `launch()`, `alerts()->subscribe()`,
  `groups()->create()` / `addParticipants()` / `removeParticipants()` /
  `leave()`, `contactExports()->create()`, `analytics()->export()`,
  `contactImports()->upload()` / `uploadPath()` / `start()`,
  `contacts()->fillAiProfile()` / `invite()` and `webhooks()->register()`.
  The contract parity test now fails for any replayable operation whose wrapper
  does not pass the caller's key through.
- `ErrorCode::IdempotencyInProgress` (`idempotency.in_progress`): the first
  request with the key is still running. It raises `IdempotencyException`
  (with `isInProgress()` / `isKeyReused()`) and counts as retryable.
- `LinqelioException::retryAfter()` — the response's `Retry-After` header in
  seconds, for every exception family. `PolicyException::retryAfter()` still
  prefers the problem's own `retryAfter` and falls back to the header.
- `Response::replayed()` — the platform answered from its idempotency store
  (`Idempotent-Replayed: true`).
- `alerts()->list()` takes `$state` (`AlertState::Active` / `All`) and
  `$before`.
- `AnalyticsOverview::backfillStatus()` — `backfill` as the new
  `AnalyticsBackfillStatus` enum (null for a value newer than the package).

### Changed

- Contract fixture synced with Linqelio's contact jobs through MCP (Linqelio
  #300, ADR-0132 amended): `listContactImports`, `getContactImport`,
  `previewContactImport`, `startContactImport`, `cancelContactImport`,
  `createContactExport`, `listContactExports` and `getContactExport` are now
  `x-mcp.expose: true`. MCP metadata only: no new operations, fields or error
  codes, and no change to the package.
- Contract fixture synced with Linqelio's files through MCP (Linqelio #298,
  ADR-0132): the eleven file operations (`getMessageMedia`, `uploadMedia`,
  `getUploadedMedia`, the three avatars, `getConversationPostThumbnail`,
  `downloadAnalyticsExport`, `downloadContactExport`,
  `getContactImportReport`, `uploadContactImport`) are now
  `x-mcp.expose: true`, and the two uploads' request bodies have a
  description. MCP metadata and wording only: no new operations, fields or
  error codes, and no change to the package.
- Contract fixture synced with Linqelio's channel create fix: `createChannel`
  now stores the `settings` it is given, and the same `Idempotency-Key` with
  different settings is 409 `idempotency.key_reused` (it was only kind or
  label). Wording only in the contract; no new operations or error codes.
- `alerts()->list()` pages like every other list: the cursor goes out as
  `since` and comes back from `pageInfo.nextCursor` (the top-level
  `nextCursor` is still read from an older platform). A `status` string is
  deprecated: `'active'` is sent as `state=active`, a status name is mapped to
  `AlertStatus`, and anything else throws `InvalidArgumentException` instead of
  reaching the platform as a filter it rejects.
- Template sends (`sendTemplate()`, and `send()` / `check()` with a `template`
  on contacts and conversations) no longer put `content: {}` on the wire — the
  template alone carries the message. A template sent into a conversation is
  now rendered by the platform (it used to be ignored there).
- An empty `setFields()` map and an empty audience in `previewAudience()` go as
  `[]`, which the platform now reads as `{}`; the `stdClass` workarounds are
  gone.
- `CampaignTemplate::$variables` is `@deprecated`: still read, never sent — use
  `params`.
- `HttpClient::postRaw()` (raw uploads) now sends an `Idempotency-Key` too, fixed
  before the first attempt like every other unsafe command, so the transport's
  own retries repeat it. `send()` already generated one key per logical call
  and never per attempt; a test now pins that.
- The contact-merge operations stay unwrapped, now as a decision rather than a
  gap: deciding that two contacts are one person belongs to a person in the
  console's merge review, not to an unattended host.

### Fixed

- `ValidationException::errors()` read each entry's `message`, but the
  contract names it `reason` — so every field came back empty-handed. It reads
  `reason` now, and still falls back to `message`.

## [0.6.0] - 2026-08-31

### Added

- `media()->download($mediaId)` reads back a file uploaded with `media()->upload()`
  (`getUploadedMedia`, ADR-0126). Contract fixture synced with Linqelio's cabinet
  encryption (ADR-0126); new error codes `tenancy.cabinet_not_empty`,
  `media.not_found`, `media.unreadable` (now `ErrorCode` cases).
- `Contact` carries `hostRefs`, with `hostRef('crm')` to read one back. They were
  writable through `contacts()->update()` and unreadable from the result, so the
  one question a link exists to answer — "is this person already my customer
  4711?" — could not be asked of the object you were handed. Reading it back
  needed a second call and a raw array.

### Changed

- `Contact::displayName()` falls back to an identity's `username` after its push
  name. A Telegram account often carries nothing else, so the previous stop at
  push name reported such a contact as nameless while the platform, whose own
  fallback goes on to the handle, showed a name for the same person. Callers that
  relied on `null` to mean "no name at all" now get the handle instead.

- `contacts()->create()` documents what happens on an address that already
  exists: attributes you pass are refreshed, ones you omit are left alone. This
  matters more than it reads, because the call doubles as the address resolve
  before a send, where all a caller has is the `providerId` — the platform now
  treats an omitted field as "did not look" rather than "cleared", and an empty
  string does not erase anything.

## [0.5.0] - 2026-08-13

### Added

- `media()->download($mediaId)` reads back a file uploaded with `media()->upload()`
  (`getUploadedMedia`, ADR-0126). Contract fixture synced with Linqelio's cabinet
  encryption (ADR-0126); new error codes `tenancy.cabinet_not_empty`,
  `media.not_found`, `media.unreadable` (now `ErrorCode` cases).
- `channels()->create()` takes an optional `$idempotencyKey`. The platform now
  reads the header on channel provisioning, so a retry carrying the same key
  replays — it answers with the channel the first attempt created instead of
  provisioning a second one.

  Pin the key whenever the create is worth retrying. The transport has always
  generated one, but a generated key protects nothing here: the retry mints a
  fresh one and the platform sees a second, unrelated create. And a channel you
  did not mean to create cannot be removed — the contract has disconnect, not
  delete — so the duplicate stays in the cabinet.

  A key that already named a different kind or label is refused with
  `idempotency.key_reused` (`IdempotencyException`), rather than answered with
  the first channel.

  Nothing breaks if you ignore this: without a pinned key the call behaves
  exactly as before.

### Changed

- `tests/Fixtures/openapi.yaml` refreshed from the platform contract. Besides
  the channel parameter it carries two description fixes worth reading: the
  spec no longer claims that all commands are idempotent (the header is
  per-operation), and `scopes` on key issuance now states that only
  `platform:admin` and `secrets:read` are actually enforced today.

## [0.4.0] - 2026-08-11

### Changed

- `webhooks()->register()` now returns `RegisteredWebhook` instead of `Webhook`.
  The subscription moved to `->subscription` (with `->id()` as a shortcut), and
  the new `->secret` carries a signing key when the platform minted one. Code
  that reads the return value needs updating; code that ignores it does not.

  A separate type rather than a nullable field on `Webhook`, mirroring the
  platform's own split: `Webhook` is what every read returns and it carries no
  key, ever — a nullable property on it would soften that into "usually null".

### Added

- `media()->download($mediaId)` reads back a file uploaded with `media()->upload()`
  (`getUploadedMedia`, ADR-0126). Contract fixture synced with Linqelio's cabinet
  encryption (ADR-0126); new error codes `tenancy.cabinet_not_empty`,
  `media.not_found`, `media.unreadable` (now `ErrorCode` cases).
- `webhooks()->register()` takes the signing key itself as `secret`, and asks the
  platform to mint one when given neither `secret` nor `secretRef`.

  Until the platform grew this, registering a working subscription through the
  API was not possible. The contract accepted only `secretRef` — an address in
  the platform's secret store — and no API call could put a key at one, so the
  only registration an application could complete carried an empty reference. An
  empty reference is exactly what makes the platform deliver **unsigned**, which
  this package's own middleware rejects on arrival, every time. The example in
  this README was one of those calls.

  Passing both is refused before the request, and so is a `secret://…` string
  passed as `secret` — sent that way the platform stores and signs with it
  verbatim, and every delivery then fails verification here for a reason nothing
  in the logs explains.

- `Data\RegisteredWebhook`, the result type above.

### Fixed

- A platform carrying the same change no longer downgrades to an unsigned
  delivery when a subscription has a signing key it momentarily cannot resolve —
  it retries instead. Nothing changes in this package; the middleware was already
  rejecting those. What stops is the rejections arriving for deliveries that were
  supposed to be signed.

## [0.3.0] - 2026-08-11

### Changed

- `ErasureResult::toArray()` now emits two more keys, `outbox` and `media`. Code
  that compares the array strictly — an erasure journal asserting an exact shape,
  as this package's own test did — will need updating. The counts themselves are
  unchanged.
- The webhook freshness window is enforced differently. `webhooks.tolerance`
  still defaults to 300s and now applies as written when the platform sends
  `X-Linqelio-Signature-V2`; without it a 960s floor is imposed, because age is
  then measured from a timestamp fixed at event time and anything lower rejects
  the platform's own retries.

### Added

- `media()->download($mediaId)` reads back a file uploaded with `media()->upload()`
  (`getUploadedMedia`, ADR-0126). Contract fixture synced with Linqelio's cabinet
  encryption (ADR-0126); new error codes `tenancy.cabinet_not_empty`,
  `media.not_found`, `media.unreadable` (now `ErrorCode` cases).
- `messages()->find()` and the `MessageStatusChanged` event, together answering
  what a send actually did. `send()` returns when the platform accepts the
  command, not when the provider is reached — and until the platform grew
  `message.status` and `GET /messages/{id}` there was no way to learn the
  outcome, so a failed send looked exactly like a delivered one. Subscribe to
  `message.status` when registering the webhook; every transition is delivered
  and `eventTypes` filters the ones you do not want.
- `Message::failureReason()`, and `Message::$meta` behind it. "Failed" is a
  status; the reason is the answer, and without it the next step was reading
  platform logs an integrator has no access to.
- `LinqelioMessage::recordStatus()` advances the projection when a status
  arrives. Only the status moves: a status payload carries no body, so writing
  the rest of the row from it would blank the content the projection holds.
- `ErasureResult::$outbox` and `$media` — the two copies of a person that
  outlive the redaction. A journal entry without them describes half an erasure.
- Verification of `X-Linqelio-Signature-V2`, which the platform signs over the
  send timestamp and delivery id as well as the body. Nothing to configure: a
  delivery that carries it is judged on those headers — freshness per attempt,
  single-use on the delivery id — and one that does not falls back to the signed
  payload as before. This is what lets the freshness window stay at 300s without
  rejecting the platform's own retries.
- `Linqelio::forKey()` and `HttpClient::withKey()`, for applications serving more
  than one cabinet. The container binds a single client built from
  `linqelio.key`, and under a persistent worker it outlives the request that
  resolved it — so the key has to travel with the call instead of being swapped
  on the shared instance, where the next request would inherit it.

### Fixed

- `messages()->history()` and `conversations()->feed()` always returned an empty
  page. Both read the response's `items`, but a message page arrives under
  `messages`; only the conversation and contact lists use `items`. Since the
  webhook deliberately carries no message body and there is no
  `GET /messages/{id}`, these two calls are the only way to read one — so this
  made inbound content unreadable rather than merely awkward.
- Pagination was ignored, silently returning the first page forever.
  `history()` sent `cursor` where the contract takes `before`, and
  `contacts()->list()` sent `cursor` where it takes `since`. Both arguments keep
  their names; only the wire parameter changed.
- Webhook freshness rejected the platform's own retries. Age is measured from the
  payload's signed `occurredAt`, which does not reset between attempts, while the
  deliverer backs off up to 930s before its last one — so with the old 300s
  tolerance attempts 5 and 6 were answered 401 and the delivery dead-lettered.
  Anything replayed through `POST /channels/{id}/sync` was refused outright. The
  default tolerance is now 1800s, with a 960s floor enforced in code.
- Webhook single-use keys no longer depend on `X-Linqelio-Delivery`. The
  signature covers the body alone, so that header is attacker-supplied; the key
  now comes from the signed payload, falling back to a hash of the signed body
  for events carrying no id. Deliveries are remembered for the full tolerance
  window, closing the gap where a capture was too new to be stale and too old to
  be recalled.
- `channels()->create()` sent the label as `name`, but `CreateChannelRequest`
  declares `label` and the platform reads only that — so every channel created
  through this package was left unlabelled.
- `HttpClient::VERSION` still read `0.1.0` after the 0.2.0 release, so the
  `User-Agent` misreported the client version.

### Now honoured by the platform

Two arguments this package sent that the platform used to discard. Both work as
documented; the docblocks that warned against relying on them are gone, and the
parity gate's staleness check is what noticed on the first contract sync after
the fixes landed:

- `contacts()->update(version:)` — optimistic concurrency. Pass the version you
  last read and the write applies only if nothing changed underneath, otherwise
  `contact.version_conflict`. Omit it and the update stays last-writer-wins.
- `embed()->session(capabilities:, conversationId:)` — the issued token is never
  wider than what you ask for, and a capability the platform does not issue is
  refused rather than quietly dropped. `conversationId` confines the token to one
  thread.

### Testing

- The contract parity gate now parses the contract instead of pattern-matching
  it, and drives all 25 covered operations against a faked platform. Three new
  checks compare what actually goes on the wire: query parameters, request body
  fields, and the response field each page is read from. All three of the wire
  defects fixed above were invisible to the old gate; the first run of the new
  one found the `label` bug and both deviations documented above.

## [0.2.0] - 2026-08-11

### Added

- `media()->download($mediaId)` reads back a file uploaded with `media()->upload()`
  (`getUploadedMedia`, ADR-0126). Contract fixture synced with Linqelio's cabinet
  encryption (ADR-0126); new error codes `tenancy.cabinet_not_empty`,
  `media.not_found`, `media.unreadable` (now `ErrorCode` cases).
- `contacts()->erase()` for subject deletion requests. Not a delete of the
  contact record — messages hold the person's number in their own columns with no
  link back to cascade through, so the platform redacts them in one transaction.
  Returns the counts to record, and is idempotent so a retry after a timeout is
  safe. It cannot reach copies in your own database, including this package's
  message projection.
- `webhooks()` covering the whole subscription lifecycle: list, register,
  disable/enable and delete. Disabling keeps the subscription and its signing
  key, so recovering from a broken endpoint does not mean handing out a new one.
- `channels()->settings()` for non-secret provider configuration (the WhatsApp
  Cloud sending number), and `Channel::$phoneNumberId` reading it back — the
  mirror of credentials, which never read back.
- `channels()->setCredentials()` takes the WhatsApp Cloud app secret and verify
  token alongside the access token. All three are per-channel, so a tenant can
  run its own Meta app; send them together, since a channel with a token but no
  app secret sends fine and rejects every message coming back.

### Fixed

- Documentation links pointed at a repository that does not exist. The
  security policy sent vulnerability reports to a 404, so a finder had no
  private channel to use.

## [0.1.0] - 2026-08-10

### Added

- `media()->download($mediaId)` reads back a file uploaded with `media()->upload()`
  (`getUploadedMedia`, ADR-0126). Contract fixture synced with Linqelio's cabinet
  encryption (ADR-0126); new error codes `tenancy.cabinet_not_empty`,
  `media.not_found`, `media.unreadable` (now `ErrorCode` cases).
- Typed client over the Linqelio API: channels, contacts, messages, media,
  conversations and embed sessions.
- `Idempotency-Key` on every unsafe command, generated when not supplied and
  derived from the job id on queued sends, so a retry cannot become a duplicate
  message.
- Typed exceptions per error domain, selected from the code's domain rather than
  an exhaustive match — a code newer than this package still lands in the right
  family instead of degrading to the base class.
- Webhook receiver with HMAC-SHA256 verification over the raw body, freshness and
  replay checks, and queued handling.
- `MessageReceived` with lazy `message()` and `contact()`: the delivery carries
  routing identifiers only, so the body is fetched only when a listener asks.
- Local message projection (`linqelio_messages`), keyed by the platform's message
  id, with `linqelio:backfill` for history that predates the install.
- `HasLinqelioContact` for host models, `SendMessage` job, and the
  `linqelio:channels` / `linqelio:send` commands.
- Contract parity test: every operation is wrapped or explicitly excluded with a
  reason, and every error code in the contract exists in `ErrorCode`.

[Unreleased]: https://github.com/NikNikolaenkov/linqelio-laravel/compare/v0.6.0...HEAD
[0.6.0]: https://github.com/NikNikolaenkov/linqelio-laravel/compare/v0.5.0...v0.6.0
[0.5.0]: https://github.com/NikNikolaenkov/linqelio-laravel/compare/v0.4.0...v0.5.0
[0.4.0]: https://github.com/NikNikolaenkov/linqelio-laravel/compare/v0.3.0...v0.4.0
[0.3.0]: https://github.com/NikNikolaenkov/linqelio-laravel/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/NikNikolaenkov/linqelio-laravel/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/NikNikolaenkov/linqelio-laravel/releases/tag/v0.1.0
