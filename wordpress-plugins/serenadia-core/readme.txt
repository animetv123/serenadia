=== Serenadia Core ===
Contributors: serenadia
Tags: news, editorial, bilingual
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 0.2.11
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
- Server-side REST checks restrict news creation/changes and media uploads to invited Serenadia editorial members and administrators.\n- Email verification codes are short-lived and attempt-limited; user profile avatars are restricted to PNG/JPG/WEBP and 2 MB.\n- Reader sessions persist until logout or cookie expiry (up to one year).

Installation:
1. Upload and activate this plugin on the staging site only.
2. Open Settings > Permalinks and click Save Changes once to refresh rewrite rules.
3. Find Serenadia News in the WordPress admin menu. Assign each item a category and a news type (Announcement or Update).

The Serenadia theme now connects its public feed and editorial workspace to this REST API. Editorial users can create drafts, publish, edit, unpublish, and upload featured images. Public visitors can read published news. The companion community module adds email OTP registration and sign-in, member profiles, remembered sessions, member-only likes and reports, immediate member comments, moderation queues, and persistent in-app notifications. Configure and test SMTP delivery before enabling public registration. The theme UI is connected to these endpoints, but account/profile editing beyond initial setup and account deletion workflows remain future work.


= 0.2.1 =
* Restrict the four illustrated avatars to regular reader accounts.
* Allow administrators and invited editorial team roles to upload their own PNG/JPG/WEBP profile image (2 MB maximum) through a protected endpoint.

= 0.2.0 =
* Add secure in-app editorial post management, publication status changes, trash, restore and permanent deletion endpoints.


== Changelog ==

= 0.2.11 =
* Fix featured-image removal so the current thumbnail metadata is not mistaken for a separate media reference.
* Add an explicit editor-only endpoint to detach featured images and safely remove unused attachments.
* Verify permanent media deletion actually removes the WordPress attachment record.


= 0.2.3 =
* Display social links, contact email and legal text on the unified About & Contact page instead of the site footer.


= 0.2.6 =
* Fix APK media selection to rely on the attachment ID and validate the actual file extension on save, avoiding false rejection from rewritten media URLs.


= 0.2.7 =
* Add administrator-only in-site Media Library management from Serenadia, with unused-image scanning, previews and confirmed permanent deletion.
* Sync removal and replacement of Serenadia news featured images with WordPress; delete old image files and generated sizes only after conservative reference checks.


= 0.2.8 =
* Improve unused-image detection by checking real content and metadata references rather than treating an attachment's parent association alone as usage.
* Protect images referenced by numeric custom-field attachment IDs.


= 0.2.9 =
* Fix featured-image replacement hook argument handling to match WordPress metadata action signatures and prevent fatal errors when saving news.


= 0.2.10 =
* Prevent duplicate Serenadia poster uploads by reusing the existing attachment for identical image content, including after a retry.
* Run featured-image cleanup after the WordPress REST controller finishes updating the news item, and correctly exclude the source post from the old featured-image relationship check.
