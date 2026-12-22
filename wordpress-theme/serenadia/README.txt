Serenadia WordPress Theme — 0.2.0

Installation:
1. In WordPress Admin, open Appearance > Themes > Add New Theme > Upload Theme.
2. Upload the serenadia.zip package.
3. Activate the theme on staging.serenadia.ir only.

Invite-only editorial access:
- Public WordPress registration is disabled by the theme.
- Only a WordPress administrator can open Users > Editorial Access.
- Administrators can invite an email as Editorial Team, Writer, or Studio Contributor.
- New invitees receive a one-time WordPress password-setup link by email.
- Administrators can revoke editorial access from the same page.
- The Editorial workspace button and view are hidden/blocked unless the current WordPress session has an authorized editorial role.
- The main administrator (manage_options) also has access.

Important limitations in this milestone:
- The prototype's content editor still stores demo data in the browser; it does not publish to WordPress yet.
- Google OAuth is not connected yet. Invitations currently provision WordPress accounts and use WordPress's one-time password setup flow.
- Studio-specific content isolation, server-backed post permissions, and Google OAuth email allow-list enforcement are future backend integration work.
- Do not install or activate this theme on the production domain. Use staging.serenadia.ir only.
