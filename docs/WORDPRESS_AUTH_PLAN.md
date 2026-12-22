# Serenadia V1 — WordPress staging authentication plan

## Decision

Use a separate WordPress staging environment as the first V1 backend. Keep the existing production WordPress site untouched. GitHub Pages remains a static prototype, not an authentication host.

## Responsibility boundaries

- Serenadia theme: renders the bilingual interface and calls the application API. It does not perform OAuth token exchange or store provider credentials.
- Serenadia Core plugin: owns Serenadia-specific user provisioning, provider identity mapping, REST routes, authorization checks, and account business rules.
- WordPress core: owns user records, roles/capabilities, and authenticated session cookies.
- Google OAuth: authenticates the external identity. The plugin verifies the provider response server-side before associating it with a WordPress user.

## Proposed identity model

- Use the WordPress user ID as the immutable internal Serenadia account ID for this first deployment.
- Store the Google subject (sub) in user meta, for example _serenadia_google_sub, and enforce uniqueness before linking or provisioning an account.
- Do not use username or email as the identity key. Username is mutable and email may change.
- On first verified Google sign-in, create a WordPress user with a generated non-privileged username if needed, assign the lowest appropriate role (normally subscriber), and store the verified Google subject.
- Never grant editorial capabilities solely because a person signed in with Google. Editorial access must be assigned explicitly by an administrator.

## Proposed REST and OAuth routes

Namespace: /wp-json/serenadia/v1

- GET /session: return authentication status and a safe public account projection; never return tokens or secrets.
- GET /auth/google/start: create a one-time state value, store it server-side, and redirect to Google's authorization endpoint.
- GET /auth/google/callback: validate state, exchange the code server-to-server, validate the ID token (signature, issuer, audience, expiry, nonce), provision or resolve the WordPress user, establish a WordPress auth cookie, and redirect only to an allowlisted local path.
- POST /auth/logout: require a valid authenticated session and nonce/CSRF protection, then clear the WordPress auth cookie and session.
- Future profile, likes, comments, reports, and notifications routes must derive ownership from the current WordPress user, not a client-supplied user ID.

For cross-origin frontend/API deployments, configure allowed origins, credentialed requests, and CSRF protection explicitly. Prefer same-origin staging deployment for the initial integration.

## OAuth and session security

- Keep the Google client secret in server-side environment/configuration, never in Git, the theme, or browser JavaScript.
- Configure exact authorized redirect URIs for staging and production separately.
- Validate one-time OAuth state and nonce; use PKCE when supported by the selected flow/library.
- Verify Google ID tokens using a maintained server-side library and Google's signing keys; do not merely decode JWT payloads.
- Use HTTPS. WordPress auth cookies must be Secure, HttpOnly, and appropriately SameSite under the site's HTTPS configuration.
- Prevent open redirects; accept only relative, allowlisted return paths.
- Rate-limit OAuth initiation/callback and avoid exposing raw provider errors.
- Account linking must require an already authenticated session and explicit confirmation. Do not merge users only because email strings match.
- Logout must invalidate the WordPress session; it must not delete the user or their content.

## Staging prerequisites

Before enabling live OAuth, obtain:
1. A separate staging WordPress URL with HTTPS and WordPress administrator access.
2. Confirmation that the Serenadia Core plugin can be installed and activated on staging.
3. A Google Cloud project with OAuth consent screen configured.
4. A Google OAuth Web application client ID and client secret. The secret must be entered only into protected staging-server configuration, never sent in chat or committed to Git.
5. The exact staging callback URL after the route is implemented, to register in Google Cloud.

Do not request or store the client secret in this repository. Production callback URLs and credentials must be configured separately after staging validation.

## Implementation sequence

1. Implement and test the WordPress Core plugin REST session endpoint and safe account projection.
2. Implement Google OAuth start/callback, state/nonce validation, token verification, and first-time user provisioning.
3. Implement logout and session refresh behavior.
4. Connect frontend sign-in/profile states to same-origin REST routes.
5. Test first sign-in, repeat sign-in, cancellation, invalid state, expired/invalid token, logout, role boundaries, and session restoration on staging.
6. Only after staging acceptance, plan production migration. Do not modify the current production WordPress site during this work.

## Current status

This is an implementation plan, not a live integration. The starter plugin currently registers editorial content types and metadata only. No OAuth route, Google credential, staging connection, or production session has been configured.