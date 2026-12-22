=== Serenadia Core ===
Contributors: serenadia
Tags: news, editorial, bilingual
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later

Core editorial content model for Serenadia.

Features:
- Dedicated Serenadia News post type, separate from standard WordPress posts.
- English title and body stored in the native WordPress title/editor fields.
- Persian title and body stored as registered post metadata.
- Anime and Anime Events category taxonomy terms.
- Announcement and Update news-type taxonomy terms.
- Featured image support.
- Content source and image source fields.
- Verification status: Verified, Reported, Unconfirmed.
- REST API exposure for the post type, taxonomy and metadata.
- Publishing validation requires both language versions and a content source.
- Uses the existing WordPress editorial roles and capabilities.

Installation:
1. Upload and activate this plugin on the staging site only.
2. Open Settings > Permalinks and click Save Changes once to refresh rewrite rules.
3. Find Serenadia News in the WordPress admin menu. Assign each item a category and a news type (Announcement or Update).

This first milestone provides the content model and REST foundation. It does not yet connect the existing front-end prototype to live WordPress data, nor does it implement user likes, comments, notifications, or Google OAuth.
