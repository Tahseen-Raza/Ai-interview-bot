<!DOCTYPE html>
<html>
<head>
    <title>Admin Panel</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- Bootstrap + Icons (icons optional) --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        /* ---------- Brand Colors ---------- */
        :root{
            --brand-red: #d72b2b;
            --brand-red-dark:#b82020;
            --sidebar-bg:#2f343a;
            --sidebar-hover:#42484f;
            --sidebar-w: 230px;
            --topbar-h: 56px;
        }

        html, body { height: 100%; }
        body { margin:0; background:#fff; font-size:15px; }

        /* ---------- Topbar (mobile only visible) ---------- */
        .topbar{
            position: fixed; left:0; right:0; top:0;
            height: var(--topbar-h);
            background:#fff;
            border-bottom:1px solid #eee;
            display: none; /* desktop hidden */
            z-index: 1040;
        }
        .topbar .brand-title{
            font-weight:700; color:#111; font-size:18px;
        }

        /* ---------- Sidebar ---------- */
        .sidebar{
            position: fixed; top:0; bottom:0; left:0;
            width: var(--sidebar-w);
            background:var(--sidebar-bg);
            padding:18px 0;
            overflow-y:auto;
            box-shadow: 2px 0 8px rgba(0,0,0,.08);
            z-index: 1045;
        }
        .brand{
            color:#fff; font-weight:700; font-size:22px;
            padding:0 18px 10px 18px; margin-bottom:6px;
            line-height: var(--topbar-h);
        }
        .nav-link{
            color:#eaeaea; padding:.65rem 1rem .65rem 1.25rem;
            display:flex; align-items:center; gap:.6rem;
            border-left:3px solid transparent;
            text-decoration:none;
        }
        .nav-link:hover{ background:var(--sidebar-hover); color:#fff; }
        .nav-link.active{
            background:rgba(215,43,43,.15);
            border-left-color:var(--brand-red);
            color:#fff;
        }

        /* ---------- Content ---------- */
        .content{
            position: fixed; top:8px; right:0; bottom:0; left: var(--sidebar-w);
            overflow:auto; background:#fff;
        }
        .content-inner{ max-width:1200px; margin:0 auto; padding:22px 22px 28px; }

        /* ---------- Buttons & tables ---------- */
        .btn-brand{ background:var(--brand-red); border-color:var(--brand-red); }
        .btn-brand:hover{ background:var(--brand-red-dark); border-color:var(--brand-red-dark); }
        .table thead th{ background:var(--brand-red); color:#fff; border-color:var(--brand-red); }
        .table-hover tbody tr:hover{ background:#ffe9e9; }
        .badge-brand{ background:var(--brand-red); }

        /* ---------- Overlay (mobile) ---------- */
        .backdrop{
            position: fixed; inset:0; background:rgba(0,0,0,.25);
            opacity:0; visibility:hidden; transition:.2s ease;
            z-index:1044;
        }
        .backdrop.show{ opacity:1; visibility:visible; }

        /* ---------- Mobile behavior ---------- */
        @media (max-width: 992px){
            .topbar{ display:flex; align-items:center; padding:0 12px; }
            /* sidebar starts hidden on mobile */
            .sidebar{
                top: var(--topbar-h);
                height: calc(100% - var(--topbar-h));
                transform: translateX(-100%);
                transition: transform .22s ease;
                width: 260px; /* a bit wider on mobile */
            }
            .sidebar.show{ transform: translateX(0); }
            /* content takes full width and sits below topbar */
            .content{
                position: relative;
                top: var(--topbar-h);
                left: 0;
                right: 0;
                bottom: auto;
            }
            .content-inner{ padding:14px; }
        }
    </style>
</head>
<body>

    {{-- Mobile Topbar (hamburger) --}}
    <div class="topbar px-2">
        <button id="btnSidebar" class="btn btn-outline-secondary me-2">
            <i class="bi bi-list" style="font-size:1.25rem"></i>
        </button>
        <div class="brand-title">Admin</div>
    </div>

    {{-- Sidebar --}}
    <aside class="sidebar" id="sidebar">
        <div class="brand px-3 d-none d-lg-block">Admin</div>
        <nav class="d-flex flex-column">
            <a class="nav-link @if(request()->routeIs('admin.dashboard')) active @endif"
               href="{{ route('admin.dashboard') }}">
               <i class="bi bi-speedometer2"></i> Dashboard
            </a>

            <a class="nav-link @if(request()->routeIs('admin.questions.*')) active @endif"
               href="{{ route('admin.questions.index') }}">
               <i class="bi bi-ui-checks-grid"></i> Questions
            </a>

            <a class="nav-link @if(request()->routeIs('admin.applicants.*')) active @endif"
               href="{{ route('admin.applicants.index') }}">
               <i class="bi bi-people"></i> Applicants
            </a>

            @if(auth()->user() && auth()->user()->role === 'admin')
                <a class="nav-link @if(request()->routeIs('admin.admins.*')) active @endif"
                   href="{{ route('admin.admins.index') }}">
                   <i class="bi bi-shield-lock"></i> Admins
                </a>
            @endif

            <a class="nav-link" href="{{ route('logout') }}"
               onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
               <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </nav>
        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>
    </aside>

    {{-- mobile overlay --}}
    <div class="backdrop" id="backdrop"></div>

    {{-- Main content --}}
    <main class="content">
        <div class="content-inner">
            @yield('content')
        </div>
    </main>

    {{-- Bootstrap bundle (optional; our JS below is vanilla) --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
      (function(){
        const mqMobile = window.matchMedia('(max-width: 992px)');
        const sidebar  = document.getElementById('sidebar');
        const btn      = document.getElementById('btnSidebar');
        const backdrop = document.getElementById('backdrop');

        function openSide(){ sidebar.classList.add('show'); backdrop.classList.add('show'); document.body.style.overflow='hidden'; }
        function closeSide(){ sidebar.classList.remove('show'); backdrop.classList.remove('show'); document.body.style.overflow=''; }

        btn.addEventListener('click', () => {
          if(sidebar.classList.contains('show')) closeSide(); else openSide();
        });
        backdrop.addEventListener('click', closeSide);

        // Close on nav click (mobile only)
        sidebar.querySelectorAll('a.nav-link').forEach(a => {
          a.addEventListener('click', () => { if(mqMobile.matches) closeSide(); });
        });

        // On resize: ensure sidebar/overlay state correct
        mqMobile.addEventListener('change', (e) => {
          if(!e.matches){ // moved to desktop
            closeSide();
          }
        });
      })();
    </script>

    @stack('scripts')
</body>
</html>
