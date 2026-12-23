Serenadia WordPress Theme — 0.2.1

Installation:
1. In WordPress Admin, open Appearance > Themes > Add New Theme > Upload Theme.
2. Upload the serenadia.zip package.
3. Activate the theme on staging.serenadia.ir only.

Profile images:
- Regular reader accounts can choose one of the four built-in animal avatars.
- Administrators and invited editorial team roles can upload a PNG, JPG or WEBP profile image (up to 2 MB) from Account Settings.
- The upload endpoint checks the WordPress role/capability on the server; ordinary members cannot use it.

Invite-only editorial access:
- Public WordPress registration is disabled by the theme.
- Only a WordPress administrator can open Users > Editorial Access.
- Administrators can invite an email as Editorial Team, Writer, or Studio Contributor.
- New invitees receive a one-time WordPress password-setup link by email.
- Administrators can revoke editorial access from the same page.
- The Editorial workspace button and view are hidden/blocked unless the current WordPress session has an authorized editorial role.
- The main administrator (manage_options) also has access.

Important limitations in this milestone:
- The editorial workspace now creates and edits Serenadia News items through the WordPress REST API. Drafts, publishing status, bilingual fields, category/type terms, and featured-image uploads are stored in WordPress.
- The public Home and Search views load published Serenadia News items from WordPress.
- Google OAuth is not connected yet. Invitations currently provision WordPress accounts and use WordPress's one-time password setup flow.
- Google OAuth and real reader accounts/profiles are not connected yet.
- Likes, comments, reports, moderation persistence, and real notification delivery are not connected yet.
- Final public post URL format (/post/12345), studio-specific content isolation, and production caching/performance work remain future milestones.
- WordPress REST permissions and nonces protect editorial writes; only users with the existing editorial WordPress capabilities can create or change news.
- Do not install or activate this theme on the production domain. Use staging.serenadia.ir only.
