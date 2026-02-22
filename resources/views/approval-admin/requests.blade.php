@extends('approval-admin.layout')

@section('title', 'Requests')

@section('content')
    <h1>Approval requests</h1>
    <p style="color: var(--muted); margin-bottom: 1rem;">View approval requests (read-only). Filter by status.</p>
    <div style="margin-bottom: 1rem;">
        <label>Status</label>
        <select id="filter-status" style="max-width: 150px; display: inline-block; margin-right: 0.5rem;">
            <option value="">All</option>
            <option value="PENDING">PENDING</option>
            <option value="APPROVED">APPROVED</option>
            <option value="REJECTED">REJECTED</option>
            <option value="CANCELLED">CANCELLED</option>
        </select>
        <button type="button" class="btn btn-primary" id="btn-load">Load</button>
    </div>
    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Module / Type</th>
                    <th>Document ID</th>
                    <th>Policy</th>
                    <th>Status</th>
                    <th>Step</th>
                    <th>Version</th>
                    <th>Requested by</th>
                    <th>Requested at</th>
                </tr>
            </thead>
            <tbody id="requests-tbody">
                <tr><td colspan="9" class="empty">Click Load to fetch requests.</td></tr>
            </tbody>
        </table>
    </div>
@endsection

@push('scripts')
<script>
(function() {
    const base = window.APPROVAL_API_BASE;
    const tbody = document.getElementById('requests-tbody');

    document.getElementById('btn-load').addEventListener('click', function() {
        tbody.innerHTML = '<tr><td colspan="9" class="empty">Loading…</td></tr>';
        const status = document.getElementById('filter-status').value;
        let url = base + '/requests';
        if (status) url += '?status=' + encodeURIComponent(status);
        fetch(url).then(r => r.json()).then(data => {
            const list = data.data || [];
            if (list.length === 0) {
                tbody.innerHTML = '<tr><td colspan="9" class="empty">No requests found.</td></tr>';
                return;
            }
            tbody.innerHTML = list.map(r => `
                <tr>
                    <td>${r.id}</td>
                    <td>${r.module} / ${r.document_type}</td>
                    <td>${r.document_id}</td>
                    <td>${r.policy ? r.policy.name || r.policy_id : r.policy_id}</td>
                    <td><span class="badge badge-${r.status === 'PENDING' ? 'badge-active' : r.status === 'APPROVED' ? 'badge-active' : 'badge-inactive'}">${r.status}</span></td>
                    <td>${r.current_step_order}</td>
                    <td>${r.version}</td>
                    <td>${r.requested_by}</td>
                    <td>${r.requested_at ? new Date(r.requested_at).toLocaleString() : '–'}</td>
                </tr>
            `).join('');
        }).catch(e => { tbody.innerHTML = '<tr><td colspan="9" class="empty">Error: ' + e.message + '</td></tr>'; });
    });
})();
</script>
@endpush
