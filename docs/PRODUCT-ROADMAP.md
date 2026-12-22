# Serenadia — Product Roadmap

Serenadia is a bilingual (Persian/English) editorial anime news and announcements platform. This repository is the product development workspace. The GitHub Pages site under `/docs` is a visual prototype only; it is not the production backend.

## Product principles

- Editorial publishing only: regular users do not publish posts in V1.
- English is the default language; every editorial post must have both English and Persian content.
- Monochrome visual identity only: black, white, and gray. No purple, pink, or other accent colors.
- Mobile-first responsive layout, with bottom navigation on small screens.
- Newest-first chronological feed; no recommendation algorithm.
- Keep the existing WordPress production site untouched during development.
- Build the application in a backend-independent way so the final product can later be integrated with WordPress or a dedicated backend without rewriting the interface.

## V1 information architecture

1. Home — chronological feed, post types, categories, post detail.
2. Search — search title/body in Persian and English; All / Announcement / Update filters; newest first.
3. Notifications — in-site new-post notifications with read/unread state and a 99+ badge cap.
4. Profile — account details, profile URL, settings, account deletion flow.

Additional V1 screens:
- Post detail page.
- Google sign-in / account onboarding.
- Editorial/admin workspace.
- Moderation and reports.
- Account settings and disciplinary history/appeals information.

## Editorial content model

Each post is one bilingual record with:
- English title and body (required)
- Persian title and body (required)
- Type: Announcement or Update
- Category: Anime or Anime Events
- One featured image, preserving its original aspect ratio
- Content source and image source
- Verification status: Verified, Reported, or Unconfirmed
- Publication timestamp
- Like, view, share, and comment counts

Video is embedded or linked; it is not uploaded as a native video file in V1.

## V1 user capabilities

- Google OAuth sign-in; account is created on first successful sign-in.
- Public visitors can read all published content.
- Sign-in is required for likes, comments, reports, and other account-based interactions.
- User profile: display name, unique username, avatar, bio, joined date.
- Username changes are limited to once every 30 days; old profile URLs redirect.
- Likes, comments, shares, reports, and view counts.
- Comments are subject to editorial/admin moderation.
- Users can report posts, accounts, and comments.
- Notifications are in-site only for newly published posts; read/unread and badge count.
- Account settings and a 30-day account deletion grace period.
- Moderation actions: warning, 24-hour / 7-day / 30-day restriction, permanent ban; retain action history and provide an email appeal path.

Not in V1: bookmarks, follows, user-generated posts, DMs, recommendation algorithms, company accounts, mobile apps, anime/studio/company entity pages, and verified user badges.

## Editorial workspace

- Draft creation and editing.
- Immediate publishing (scheduled publishing is not in V1).
- Bilingual-field validation before publish.
- Source and image-source fields.
- Verification status controls.
- Preview before publish.
- Edit history.
- Comment moderation and report queue.

## Delivery phases

### Phase 1 — Complete the product design and front-end prototype
- Finalize shared design tokens and responsive shell.
- Complete Home, Search, Notifications, and Profile screens.
- Add the post detail screen and realistic navigation between screens.
- Design sign-in/onboarding, settings, and editorial/moderation screens.
- Test English and Persian layouts, including RTL behavior.
- Keep all visible demo interactions clearly identified as prototype behavior.

### Phase 2 — Implement V1 functionality
- Implement authentication and account lifecycle.
- Implement bilingual editorial content and publishing workflow.
- Implement search, notifications, engagement, reporting, and moderation.
- Add validation, permissions, and security controls.
- Test end-to-end flows and edge cases.

### Phase 3 — WordPress integration and deployment
- Package the completed interface as a WordPress theme.
- Complete the Serenadia Core plugin and data integration.
- Test on a separate staging environment first.
- Only deploy to the production WordPress site after explicit review and approval.

## Current status

- GitHub Pages visual prototype exists under `/docs`.
- Monochrome palette has been applied to the prototype.
- Main WordPress site and hosting have not been modified.
- Authentication, persistent data, and production interactions are not implemented yet.
