@extends('approval-admin.layout')

@section('title', $policyId ? 'Edit policy' : 'New policy')

@section('content')
    <h1>{{ $policyId ? 'Edit policy' : 'New policy' }}</h1>
    <div id="alert"></div>

    <div class="card">
        <h2 style="margin-top: 0; font-size: 1.1rem;">Policy</h2>
        <form id="policy-form">
            <input type="hidden" id="policy-id" value="{{ $policyId ?? '' }}">
            <div class="form-row">
                <label>Policy code</label>
                <input type="text" id="policy_code" required maxlength="64" placeholder="e.g. INVOICE_STD">
            </div>
            <div class="form-row">
                <label>Module</label>
                <input type="text" id="module" required maxlength="50" placeholder="e.g. invoice">
            </div>
            <div class="form-row">
                <label>Document type</label>
                <input type="text" id="document_type" required maxlength="50" placeholder="e.g. invoice">
            </div>
            <div class="form-row">
                <label>Name</label>
                <input type="text" id="name" required maxlength="120" placeholder="Display name">
            </div>
            <div class="form-row">
                <label>Description</label>
                <textarea id="description" rows="2" placeholder="Optional"></textarea>
            </div>
            <div class="form-row">
                <label><input type="checkbox" id="is_active" checked> Active</label>
            </div>
            <button type="submit" class="btn btn-primary">Save policy</button>
            <a href="{{ route('approval.admin.policies') }}" class="btn btn-secondary">Cancel</a>
        </form>
    </div>

    @if($policyId)
    <div class="card">
        <h2 style="margin-top: 0; font-size: 1.1rem;">Conditions</h2>
        <p style="color: var(--muted); font-size: 0.875rem;">When these conditions match the document payload, this policy applies (evaluated by priority).</p>
        <table>
            <thead><tr><th>Field</th><th>Operator</th><th>Value from</th><th>Value to</th><th>Priority</th><th></th></tr></thead>
            <tbody id="conditions-tbody"></tbody>
        </table>
        <button type="button" class="btn btn-secondary btn-sm" id="add-condition">Add condition</button>
    </div>

    <div class="card">
        <h2 style="margin-top: 0; font-size: 1.1rem;">Steps</h2>
        <p style="color: var(--muted); font-size: 0.875rem;">Approval steps (order 1, 2, …). Each step can have multiple approver targets (ROLE, USER, DEPARTMENT).</p>
        <div id="steps-container"></div>
        <button type="button" class="btn btn-secondary btn-sm" id="add-step">Add step</button>
    </div>
    @endif
@endsection

@push('scripts')
<script>
(function() {
    const base = window.APPROVAL_API_BASE;
    const policyId = document.getElementById('policy-id').value;
    const isNew = !policyId || policyId === 'new';

    const alertEl = document.getElementById('alert');
    function showAlert(msg, isError) {
        alertEl.innerHTML = '<div class="alert ' + (isError ? 'alert-error' : 'alert-success') + '">' + msg + '</div>';
        setTimeout(function() { alertEl.innerHTML = ''; }, 4000);
    }

    const operators = ['=', '!=', '>', '>=', '<', '<=', 'IN', 'BETWEEN'];
    const logicTypes = ['ALL', 'ANY'];
    const targetTypes = ['ROLE', 'USER', 'DEPARTMENT'];

    // ——— Policy form ———
    document.getElementById('policy-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const payload = {
            policy_code: document.getElementById('policy_code').value.trim(),
            module: document.getElementById('module').value.trim(),
            document_type: document.getElementById('document_type').value.trim(),
            name: document.getElementById('name').value.trim(),
            description: document.getElementById('description').value.trim() || null,
            is_active: document.getElementById('is_active').checked
        };
        const method = isNew ? 'POST' : 'PUT';
        const url = isNew ? base + '/policies' : base + '/policies/' + policyId;
        fetch(url, {
            method,
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(payload)
        })
        .then(r => r.json())
        .then(data => {
            if (data.data && data.data.id && isNew) {
                showAlert('Policy created');
                window.location.href = '{{ url("approval-admin/policies") }}/' + data.data.id + '/edit';
            } else {
                showAlert('Policy saved');
            }
        })
        .catch(e => showAlert(e.message || 'Error', true));
    });

    if (!isNew) {
        // Load policy
        fetch(base + '/policies/' + policyId).then(r => r.json()).then(data => {
            const p = data.data;
            if (!p) return;
            document.getElementById('policy_code').value = p.policy_code || '';
            document.getElementById('module').value = p.module || '';
            document.getElementById('document_type').value = p.document_type || '';
            document.getElementById('name').value = p.name || '';
            document.getElementById('description').value = p.description || '';
            document.getElementById('is_active').checked = p.is_active !== false;
            renderConditions(p.conditions || []);
            renderSteps(p.steps || []);
        }).catch(e => { alertEl.innerHTML = '<div class="alert alert-error">Failed to load policy: ' + e.message + '</div>'; });

        function renderConditions(conditions) {
            const tbody = document.getElementById('conditions-tbody');
            tbody.innerHTML = conditions.map(c => `
                <tr data-id="${c.id}">
                    <td><input type="text" class="cond-field" value="${c.field_name || ''}" placeholder="field_name" style="max-width:120px"></td>
                    <td>
                        <select class="cond-operator">${operators.map(o => '<option value="' + o + '"' + (c.operator === o ? ' selected' : '') + '>' + o + '</option>').join('')}</select>
                    </td>
                    <td><input type="text" class="cond-value_from" value="${c.value_from || ''}" style="max-width:100px"></td>
                    <td><input type="text" class="cond-value_to" value="${c.value_to || ''}" style="max-width:100px"></td>
                    <td><input type="number" class="cond-priority" value="${c.priority ?? 100}" style="max-width:60px"></td>
                    <td>
                        <button type="button" class="btn btn-secondary btn-sm save-cond">Save</button>
                        <button type="button" class="btn btn-danger btn-sm del-cond">Delete</button>
                    </td>
                </tr>
            `).join('');
            tbody.querySelectorAll('.save-cond').forEach(btn => {
                btn.addEventListener('click', function() {
                    const row = this.closest('tr');
                    const id = row.dataset.id;
                    const payload = {
                        field_name: row.querySelector('.cond-field').value,
                        operator: row.querySelector('.cond-operator').value,
                        value_from: row.querySelector('.cond-value_from').value,
                        value_to: row.querySelector('.cond-value_to').value || null,
                        priority: parseInt(row.querySelector('.cond-priority').value, 10) || 100
                    };
                    if (id) {
                        fetch(base + '/policy-conditions/' + id, { method: 'PUT', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' }, body: JSON.stringify(payload) })
                            .then(r => r.json()).then(() => showAlert('Condition updated')).catch(e => showAlert(e.message, true));
                    } else {
                        payload.policy_id = parseInt(policyId, 10);
                        fetch(base + '/policy-conditions', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' }, body: JSON.stringify(payload) })
                            .then(r => r.json()).then(d => { row.dataset.id = d.data.id; showAlert('Condition added'); }).catch(e => showAlert(e.message, true));
                    }
                });
            });
            tbody.querySelectorAll('.del-cond').forEach(btn => {
                btn.addEventListener('click', function() {
                    const row = this.closest('tr');
                    const id = row.dataset.id;
                    if (!id) { row.remove(); return; }
                    if (!confirm('Delete this condition?')) return;
                    fetch(base + '/policy-conditions/' + id, { method: 'DELETE', headers: { 'Accept': 'application/json' } })
                        .then(() => { row.remove(); showAlert('Condition deleted'); }).catch(e => showAlert(e.message, true));
                });
            });
        }

        document.getElementById('add-condition').addEventListener('click', function() {
            const tbody = document.getElementById('conditions-tbody');
            const tr = document.createElement('tr');
            tr.dataset.id = '';
            tr.innerHTML = `
                <td><input type="text" class="cond-field" placeholder="amount" style="max-width:120px"></td>
                <td><select class="cond-operator">${operators.map(o => '<option value="' + o + '">' + o + '</option>').join('')}</select></td>
                <td><input type="text" class="cond-value_from" style="max-width:100px"></td>
                <td><input type="text" class="cond-value_to" style="max-width:100px"></td>
                <td><input type="number" class="cond-priority" value="100" style="max-width:60px"></td>
                <td><button type="button" class="btn btn-secondary btn-sm save-cond">Save</button><button type="button" class="btn btn-danger btn-sm del-cond">Delete</button></td>
            `;
            tbody.appendChild(tr);
            tr.querySelector('.save-cond').addEventListener('click', function() {
                const payload = {
                    policy_id: parseInt(policyId, 10),
                    field_name: tr.querySelector('.cond-field').value,
                    operator: tr.querySelector('.cond-operator').value,
                    value_from: tr.querySelector('.cond-value_from').value,
                    value_to: tr.querySelector('.cond-value_to').value || null,
                    priority: parseInt(tr.querySelector('.cond-priority').value, 10) || 100
                };
                fetch(base + '/policy-conditions', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' }, body: JSON.stringify(payload) })
                    .then(r => r.json()).then(d => { tr.dataset.id = d.data.id; showAlert('Condition added'); }).catch(e => showAlert(e.message, true));
            });
            tr.querySelector('.del-cond').addEventListener('click', function() { tr.remove(); });
        });
    }

    const escalationTargetTypes = ['NONE', 'ROLE', 'POLICY'];

    function renderSteps(steps) {
        const container = document.getElementById('steps-container');
        container.innerHTML = steps.map(s => {
            const targets = (s.targets || []).map(t => `<span class="badge badge-active">${t.target_type}: ${t.target_code}</span>`).join(' ') || '(none)';
            const logicOpts = logicTypes.map(lt => '<option value="' + lt + '"' + (s.logic_type === lt ? ' selected' : '') + '>' + lt + '</option>').join('');
            const escTypeOpts = escalationTargetTypes.map(et => '<option value="' + et + '"' + ((s.escalation_target_type || 'NONE') === et ? ' selected' : '') + '>' + et + '</option>').join('');

            // SLA display info
            let slaInfo = '';
            if (s.sla_hours) {
                slaInfo += `<span class="badge badge-inactive" style="margin-left:0.25rem;">SLA: ${s.sla_hours}h</span>`;
            }
            if (s.escalation_target_type && s.escalation_target_type !== 'NONE') {
                const escLabel = s.escalation_after_hours ? `after ${s.escalation_after_hours}h` : 'on breach';
                slaInfo += `<span class="badge badge-inactive" style="margin-left:0.25rem;">Escalate ${escLabel} &rarr; ${s.escalation_target_type}: ${s.escalation_target_code || '?'}</span>`;
            }

            return `
                <div class="card" data-step-id="${s.id}" style="margin-bottom:1rem;">
                    <div class="step-display" data-id="${s.id}">
                        <strong>Step ${s.step_order}: ${s.step_name}</strong>
                        <span class="badge ${s.logic_type === 'ALL' ? 'badge-active' : 'badge-inactive'}">${s.logic_type}</span>
                        ${targets}${slaInfo}
                        <br style="margin-bottom:0.5rem;">
                        <button type="button" class="btn btn-secondary btn-sm edit-step" data-id="${s.id}">Edit</button>
                        <button type="button" class="btn btn-danger btn-sm del-step" data-id="${s.id}">Delete step</button>
                    </div>
                    <div class="step-edit-form" data-id="${s.id}" style="display:none; margin-bottom:0.75rem;">
                        <div style="display:flex; gap:0.75rem; flex-wrap:wrap; align-items:flex-end; margin-bottom:0.75rem;">
                            <div>
                                <label style="margin-bottom:0.2rem;">Step order</label>
                                <input type="number" class="step-order-input" value="${s.step_order}" min="1" style="max-width:70px;">
                            </div>
                            <div>
                                <label style="margin-bottom:0.2rem;">Step name</label>
                                <input type="text" class="step-name-input" value="${s.step_name}" maxlength="120" style="max-width:200px;">
                            </div>
                            <div>
                                <label style="margin-bottom:0.2rem;">Logic type</label>
                                <select class="step-logic-input" style="max-width:100px;">${logicOpts}</select>
                            </div>
                        </div>
                        <div style="display:flex; gap:0.75rem; flex-wrap:wrap; align-items:flex-end; margin-bottom:0.75rem; padding-top:0.5rem; border-top:1px solid var(--border);">
                            <div>
                                <label style="margin-bottom:0.2rem;">SLA hours</label>
                                <input type="number" class="step-sla-input" value="${s.sla_hours ?? ''}" min="0" placeholder="e.g. 24" style="max-width:90px;">
                            </div>
                            <div>
                                <label style="margin-bottom:0.2rem;">Escalate after (hours)</label>
                                <input type="number" class="step-esc-hours-input" value="${s.escalation_after_hours ?? ''}" min="0" placeholder="e.g. 4" style="max-width:90px;">
                            </div>
                            <div>
                                <label style="margin-bottom:0.2rem;">Escalation target</label>
                                <select class="step-esc-type-input" style="max-width:120px;">${escTypeOpts}</select>
                            </div>
                            <div>
                                <label style="margin-bottom:0.2rem;">Target code</label>
                                <input type="text" class="step-esc-code-input" value="${s.escalation_target_code || ''}" maxlength="64" placeholder="e.g. DIRECTOR" style="max-width:160px;">
                            </div>
                        </div>
                        <button type="button" class="btn btn-primary btn-sm save-step" data-id="${s.id}">Save step</button>
                        <button type="button" class="btn btn-secondary btn-sm cancel-step-edit" data-id="${s.id}">Cancel</button>
                    </div>
                    <div class="step-targets" data-step-id="${s.id}" style="margin-top:0.75rem;"></div>
                </div>
            `;
        }).join('');

        // Edit button: toggle inline form
        container.querySelectorAll('.edit-step').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.dataset.id;
                container.querySelector('.step-display[data-id="' + id + '"]').style.display = 'none';
                container.querySelector('.step-edit-form[data-id="' + id + '"]').style.display = 'block';
            });
        });

        // Cancel edit
        container.querySelectorAll('.cancel-step-edit').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.dataset.id;
                container.querySelector('.step-edit-form[data-id="' + id + '"]').style.display = 'none';
                container.querySelector('.step-display[data-id="' + id + '"]').style.display = 'block';
            });
        });

        // Save step
        container.querySelectorAll('.save-step').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.dataset.id;
                const formEl = container.querySelector('.step-edit-form[data-id="' + id + '"]');
                const slaVal = formEl.querySelector('.step-sla-input').value.trim();
                const escHoursVal = formEl.querySelector('.step-esc-hours-input').value.trim();
                const escType = formEl.querySelector('.step-esc-type-input').value;
                const payload = {
                    step_order: parseInt(formEl.querySelector('.step-order-input').value, 10) || 1,
                    step_name: formEl.querySelector('.step-name-input').value.trim(),
                    logic_type: formEl.querySelector('.step-logic-input').value,
                    sla_hours: slaVal !== '' ? parseInt(slaVal, 10) : null,
                    escalation_after_hours: escHoursVal !== '' ? parseInt(escHoursVal, 10) : null,
                    escalation_target_type: escType || 'NONE',
                    escalation_target_code: escType !== 'NONE' ? (formEl.querySelector('.step-esc-code-input').value.trim() || null) : null,
                };
                if (!payload.step_name) { showAlert('Step name is required', true); return; }
                fetch(base + '/policy-steps/' + id, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify(payload)
                })
                .then(r => r.json().then(data => ({ ok: r.ok, data })))
                .then(({ ok, data }) => {
                    if (ok) {
                        showAlert('Step updated');
                        fetch(base + '/policies/' + policyId).then(r => r.json()).then(d => renderSteps(d.data.steps || []));
                    } else {
                        showAlert(data.message || 'Error updating step', true);
                    }
                })
                .catch(e => showAlert(e.message, true));
            });
        });

        // Delete step
        container.querySelectorAll('.del-step').forEach(btn => {
            btn.addEventListener('click', function() {
                if (!confirm('Delete this step?')) return;
                fetch(base + '/policy-steps/' + this.dataset.id, { method: 'DELETE', headers: { 'Accept': 'application/json' } })
                    .then(() => { showAlert('Step deleted'); fetch(base + '/policies/' + policyId).then(r => r.json()).then(d => renderSteps(d.data.steps || [])); })
                    .catch(e => showAlert(e.message, true));
            });
        });

        steps.forEach(s => renderStepTargets(s.id, s.targets || []));
    }

    function renderStepTargets(stepId, targets) {
        const el = document.querySelector('.step-targets[data-step-id="' + stepId + '"]');
        if (!el) return;
        el.innerHTML = '<table><thead><tr><th>Type</th><th>Code</th><th></th></tr></thead><tbody>' +
            (targets || []).map(t => `
                <tr data-id="${t.id}">
                    <td>${t.target_type}</td>
                    <td>${t.target_code}</td>
                    <td><button type="button" class="btn btn-danger btn-sm del-target" data-id="${t.id}">Delete</button></td>
                </tr>
            `).join('') + '</tbody></table>' +
            '<button type="button" class="btn btn-secondary btn-sm add-target" data-step-id="' + stepId + '">Add target</button>';
        el.querySelectorAll('.del-target').forEach(btn => {
            btn.addEventListener('click', function() {
                fetch(base + '/policy-step-targets/' + this.dataset.id, { method: 'DELETE', headers: { 'Accept': 'application/json' } })
                    .then(() => { showAlert('Target deleted'); fetch(base + '/policies/' + policyId).then(r => r.json()).then(d => { const step = (d.data.steps || []).find(st => st.id == stepId); renderStepTargets(stepId, step ? step.targets : []); }); });
            });
        });
        const addBtn = el.querySelector('.add-target');
        if (addBtn) addBtn.addEventListener('click', function() {
            const type = prompt('Target type (ROLE, USER, DEPARTMENT)', 'ROLE');
            const code = prompt('Target code (e.g. MANAGER or user id)', '');
            if (!type || !code) return;
            fetch(base + '/policy-step-targets', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' }, body: JSON.stringify({ step_id: parseInt(stepId, 10), target_type: type, target_code: code }) })
                .then(() => { showAlert('Target added'); fetch(base + '/policies/' + policyId).then(r => r.json()).then(d => { const step = (d.data.steps || []).find(st => st.id == stepId); renderStepTargets(stepId, step ? step.targets : []); }); })
                .catch(e => showAlert(e.message, true));
        });
    }

    document.getElementById('add-step').addEventListener('click', function() {
        const stepOrder = document.querySelectorAll('#steps-container .card').length + 1;
        const stepName = prompt('Step name', 'Step ' + stepOrder);
        if (!stepName) return;
        fetch(base + '/policy-steps', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ policy_id: parseInt(policyId, 10), step_order: stepOrder, step_name: stepName, logic_type: 'ALL' })
        })
        .then(r => r.json())
        .then(() => { showAlert('Step added'); fetch(base + '/policies/' + policyId).then(r => r.json()).then(d => renderSteps(d.data.steps || [])); })
        .catch(e => showAlert(e.message, true));
    });
})();
</script>
@endpush
