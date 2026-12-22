# Serenadia V1

A bilingual (Persian/English) WordPress starter for Serenadia, a concise anime-industry news and announcements platform.

## Structure

- `wp-content/themes/serenadia/` — dark responsive frontend theme.
- `wp-content/plugins/serenadia-core/` — platform content type and editorial metadata.

## Install

1. Copy the theme directory into `wp-content/themes/`.
2. Copy the plugin directory into `wp-content/plugins/`.
3. Activate **Serenadia Core** first, then activate **Serenadia**.
4. Set the site's homepage to display latest posts, then visit **Settings → Permalinks** and save once.

## V1 scope in this starter

- Custom post type for Serenadia updates.
- Announcement / Update type, Anime / Anime Events category, bilingual title and summary fields.
- Source URL and verification status.
- Dark, responsive feed and single-post template.
- Native WordPress comments (moderation is controlled in WordPress settings).

Google OAuth, user profiles, internal notifications, reports, account restrictions, and advanced engagement workflows remain follow-up implementation tasks. Do not treat this starter as production-ready until security, accessibility, translation, and end-to-end tests are completed.
