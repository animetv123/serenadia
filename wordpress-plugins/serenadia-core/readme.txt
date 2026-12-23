=== Serenadia Core ===
Contributors: serenadia
Tags: news, editorial, bilingual
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 0.1.8
License: GPLv2 or later

Core editorial content model for Serenadia.

Features:
- Dedicated Serenadia News post type, separate from standard WordPress posts.
- English title and body stored in the native WordPress title/editor fields.
- Persian title and body stored as registered post metadata.
- Anime and Anime Events category taxonomy terms.
- Announcement and Update news-type taxonomy terms.
- Featured image support.
- Content source and optional external YouTube trailer URL; the featured image acts as the video preview.
- Verification status: Verified, Reported, Unconfirmed.
- REST API exposure for the post type, taxonomy and metadata.
- Publishing validation requires both language versions and a content source.
- Public bilingual announcements appear in the Notifications section for all visitors; only editorial members and administrators can publish them.
- Uses the existing WordPress editorial roles and capabilities.
- Server-side REST checks restrict news creation/changes and media uploads to invited Serenadia editorial members and administrators.

Installation:
1. Upload and activate this plugin on the staging site only.
2. Open Settings > Permalinks and click Save Changes once to refresh rewrite rules.
3. Find Serenadia News in the WordPress admin menu. Assign each item a category and a news type (Announcement or Update).

The Serenadia theme now connects its public feed and editorial workspace to this REST API. Editorial users can create drafts, publish, edit, unpublish, and upload featured images. Public visitors can read published news. This plugin still does not implement reader Google OAuth, real user profiles, likes, comments, reports, persistent moderation, or real notification delivery.
