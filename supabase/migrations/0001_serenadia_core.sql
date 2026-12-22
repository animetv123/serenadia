-- Serenadia V1 core schema. Run in Supabase SQL Editor.
create extension if not exists pgcrypto;

create type public.post_type as enum ('announcement','update');
create type public.post_category as enum ('anime','anime_events');
create type public.verification_status as enum ('verified','reported','unconfirmed');
create type public.post_status as enum ('draft','published','archived');

create table public.profiles (
  id uuid primary key references auth.users(id) on delete cascade,
  username text unique not null check (username ~ '^[a-zA-Z0-9_]{3,24}$'),
  display_name text not null default 'Anime fan',
  avatar_url text,
  bio text not null default '',
  username_changed_at timestamptz,
  created_at timestamptz not null default now()
);

create table public.posts (
  id uuid primary key default gen_random_uuid(),
  title_en text not null,
  title_fa text not null,
  summary_en text not null,
  summary_fa text not null,
  category public.post_category not null,
  post_type public.post_type not null,
  image_url text,
  source_url text,
  image_source_url text,
  verification_status public.verification_status not null default 'unconfirmed',
  status public.post_status not null default 'draft',
  author_id uuid references public.profiles(id),
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table public.likes (
  user_id uuid not null references public.profiles(id) on delete cascade,
  post_id uuid not null references public.posts(id) on delete cascade,
  created_at timestamptz not null default now(),
  primary key(user_id, post_id)
);

create table public.comments (
  id uuid primary key default gen_random_uuid(),
  post_id uuid not null references public.posts(id) on delete cascade,
  user_id uuid not null references public.profiles(id) on delete cascade,
  body text not null check (char_length(body) between 1 and 2000),
  status text not null default 'pending' check (status in ('pending','approved','rejected')),
  created_at timestamptz not null default now()
);

create table public.notifications (
  id uuid primary key default gen_random_uuid(),
  user_id uuid not null references public.profiles(id) on delete cascade,
  post_id uuid references public.posts(id) on delete cascade,
  kind text not null default 'new_post',
  read_at timestamptz,
  created_at timestamptz not null default now()
);

create table public.reports (
  id uuid primary key default gen_random_uuid(),
  reporter_id uuid not null references public.profiles(id) on delete cascade,
  target_type text not null check (target_type in ('post','comment','account')),
  target_id uuid not null,
  reason text not null,
  details text not null default '',
  status text not null default 'open' check (status in ('open','reviewing','resolved','dismissed')),
  created_at timestamptz not null default now()
);

create index posts_feed_idx on public.posts(status, created_at desc);
create index comments_post_idx on public.comments(post_id, created_at desc);
create index notifications_user_idx on public.notifications(user_id, created_at desc);

alter table public.profiles enable row level security;
alter table public.posts enable row level security;
alter table public.likes enable row level security;
alter table public.comments enable row level security;
alter table public.notifications enable row level security;
alter table public.reports enable row level security;

create policy "Profiles are publicly readable" on public.profiles for select using (true);
create policy "Users create own profile" on public.profiles for insert with check (auth.uid() = id);
create policy "Users update own profile" on public.profiles for update using (auth.uid() = id) with check (auth.uid() = id);

create policy "Published posts are public" on public.posts for select using (status = 'published');
create policy "Users read own likes" on public.likes for select using (auth.uid() = user_id);
create policy "Users add own likes" on public.likes for insert with check (auth.uid() = user_id);
create policy "Users remove own likes" on public.likes for delete using (auth.uid() = user_id);

create policy "Approved comments are public" on public.comments for select using (status = 'approved' or auth.uid() = user_id);
create policy "Users submit own comments" on public.comments for insert with check (auth.uid() = user_id and status = 'pending');
create policy "Users read own notifications" on public.notifications for select using (auth.uid() = user_id);
create policy "Users update own notifications" on public.notifications for update using (auth.uid() = user_id) with check (auth.uid() = user_id);
create policy "Users submit reports" on public.reports for insert with check (auth.uid() = reporter_id);
create policy "Users read own reports" on public.reports for select using (auth.uid() = reporter_id);

-- Profile creation after Google OAuth. A username can be customized later in account settings.
create or replace function public.handle_new_user()
returns trigger language plpgsql security definer set search_path = public
as $$
declare base_name text;
begin
  base_name := lower(regexp_replace(coalesce(new.raw_user_meta_data->>'name', split_part(new.email,'@',1), 'member'), '[^a-zA-Z0-9_]', '', 'g'));
  if length(base_name) < 3 then base_name := 'member'; end if;
  insert into public.profiles(id, username, display_name, avatar_url)
  values (new.id, left(base_name, 16) || '_' || substr(replace(new.id::text,'-',''),1,5),
          coalesce(new.raw_user_meta_data->>'name','Anime fan'),
          new.raw_user_meta_data->>'avatar_url')
  on conflict (id) do nothing;
  return new;
end;
$$;

create trigger on_auth_user_created after insert on auth.users
for each row execute procedure public.handle_new_user();