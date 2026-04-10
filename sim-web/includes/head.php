<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle ?? 'Panel') ?> — SIM Minería</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
    /* ══════════════════════════════════════════════
       SIM MINERÍA — Design System (basado en prototipo)
    ══════════════════════════════════════════════ */
    :root {
        --primary:       #1e3a5f;
        --primary-light: #2d5a8e;
        --accent:        #f59e0b;
        --accent2:       #10b981;
        --danger:        #ef4444;
        --warning:       #f59e0b;
        --info:          #3b82f6;
        --bg:            #f0f4f8;
        --card-radius:   12px;
        --sidebar-w:     240px;
        --text-dark:     #1e293b;
        --text-muted:    #64748b;
        --text-faint:    #94a3b8;
        --border:        #e2e8f0;
    }

    /* ─── Base ─────────────────────────────────── */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body {
        font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        background: var(--bg);
        color: var(--text-dark);
        font-size: 14px;
        line-height: 1.5;
    }

    /* ─── Sidebar ──────────────────────────────── */
    .sidebar {
        position: fixed; left: 0; top: 0;
        width: var(--sidebar-w); height: 100vh;
        background: var(--primary);
        display: flex; flex-direction: column;
        z-index: 1000;
        overflow-y: auto;
        box-shadow: 3px 0 20px rgba(0,0,0,.2);
    }
    .sidebar-logo {
        padding: 18px 16px;
        border-bottom: 1px solid rgba(255,255,255,.1);
        display: flex; align-items: center; gap: 10px;
        flex-shrink: 0;
    }
    .logo-icon {
        width: 40px; height: 40px;
        background: var(--accent);
        border-radius: 8px;
        display: flex; align-items: center; justify-content: center;
        font-size: 20px; font-weight: 800;
        color: var(--text-dark);
        flex-shrink: 0;
    }
    .logo-text  { font-size: 18px; font-weight: 700; color: #fff; letter-spacing: 1px; }
    .logo-sub   { font-size: 10px; color: rgba(255,255,255,.5); margin-top: 1px; }

    .nav-section { padding: 6px 0; }
    .nav-label {
        font-size: 10px; text-transform: uppercase; letter-spacing: 1px;
        color: rgba(255,255,255,.4); padding: 8px 16px 4px;
    }
    .sidebar .nav-item {
        display: flex; align-items: center; gap: 10px;
        padding: 10px 16px;
        color: rgba(255,255,255,.75);
        font-size: 13.5px;
        border-left: 3px solid transparent;
        cursor: pointer;
        transition: all .2s;
        text-decoration: none;
    }
    .sidebar .nav-item:hover {
        background: rgba(255,255,255,.08);
        color: #fff;
        text-decoration: none;
    }
    .sidebar .nav-item.active {
        background: rgba(245,158,11,.15);
        border-left-color: var(--accent);
        color: var(--accent);
        font-weight: 600;
    }
    .sidebar .nav-item .nav-icon { font-size: 16px; width: 20px; text-align: center; flex-shrink: 0; }
    .nav-badge {
        margin-left: auto;
        background: var(--danger); color: #fff;
        font-size: 10px; padding: 2px 7px; border-radius: 10px; font-weight: 700;
        flex-shrink: 0;
    }
    .sidebar-user {
        margin-top: auto;
        padding: 12px 16px;
        border-top: 1px solid rgba(255,255,255,.1);
        display: flex; align-items: center; gap: 10px;
        flex-shrink: 0;
    }
    .user-avatar {
        width: 36px; height: 36px; border-radius: 50%;
        background: var(--accent);
        display: flex; align-items: center; justify-content: center;
        font-weight: 700; font-size: 13px; color: var(--text-dark);
        flex-shrink: 0;
    }
    .user-name { font-size: 13px; font-weight: 600; color: #fff; }
    .user-role { font-size: 11px; color: rgba(255,255,255,.5); }
    .sidebar-logout {
        font-size: 12px; color: rgba(255,255,255,.5);
        text-decoration: none; margin-left: auto;
        padding: 4px 6px; border-radius: 4px;
        transition: .2s;
    }
    .sidebar-logout:hover { color: #fff; background: rgba(255,255,255,.1); }

    /* ─── Main Layout ──────────────────────────── */
    .main-content { margin-left: var(--sidebar-w); min-height: 100vh; }
    .topbar {
        background: #fff;
        padding: 14px 24px;
        display: flex; align-items: center; justify-content: space-between;
        border-bottom: 1px solid var(--border);
        position: sticky; top: 0; z-index: 500;
        box-shadow: 0 1px 4px rgba(0,0,0,.05);
    }
    .topbar-title { font-size: 18px; font-weight: 700; color: var(--primary); }
    .topbar-right  { display: flex; align-items: center; gap: 12px; }
    .page-content  { padding: 24px; }

    .notif-btn {
        width: 36px; height: 36px; border-radius: 8px;
        border: 1.5px solid var(--border); background: #fff;
        cursor: pointer; display: flex; align-items: center; justify-content: center;
        font-size: 16px; position: relative; color: var(--text-muted);
        text-decoration: none; transition: .2s;
    }
    .notif-btn:hover { border-color: var(--primary-light); color: var(--primary); }
    .notif-dot {
        position: absolute; top: 5px; right: 5px;
        width: 8px; height: 8px;
        background: var(--danger); border-radius: 50%;
        border: 2px solid #fff;
    }

    /* ─── Bootstrap Override — Buttons ─────────── */
    .btn-primary, .btn-primary:focus {
        background-color: var(--primary) !important;
        border-color: var(--primary) !important; color: #fff !important;
    }
    .btn-primary:hover { background-color: var(--primary-light) !important; border-color: var(--primary-light) !important; }
    .btn-outline-primary { color: var(--primary) !important; border-color: var(--primary) !important; }
    .btn-outline-primary:hover { background-color: var(--primary) !important; color: #fff !important; }
    .btn-success, .btn-success:focus { background-color: var(--accent2) !important; border-color: var(--accent2) !important; color: #fff !important; }
    .btn-warning, .btn-warning:focus { background-color: var(--accent) !important; border-color: var(--accent) !important; color: var(--text-dark) !important; }
    .btn-danger, .btn-danger:focus  { background-color: var(--danger) !important; border-color: var(--danger) !important; color: #fff !important; }
    .btn-accent { background-color: var(--accent) !important; border-color: var(--accent) !important; color: var(--text-dark) !important; font-weight: 600; }
    .btn-accent:hover { filter: brightness(1.08); }
    .btn { border-radius: 8px !important; font-weight: 600; font-size: 13px; }
    .btn-sm { padding: 5px 12px !important; font-size: 12px !important; }

    /* ─── Bootstrap Override — Forms ───────────── */
    .form-control, .form-select {
        border: 1.5px solid var(--border) !important;
        border-radius: 8px !important;
        font-size: 13px !important;
        color: var(--text-dark) !important;
        transition: border-color .2s !important;
    }
    .form-control:focus, .form-select:focus {
        border-color: var(--primary-light) !important;
        box-shadow: 0 0 0 3px rgba(45,90,142,.12) !important;
    }
    .form-label { font-size: 12px; font-weight: 600; color: #475569; text-transform: uppercase; letter-spacing: .5px; }
    .input-group-text { border: 1.5px solid var(--border) !important; border-radius: 8px !important; background: #f8fafc !important; }

    /* ─── Cards ────────────────────────────────── */
    .card, .card-sim {
        background: #fff;
        border-radius: var(--card-radius) !important;
        border: none !important;
        box-shadow: 0 1px 3px rgba(0,0,0,.06);
    }
    .card-header { background: #fff !important; border-bottom: 1px solid var(--border) !important; border-radius: var(--card-radius) var(--card-radius) 0 0 !important; }

    /* ─── KPI Cards ─────────────────────────────── */
    .kpi-card {
        background: #fff;
        border-radius: var(--card-radius);
        padding: 20px;
        border-left: 4px solid var(--border);
        box-shadow: 0 1px 3px rgba(0,0,0,.06);
    }
    .kpi-card.green  { border-left-color: var(--accent2); }
    .kpi-card.blue   { border-left-color: var(--info); }
    .kpi-card.orange { border-left-color: var(--accent); }
    .kpi-card.red    { border-left-color: var(--danger); }
    .kpi-card.purple { border-left-color: #8b5cf6; }
    /* fallback para kpi-cards sin clase de color */
    .kpi-card:not(.green):not(.blue):not(.orange):not(.red):not(.purple) { border-left-color: var(--info); }

    .kpi-icon-wrap { font-size: 28px; opacity: .15; float: right; }
    .kpi-label { font-size: 12px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; letter-spacing: .5px; }
    .kpi-value { font-size: 28px; font-weight: 800; color: var(--primary); margin: 6px 0 4px; }
    .kpi-sub   { font-size: 12px; color: var(--text-faint); }

    /* ─── Quick Actions ─────────────────────────── */
    .qa-btn {
        flex: 1; background: #fff; border-radius: 10px; padding: 16px;
        display: flex; align-items: center; gap: 12px;
        border: 1.5px solid var(--border); transition: all .2s; cursor: pointer;
        text-decoration: none; color: inherit;
    }
    .qa-btn:hover { border-color: var(--primary-light); box-shadow: 0 4px 12px rgba(30,58,95,.1); text-decoration: none; color: inherit; }
    .qa-icon { font-size: 24px; }
    .qa-text { font-size: 13px; font-weight: 700; color: var(--primary); }
    .qa-sub  { font-size: 11px; color: var(--text-faint); }

    /* ─── Badges — Prototype style ──────────────── */
    .badge, .badge-sim {
        display: inline-flex; align-items: center; gap: 4px;
        padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700;
        white-space: nowrap;
    }
    .badge::before, .badge-sim::before { content: '●'; font-size: 8px; }

    /* Prototype badge classes */
    .badge-green  { background: #d1fae5; color: #065f46; }
    .badge-red    { background: #fee2e2; color: #991b1b; }
    .badge-orange { background: #fef3c7; color: #92400e; }
    .badge-blue   { background: #dbeafe; color: #1e40af; }
    .badge-gray   { background: #f1f5f9; color: #475569; }
    .badge-purple { background: #ede9fe; color: #5b21b6; }
    .badge-teal   { background: #ccfbf1; color: #065f46; }

    /* Bootstrap badge overrides → prototype style */
    .badge.bg-success   { background-color: #d1fae5 !important; color: #065f46 !important; }
    .badge.bg-danger    { background-color: #fee2e2 !important; color: #991b1b !important; }
    .badge.bg-warning   { background-color: #fef3c7 !important; color: #92400e !important; }
    .badge.bg-primary   { background-color: #dbeafe !important; color: #1e40af !important; }
    .badge.bg-secondary { background-color: #f1f5f9 !important; color: #475569 !important; }
    .badge.bg-info      { background-color: #dbeafe !important; color: #1e40af !important; }
    .badge.bg-dark      { background-color: #f1f5f9 !important; color: #475569 !important; }
    /* Sidebar nav badges keep bright */
    .nav-badge { background: var(--danger) !important; color: #fff !important; }

    /* ─── Tables ────────────────────────────────── */
    .table { border-collapse: collapse; font-size: 13px; width: 100%; }
    .table th {
        padding: 10px 12px; text-align: left;
        background: #f8fafc; color: var(--text-muted);
        font-weight: 600; font-size: 11px;
        text-transform: uppercase; letter-spacing: .5px;
        border-bottom: 1px solid var(--border);
    }
    .table td { padding: 12px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
    .table tbody tr:last-child td { border-bottom: none; }
    .table tbody tr:hover td { background: #fafafa; }
    .table-light { background: #f8fafc !important; }
    .table thead.table-light th { background: #f8fafc !important; }

    /* ─── Equipo Cards ──────────────────────────── */
    .equipo-card {
        background: #fff; border-radius: var(--card-radius);
        overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,.06);
        transition: transform .2s, box-shadow .2s;
    }
    .equipo-card:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,0,0,.1); }
    .equipo-img {
        height: 110px;
        background: linear-gradient(135deg, var(--primary), var(--primary-light));
        display: flex; align-items: center; justify-content: center; font-size: 44px;
    }
    .equipo-body { padding: 14px; }
    .equipo-name { font-weight: 700; font-size: 14px; margin-bottom: 3px; }
    .equipo-code { font-size: 11px; color: var(--text-faint); font-family: monospace; }
    .equipo-stats { display: flex; gap: 10px; margin-top: 12px; }
    .equipo-stat { flex: 1; text-align: center; padding: 8px; background: #f8fafc; border-radius: 6px; }
    .equipo-stat-val { font-size: 14px; font-weight: 700; color: var(--primary); }
    .equipo-stat-lbl { font-size: 10px; color: var(--text-faint); }
    .equipo-footer { padding: 10px 14px; border-top: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; }

    /* ─── Kanban ────────────────────────────────── */
    .kanban { display: grid; grid-template-columns: repeat(4,1fr); gap: 16px; }
    .kanban-col { background: #f8fafc; border-radius: var(--card-radius); padding: 12px; min-height: 350px; }
    .kanban-col.col-proceso  { background: #fff7ed; }
    .kanban-col.col-completa { background: #f0fdf4; }
    .kanban-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
    .kanban-title  { font-size: 13px; font-weight: 700; }
    .kanban-count  { background: #fff; padding: 2px 8px; border-radius: 10px; font-size: 12px; font-weight: 700; box-shadow: 0 1px 2px rgba(0,0,0,.08); }
    .ot-card {
        background: #fff; border-radius: 8px; padding: 12px; margin-bottom: 10px;
        border-left: 3px solid; box-shadow: 0 1px 2px rgba(0,0,0,.05);
        cursor: pointer; transition: .15s;
    }
    .ot-card:hover { box-shadow: 0 3px 8px rgba(0,0,0,.1); }
    .ot-id    { font-size: 10px; color: var(--text-faint); font-family: monospace; }
    .ot-title { font-size: 13px; font-weight: 600; margin: 4px 0; }
    .ot-equipo { font-size: 11px; color: var(--text-muted); }
    .ot-footer { display: flex; justify-content: space-between; align-items: center; margin-top: 8px; }

    /* ─── Alerts Panel ──────────────────────────── */
    .alert-item {
        border-radius: 8px; padding: 12px; border-left: 3px solid;
        font-size: 12px; margin-bottom: 10px;
    }
    .alert-item.critical { background: #fff0f0; border-color: var(--danger); }
    .alert-item.warning  { background: #fffbeb; border-color: var(--warning); }
    .alert-item.info     { background: #eff6ff; border-color: var(--info); }
    .alert-title { font-weight: 700; margin-bottom: 2px; font-size: 12px; }
    .alert-desc  { color: var(--text-muted); }
    .alert-time  { color: var(--text-faint); font-size: 11px; margin-top: 4px; }

    /* ─── Tabs ──────────────────────────────────── */
    .sim-tabs {
        display: flex; gap: 4px; background: #f1f5f9;
        padding: 4px; border-radius: 10px; margin-bottom: 20px; width: fit-content;
    }
    .sim-tab {
        padding: 7px 18px; border-radius: 7px; font-size: 13px; font-weight: 600;
        cursor: pointer; color: var(--text-muted); transition: all .2s; border: none; background: transparent;
    }
    .sim-tab.active { background: #fff; color: var(--primary); box-shadow: 0 1px 3px rgba(0,0,0,.1); }

    /* ─── Filters Row ───────────────────────────── */
    .filters-row { display: flex; gap: 10px; margin-bottom: 16px; align-items: center; flex-wrap: wrap; }
    .search-input {
        padding: 8px 12px 8px 34px;
        border: 1.5px solid var(--border); border-radius: 8px;
        font-size: 13px; background: #fff; width: 220px;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%2394a3b8' stroke-width='2'%3E%3Ccircle cx='11' cy='11' r='8'/%3E%3Cpath d='m21 21-4.35-4.35'/%3E%3C/svg%3E");
        background-repeat: no-repeat; background-position: 8px center; background-size: 16px;
        transition: border-color .2s;
    }
    .search-input:focus { outline: none; border-color: var(--primary-light); }

    /* ─── Stat Boxes ────────────────────────────── */
    .stats-row { display: grid; grid-template-columns: repeat(3,1fr); gap: 16px; margin-bottom: 24px; }
    .stat-box {
        background: #fff; border-radius: var(--card-radius); padding: 16px;
        text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,.06);
    }
    .stat-val { font-size: 32px; font-weight: 800; color: var(--primary); }
    .stat-lbl { font-size: 12px; color: var(--text-faint); margin-top: 4px; }

    /* ─── Progress Bar ──────────────────────────── */
    .progress-bar-sim { height: 8px; background: #e2e8f0; border-radius: 4px; overflow: hidden; margin-top: 4px; }
    .progress-fill { height: 100%; border-radius: 4px; transition: width .5s; }

    /* ─── Chart Card ────────────────────────────── */
    .chart-card {
        background: #fff; border-radius: var(--card-radius); padding: 20px;
        box-shadow: 0 1px 3px rgba(0,0,0,.06);
    }
    .chart-title { font-size: 14px; font-weight: 700; color: var(--primary); margin-bottom: 16px; }
    .chart-sub   { font-size: 12px; color: var(--text-faint); margin-left: 8px; font-weight: 400; }

    /* ─── Modal Overrides ───────────────────────── */
    .modal-content { border: none !important; border-radius: 16px !important; }
    .modal-header  { border-bottom: 1px solid var(--border) !important; }
    .modal-title   { font-weight: 800; color: var(--primary); }
    .modal-footer  { border-top: 1px solid var(--border) !important; }

    /* ─── Alert Bootstrap overrides ─────────────── */
    .alert { border-radius: 8px !important; }
    .alert-success { background: #d1fae5 !important; color: #065f46 !important; border-color: #a7f3d0 !important; }
    .alert-danger  { background: #fee2e2 !important; color: #991b1b !important; border-color: #fca5a5 !important; }
    .alert-warning { background: #fef3c7 !important; color: #92400e !important; border-color: #fde68a !important; }
    .alert-info    { background: #dbeafe !important; color: #1e40af !important; border-color: #bfdbfe !important; }

    /* ─── Priority borders (kanban/lists) ───────── */
    .borde-CRITICA { border-left: 3px solid var(--danger) !important; }
    .borde-ALTA    { border-left: 3px solid #f97316 !important; }
    .borde-MEDIA   { border-left: 3px solid var(--accent) !important; }
    .borde-BAJA    { border-left: 3px solid var(--accent2) !important; }

    /* ─── Misc ──────────────────────────────────── */
    .font-mono { font-family: monospace; }
    .text-primary-sim { color: var(--primary) !important; }
    .text-accent  { color: var(--accent) !important; }
    .text-accent2 { color: var(--accent2) !important; }
    .divider { height: 1px; background: #f1f5f9; margin: 16px 0; }
    code { font-size: 11px; background: #f1f5f9; padding: 2px 6px; border-radius: 4px; color: var(--primary); }
    .table-responsive { border-radius: 0 0 var(--card-radius) var(--card-radius); overflow: hidden; }

    /* Scrollbar */
    .sidebar::-webkit-scrollbar { width: 4px; }
    .sidebar::-webkit-scrollbar-track { background: transparent; }
    .sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,.2); border-radius: 2px; }

    <?= $extraCss ?? '' ?>
    </style>
</head>
<body>
