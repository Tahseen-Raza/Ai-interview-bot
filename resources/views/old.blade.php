<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"/>
<title>Interview Bot</title>
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"/>
<meta name="csrf-token" content="{{ csrf_token() }}"/>

<style>
  /* ===== Theme & sizes ===== */
  :root{
    --container-max: 920px;
    --gap: 12px;
    --radius: 14px;
    --bot-bg: #ffffff;
    --user-bg: #d32f2f;          /* theme red for user answers */
    --page-bg: #f7f7f8;
    --chip-bg: #d32f2f;
    --chip-bg-hover: #b71c1c;
    --topbar-h: 58px;            /* fixed height so we can reserve space */
    --composer-h: 64px;          /* smaller composer so no early scroll */
    --vh: 1vh;                   /* will be set by JS to real viewport */
    --kb-safe: 0px;              /* keyboard overlap safe area (JS sets) */
  }

  html, body { height: 100%; }
  body{
    margin:0;
    font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
    background: var(--page-bg);
    color:#1f2937;
    overflow-y:auto;
    overflow-x:hidden;
    scrollbar-gutter: stable;    /* avoids layout shift */
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
  }

  /* ===== Top bar: centered brand (logo left, heading right) ===== */
  .topbar{
    height: var(--topbar-h);
    display:flex;
    justify-content:center;      /* whole brand centered */
    align-items:center;
    padding: 8px clamp(12px, 2.5vw, 24px);
  }
  .brand{ display:flex; align-items:center; gap:10px; }
  .brand img{ height: 34px; width:auto; object-fit:contain; }
  .heading{
    margin:0;
    color:#d32f2f;
    font-weight:800;
    letter-spacing:.2px;
    font-size: clamp(20px, 2.6vw, 32px);  /* smaller than before */
    line-height:1.1;
  }

  /* ===== Chat shell ===== */
  .shell{
    max-width: var(--container-max);
    margin: 0 auto;
    padding: 0 clamp(12px, 2.5vw, 24px);
    box-sizing:border-box;
    /* Reserve space so initial tiny scrollbar na aaye.
       Use real viewport height (JS sets --vh) to avoid jumps on mobile keyboards */
    min-height: calc((var(--vh) * 100) - var(--topbar-h) - var(--composer-h));
  }

  .messages{
    display:flex;
    flex-direction:column;
    gap: var(--gap);
  }

  .row{ display:flex; }
  .row.bot{ justify-content:flex-start; }
  .row.user{ justify-content:flex-end; }

  .bubble{
    display:inline-block;
    max-width: min(92%, 680px);
    padding: 9px 12px;                   /* smaller bubble */
    border-radius: var(--radius);
    line-height: 1.42;
    word-wrap: break-word;
    box-shadow: 0 1px 3px rgba(0,0,0,.05);
    font-size: 15.5px;                   /* compact text */
  }
  .row.bot  .bubble{ background: var(--bot-bg); color:#111827; }
  .row.user .bubble{ background: var(--user-bg); color:#fff; }  /* red answers */

  /* Edit controls */
  .edit-wrap{ display:flex; align-items:center; gap:8px; margin-left:8px; }
  .edit-icon{ background:none; border:none; cursor:pointer; font-size:16px; }

  /* Option buttons (Yes/No etc.) */
  .edit-options{ text-align:left; margin-top:6px; }
  .option-btn{
    padding: 7px 16px;
    margin: 6px 6px 0 0;
    border:none; border-radius: 999px;
    background: var(--chip-bg); color:#fff; cursor:pointer; font-weight:600;
    font-size: 14px;
  }
  .option-btn:hover{ background: var(--chip-bg-hover); }

  /* ===== Fixed bottom composer (centered) ===== */
  .composer-outer{
    position: fixed; left:0; right:0; bottom:0;
    background: linear-gradient(180deg, rgba(247,247,248,0) 0%, var(--page-bg) 35%);
    /* lift above keyboard: add var(--kb-safe) */
    padding: 8px 12px calc(max(8px, env(safe-area-inset-bottom)) + var(--kb-safe));
    z-index: 50;
    transition: padding-bottom .15s ease;
  }
  .composer{
    max-width: var(--container-max);
    margin: 0 auto;
    height: var(--composer-h);
    background:#fff;
    border: 1px solid #e5e7eb;
    border-radius: 22px;
    padding: 6px;
    display:flex; gap:8px; align-items:center;
    box-shadow: 0 4px 12px rgba(0,0,0,.06);
  }
  .composer input[type="text"],
  .composer input[type="email"],
  .composer input[type="tel"]{
    flex:1 1 auto;
    border:none; outline:none;
    padding: 10px 12px 10px 14px;
    font-size: 15.5px;
    border-radius:18px; background:transparent;
  }
  .composer button[type="submit"]{
    border:none; cursor:pointer;
    background:#d32f2f; color:#fff;        /* red send */
    padding: 9px 16px; border-radius:999px; font-weight:700;
    font-size:14.5px;
  }

  /* End actions */
  .end-actions{ text-align:center; margin: 16px 0; }
  a{ color:#d32f2f; text-decoration:none; } a:hover{ text-decoration:underline; }

  /* ===== Responsive ===== */
  @media (max-width: 600px){
    .brand img{ height: 30px; }
    .shell{ padding-left: 16px; padding-right:16px; }
    .bubble{ max-width: 95%; font-size: 15px; }
    .composer{ height: 60px; }
    :root{ --composer-h: 60px; }
  }
</style>
<script>
  // ---- Real viewport height & keyboard-safe padding ----
  function applyVh() {
    const vh = window.innerHeight * 0.01;
    document.documentElement.style.setProperty('--vh', `${vh}px`);
  }
  function applyKeyboardSafe() {
    try {
      const vv = window.visualViewport;
      if (!vv) return;
      const kb = Math.max(0, (window.innerHeight - vv.height - vv.offsetTop));
      document.documentElement.style.setProperty('--kb-safe', kb + 'px');
    } catch(e) {}
  }

  // ---- Keep-at-bottom helpers ----
  const BOTTOM_THRESHOLD = 120; // px
  function nearBottom() {
    return (window.scrollY + window.innerHeight) >= (document.documentElement.scrollHeight - BOTTOM_THRESHOLD);
  }
  function keepBottom(behavior = 'instant') {
    window.scrollTo({ top: document.documentElement.scrollHeight, behavior });
  }

  // On load
  document.addEventListener('DOMContentLoaded', function(){
    applyVh(); applyKeyboardSafe();
    keepBottom('instant');
  });

  // Resize / orientation / visualViewport changes
  window.addEventListener('resize', () => {
    applyVh(); applyKeyboardSafe();
    // only autoscroll if user was already near the bottom
    if (nearBottom()) keepBottom('instant');
  });
  if (window.visualViewport) {
    const onVV = () => {
      applyKeyboardSafe();
      if (nearBottom()) keepBottom('instant'); // when keyboard opens/closes
    };
    window.visualViewport.addEventListener('resize', onVV);
    window.visualViewport.addEventListener('scroll', onVV);
  }

  // Focus: ensure input visible & keep at bottom
  document.addEventListener('focusin', (e) => {
    if (e.target.matches('.composer input')) {
      // small delay so keyboard size is applied
      setTimeout(() => {
        e.target.scrollIntoView({block:'center', behavior:'smooth'});
        keepBottom('instant');
      }, 80);
    }
  });

  // When new messages append → auto scroll if user is near bottom
  const messagesEl = document.getElementById('messages');
  if (messagesEl) {
    const mo = new MutationObserver(() => {
      if (nearBottom()) keepBottom('instant');
    });
    mo.observe(messagesEl, { childList: true, subtree: true });
  }
</script>

</head>
<body>

@php
  $chatLog     = Session::get('chat_log', []);
  $shownSlugs  = [];
  $lastBotMsg  = collect($chatLog)->where('from', 'bot')->last();
  $editingSlug = session('editing_answer_slug');

  $stage      = Session::get('chat_stage');
  $isQuestion = isset($lastBotMsg['type']) && $lastBotMsg['type'] === 'question';
  $showComposer = !in_array($stage, ['done','rejected']) && !$isQuestion;
@endphp

<!-- centered brand (logo left, heading right) -->
<div class="topbar">
  <div class="brand">
    <img src="https://onsitefleetfl.com/wp-content/uploads/2024/05/on-site-fleet-services-of-florida-web-logo-color.png" alt="On Site Fleet Services of Florida">
    <h1 class="heading">Interview Bot</h1>
  </div>
</div>

<!-- Chat stream -->
<div class="shell">
  <div class="messages" id="messages">
    @foreach ($chatLog as $msg)
      @if ($msg['from'] === 'bot' && isset($msg['slug']))
        @if (in_array($msg['slug'], $shownSlugs)) @continue @endif
        @php $shownSlugs[] = $msg['slug']; @endphp
      @endif

      <div class="row {{ $msg['from'] }}">
        @if ($msg['from'] === 'user' && isset($msg['slug']))
          <div class="bubble"><span>{{ $msg['text'] }}</span></div>
          @if (!empty($msg['text']))
            <form method="POST" action="/start-edit" class="edit-wrap">
              @csrf
              <input type="hidden" name="answer_slug" value="{{ $msg['slug'] }}">
              <button class="edit-icon" title="Edit">✏️</button>
            </form>
          @endif
        @else
          <div class="bubble">{!! $msg['text'] !!}</div>
        @endif
      </div>

      {{-- Inline edit options --}}
      @if ($msg['from'] === 'user' && isset($msg['slug']) && $msg['slug'] === $editingSlug)
        @php
          $slug = $msg['slug'];
          if ($slug === 'experience_years') {
            $options = ['1 – 3 years', '3 – 5 years', '5 – 7 years'];
          } elseif ($slug === 'are-you-looking-for-full-or-part-time-work') {
            $options = ['Full-time', 'Part-time'];
          } elseif (in_array($slug, ['name', 'email', 'phone'])) {
            $options = null;
          } else {
            $options = ['Yes', 'No'];
          }
        @endphp
        @if (!is_null($options))
          <form method="POST" action="/edit-answer" class="edit-options">
            @csrf
            <input type="hidden" name="answer_slug" value="{{ $slug }}">
            @foreach ($options as $option)
              <button name="updated_answer" value="{{ $option }}" class="option-btn">{{ $option }}</button>
            @endforeach
          </form>
        @else
          <form method="POST" action="/edit-answer" class="edit-options">
            @csrf
            <input type="hidden" name="answer_slug" value="{{ $slug }}">
            <input type="text" name="updated_answer" value="{{ $msg['text'] }}" placeholder="Enter new value" required>
            <button type="submit" class="option-btn">Update</button>
          </form>
        @endif
      @endif
    @endforeach

    {{-- Current question options --}}
    @if ($isQuestion)
      <form method="POST" action="/chat" class="edit-options">
        @csrf
        @php
          $slug = strtolower(trim($lastBotMsg['slug'] ?? ''));
          if ($slug === 'experience_years') {
            $buttons = ['1 – 3 years', '4 – 6 years', '7+ years'];
          } elseif ($slug === 'are-you-looking-for-full-or-part-time-work') {
            $buttons = ['Full-time', 'Part-time'];
          } else {
            $buttons = ['Yes', 'No'];
          }
        @endphp
        @foreach ($buttons as $option)
          <button name="option" value="{{ $option }}" class="option-btn">{{ $option }}</button>
        @endforeach
      </form>
    @endif

    {{-- Done / Rejected --}}
    @if ($stage === 'done')
      <div class="end-actions">
        <p>📎 You can visit the link below for more information and to upload your documents:</p>
        <a href="https://onsitefleetfl.recruits.com" target="_blank">https://onsitefleetfl.recruits.com</a>
        <form method="POST" action="/reset" style="margin-top:10px;">@csrf
          <button class="option-btn">🔄 Start New Interview</button>
        </form>
      </div>
    @elseif ($stage === 'rejected')
      <div class="end-actions">
        <form method="POST" action="/reset">@csrf
          <button class="option-btn">🔄 Start New Interview</button>
        </form>
      </div>
    @endif
  </div>
</div>

{{-- Fixed bottom composer (hidden during questions/done/rejected) --}}
@if ($showComposer)
  <div class="composer-outer">
    <div class="composer">
      @if ($stage === 'ask_name')
        <form method="POST" action="/chat" style="display:flex; gap:8px; width:100%;">@csrf
          <input type="text" name="message" placeholder="Enter your name" required autofocus>
          <button type="submit">Ok</button>
        </form>
      @elseif ($stage === 'ask_email')
        <form method="POST" action="/chat" style="display:flex; gap:8px; width:100%;">@csrf
          <input type="email" name="message" placeholder="Enter your email" required>
          <button type="submit">Ok</button>
        </form>
      @elseif ($stage === 'ask_phone')
        <form method="POST" action="/chat" style="display:flex; gap:8px; width:100%;">@csrf
          <input type="tel" name="message" placeholder="Enter your phone number" required pattern="^\+?[0-9\s\-()]{7,15}$">
          <button type="submit">Ok</button>
        </form>
      @else
        <form method="POST" action="/chat" style="display:flex; gap:8px; width:100%;">@csrf
          <input type="text" name="message" placeholder="Type your message..." autocomplete="off">
          <button type="submit">Ok</button>
        </form>
      @endif
    </div>
  </div>
@endif

<script>
  // ---- Real viewport height & keyboard-safe padding ----
  function applyVh() {
    // set --vh to the real innerHeight, works better on mobile
    const vh = window.innerHeight * 0.01;
    document.documentElement.style.setProperty('--vh', `${vh}px`);
  }

  function applyKeyboardSafe() {
    try {
      const vv = window.visualViewport;
      if (!vv) return;
      const kb = Math.max(0, (window.innerHeight - vv.height - vv.offsetTop));
      document.documentElement.style.setProperty('--kb-safe', kb + 'px');
    } catch(e) {}
  }

  // on load + resize + orientation change
  applyVh(); applyKeyboardSafe();
  window.addEventListener('resize', () => { applyVh(); applyKeyboardSafe(); });
  if (window.visualViewport) {
    window.visualViewport.addEventListener('resize', applyKeyboardSafe);
    window.visualViewport.addEventListener('scroll', applyKeyboardSafe);
  }

  // Focus helper: keep input visible when keyboard opens
  document.addEventListener('focusin', (e) => {
    if (e.target.matches('.composer input')) {
      setTimeout(() => {
        e.target.scrollIntoView({block:'center', behavior:'smooth'});
      }, 50);
    }
  });

  // Scroll bottom on load (no smooth to avoid jump)
  document.addEventListener('DOMContentLoaded', function(){
    window.scrollTo({ top: document.documentElement.scrollHeight, behavior: "instant" });
  });
</script>
</body>
</html>
