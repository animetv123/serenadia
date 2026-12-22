"use client";

import { useEffect, useState } from "react";
import { Bell, Compass, Heart, Languages, LogIn, MessageCircle, Search, Share2, ShieldCheck, Sparkles, UserRound } from "lucide-react";
import { supabase } from "@/lib/supabase";

type Post = {
  id: string;
  title_en: string;
  title_fa: string;
  summary_en: string;
  summary_fa: string;
  category: "anime" | "anime_events";
  post_type: "announcement" | "update";
  image_url: string | null;
  source_url: string | null;
  verification_status: "verified" | "reported" | "unconfirmed";
  created_at: string;
  likes_count?: number;
};

const samples: Post[] = [
  {
    id: "sample-1",
    title_en: "A new season of a beloved fantasy series is officially in production",
    title_fa: "فصل جدید یک مجموعه فانتزی محبوب رسماً وارد مرحله تولید شد",
    summary_en: "The production committee has confirmed the next chapter. More details, including the broadcast window, are expected in a future announcement.",
    summary_fa: "کمیته تولید ساخت فصل بعدی را تأیید کرده است. جزئیات بیشتر، از جمله زمان پخش، در اطلاعیه‌ای در آینده منتشر خواهد شد.",
    category: "anime",
    post_type: "announcement",
    image_url: "https://images.unsplash.com/photo-1578632767115-351597cf2477?auto=format&fit=crop&w=1200&q=85",
    source_url: "https://example.com/source",
    verification_status: "verified",
    created_at: new Date(Date.now() - 1000 * 60 * 32).toISOString(),
    likes_count: 128
  },
  {
    id: "sample-2",
    title_en: "Tokyo animation event reveals its first wave of industry guests",
    title_fa: "رویداد انیمیشن توکیو نخستین گروه از مهمانان صنعتی خود را معرفی کرد",
    summary_en: "The event has shared its opening guest lineup, with directors, producers, and voice talent among the first confirmed attendees.",
    summary_fa: "این رویداد فهرست اولیه مهمانان خود را منتشر کرده که شامل کارگردانان، تهیه‌کنندگان و صداپیشگان است.",
    category: "anime_events",
    post_type: "update",
    image_url: "https://images.unsplash.com/photo-1560972550-aba3456b5564?auto=format&fit=crop&w=1200&q=85",
    source_url: "https://example.com/source",
    verification_status: "unconfirmed",
    created_at: new Date(Date.now() - 1000 * 60 * 60 * 4).toISOString(),
    likes_count: 86
  }
];

export default function Home() {
  const [language, setLanguage] = useState<"en" | "fa">("en");
  const [filter, setFilter] = useState("all");
  const [query, setQuery] = useState("");
  const [posts, setPosts] = useState<Post[]>(samples);
  const [user, setUser] = useState<{ email?: string } | null>(null);
  const [liked, setLiked] = useState<string[]>([]);
  const [notice, setNotice] = useState("");

  const isFa = language === "fa";

  useEffect(() => {
    if (!supabase) return;
    supabase.auth.getUser().then(({ data }) => setUser(data.user ? { email: data.user.email } : null));
    const { data: listener } = supabase.auth.onAuthStateChange((_event, session) => {
      setUser(session?.user ? { email: session.user.email } : null);
    });
    supabase.from("posts").select("*").eq("status", "published").order("created_at", { ascending: false }).then(({ data, error }) => {
      if (!error && data?.length) setPosts(data as Post[]);
    });
    return () => listener.subscription.unsubscribe();
  }, []);

  async function signIn() {
    if (!supabase) {
      setNotice("Connect a Supabase project to enable Google sign-in.");
      return;
    }
    const { error } = await supabase.auth.signInWithOAuth({
      provider: "google",
      options: { redirectTo: window.location.origin }
    });
    if (error) setNotice(error.message);
  }

  async function toggleLike(postId: string) {
    if (!user) {
      setNotice(isFa ? "برای پسندیدن، ابتدا وارد شوید." : "Sign in to like this post.");
      return;
    }
    if (!supabase || postId.startsWith("sample-")) {
      setLiked((current) => current.includes(postId) ? current.filter((id) => id !== postId) : [...current, postId]);
      return;
    }
    const { data: auth } = await supabase.auth.getUser();
    if (!auth.user) return;
    const alreadyLiked = liked.includes(postId);
    if (alreadyLiked) {
      await supabase.from("likes").delete().eq("post_id", postId).eq("user_id", auth.user.id);
      setLiked((current) => current.filter((id) => id !== postId));
    } else {
      const { error } = await supabase.from("likes").insert({ post_id: postId, user_id: auth.user.id });
      if (!error) setLiked((current) => [...current, postId]);
    }
  }

  const visiblePosts = posts.filter((post) => {
    const matchesType = filter === "all" || post.post_type === filter;
    const text = isFa ? post.title_fa + " " + post.summary_fa : post.title_en + " " + post.summary_en;
    return matchesType && text.toLowerCase().includes(query.toLowerCase());
  });

  return (
    <main className={isFa ? "shell rtl" : "shell"} dir={isFa ? "rtl" : "ltr"}>
      <header className="topbar">
        <a className="brand" href="#"><span className="brand-mark">S</span><span>SERENADIA<small>ANIME, IN FOCUS</small></span></a>
        <div className="top-actions">
          <button className="icon-button" aria-label="Change language" onClick={() => setLanguage(isFa ? "en" : "fa")}><Languages size={18}/><span>{isFa ? "EN" : "فا"}</span></button>
          <button className="icon-button" aria-label="Notifications" onClick={() => setNotice(isFa ? "اعلان‌ها پس از اتصال حساب فعال می‌شوند." : "Notifications will be available with your account.")}><Bell size={19}/></button>
          <button className="login-button" onClick={user ? () => supabase?.auth.signOut() : signIn}>{user ? (isFa ? "خروج" : "Sign out") : <><LogIn size={16}/>{isFa ? "ورود با گوگل" : "Sign in"}</>}</button>
        </div>
      </header>

      <div className="layout">
        <aside className="left-nav">
          <div className="nav-item active"><Compass size={19}/><span>{isFa ? "خانه" : "Home"}</span></div>
          <div className="nav-item"><Search size={19}/><span>{isFa ? "جست‌وجو" : "Search"}</span></div>
          <div className="nav-item"><Bell size={19}/><span>{isFa ? "اعلان‌ها" : "Notifications"}</span></div>
          <div className="nav-item"><UserRound size={19}/><span>{isFa ? "پروفایل" : "Profile"}</span></div>
          <div className="nav-note"><Sparkles size={16}/><span>{isFa ? "خبرهای مهم دنیای انیمه، کوتاه و دقیق." : "The anime industry, clearly in focus."}</span></div>
        </aside>

        <section className="feed">
          <div className="feed-heading"><div><p className="eyebrow">{isFa ? "به‌روزرسانی‌های صنعت" : "THE INDUSTRY BRIEF"}</p><h1>{isFa ? "آخرین خبرها" : "Latest updates"}</h1></div><span className="live-dot">{isFa ? "زنده" : "LIVE"}</span></div>
          <div className="searchbar"><Search size={18}/><input value={query} onChange={(e) => setQuery(e.target.value)} placeholder={isFa ? "جست‌وجو در خبرها..." : "Search anime news..."}/></div>
          <div className="filters">
            {[["all", isFa ? "همه" : "All"], ["announcement", isFa ? "اطلاعیه" : "Announcements"], ["update", isFa ? "به‌روزرسانی" : "Updates"]].map(([value, label]) => <button key={value} className={filter === value ? "filter active-filter" : "filter"} onClick={() => setFilter(value)}>{label}</button>)}
          </div>
          {notice && <button className="notice" onClick={() => setNotice("")}>{notice} ×</button>}
          {visiblePosts.map((post) => <article className="post" key={post.id}>
            <div className="post-meta"><span className="type-label">{post.post_type === "announcement" ? (isFa ? "اطلاعیه" : "ANNOUNCEMENT") : (isFa ? "به‌روزرسانی" : "UPDATE")}</span><span>{post.category === "anime_events" ? "ANIME EVENTS" : "ANIME"}</span><span>·</span><time>{new Intl.DateTimeFormat(isFa ? "fa-IR" : "en", { dateStyle: "medium", timeStyle: "short" }).format(new Date(post.created_at))}</time>{post.verification_status === "verified" && <span className="verified"><ShieldCheck size={13}/>{isFa ? "تأییدشده" : "VERIFIED"}</span>}</div>
            <h2>{isFa ? post.title_fa : post.title_en}</h2>
            <p className="summary">{isFa ? post.summary_fa : post.summary_en}</p>
            {post.image_url && <img className="post-image" src={post.image_url} alt="" />}
            <div className="post-actions">
              <button onClick={() => toggleLike(post.id)} className={liked.includes(post.id) ? "action liked" : "action"}><Heart size={17} fill={liked.includes(post.id) ? "currentColor" : "none"}/><span>{(post.likes_count || 0) + (liked.includes(post.id) ? 1 : 0)}</span></button>
              <button className="action" onClick={() => setNotice(isFa ? "بخش دیدگاه‌ها در مرحله بعد فعال می‌شود." : "Comments are coming in the next build.")}><MessageCircle size={17}/><span>{isFa ? "دیدگاه" : "Comment"}</span></button>
              <button className="action" onClick={() => { navigator.clipboard?.writeText(window.location.href); setNotice(isFa ? "لینک کپی شد." : "Link copied."); }}><Share2 size={17}/><span>{isFa ? "اشتراک" : "Share"}</span></button>
              {post.source_url && <a className="source-link" href={post.source_url} target="_blank" rel="noreferrer">{isFa ? "منبع" : "SOURCE"} ↗</a>}
            </div>
          </article>)}
          {visiblePosts.length === 0 && <div className="empty">{isFa ? "نتیجه‌ای پیدا نشد." : "No matching updates found."}</div>}
          <footer>© 2026 SERENADIA <span>BUILT FOR THE ANIME INDUSTRY</span></footer>
        </section>

        <aside className="right-panel"><div className="panel-card"><p className="eyebrow">{isFa ? "درباره سرنادیا" : "ABOUT SERENADIA"}</p><h3>{isFa ? "دنیای انیمه، یک‌جا." : "The anime world, in one place."}</h3><p>{isFa ? "اطلاعیه‌ها و خبرهای کوتاه صنعت انیمه با منابع مشخص و وضعیت تأیید شفاف." : "Concise industry news and announcements, with clear sources and transparent verification."}</p><div className="panel-rule"/><div className="panel-stat"><strong>02</strong><span>{isFa ? "زبان" : "LANGUAGES"}</span></div><div className="panel-stat"><strong>01</strong><span>{isFa ? "منبع حقیقت" : "EDITORIAL SOURCE"}</span></div></div><div className="panel-foot">INDEPENDENT ANIME INDUSTRY BRIEFING</div></aside>
      </div>
      <nav className="mobile-nav"><Compass/><Search/><Bell/><UserRound/></nav>
    </main>
  );
}