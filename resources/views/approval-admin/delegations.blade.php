@extends('approval-admin.layout')

@section('title', 'Delegations')

@section('content')
    <h1>Delegations</h1>
    <p style="color: var(--muted); margin-bottom: 1rem;">Define who can act as approver on behalf of another user (e.g. during leave).</p>
    <button type="button" class="btn btn-primary" id="btn-add">Add delegation</button>
    <div id="alert"></div>
    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>Delegator</th>
                    <th>Delegate</th>
                    <th>Role scope</th>
                    <th>Module scope</th>
                    <th>Start</th>
                    <th>End</th>
                    <th>Active</th>
                    <th></th>
                </tr>
            </thead>
            <tbody id="delegations-tbody">
                <tr><td colspan="8" class="empty">Loading…</td></tr>
            </tbody>
        </table>
    </div>

    <div class="card" id="form-card" style="display:none;">
        <h2 style="margin-top: 0; font-size: 1.1rem;">Add / Edit delegation</h2>
        <form id="delegation-form">
            <input type="hidden" id="delegation-id">
            <div class="form-row">
                <label>Delegator user ID</label>
                <input type="number" id="delegator_user_id" required min="1">
            </div>
            <div class="form-row">
                <label>Delegate user ID</label>
                <input type="number" id="delegate_user_id" required min="1">
            </div>
            <div class="form-row">
                <label>Role scope (optional)</label>
                <input type="text" id="role_scope_code" maxlength="64" placeholder="e.g. MANAGER">
            </div>
            <div class="form-row">
                <label>Module scope (optional)</label>
                <input type="text" id="module_scope" maxlength="50" placeholder="e.g. invoice">
            </div>
            <div class="form-row">
                <label>Start at</label>
                <input type="datetime-local" id="start_at" required>
            </div>
            <div class="form-row">
                <label>End at</label>
                <input type="datetime-local" id="end_at" required>
            </div>
            <div class="form-row">
                <label><input type="checkbox" id="is_active" checked> Active</label>
            </div>
            <button type="submit" class="btn btn-primary">Save</button>
            <button type="button" class="btn btn-secondary" id="btn-cancel">Cancel</button>
        </form>
    </div>
@endsection

@push('scripts')
<script>
(function() {
    const base = window.APPROVAL_API_BASE;
    const tbody = document.getElementById('delegations-tbody');
    const alertEl = document.getElementById('alert');
    const formCard = document.getElementById('form-card');
    const form = document.getElementById('delegation-form');

    function showAlert(msg, isError) {
        alertEl.innerHTML = '<div class="alert ' + (isError ? 'alert-error' : 'alert-success') + '">' + msg + '</div>';
        setTimeout(function() { alertEl.innerHTML = ''; }, 4000);
    }

    function load() {
        tbody.innerHTML = '<tr><td colspan="8" class="empty">Loading…</td></tr>';
        fetch(base + '/delegations').then(r => r.json()).then(data => {
            const list = data.data || [];
            if (list.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" class="empty">No delegations.</td></tr>';
                return;
            }
            tbody.innerHTML = list.map(d => `
                <tr>
                    <td>${d.delegator_user_id}</td>
                    <td>${d.delegate_user_id}</td>
                    <td>${d.role_scope_code || '–'}</td>
                    <td>${d.module_scope || '–'}</td>
                    <td>${d.start_at ? new Date(d.start_at).toLocaleString() : '–'}</td>
                    <td>${d.end_at ? new Date(d.end_at).toLocaleString() : '–'}</td>
                    <td><span class="badge ${d.is_active ? 'badge-active' : 'badge-inactive'}">${d.is_active ? 'Yes' : 'No'}</span></td>
                    <td>
                        <button type="button" class="btn btn-secondary btn-sm edit-dlg" data-id="${d.id}">Edit</button>
                        <button type="button" class="btn btn-danger btn-sm del-dlg" data-id="${d.id}">Deactivate</button>
                    </td>
                </tr>
            `).join('');
            tbody.querySelectorAll('.edit-dlg').forEach(btn => {
                btn.addEventListener('click', function() {
                    fetch(base + '/delegations/' + this.dataset.id).then(r => r.json()).then(data => {
                        const d = data.data;
                        document.getElementById('delegation-id').value = d.id;
                        document.getElementById('delegator_user_id').value = d.delegator_user_id;
                        document.getElementById('delegate_user_id').value = d.delegate_user_id;
                        document.getElementById('role_scope_code').value = d.role_scope_code || '';
                        document.getElementById('module_scope').value = d.module_scope || '';
                        document.getElementById('start_at').value = d.start_at ? d.start_at.slice(0, 16) : '';
                        document.getElementById('end_at').value = d.end_at ? d.end_at.slice(0, 16) : '';
                        document.getElementById('is_active').checked = d.is_active !== false;
                        formCard.style.display = 'block';
                    });
                });
            });
            tbody.querySelectorAll('.del-dlg').forEach(btn => {
                btn.addEventListener('click', function() {
                    if (!confirm('Deactivate this delegation?')) return;
                    fetch(base + '/delegations/' + this.dataset.id, { method: 'DELETE', headers: { 'Accept': 'application/json' } })
                        .then(() => { showAlert('Delegation deactivated'); load(); }).catch(e => showAlert(e.message, true));
                });
            });
        }).catch(e => { tbody.innerHTML = '<tr><td colspan="8" class="empty">Error: ' + e.message + '</td></tr>'; });
    }

    document.getElementById('btn-add').addEventListener('click', function() {
        document.getElementById('delegation-id').value = '';
        form.reset();
        document.getElementById('is_active').checked = true;
        const now = new Date();
        document.getElementById('start_at').value = now.toISOString().slice(0, 16);
        const end = new Date(now);
        end.setDate(end.getDate() + 7);
        document.getElementById('end_at').value = end.toISOString().slice(0, 16);
        formCard.style.display = 'block';
    });
    document.getElementById('btn-cancel').addEventListener('click', function() { formCard.style.display = 'none'; });

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        const id = document.getElementById('delegation-id').value;
        const payload = {
            delegator_user_id: parseInt(document.getElementById('delegator_user_id').value, 10),
            delegate_user_id: parseInt(document.getElementById('delegate_user_id').value, 10),
            role_scope_code: document.getElementById('role_scope_code').value.trim() || null,
            module_scope: document.getElementById('module_scope').value.trim() || null,
            start_at: document.getElementById('start_at').value,
            end_at: document.getElementById('end_at').value,
            is_active: document.getElementById('is_active').checked
        };
        const method = id ? 'PUT' : 'POST';
        const url = id ? base + '/delegations/' + id : base + '/delegations';
        if (id) payload.start_at = undefined; // PUT may not require
        fetch(url, { method, headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' }, body: JSON.stringify(payload) })
            .then(r => r.json())
            .then(() => { showAlert('Saved'); formCard.style.display = 'none'; load(); })
            .catch(e => showAlert(e.message || 'Error', true));
    });

    load();
})();
</script>
@endpush
