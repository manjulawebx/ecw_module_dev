<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Approval Engine - Local Test</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: system-ui, sans-serif; max-width: 900px; margin: 0 auto; padding: 2rem; }
        h1 { margin-bottom: 0.5rem; }
        .subtitle { color: #666; margin-bottom: 2rem; }
        section { margin-bottom: 2.5rem; padding: 1.5rem; border: 1px solid #ddd; border-radius: 8px; }
        section h2 { margin-top: 0; }
        label { display: block; margin-bottom: 0.3rem; font-weight: 500; }
        input, select, textarea { padding: 0.5rem; margin-bottom: 1rem; width: 100%; max-width: 300px; }
        button { padding: 0.6rem 1.2rem; background: #2563eb; color: white; border: none; border-radius: 6px; cursor: pointer; }
        button:hover { background: #1d4ed8; }
        button.reject { background: #dc2626; }
        button.reject:hover { background: #b91c1c; }
        .message { padding: 0.75rem; margin: 1rem 0; border-radius: 6px; }
        .message.success { background: #dcfce7; color: #166534; }
        .message.error { background: #fee2e2; color: #991b1b; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.5rem; text-align: left; border-bottom: 1px solid #ddd; }
        .user-switcher { margin-bottom: 1.5rem; }
    </style>
</head>
<body>
    <h1>Central Approval Engine</h1>
    <p class="subtitle">Local test forms – use your own test data</p>

    <p style="font-size: 0.875rem; color: #666; margin-bottom: 1rem;">
        <strong>Database:</strong> {{ $dbDatabase ?? '—' }} ({{ $dbConnection ?? 'default' }})
        — Policies and requests use this connection. If you created a policy in Admin but it is not found here, ensure you are on the same DB (e.g. <code>ecw_laravel_dev</code>).
    </p>

    <div class="user-switcher">
        <label>Test as User ID:</label>
        <select id="userId">
            <option value="1">1 (Requester)</option>
            <option value="2">2 (Manager + Finance)</option>
            <option value="3">3 (Director)</option>
            <option value="4">4 (Production Manager)</option>
            <option value="5">5 (Sales Manager)</option>
        </select>
    </div>

    <section>
        <h2>1. Submit Approval Request (Invoice-style)</h2>
        <form id="submitForm">
            <label>Module</label>
            <input type="text" name="module" value="invoice" required>
            <label>Document Type</label>
            <input type="text" name="document_type" value="invoice" required>
            <label>Document ID</label>
            <input type="number" name="document_id" value="1001" required>
            <label>Amount</label>
            <input type="number" name="amount" value="5000" required>
            <label>Department Code</label>
            <input type="text" name="department_code" value="FIN">
            <label>Priority (optional; for policies that use it)</label>
            <input type="text" name="priority" value="" placeholder="e.g. HIGH">
            <button type="submit">Submit for Approval</button>
        <p style="font-size: 0.8rem; color: #666; margin-top: 0.5rem;">For <strong>jobcard</strong> (or any module/type): ensure an <strong>active</strong> policy exists in <a href="{{ url('approval-admin/policies') }}">Approval Admin</a> and that its conditions match the payload above (e.g. amount, department_code, priority).</p>
        </form>
        <div id="submitMessage"></div>
    </section>

    <section>
        <h2>1b. Submit Jobcard Approval (Custom Payload)</h2>
        <p style="font-size: 0.875rem; color: #666; margin-bottom: 1rem;">Test a policy that uses <code>jobcard_confirmed</code>, <code>jobcard_prod_status</code>, and <code>jobcard_payment</code>. Adjust values to match your policy conditions.</p>
        <form id="jobcardSubmitForm">
            <label>Module</label>
            <input type="text" name="module" value="jobcard" required>
            <label>Document Type</label>
            <input type="text" name="document_type" value="jobcard" required>
            <label>Document ID</label>
            <input type="number" name="document_id" value="2001" required>
            <label>jobcard_confirmed</label>
            <input type="text" name="jobcard_confirmed" value="1" placeholder="e.g. 1, 0, yes, no">
            <label>jobcard_prod_status</label>
            <input type="text" name="jobcard_prod_status" value="ready" placeholder="e.g. ready, pending, completed">
            <label>jobcard_payment</label>
            <input type="text" name="jobcard_payment" value="paid" placeholder="e.g. paid, unpaid, partial">
            <label>Extra payload (optional JSON object)</label>
            <textarea name="extra_payload" rows="2" placeholder='{"key": "value"}' style="max-width: 100%;"></textarea>
            <button type="submit">Submit Jobcard for Approval</button>
        </form>
        <div id="jobcardSubmitMessage"></div>
    </section>

    <section>
        <h2>2. My Pending Approvals</h2>
        <button type="button" id="loadPending">Load My Pending</button>
        <div id="pendingList"></div>
    </section>

    <section>
        <h2>3. All Requests (filter)</h2>
        <label>Status</label>
        <select id="filterStatus">
            <option value="">All</option>
            <option value="PENDING">PENDING</option>
            <option value="APPROVED">APPROVED</option>
            <option value="REJECTED">REJECTED</option>
        </select>
        <button type="button" id="loadAll">Load Requests</button>
        <div id="allList"></div>
    </section>

    <script>
        const baseUrl = '{{ url("/api/approval") }}';

        function getUserId() {
            return document.getElementById('userId').value;
        }

        function showMessage(elId, text, isError = false) {
            const el = document.getElementById(elId);
            el.className = 'message ' + (isError ? 'error' : 'success');
            el.textContent = text;
            el.style.display = 'block';
        }

        document.getElementById('submitForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const form = e.target;
            const pl = {
                amount: parseFloat(form.amount.value) || 0,
                department_code: form.department_code.value || '',
            };
            if (form.priority && form.priority.value) pl.priority = form.priority.value.trim();
            const payload = {
                module: form.module.value.trim(),
                document_type: form.document_type.value.trim(),
                document_id: parseInt(form.document_id.value),
                payload: pl,
                requested_by: parseInt(getUserId()),
            };

            try {
                const res = await fetch(`${baseUrl}/requests`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify(payload),
                });
                const data = await res.json();
                if (res.ok) {
                    showMessage('submitMessage', `Request #${data.data.id} created. Policy: ${data.data.policy?.name || 'N/A'}`);
                } else {
                    showMessage('submitMessage', data.message || 'Error', true);
                }
            } catch (err) {
                showMessage('submitMessage', err.message || 'Request failed', true);
            }
        });

        document.getElementById('jobcardSubmitForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const form = e.target;
            const pl = {
                jobcard_confirmed: form.jobcard_confirmed.value.trim(),
                jobcard_prod_status: form.jobcard_prod_status.value.trim(),
                jobcard_payment: form.jobcard_payment.value.trim(),
            };
            const extraRaw = (form.extra_payload && form.extra_payload.value) ? form.extra_payload.value.trim() : '';
            if (extraRaw) {
                try {
                    Object.assign(pl, JSON.parse(extraRaw));
                } catch (err) {
                    showMessage('jobcardSubmitMessage', 'Invalid extra payload JSON: ' + err.message, true);
                    return;
                }
            }
            const payload = {
                module: form.module.value.trim(),
                document_type: form.document_type.value.trim(),
                document_id: parseInt(form.document_id.value),
                payload: pl,
                requested_by: parseInt(getUserId()),
            };

            try {
                const res = await fetch(`${baseUrl}/requests`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify(payload),
                });
                const data = await res.json();
                if (res.ok) {
                    showMessage('jobcardSubmitMessage', `Request #${data.data.id} created. Policy: ${data.data.policy?.name || 'N/A'}`);
                } else {
                    showMessage('jobcardSubmitMessage', data.message || 'Error', true);
                }
            } catch (err) {
                showMessage('jobcardSubmitMessage', err.message || 'Request failed', true);
            }
        });

        document.getElementById('loadPending').addEventListener('click', async () => {
            const list = document.getElementById('pendingList');
            list.innerHTML = 'Loading...';
            try {
                const res = await fetch(`${baseUrl}/requests?approver_user_id=${getUserId()}`, {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json();
                if (!res.ok) {
                    list.innerHTML = '<span class="message error">' + (data.message || 'Error') + '</span>';
                    return;
                }
                const requests = data.data || [];
                if (requests.length === 0) {
                    list.innerHTML = '<p>No pending approvals for you.</p>';
                    return;
                }
                let html = '<table><tr><th>ID</th><th>Document</th><th>Step</th><th>Actions</th></tr>';
                requests.forEach(r => {
                    const step = (r.request_steps || []).find(s => s.step_order === r.current_step_order);
                    html += `<tr>
                        <td>${r.id}</td>
                        <td>${r.module}/${r.document_type} #${r.document_id}</td>
                        <td>${step?.step_name || r.current_step_order}</td>
                        <td>
                            <button class="approve-btn" data-id="${r.id}">Approve</button>
                            <button class="reject-btn reject" data-id="${r.id}">Reject</button>
                        </td>
                    </tr>`;
                });
                html += '</table>';
                list.innerHTML = html;
                list.querySelectorAll('.approve-btn').forEach(btn => {
                    btn.addEventListener('click', () => doApprove(btn.dataset.id, true));
                });
                list.querySelectorAll('.reject-btn').forEach(btn => {
                    btn.addEventListener('click', () => doApprove(btn.dataset.id, false));
                });
            } catch (err) {
                list.innerHTML = '<span class="message error">' + err.message + '</span>';
            }
        });

        async function doApprove(id, approve) {
            const action = approve ? 'approve' : 'reject';
            try {
                const res = await fetch(`${baseUrl}/requests/${id}/${action}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ user_id: parseInt(getUserId()) }),
                });
                const data = await res.json();
                if (res.ok) {
                    document.getElementById('loadPending').click();
                } else {
                    alert(data.message || 'Action failed');
                }
            } catch (err) {
                alert(err.message || 'Request failed');
            }
        }

        document.getElementById('loadAll').addEventListener('click', async () => {
            const list = document.getElementById('allList');
            list.innerHTML = 'Loading...';
            const status = document.getElementById('filterStatus').value;
            let url = `${baseUrl}/requests`;
            if (status) url += `?status=${status}`;
            try {
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                if (!res.ok) {
                    list.innerHTML = '<span class="message error">' + (data.message || 'Error') + '</span>';
                    return;
                }
                const requests = data.data || [];
                if (requests.length === 0) {
                    list.innerHTML = '<p>No requests found.</p>';
                    return;
                }
                let html = '<table><tr><th>ID</th><th>Document</th><th>Status</th><th>Version</th><th>Requested</th></tr>';
                requests.forEach(r => {
                    html += `<tr>
                        <td>${r.id}</td>
                        <td>${r.module}/${r.document_type} #${r.document_id}</td>
                        <td>${r.status}</td>
                        <td>${r.version}</td>
                        <td>${r.requested_at || '-'}</td>
                    </tr>`;
                });
                html += '</table>';
                list.innerHTML = html;
            } catch (err) {
                list.innerHTML = '<span class="message error">' + err.message + '</span>';
            }
        });
    </script>
</body>
</html>
