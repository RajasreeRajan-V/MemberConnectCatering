@php
  $zoneAdmin = auth()->user()?->zoneAdmin()->with(['zone', 'unit'])->first();
  $rp = 'zone-admin.';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>ServeNet Zone Admin - @yield('title')</title>
  <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <style>
    :root {
      --navy: #ffffff;
      --navy-2: #f0f4ff;
      --accent: #10b981;
      --accent-2: #059669;
      --gold: #f5c842;
      --green: #34d399;
      --red: #f87171;
      --orange: #fb923c;
      --purple: #a78bfa;
      --text: #0f1729;
      --text-dim: #4a5a7a;
      --border: rgba(15, 23, 41, 0.1);
      --card: rgba(15, 23, 41, 0.04);
      --card-hover: rgba(15, 23, 41, 0.07);
      --sw: 255px;
    }

    * { margin: 0; padding: 0; box-sizing: border-box; }
    html, body, .sidebar { scrollbar-width: none; -ms-overflow-style: none; }
    html::-webkit-scrollbar, body::-webkit-scrollbar, .sidebar::-webkit-scrollbar { display: none; }

    body {
      font-family: 'DM Sans', sans-serif;
      background: var(--navy);
      color: var(--text);
      min-height: 100vh;
      display: flex;
    }

    /* ── SIDEBAR ── */
    .sidebar {
      width: var(--sw);
      min-height: 100vh;
      background: var(--navy-2);
      border-right: 1px solid var(--border);
      display: flex;
      flex-direction: column;
      position: fixed;
      top: 0; left: 0; bottom: 0;
      z-index: 100;
      overflow-y: auto;
      transition: transform 0.25s ease;
    }
    .sl { padding: 18px 16px 14px; border-bottom: 1px solid var(--border); }
    .sl-row { display: flex; align-items: center; gap: 10px; margin-bottom: 2px; }
    .sl-icon {
      width: 32px; height: 32px;
      background: linear-gradient(135deg, #10b981, #059669);
      border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 15px; flex-shrink: 0;
    }
    .sl-text { font-family: 'Instrument Serif', serif; font-size: 19px; }
    .sl-sub { font-size: 10px; color: var(--text-dim); }
    .unit-info {
      margin: 10px 12px 4px;
      background: rgba(16,185,129,0.1);
      border: 1px solid rgba(16,185,129,0.25);
      border-radius: 8px;
      padding: 8px 10px;
    }
    .ui-label { font-size: 9px; font-weight: 700; letter-spacing: 0.8px; text-transform: uppercase; color: var(--accent-2); }
    .ui-name { font-size: 12.5px; font-weight: 600; margin-top: 2px; }
    .snav { flex: 1; padding: 8px 0; }
    .ns { padding: 12px 16px 3px; font-size: 9px; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; color: var(--text-dim); }
    .ni {
      display: flex; align-items: center; gap: 9px;
      padding: 8px 16px; color: var(--text-dim); text-decoration: none;
      font-size: 12.5px; font-weight: 500;
      border-left: 2px solid transparent; transition: all 0.15s;
    }
    .ni i { width: 15px; text-align: center; font-size: 12px; }
    .ni:hover { color: var(--text); background: var(--card); }
    .ni.active { color: var(--accent-2); border-left-color: var(--accent-2); background: rgba(16,185,129,0.08); }

    .sf { padding: 12px 14px; border-top: 1px solid var(--border); }
    .sa { display: flex; align-items: center; gap: 9px; }
    .sav { width: 30px; height: 30px; border-radius: 8px; background: var(--accent); display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 11px; color: #fff; flex-shrink: 0; }

    /* ── SIDEBAR OVERLAY ── */
    .sidebar-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 99; }
    .sidebar-overlay.open { display: block; }

    /* ── MAIN ── */
    .main { margin-left: var(--sw); flex: 1; display: flex; flex-direction: column; min-width: 0; }
    .tb {
      padding: 13px 26px; border-bottom: 1px solid var(--border);
      display: flex; align-items: center; justify-content: space-between;
      background: var(--navy-2); position: sticky; top: 0; z-index: 98; gap: 12px;
    }
    .tb-left { display: flex; align-items: center; gap: 12px; min-width: 0; }
    .tb-right { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
    .tb-menu {
      display: none; width: 32px; height: 32px;
      background: var(--card); border: 1px solid var(--border); border-radius: 7px;
      align-items: center; justify-content: center;
      cursor: pointer; color: var(--text-dim); font-size: 14px; flex-shrink: 0;
    }
    .tb h1 { font-family: 'Instrument Serif', serif; font-size: 19px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .tb p { font-size: 10.5px; color: var(--text-dim); margin-top: 1px; white-space: nowrap; }
    .tbb {
      width: 32px; height: 32px; background: var(--card); border: 1px solid var(--border); border-radius: 7px;
      display: flex; align-items: center; justify-content: center;
      cursor: pointer; color: var(--text-dim); font-size: 12px; transition: all 0.2s; text-decoration: none; flex-shrink: 0;
    }
    .tbb:hover { background: var(--card-hover); color: var(--text); }
    .tbb-logout { color: var(--red); border-color: rgba(248,113,113,0.3); background: rgba(248,113,113,0.08); }
    .tbb-logout:hover { background: rgba(248,113,113,0.2); color: var(--red); }

    .content { padding: 22px 26px; flex: 1; }

    /* ── CARD ── */
    .card { background: var(--card); border: 1px solid var(--border); border-radius: 11px; overflow: hidden; margin-bottom: 18px; }
    .ch { padding: 13px 18px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; }
    .ct { font-size: 13px; font-weight: 600; display: flex; align-items: center; gap: 6px; }
    .ct i { color: var(--accent); font-size: 11px; }
    .ca { font-size: 11px; color: var(--accent); cursor: pointer; font-weight: 600; text-decoration: none; }
    .ca:hover { color: var(--accent-2); }

    /* ── BUTTONS ── */
    .btn {
      display: inline-flex; align-items: center; gap: 5px;
      padding: 6px 13px; border-radius: 7px; font-size: 11.5px; font-weight: 600;
      cursor: pointer; border: none; transition: all 0.2s; font-family: 'DM Sans', sans-serif; text-decoration: none;
    }
    .bp, .btn-primary { background: var(--accent); color: #fff; }
    .bp:hover, .btn-primary:hover { background: var(--accent-2); color: #fff; }
    .bo, .btn-outline { background: transparent; color: var(--text-dim); border: 1px solid var(--border); }
    .bo:hover, .btn-outline:hover { background: var(--card-hover); color: var(--text); }
    .bda { background: rgba(248,113,113,0.15); color: var(--red); border: 1px solid rgba(248,113,113,0.3); }
    .bda:hover { background: rgba(248,113,113,0.25); }
    .bsm { padding: 5px 10px; font-size: 10.5px; }
    .bsuc { background: rgba(52,211,153,0.15); color: var(--green); border: 1px solid rgba(52,211,153,0.3); }
    .bsuc:hover { background: rgba(52,211,153,0.25); }

    /* ── TABLE ── */
    .tw { overflow-x: auto; -webkit-overflow-scrolling: touch; }
    table { width: 100%; border-collapse: collapse; }
    thead th { padding: 9px 13px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.8px; color: var(--text-dim); background: rgba(15,23,41,0.02); text-align: left; white-space: nowrap; }
    tbody td { padding: 11px 13px; font-size: 12px; color: var(--text); border-top: 1px solid var(--border); vertical-align: middle; white-space: nowrap; }
    tbody tr:hover td { background: var(--card-hover); }

    /* ── BADGE ── */
    .badge { display: inline-flex; align-items: center; gap: 3px; padding: 2px 8px; border-radius: 20px; font-size: 10px; font-weight: 600; }
    .badge::before { content: ''; width: 4px; height: 4px; border-radius: 50%; background: currentColor; }
    .bac { background: rgba(16,185,129,0.15); color: var(--accent-2); }
    .brj { background: rgba(248,113,113,0.15); color: var(--red); }
    .bpe { background: rgba(251,146,60,0.15); color: var(--orange); }
    .bap { background: rgba(52,211,153,0.15); color: var(--green); }
    .bli { background: rgba(245,200,66,0.15); color: var(--gold); }
    .ban { background: rgba(79,142,247,0.15); color: #3a7ae0; }
    .bex { background: rgba(167,139,250,0.15); color: var(--purple); }
    .bup { background: rgba(52,211,153,0.15); color: var(--green); }
    .bcm { background: rgba(167,139,250,0.15); color: var(--purple); }
    .bcl { background: rgba(248,113,113,0.15); color: var(--red); }
    .bog { background: rgba(79,142,247,0.15); color: #3a7ae0; }

    /* ── ACTION BUTTONS ── */
    .ab { width: 24px; height: 24px; border-radius: 5px; border: 1px solid var(--border); background: var(--card); color: var(--text-dim); display: inline-flex; align-items: center; justify-content: center; font-size: 9px; cursor: pointer; transition: all 0.2s; text-decoration: none; }
    .ab:hover { background: var(--card-hover); color: var(--text); }
    .ab.app:hover { background: rgba(52,211,153,0.15); color: var(--green); border-color: var(--green); }
    .ab.rej:hover { background: rgba(248,113,113,0.15); color: var(--red); border-color: var(--red); }
    .ab.vw:hover { background: rgba(16,185,129,0.15); color: var(--accent-2); border-color: var(--accent); }
    .abr { display: flex; gap: 4px; }

    /* ── FORM ── */
    .fgrid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; padding: 18px; }
    .fgrid.c1 { grid-template-columns: 1fr; }
    .fg { display: flex; flex-direction: column; gap: 4px; }
    .fg.s2 { grid-column: span 2; }
    label { font-size: 10.5px; font-weight: 600; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.5px; }
    input, select, textarea { background: #ffffff; border: 1px solid var(--border); border-radius: 7px; padding: 8px 11px; color: var(--text); font-size: 12px; font-family: 'DM Sans', sans-serif; transition: border 0.2s; outline: none; width: 100%; }
    input:focus, select:focus, textarea:focus { border-color: var(--accent); }
    select option { background: #ffffff; color: var(--text); }
    .ff { padding: 12px 18px; border-top: 1px solid var(--border); display: flex; gap: 7px; justify-content: flex-end; flex-wrap: wrap; }

    /* ── MODAL ── */
    .mo { position: fixed; inset: 0; background: rgba(0,0,0,0.65); backdrop-filter: blur(4px); z-index: 200; display: none; align-items: center; justify-content: center; padding: 16px; }
    .mo.open { display: flex; }
    .md { background: #ffffff; border: 1px solid var(--border); border-radius: 13px; width: 500px; max-width: 100%; max-height: 90vh; overflow-y: auto; }
    .md.md-lg { width: 680px; }
    .mh { padding: 16px 18px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; }
    .mt2 { font-size: 14px; font-weight: 600; }
    .mc3 { width: 28px; height: 28px; background: var(--card); border: 1px solid var(--border); border-radius: 6px; cursor: pointer; color: var(--text-dim); display: flex; align-items: center; justify-content: center; font-size: 12px; flex-shrink: 0; }
    .mc3:hover { color: var(--text); }

    /* ── MISC ── */
    .alert { padding: 12px 16px; border-radius: 8px; font-size: 12px; margin-bottom: 16px; display: flex; align-items: center; gap: 8px; }
    .alert-success { background: rgba(52,211,153,0.1); border: 1px solid rgba(52,211,153,0.3); color: #047857; }
    .alert-error { background: rgba(248,113,113,0.1); border: 1px solid rgba(248,113,113,0.3); color: #dc2626; }

    /* ── STAT CARDS ── */
    .sg { display: grid; grid-template-columns: repeat(4,1fr); gap: 12px; margin-bottom: 20px; }
    .sc { background: #ffffff; border: 1px solid var(--border); border-radius: 11px; padding: 16px; transition: all 0.25s; position: relative; overflow: hidden; }
    .sc:hover { background: var(--card-hover); transform: translateY(-2px); }
    .st { display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; }
    .si { width: 36px; height: 36px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 14px; flex-shrink: 0; }
    .sv { font-family: 'Instrument Serif', serif; font-size: 28px; color: var(--text); line-height: 1; margin-bottom: 3px; }
    .sl2 { font-size: 11px; color: var(--text-dim); font-weight: 500; }

    /* ── MEMBER CELL ── */
    .mc2 { display: flex; align-items: center; gap: 8px; }
    .av2 { width: 28px; height: 28px; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 10px; font-weight: 700; flex-shrink: 0; }
    .mn { font-weight: 600; font-size: 12px; }
    .me { font-size: 10px; color: var(--text-dim); }

    /* ── EMPTY STATE ── */
    .empty-state { text-align: center; padding: 48px 20px; color: var(--text-dim); }
    .empty-state i { font-size: 32px; margin-bottom: 12px; opacity: 0.3; display: block; }
    .empty-state p { font-size: 13px; }

    /* ── DETAIL GRID ── */
    .dg { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; padding: 18px; }
    .dg.c1 { grid-template-columns: 1fr; }
    .df { display: flex; flex-direction: column; gap: 3px; }
    .df.s2 { grid-column: span 2; }
    .dl { font-size: 9.5px; font-weight: 700; color: var(--text-dim); text-transform: uppercase; letter-spacing: 0.8px; }
    .dv { font-size: 12.5px; font-weight: 500; color: var(--text); }

    /* ── RESPONSIVE ── */
    @media(max-width:1024px) { .sg { grid-template-columns: repeat(3,1fr); } }
    @media(max-width:768px) {
      .tb-menu { display: flex; }
      .sidebar { transform: translateX(-100%); }
      .sidebar.open { transform: translateX(0); }
      .main { margin-left: 0; }
      .tb { padding: 12px 16px; }
      .tb h1 { font-size: 16px; }
      .tb p { display: none; }
      .content { padding: 16px; }
      .sg { grid-template-columns: repeat(2,1fr); gap: 10px; }
      .sv { font-size: 22px; }
      .fgrid { grid-template-columns: 1fr; gap: 10px; padding: 14px; }
      .fg.s2 { grid-column: span 1; }
      .dg { grid-template-columns: 1fr; }
      .df.s2 { grid-column: span 1; }
    }
    @media(max-width:480px) {
      .sg { grid-template-columns: 1fr 1fr; gap: 8px; }
      .sc { padding: 12px; }
      .sv { font-size: 20px; }
      .sl2 { font-size: 10px; }
      .si { width: 30px; height: 30px; font-size: 12px; }
      .content { padding: 12px; }
      .tb { padding: 10px 14px; }
      .tb h1 { font-size: 15px; }
      .md { border-radius: 10px; }
      .fgrid { padding: 12px; }
      .bsm { padding: 4px 9px; font-size: 10px; }
      .hide-mobile { display: none; }
      .alert { font-size: 11px; padding: 10px 12px; }
    }
  </style>
</head>
<body>
  <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>
  <aside class="sidebar" id="sidebar">
    <div class="sl">
      <div class="sl-row">
        <div class="sl-icon">📍</div>
        <span class="sl-text">ServeNet</span>
      </div>
      <div class="sl-sub">Zone Admin Panel</div>
    </div>

    <div class="unit-info">
      <div class="ui-label">Zone</div>
      <div class="ui-name">{{ $zoneAdmin?->zone?->name ?? '—' }}</div>
      <div style="font-size:10.5px;color:var(--text-dim);margin-top:2px;">Meghala: {{ $zoneAdmin?->unit?->name ?? '—' }}</div>
    </div>

    <nav class="snav">
      <div class="ns">Overview</div>
      <a class="ni {{ request()->routeIs('zone-admin.dashboard') ? 'active' : '' }}" href="{{ route('zone-admin.dashboard') }}" onclick="closeSidebar()"><i class="fas fa-th-large"></i>Dashboard</a>

      <div class="ns">Members</div>
      <a class="ni {{ request()->routeIs('zone-admin.members*') ? 'active' : '' }}" href="{{ route('zone-admin.members') }}" onclick="closeSidebar()"><i class="fas fa-users"></i>Members</a>
      <a class="ni {{ request()->routeIs('zone-admin.bulk-import*') ? 'active' : '' }}" href="{{ route('zone-admin.bulk-import') }}" onclick="closeSidebar()"><i class="fas fa-file-csv"></i>Bulk Import</a>

      <div class="ns">Content</div>
      <a class="ni {{ request()->routeIs('zone-admin.news*') ? 'active' : '' }}" href="{{ route('zone-admin.news') }}" onclick="closeSidebar()"><i class="fas fa-newspaper"></i>News</a>
      <a class="ni {{ request()->routeIs('zone-admin.announcements*') ? 'active' : '' }}" href="{{ route('zone-admin.announcements') }}" onclick="closeSidebar()"><i class="fas fa-bullhorn"></i>Announcements</a>
      <a class="ni {{ request()->routeIs('zone-admin.events*') ? 'active' : '' }}" href="{{ route('zone-admin.events') }}" onclick="closeSidebar()"><i class="fas fa-calendar-alt"></i>Events</a>
      <a class="ni {{ request()->routeIs('zone-admin.fundraising*') ? 'active' : '' }}" href="{{ route('zone-admin.fundraising') }}" onclick="closeSidebar()"><i class="fas fa-hand-holding-heart"></i>Fundraising</a>
      <a class="ni {{ request()->routeIs('zone-admin.committees*') ? 'active' : '' }}" href="{{ route('zone-admin.committees') }}" onclick="closeSidebar()"><i class="fas fa-users-cog"></i>Committee</a>
      <a class="ni {{ request()->routeIs('zone-admin.gallery*') ? 'active' : '' }}" href="{{ route('zone-admin.gallery') }}" onclick="closeSidebar()"><i class="fas fa-images"></i>Gallery</a>
      <a class="ni {{ request()->routeIs('zone-admin.other-fees*') ? 'active' : '' }}" href="{{ route('zone-admin.other-fees') }}" onclick="closeSidebar()"><i class="fas fa-receipt"></i>Other Fees</a>
      <a class="ni {{ request()->routeIs('zone-admin.expenses*') ? 'active' : '' }}" href="{{ route('zone-admin.expenses') }}" onclick="closeSidebar()"><i class="fas fa-wallet"></i>Expenses</a>
      <a class="ni {{ request()->routeIs('zone-admin.schemes*') ? 'active' : '' }}" href="{{ route('zone-admin.schemes') }}" onclick="closeSidebar()"><i class="fas fa-piggy-bank"></i>Schemes</a>

      <div class="ns">Analytics &amp; Finance</div>
      <a class="ni {{ request()->routeIs('zone-admin.payments*') ? 'active' : '' }}" href="{{ route('zone-admin.payments') }}" onclick="closeSidebar()"><i class="fas fa-credit-card"></i>Payments</a>
      <a class="ni {{ request()->routeIs('zone-admin.reports*') ? 'active' : '' }}" href="{{ route('zone-admin.reports') }}" onclick="closeSidebar()"><i class="fas fa-chart-bar"></i>Reports</a>
      <a class="ni {{ request()->routeIs('zone-admin.balance-sheet*') ? 'active' : '' }}" href="{{ route('zone-admin.balance-sheet') }}" onclick="closeSidebar()"><i class="fas fa-balance-scale"></i>Balance Sheet</a>
      <a class="ni {{ request()->routeIs('zone-admin.renewals-manage*') ? 'active' : '' }}" href="{{ route('zone-admin.renewals-manage') }}" onclick="closeSidebar()"><i class="fas fa-sync-alt"></i>Renewals</a>

      <div class="ns">Account</div>
      <a class="ni {{ request()->routeIs('zone-admin.change-password*') ? 'active' : '' }}" href="{{ route('zone-admin.change-password') }}" onclick="closeSidebar()"><i class="fas fa-key"></i>Change Password</a>
      <a class="ni" href="{{ route('zone-admin.logout') }}" onclick="return confirm('Are you sure you want to logout?')" style="color:var(--red);"><i class="fas fa-sign-out-alt"></i>Logout</a>
    </nav>

    <div class="sf">
      <div class="sa">
        <div class="sav">ZA</div>
        <div style="min-width:0;flex:1;">
          <div style="font-size:12px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ auth()->user()->name }}</div>
          <div style="font-size:10px;color:var(--text-dim);">Zone Admin</div>
        </div>
      </div>
    </div>
  </aside>

  <main class="main">
    <header class="tb">
      <div class="tb-left">
        <button type="button" class="tb-menu" onclick="toggleSidebar()" aria-label="Menu">
          <i class="fas fa-bars"></i>
        </button>
        <div>
          <h1>@yield('page_title', 'Zone Dashboard')</h1>
          <p>{{ $zoneAdmin?->zone?->name ?? 'Zone' }} — {{ $zoneAdmin?->unit?->name ?? 'Meghala' }}</p>
        </div>
      </div>
      <div class="tb-right">
        <a href="{{ route('zone-admin.logout') }}" onclick="return confirm('Are you sure you want to logout?')" class="tbb tbb-logout" title="Logout">
          <i class="fas fa-sign-out-alt"></i>
        </a>
      </div>
    </header>
    <div class="content">
      @if(session('success'))
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
      @endif
      @if(session('error'))
        <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> {{ session('error') }}</div>
      @endif
      @yield('content')
    </div>
  </main>

  <script>
    function om(id) { document.getElementById(id).classList.add('open'); }
    function cm(id) { document.getElementById(id).classList.remove('open'); }
    document.querySelectorAll('.mo').forEach(el => {
      el.addEventListener('click', e => { if (e.target === el) el.classList.remove('open'); });
    });

    function toggleSidebar() {
      document.getElementById('sidebar').classList.toggle('open');
      document.getElementById('sidebarOverlay').classList.toggle('open');
      document.body.style.overflow = 'hidden';
    }
    function closeSidebar() {
      document.getElementById('sidebar').classList.remove('open');
      document.getElementById('sidebarOverlay').classList.remove('open');
      document.body.style.overflow = '';
    }
    window.addEventListener('resize', () => {
      if (window.innerWidth > 768) { closeSidebar(); document.body.style.overflow = ''; }
    });
  </script>
  @yield('scripts')
  @stack('scripts')
</body>
</html>
