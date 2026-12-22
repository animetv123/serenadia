# Serenadia V1 — Screen-by-screen design plan

This document translates the product brief into concrete prototype screens. It is the implementation checklist for the design phase.

## Shared shell

- Desktop: centered content column, restrained top bar, left navigation, no right sidebar.
- Mobile: compact top bar and fixed four-item bottom navigation.
- Header includes the Serenadia wordmark and language switch.
- Language switch changes all interface labels and content language; Persian uses RTL direction.
- Grayscale palette only: near-black canvas, charcoal surfaces, white primary text, gray secondary text and borders.

## 1. Home / feed

**Purpose:** Read the latest editorial posts.

Elements:
- Page heading and short editorial descriptor.
- Category chips: All, Anime, Anime Events.
- Type filter: All, Announcement, Update.
- Newest-first feed cards.
- Each card: editorial identity, publication time, type, title, short body, lead image, source/verification summary, like/view/share/comment actions.
- Empty state when no posts match filters.
- Selecting a card opens its dedicated post detail view.

States to design: default feed, filtered feed, empty feed, signed-out interaction prompt.

## 2. Post detail

**Purpose:** Read and share one complete news item.

Elements:
- Back navigation.
- Category and post type.
- Full title and body in the selected language.
- Original-ratio lead image.
- Content source and image source, separately identified.
- Verification label: Verified, Reported, or Unconfirmed.
- Publication and update dates.
- Like, view, share, comment, and report actions.
- Comment list and moderated/pending states.

States to design: comments available, no comments, comments pending moderation, signed-out interaction prompt, reported/unconfirmed notice.

## 3. Search

**Purpose:** Find posts across Persian and English.

Elements:
- Search input with clear action.
- Type filters: All, Announcement, Update.
- Category filters: All, Anime, Anime Events.
- Newest-first results using the same post-card pattern.
- Query-aware empty state.

Search must cover both language fields even when the interface is currently in the other language.

## 4. Notifications

**Purpose:** Review in-site account activity.

Elements:
- Unread count and Mark all as read action.
- Notification rows with event description, related post/comment, and timestamp.
- Read/unread visual distinction.
- Empty state.
- Badge display capped at 99+.

V1 notification event: a new editorial post. The structure should allow future event types without redesigning the page.

## 5. Profile

**Purpose:** View the signed-in reader identity.

Elements:
- Avatar, display name, unique username, bio, joined date.
- Edit profile action for the owner.
- Public profile view for other readers.
- Account state and moderation notice when relevant.
- No following feed or user-authored post feed in V1.

## 6. Sign in and session states

**Purpose:** Gate interactions while keeping reading public, using a real server-verified Google identity in production.

Elements:
- Serenadia identity and concise explanation.
- Continue with Google primary action.
- Privacy/terms links when available.
- Return-to-previous-page behavior using an allowlisted internal destination.
- Clear authentication error and cancellation states.

Required states:
- Signed out: show Continue with Google; reading remains public.
- Redirecting: disable repeat activation and show a progress indicator.
- Callback success: return to the intended page, then hydrate the account from the session endpoint.
- Cancelled: explain that sign-in was cancelled and preserve the public reading context.
- Failed: show a generic retry message without exposing provider tokens or raw OAuth errors.
- Signed in: show the authenticated profile and account actions.
- Signing out: invalidate the server session before presenting the signed-out state.

Production behavior: the backend owns OAuth state validation, code exchange, identity verification, account creation, and secure session cookies. The browser must never receive a client secret or treat a local account ID as authenticated identity. See the Production authentication contract in PRODUCT_SPEC.md.

Prototype limitation: the GitHub Pages preview has no authentication backend. Its Google button and sign-out affordances are visual placeholders only and must not claim that a real account was created or a server session ended.

No email/password form in V1.

## 7. Account settings

**Purpose:** Let readers manage their account.

Elements:
- Edit display name, username, avatar, and bio.
- Username availability and 30-day cooldown explanation.
- Language preference.
- Account deletion request with 30-day grace-period explanation.
- Sign out.
- Confirmation and error states.

## 8. Editorial workspace

**Purpose:** Allow authorized editorial staff to publish and maintain posts.

Elements:
- Post list with draft/published status and newest-first ordering.
- Create draft and publish now actions.
- Bilingual editor with required English and Persian title/body fields.
- Type and category selectors.
- Lead image plus image source.
- Content source.
- Verification status.
- Preview in both languages.
- Edit history.
- Comment moderation and report queue.

Scheduling is not included in V1.

## 9. Moderation

**Purpose:** Handle reports and enforce community rules.

Elements:
- Separate account and comment report queues.
- Report reason, target, reporter, and timestamp.
- Actions: dismiss, warning, restrict 24h, restrict 7d, restrict 30d, permanent ban.
- Confirmation before consequential actions.
- Action history and appeal-by-email information.

## Reusable design states

Every data-driven screen should include:
- Loading/skeleton state.
- Empty state.
- Error/retry state.
- Signed-out state where actions require authentication.
- Disabled or restricted state where moderation rules apply.

## Design review order

1. Home/feed and post detail.
2. Search and notifications.
3. Profile, sign-in, and settings.
4. Editorial workspace.
5. Moderation.
6. Persian RTL and responsive review across every screen.
