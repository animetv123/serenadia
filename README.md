# Serenadia

Serenadia is a bilingual Persian/English anime-industry briefing platform. The repository contains a WordPress starter and an independent full-platform foundation.

## Independent application

The independent application is being built on the `full-platform-foundation` branch using Next.js and Supabase. The existing WordPress starter on `main` remains separate and unchanged.

### Stack
- Next.js App Router + TypeScript
- Supabase Auth (Google OAuth) and PostgreSQL
- Row Level Security for user-owned data
- Responsive dark UI, English default with Persian RTL support

### Local setup
1. Install Node.js 20 or later.
2. Run `npm install`.
3. Copy `.env.example` to `.env.local` and add a Supabase project URL and anon key.
4. Run `supabase/migrations/0001_serenadia_core.sql` in Supabase SQL Editor.
5. Enable Google as an Auth provider in Supabase and configure OAuth redirect URLs.
6. Run `npm run dev` and open `http://localhost:3000`.

Without Supabase credentials, the UI uses sample posts; authentication and persistent data require a configured Supabase project.

## Product principles
- Editorial publishing only; public users do not create posts.
- Every post requires English and Persian title/summary fields.
- Newest-first feed; no recommendation algorithm.
- User comments are pending moderation by default.
- Experimental work must never be deployed directly to the production WordPress site.

## Existing WordPress starter
The WordPress theme and core plugin remain under `wp-content/` on the `main` branch. They are not used by the independent Next.js application.