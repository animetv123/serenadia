# Serenadia V1 — Screen and Interaction Design

This specification guides Phase 1. It is intentionally implementation-agnostic: the current GitHub Pages preview is a prototype, and the final UI will later connect to a real application backend.

## Global shell

- Background: `#0B0B0F`
- Card/surface: `#17171D`
- Main text: `#FFFFFF`
- Secondary text: `#A1A1AA`
- Borders: `#34343B`
- No chromatic accent colors. Interactive states use neutral gray or white.
- Desktop: centered content column with restrained navigation; no right sidebar.
- Mobile: compact header and fixed bottom navigation.
- English default; Persian uses correct RTL direction and mirrored layout where appropriate.
- Shared components: header, navigation, post card, avatar, verification label, filter chips, empty state, confirmation dialog, toast/feedback message.

## Home

- Latest published posts, newest first.
- Post types: Announcement and Update.
- Categories: Anime and Anime Events.
- Each card shows editorial identity, post type, title, summary, featured image, source/verification indicator, publication time, likes, views, share, and comment affordance.
- Selecting a card opens its dedicated post detail page.
- No ranking, personalization, or recommendation module.

## Post detail

- Dedicated route shape: `/post/{id}`.
- Back-to-feed navigation.
- Full bilingual title and body according to selected language.
- Featured image at natural aspect ratio.
- Type, category, publication date, source, image source, and verification status.
- Like, share, report, and moderated comments.
- Related-post recommendations are excluded from V1.

## Search

- Search title and body in both language fields.
- Search is tolerant of the currently selected interface language.
- Filters: All, Announcement, Update.
- Results newest first.
- Clear search and no-results states.

## Notifications

- In-site notifications for newly published editorial posts only in V1.
- Read/unread state and mark-as-read behavior.
- Navigation badge capped visually at 99+.
- Empty state for users with no notifications.

## Profile

- Display name, unique username, avatar, bio, and joined date.
- Public profile route: `/profile/{username}`.
- Profile settings are separate from the public profile view.
- Username change cooldown: once per 30 days; old URL redirects.
- V1 does not include following, follower counts, or user-created posts.

## Authentication and onboarding

- Google OAuth only.
- First successful sign-in creates the account automatically.
- Public reading does not require an account.
- Sign-in gate appears when a visitor tries to like, comment, or report.
- Clear loading, success, cancellation, and error states.

## Account settings

- Edit display name, username, avatar, and bio.
- Language preference: English or Persian.
- Account deletion request with a 30-day grace period and cancellation path.
- Show username cooldown and account status clearly.

## Editorial workspace

- Restricted to authorized editorial team members.
- Create/edit drafts with required English and Persian title/body.
- Select Announcement or Update and Anime or Anime Events.
- Add featured image, content source, image source, and verification status.
- Preview both languages before immediate publication.
- Draft, publish, edit, and inspect edit history.
- No scheduled publishing in V1.

## Moderation

- Queue for reported posts, accounts, and comments.
- Comment approval/removal controls.
- Account actions: warning, 24-hour, 7-day, 30-day restriction, permanent ban.
- Record reason, moderator, timestamp, and action history.
- Provide an email appeal route/instructions.
- Moderation controls must be permission-gated and auditable.

## Accessibility and quality checks

- Keyboard-visible focus states and semantic controls.
- Sufficient contrast in monochrome palette.
- Responsive checks at narrow mobile, tablet, and desktop widths.
- Verify Persian RTL, mixed Persian/English strings, and number/date formatting.
- Every interactive prototype control must either work or be clearly marked as a demo/future backend action.
