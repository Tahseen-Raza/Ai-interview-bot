<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"/>
<title>Interview Bot</title>
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"/>
<meta name="csrf-token" content="{{ csrf_token() }}"/>

<style>
  :root{
    --container-max: 920px;
    --gap: 12px;
    --radius: 14px;
    --bot-bg: #ffffff;
    --user-bg: #d32f2f;
    --page-bg: #f7f7f8;
    --chip-bg: #d32f2f;
    --chip-bg-hover: #b71c1c;
    --composer-h: 64px;      /* bottom composer height */
    --kb-safe: 0px;
  }

  /* BODY lock: page scroll band, sirf .shell scroll hogi */
  html, body{
    height: 100%;
    margin: 0;
    overflow: hidden; /* ✅ only shell scrolls */
    font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
    background: radial-gradient(circle at center, #dfe9f5 0%, #90a4b8 100%);
    color:#1f2937;
  }

  /* ===== FIXED, RESPONSIVE HEADER ===== */
  .topbar{
    position: fixed;
    top: 0; left: 0; right: 0;
    z-index: 1000;
    background: #90a4b8;
    box-shadow: 0 2px 10px rgba(0,0,0,.06);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0;   /* height is auto via padding */
  }
  .topbar-img{
    max-width: 100%;
    height: auto;              /* image scales with width */
    object-fit: contain;       /* maintain aspect, no crop */
    display: block;
  }

  /* ===== CHAT SCROLLER (viewport ke beech) ===== */
  .shell{
    position: fixed;
    /* ⬇️ JS dynamically sets .style.top = <topbar height>px */
    left: 0; right: 0;
    bottom: var(--composer-h);
    overflow: auto;                        /* ✅ yahi scroll hoga */
    background: transparent;
  }
  .shell-inner{
    max-width: var(--container-max);
    margin: 0 auto;
    padding: 16px clamp(12px, 2.5vw, 24px) 0;
    box-sizing: border-box;
  }

  .messages{
    display: flex;
    flex-direction: column;
    gap: var(--gap);
    min-height: 100%;
  }

  .row{ display:flex; }
  .row.bot{ justify-content:flex-start; }
  .row.user{ justify-content:flex-end; }

  .bubble{
    display:inline-block;
    max-width: min(92%, 680px);
    padding: 9px 12px;
    border-radius: var(--radius);
    line-height: 1.42;
    word-wrap: break-word;
    box-shadow: 0 1px 3px rgba(0,0,0,.05);
    font-size: 15.5px;
  }
  .row.bot  .bubble{ background: var(--bot-bg); color:#111827; }
  .row.user .bubble{ background: var(--user-bg); color:#fff; }

  .edit-wrap{ display:flex; align-items:center; gap:8px; margin-left:8px; }
  .edit-icon{ background:none; border:none; cursor:pointer; font-size:16px; }

  .edit-options{ text-align:left; margin-top:6px; }
  .option-btn{
    padding: 7px 16px;
    margin: 6px 6px 0 0;
    border:none; border-radius: 999px;
    background: var(--chip-bg); color:#fff; cursor:pointer; font-weight:600;
    font-size: 14px;
  }
  .option-btn:hover{ background: var(--chip-bg-hover); }

  /* ===== FIXED COMPOSER BOTTOM ===== */
  .composer-outer{
    position: fixed; left:0; right:0; bottom:0;
    background: linear-gradient(180deg, rgba(247,247,248,0) 0%, var(--page-bg) 35%);
    padding: 8px 12px calc(max(8px, env(safe-area-inset-bottom)) + var(--kb-safe));
    z-index: 500;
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
    background:transparent;
  }
  .composer button[type="submit"]{
    border:none; cursor:pointer;
    background:#d32f2f; color:#fff;
    padding: 9px 16px; border-radius:999px; font-weight:700;
    font-size:14.5px;
  }

  .end-actions{ text-align:center; margin: 16px 0; }
  a{ color:#d32f2f; text-decoration:none; } a:hover{ text-decoration:underline; }

  /* Mobile tweaks (image gets a bit shorter visually due to padding) */
  @media (max-width: 640px){
    .topbar{ padding: 8px 0; }
  }
</style>

<script>
  function scroller(){ return document.querySelector('.shell'); }
  const SAVE_KEY_POS = 'chat_scroll_pos';
  const SAVE_KEY_ACTION = 'chat_after_submit'; // 'toBottom' | 'restore'

  // --- Submit pe kya karna hai decide karo ---
  document.addEventListener('submit', (e)=>{
    const el = scroller(); if(!el) return;

    // composer se /chat → naya msg bottom pe dikhana
    if (e.target.matches('form[action="/chat"]')) {
      try { localStorage.setItem(SAVE_KEY_ACTION, 'toBottom'); } catch(_) {}
    }

    // edit/start-edit → wahi position restore karni
    if (e.target.matches('form[action="/edit-answer"], form[action="/start-edit"]')) {
      try {
        localStorage.setItem(SAVE_KEY_ACTION, 'restore');
        localStorage.setItem(SAVE_KEY_POS, String(el.scrollTop));
      } catch(_) {}
    }
  });

  // ---- Header height ke hisaab se shell top set karo ----
  function adjustShellTop() {
    const topbar = document.querySelector('.topbar');
    const shell = document.querySelector('.shell');
    if (topbar && shell) {
      shell.style.top = topbar.offsetHeight + 'px';
    }
  }

  // --- DOM ready ---
  document.addEventListener('DOMContentLoaded', function(){
    adjustShellTop();

    const el = scroller(); if(!el) return;

    // submit ke baad ka action resolve karo
    let action = null, savedPos = null;
    try {
      action = localStorage.getItem(SAVE_KEY_ACTION);
      savedPos = localStorage.getItem(SAVE_KEY_POS);
      localStorage.removeItem(SAVE_KEY_ACTION);
      localStorage.removeItem(SAVE_KEY_POS);
    } catch(_) {}

    // default: agar koi action set nahi to current position ko respect karo
    if (action === 'restore' && savedPos !== null) {
      el.scrollTop = parseInt(savedPos, 10);
    }
    if (action === 'toBottom') {
      requestAnimationFrame(()=> { el.scrollTop = el.scrollHeight; });
    }

    // naye messages append hon → behavior:
    const msgs = document.getElementById('messages');
    if (msgs) {
      const mo = new MutationObserver(()=>{
        if (action === 'toBottom') {
          el.scrollTop = el.scrollHeight;
          action = null;
          return;
        }
        const nearBottom = (el.scrollTop + el.clientHeight) >= (el.scrollHeight - 120);
        if (nearBottom) el.scrollTop = el.scrollHeight;
      });
      mo.observe(msgs, { childList:true, subtree:true });
    }
  });

  // Resize/orientation → header height change ho sakti hai
  window.addEventListener('resize', adjustShellTop);

  // mobile keyboard open/close → thoda nudge + safe padding
  function applyKeyboardSafe() {
    try {
      const vv = window.visualViewport;
      if (!vv) return;
      const kb = Math.max(0, (window.innerHeight - vv.height - vv.offsetTop));
      document.documentElement.style.setProperty('--kb-safe', kb + 'px');
    } catch(e) {}
  }
  applyKeyboardSafe();
  if (window.visualViewport) {
    window.visualViewport.addEventListener('resize', ()=>{ applyKeyboardSafe(); adjustShellTop(); });
    window.visualViewport.addEventListener('scroll',  ()=>{ applyKeyboardSafe(); adjustShellTop(); });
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

<!-- Header -->
<div class="topbar">
  <img class="topbar-img" src="{{ asset('images/Header1-opt7.png') }}" alt="Header">
</div>

<!-- Chat scroller -->
<div class="shell">
  <div class="shell-inner">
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
</div>

{{-- Composer --}}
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
