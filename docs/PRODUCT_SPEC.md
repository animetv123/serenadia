# Serenadia — Product & Design Specification

**Version:** V1 planning baseline  
**Status:** Design and product completion phase  
**Repository:** `animetv123/serenadia`

## Product direction

Serenadia is a bilingual (Persian/English) anime-industry news and announcements platform. It is an editorial publication, not a user-generated blog. The editorial team publishes posts; readers can create accounts and interact within moderation rules.

The current GitHub Pages site is a visual prototype only. It must not be represented as a production service: authentication, persistence, notifications, moderation, and analytics are not live yet.

## Design system

- Background: `#0B0B0F`
- Cards: `#17171D`
- Primary text: `#FFFFFF`
- Muted text: `#A1A1AA`
- Borders: `#34343B`
- Accent: neutral grayscale only; no purple, pink, or saturated accent colors.
- Dark, restrained, editorial visual language.
- Responsive desktop navigation and mobile bottom navigation.
- Feed ordered newest first; no recommendation algorithm and no sidebar feed column.
- Images retain their original aspect ratio. Video is embedded or linked, not uploaded as a platform-hosted video in V1.

## Information architecture

Primary navigation:
1. Home
2. Search
3. Notifications
4. Profile

Supporting views:
- Post detail
- Sign in / account creation
- Account settings
- Editorial/admin workspace
- Moderation and reports

## Editorial content model

Each post is one record with required English and Persian translations. English is the default display language.

Post types:
- Announcement
- Update

Categories:
- Anime
- Anime Events

Required post fields:
- English title and body
- Persian title and body
- One lead image
- Content source URL/reference
- Image source URL/reference
- Verification state: Verified, Reported, or Unconfirmed
- Publication timestamp
- Editorial author
- Engagement counters: likes, views, shares, comments

A post has a dedicated page, with a stable URL pattern such as `/post/12345`.

## Reader experience

- Visitors can read all public posts without signing in.
- Sign-in is required to like, comment, or report.
- Search covers both languages and searches titles and body text.
- Search filters: All, Announcement, Update; newest first.
- Notifications are in-site only in V1, with read/unread state and a badge capped visually at 99+.
- Profile fields: display name, unique username, avatar, bio, joined date.
- Profile URL pattern: `/profile/username`.
- Username changes are limited to once every 30 days; old profile URLs redirect.
- Interactions: Like, Comment, Share, Report, View Count. Bookmarks and follows are out of V1.
- Comments are subject to editorial/admin moderation.

## Notifications — backend-ready data contract

Notifications are independent records addressed to a specific account. They must not be treated as a permanent side effect of rendering the public post feed.

### Notification record

Required fields:
- `id`: immutable unique identifier (UUID/ULID).
- `recipient_user_id`: stable internal account ID; do not use a mutable username as the ownership key.
- `type`: controlled event type, initially `post_published`.
- `post_id`: related post ID; nullable only for future notification types that do not reference a post.
- `created_at`: server-generated UTC timestamp.
- `read_at`: nullable UTC timestamp; null means unread.
- `payload`: optional structured, non-sensitive event metadata. Do not store rendered HTML.
- `schema_version`: integer for future payload evolution.

### API and behavior requirements

- List notifications only for the authenticated recipient; never accept a client-supplied recipient ID as authorization.
- Return newest first, with cursor-based pagination.
- Mark one notification read by setting `read_at`; mark-all-read applies only to the authenticated recipient's records.
- The unread badge is derived from unread records for the current account and is visually capped at `99+`.
- Opening a related post marks that notification read, without changing other notifications.
- Enforce uniqueness/idempotency for the event-recipient pair so retries cannot create duplicate publication alerts.
- Create publication notifications from a trusted server-side publish event, not from page rendering or client-side feed initialization.
- Keep notification delivery in-site only for V1. Push, email, and real-time delivery are out of scope.
- Store timestamps in UTC and localize display text at read time using the user's language preference.
- Notification queries and updates must be scoped by authenticated account ID.

### Migration from the current prototype

The GitHub Pages prototype currently derives publication alerts from the local post list and stores them in browser storage. Its local `accountId` is a stable, prototype-only owner key, separate from the mutable username; it is not a real authenticated account ID and is not a source of truth.

When the backend is introduced:
1. Create real account IDs and notification records from trusted publication events.
2. Do not blindly import browser-local read flags as authoritative server state.
3. Avoid generating a second alert for posts already represented by an existing event-recipient record.
4. Keep the UI contract simple: notification ID, type, related post ID, creation time, and read time.
5. Remove the prototype's derived-notification fallback only after the authenticated API is available and validated.

### V1 acceptance criteria

- [ ] A user can only list and update their own notifications.
- [ ] Publishing a post creates at most one notification per eligible recipient.
- [ ] Read/unread state survives sign-out and sign-in and is consistent across devices.
- [ ] Mark-one-read, mark-all-read, pagination, and unread count are server-backed.
- [ ] Persian and English notification text is rendered from the same event data.
- [ ] Feed rendering never creates notifications.

## Prototype account identity

- The browser prototype assigns each local profile a persistent `accountId` independent of `username`.
- Prototype notification records carry `recipientAccountId` for ownership and retain `recipientUsername` only as a display/legacy migration field.
- Renaming a username updates the display field for notifications owned by the same local account without changing `accountId`.
- Legacy username-scoped notification records are migrated to the current local account where ownership can be safely inferred from the current or redirected username.
- These local identifiers are not secure, globally unique, authenticated, or portable across devices. Production must use a server-issued immutable user ID and authorize every notification query/update against the authenticated session.

## Prototype browser-storage isolation

- Each local prototype account stores its profile, language preference, likes, notification read state, and owned notification records under a key derived from its stable local `accountId`.
- The active local account ID is tracked separately so a returning session restores the same account namespace.
- Editorial workspace data (posts, drafts, moderation queue, comments, and editorial history) is stored separately from reader-account data because it belongs to the publication workspace, not an individual reader profile.
- Existing V1 prototype data under the legacy `serenadia.profile.v1` key is migrated into the active account namespace when it can be read safely. The legacy key is retained as a recovery source; migration does not delete it.
- This is browser-local separation only. The current prototype still has no real Google sign-in or account-switching flow. Production account isolation must be enforced server-side using the authenticated user ID, never a client-controlled storage key.

## Accounts, safety, and moderation

- Google OAuth sign-in; first sign-in creates the account automatically.
- Account reports and comment reports.
- Moderator actions: warning, temporary restrictions (24 hours, 7 days, 30 days), and permanent ban.
- Keep a moderation action history.
- Provide an appeal route by email.
- Account settings and account deletion with a 30-day deletion grace period.

## Editorial workspace

- Create drafts and publish immediately.
- Edit published posts and retain edit history.
- Manage content and image sources.
- Set and update verification state.
- Preview posts before publishing.
- Moderate comments and review reports.
- Scheduling is intentionally excluded from V1.

## Delivery sequence

### Phase 1 — Complete the product design
- Finalize all reader-facing screens and responsive states.
- Finalize post detail, search, notifications, profile, sign-in, and settings views.
- Design editorial workspace and moderation flows.
- Use realistic sample content, but label prototype-only behavior clearly.
- Review navigation, empty states, loading states, and signed-out states.

### Phase 2 — Implement and validate functionality
- Implement bilingual content handling and search.
- Implement authentication and user profiles.
- Implement post interactions and notifications.
- Implement editorial publishing, verification, reports, and moderation.
- Validate permissions, abuse prevention, and account deletion behavior.

### Phase 3 — WordPress packaging and integration
- Convert the approved UI into the Serenadia WordPress theme.
- Keep domain-specific content and behavior in the Serenadia Core plugin.
- Preserve a clean boundary so the backend can later move to a dedicated service.
- Test on a staging site before touching the production WordPress site.

## Architecture guardrails

- Do not modify the existing production WordPress site during design and prototyping.
- Keep the GitHub Pages preview independent; GitHub Pages cannot execute PHP or provide production persistence.
- Do not place secrets, OAuth credentials, or private keys in the public repository.
- Keep the theme responsible for presentation and the core plugin responsible for content types, business rules, and integrations.
- Any prototype-only interaction must be clearly distinguished from a real persisted feature.

## V1 acceptance checklist

- [ ] All primary and supporting screens designed.
- [ ] Desktop and mobile layouts reviewed.
- [ ] English and Persian layouts reviewed, including right-to-left behavior.
- [ ] Post detail and editorial workflows designed.
- [ ] Signed-out, empty, loading, and error states designed.
- [ ] Functional requirements and permissions documented.
- [ ] Production WordPress remains unchanged until staging validation.
