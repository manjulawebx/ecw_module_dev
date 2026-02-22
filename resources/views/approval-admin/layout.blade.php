<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Approval Admin') – Central Approval Engine</title>
    <style>
        :root { --bg: #0f172a; --card: #1e293b; --border: #334155; --text: #f1f5f9; --muted: #94a3b8; --accent: #3b82f6; --accent-hover: #2563eb; --danger: #ef4444; --success: #22c55e; }
        * { box-sizing: border-box; }
        body { font-family: system-ui, -apple-system, sans-serif; margin: 0; background: var(--bg); color: var(--text); min-height: 100vh; }
        .layout { display: flex; min-height: 100vh; }
        .sidebar { width: 220px; background: var(--card); border-right: 1px solid var(--border); padding: 1.5rem 0; }
        .sidebar a { display: block; padding: 0.6rem 1.5rem; color: var(--muted); text-decoration: none; }
        .sidebar a:hover, .sidebar a.active { color: var(--text); background: rgba(59,130,246,0.1); }
        .main { flex: 1; padding: 1.5rem 2rem; }
        h1 { margin: 0 0 1rem; font-size: 1.5rem; font-weight: 600; }
        .card { background: var(--card); border: 1px solid var(--border); border-radius: 8px; padding: 1.25rem; margin-bottom: 1rem; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.6rem 0.75rem; text-align: left; border-bottom: 1px solid var(--border); }
        th { font-weight: 600; color: var(--muted); font-size: 0.875rem; }
        .btn { display: inline-block; padding: 0.5rem 1rem; border-radius: 6px; font-size: 0.875rem; cursor: pointer; border: none; text-decoration: none; }
        .btn-primary { background: var(--accent); color: white; }
        .btn-primary:hover { background: var(--accent-hover); }
        .btn-secondary { background: var(--border); color: var(--text); }
        .btn-danger { background: var(--danger); color: white; }
        .btn-sm { padding: 0.35rem 0.65rem; font-size: 0.8rem; }
        label { display: block; margin-bottom: 0.25rem; color: var(--muted); font-size: 0.875rem; }
        input, select, textarea { width: 100%; max-width: 400px; padding: 0.5rem 0.75rem; background: var(--bg); border: 1px solid var(--border); border-radius: 6px; color: var(--text); margin-bottom: 1rem; }
        input:focus, select:focus, textarea:focus { outline: none; border-color: var(--accent); }
        .form-row { margin-bottom: 1rem; }
        .alert { padding: 0.75rem 1rem; border-radius: 6px; margin-bottom: 1rem; }
        .alert-error { background: rgba(239,68,68,0.15); color: #fca5a5; }
        .alert-success { background: rgba(34,197,94,0.15); color: #86efac; }
        .badge { display: inline-block; padding: 0.2rem 0.5rem; border-radius: 4px; font-size: 0.75rem; }
        .badge-active { background: rgba(34,197,94,0.2); color: #86efac; }
        .badge-inactive { background: rgba(148,163,184,0.2); color: var(--muted); }
        .empty { color: var(--muted); padding: 2rem; text-align: center; }
    </style>
</head>
<body>
    <div class="layout">
        <nav class="sidebar">
            <a href="{{ route('approval.admin.index') }}" class="{{ request()->routeIs('approval.admin.index') ? 'active' : '' }}">Dashboard</a>
            <a href="{{ route('approval.admin.policies') }}" class="{{ request()->routeIs('approval.admin.policies*') ? 'active' : '' }}">Policies</a>
            <a href="{{ route('approval.admin.delegations') }}" class="{{ request()->routeIs('approval.admin.delegations') ? 'active' : '' }}">Delegations</a>
            <a href="{{ route('approval.admin.hash-field-configs') }}" class="{{ request()->routeIs('approval.admin.hash-field-configs') ? 'active' : '' }}">Hash Fields</a>
            <a href="{{ route('approval.admin.escalations') }}" class="{{ request()->routeIs('approval.admin.escalations') ? 'active' : '' }}">Escalations</a>
            <a href="{{ route('approval.admin.requests') }}" class="{{ request()->routeIs('approval.admin.requests') ? 'active' : '' }}">Requests</a>
            <a href="{{ url('/approval-test') }}" target="_blank">Test Forms</a>
        </nav>
        <main class="main">
            @yield('content')
        </main>
    </div>
    <script>
        window.APPROVAL_API_BASE = @json($approvalApiBase ?? url(config('approval.api_prefix', 'api/approval')));
    </script>
    @stack('scripts')
</body>
</html>
