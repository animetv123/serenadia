<?php
declare(strict_types=1);
?><!doctype html>
<html lang="en" dir="ltr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0b0b0f">
  <title>Serenadia — Anime Industry, Clearly.</title>
  <meta name="description" content="A clear, trusted space for updates from the anime industry.">
  <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
  <div class="app-shell">
    <header class="topbar">
      <a class="brand" href="/" aria-label="Serenadia home">
        <span class="brand-mark">S</span><span class="brand-name">serenadia</span>
      </a>
      <div class="topbar-right">
        <span class="edition" id="editionLabel">GLOBAL EDITION</span>
        <button class="language-toggle" id="languageToggle" type="button" aria-label="Switch language">فارسی</button>
      </div>
    </header>

    <main class="layout">
      <aside class="rail" aria-label="Main navigation">
        <a class="nav-item active" href="#home"><span class="nav-symbol">⌂</span><span data-i18n="home">Home</span></a>
        <a class="nav-item" href="#search"><span class="nav-symbol">⌕</span><span data-i18n="search">Search</span></a>
        <a class="nav-item" href="#notifications"><span class="nav-symbol">◌</span><span data-i18n="notifications">Notifications</span></a>
        <a class="nav-item" href="#profile"><span class="nav-symbol">◯</span><span data-i18n="profile">Profile</span></a>
        <div class="rail-note"><span class="live-dot"></span><span data-i18n="independent">Independent anime industry signal</span></div>
      </aside>

      <section class="feed" id="home">
        <div class="page-heading">
          <div>
            <p class="eyebrow" data-i18n="desk">THE SERENADIA DESK</p>
            <h1 data-i18n="latest">Latest signals</h1>
          </div>
          <span class="feed-status"><span class="live-dot"></span><span data-i18n="chronological">CHRONOLOGICAL</span></span>
        </div>

        <div class="intro-strip">
          <span class="intro-index">01 / 04</span>
          <p data-i18n="intro">A considered view of announcements and developments across the anime industry.</p>
          <span class="intro-rule"></span>
        </div>

        <div class="feed-label"><span data-i18n="recent">RECENT UPDATES</span><span>—</span><span data-i18n="newest">NEWEST FIRST</span></div>

        <article class="post-card">
          <div class="post-meta">
            <span class="type-label announcement" data-i18n="announcement">ANNOUNCEMENT</span>
            <span class="meta-separator">/</span>
            <time datetime="2026-12-22">22 DEC 2026</time>
            <span class="meta-spacer"></span><span class="status-dot"></span><span class="status-text" data-i18n="reported">REPORTED</span>
          </div>
          <h2 data-i18n="sampleTitle1">A new season of industry announcements begins</h2>
          <p class="post-summary" data-i18n="sampleText1">This is a preview post showing how official updates will appear on Serenadia. Published items will include clear sourcing and an editorial verification label.</p>
          <div class="media-placeholder">
            <div class="media-grid">
              <span class="media-kicker">SERENADIA / VISUAL 001</span>
              <span class="media-monogram">S<span>.</span></span>
              <span class="media-caption" data-i18n="visualPlaceholder">OFFICIAL VISUAL<br>WILL APPEAR HERE</span>
            </div>
          </div>
          <div class="source-line"><span data-i18n="source">SOURCE</span><span class="source-value" data-i18n="editorial">Serenadia Editorial Desk</span><span class="source-divider">·</span><span data-i18n="imageSource">IMAGE SOURCE</span><span class="source-value" data-i18n="notProvided">Not provided</span></div>
          <div class="post-actions">
            <button type="button" class="action" aria-label="Like"><span>♡</span><b>24</b></button>
            <a class="action" href="#post"><span>↗</span><b data-i18n="share">Share</b></a>
            <a class="action" href="#post"><span>◷</span><b>1.2k</b></a>
            <a class="comments-link" href="#post"><span data-i18n="viewDiscussion">VIEW DISCUSSION</span><span>↗</span></a>
          </div>
        </article>

        <article class="post-card compact-card">
          <div class="post-meta">
            <span class="type-label update" data-i18n="update">UPDATE</span><span class="meta-separator">/</span><time datetime="2026-12-21">21 DEC 2026</time>
            <span class="meta-spacer"></span><span class="status-dot muted"></span><span class="status-text" data-i18n="unconfirmed">UNCONFIRMED</span>
          </div>
          <h2 data-i18n="sampleTitle2">Project tracking and production notes</h2>
          <p class="post-summary" data-i18n="sampleText2">A second sample card demonstrates the more compact presentation for updates without an attached visual.</p>
          <div class="source-line"><span data-i18n="source">SOURCE</span><span class="source-value" data-i18n="editorial">Serenadia Editorial Desk</span></div>
          <div class="post-actions"><button type="button" class="action"><span>♡</span><b>8</b></button><a class="action" href="#post"><span>↗</span><b data-i18n="share">Share</b></a><a class="action" href="#post"><span>◷</span><b>430</b></a><a class="comments-link" href="#post"><span data-i18n="viewDiscussion">VIEW DISCUSSION</span><span>↗</span></a></div>
        </article>
        <footer class="feed-footer"><span>© SERENADIA 2026</span><span data-i18n="footer">INDEPENDENT BY DESIGN</span></footer>
      </section>

      <aside class="right-note">
        <div class="note-block"><span class="eyebrow" data-i18n="principle">OUR PRINCIPLE</span><p data-i18n="principleText">Clarity before noise.<br>Sources before speculation.</p></div>
        <div class="note-bottom"><span>SN / 001</span><span>EST. 2026</span></div>
      </aside>
    </main>

    <nav class="mobile-nav" aria-label="Mobile navigation">
      <a class="active" href="#home"><span>⌂</span><small data-i18n="home">Home</small></a>
      <a href="#search"><span>⌕</span><small data-i18n="search">Search</small></a>
      <a href="#notifications"><span>◌</span><small data-i18n="notifications">Notifications</small></a>
      <a href="#profile"><span>◯</span><small data-i18n="profile">Profile</small></a>
    </nav>
  </div>
  <script src="assets/js/app.js"></script>
</body>
</html>
