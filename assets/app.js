// assets/app.js (enhanced)
document.addEventListener('DOMContentLoaded', () => {
  // Tabs
  document.querySelectorAll('.sidebar .tab').forEach(tab => {
    tab.addEventListener('click', () => {
      document.querySelectorAll('.sidebar .tab').forEach(t=>t.classList.remove('active'));
      document.querySelectorAll('.tab-content').forEach(c=>c.classList.remove('active'));
      tab.classList.add('active');
      document.getElementById(tab.dataset.tab).classList.add('active');
    });
  });

  // Modal controls for customer
  const modal = document.getElementById('customerModal');
  const btnAdd = document.getElementById('btnAddCustomer');
  const cancel = document.getElementById('cancelModal');
  const form = document.getElementById('customerForm');

  if (btnAdd) btnAdd.addEventListener('click', ()=> openModal());
  if (cancel) cancel.addEventListener('click', ()=> closeModal());
  if (modal) modal.addEventListener('click', (e)=> { if (e.target === modal) closeModal(); });

  function openModal(data = null) {
    document.getElementById('modalTitle').innerText = data ? 'Edit Customer' : 'Add Customer';
    document.getElementById('cust_id').value = data ? data.id : '';
    document.getElementById('full_name').value = data ? data.full_name : '';
    document.getElementById('cust_email').value = data ? data.email : '';
    document.getElementById('cust_address').value = data ? data.address : '';
    document.getElementById('cust_contact').value = data ? data.contact : '';
    document.getElementById('cust_meter').value = data ? data.meter_number : '';
    modal.classList.add('active');
  }
  function closeModal() {
    modal.classList.remove('active');
    form.reset();
  }

  // Search & Pagination for customers
  let custPage = 1, custPer = 10, custQ = '';

  const btnSearch = document.getElementById('btnSearch');
  if (btnSearch) btnSearch.addEventListener('click', () => {
    custQ = document.getElementById('searchInput').value.trim();
    custPage = 1;
    loadCustomers();
  });
  const prev = document.getElementById('prevPage');
  const next = document.getElementById('nextPage');
  if (prev) prev.addEventListener('click', () => { if (custPage > 1) { custPage--; loadCustomers(); }});
  if (next) next.addEventListener('click', () => { custPage++; loadCustomers(); });

  // Save form (add/edit)
  if (form) form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(form);
    const id = formData.get('id') || '';
    const action = id ? 'edit' : 'add';
    formData.append('action', action);

    const res = await fetch('api_customers.php', {
      method: 'POST',
      body: formData
    });
    const json = await res.json();
    if (json.success) {
      closeModal();
      loadCustomers();
    } else {
      if (json.errors) alert(json.errors.join("\n"));
      else alert(json.message || 'Error');
    }
  });

  // Load customers list
  async function loadCustomers(){
    const res = await fetch(`api_customers.php?action=list&page=${custPage}&per_page=${custPer}&q=${encodeURIComponent(custQ)}`);
    const json = await res.json();
    const tbody = document.querySelector('#customersTable tbody');
    if (!tbody) return;
    tbody.innerHTML = '';
    if (!json.success) { tbody.innerHTML = '<tr><td colspan="7">Error loading customers</td></tr>'; return; }
    const rows = json.data;
    if (rows.length === 0) {
      tbody.innerHTML = '<tr><td colspan="7">No customers yet</td></tr>';
    } else {
      rows.forEach(r => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td>${r.id}</td>
          <td>${escapeHtml(r.full_name)}</td>
          <td>${escapeHtml(r.email ?? '')}</td>
          <td>${escapeHtml(r.address ?? '')}</td>
          <td>${escapeHtml(r.contact ?? '')}</td>
          <td>${escapeHtml(r.meter_number ?? '')}</td>
          <td>
            <button class="btn small" data-action="edit" data-id="${r.id}">Edit</button>
            <button class="btn small" data-action="delete" data-id="${r.id}">Delete</button>
          </td>
        `;
        tbody.appendChild(tr);
      });
    }

    if (json.meta) {
      const meta = json.meta;
      const pageInfo = document.getElementById('pageInfo');
      if (pageInfo) pageInfo.innerText = `Page ${meta.page}  —  Total: ${meta.total}`;
      custPage = meta.page;
    }

    // bind edit/delete
    tbody.querySelectorAll('button').forEach(btn => {
      btn.addEventListener('click', async (e) => {
        const id = btn.dataset.id;
        if (btn.dataset.action === 'delete') {
          if (!confirm('Delete this customer?')) return;
          const fd = new FormData();
          fd.append('action','delete');
          fd.append('id', id);
          const r = await fetch('api_customers.php', { method:'POST', body: fd });
          const j = await r.json();
          if (j.success) loadCustomers();
          else alert(j.message || 'Error deleting');
          return;
        }

        const res = await fetch('api_customers.php?action=get&id=' + id);
        const j = await res.json();
        if (j.success) openModal(j.data);
        else alert('Error fetching');
      });
    });
  }

  // admins management
  const adminsTableBody = document.querySelector('#adminsTable tbody');
  const btnAddAdmin = document.getElementById('btnAddAdmin');
  if (btnAddAdmin) btnAddAdmin.addEventListener('click', async () => {
    const name = prompt('Name');
    const email = prompt('Email');
    const password = prompt('Password');
    const role = prompt('Role (superadmin/admin/viewer)', 'admin');
    if (!name||!email||!password) return alert('Required');
    const fd = new FormData();
    fd.append('action','create');
    fd.append('name', name);
    fd.append('email', email);
    fd.append('password', password);
    fd.append('role', role);
    const res = await fetch('api_admins.php', { method:'POST', body: fd });
    const j = await res.json();
    if (j.success) { alert('Admin created'); loadAdmins(); }
    else alert(j.message || 'Error');
  });

  async function loadAdmins(){
    const res = await fetch('api_admins.php?action=list');
    const j = await res.json();
    if (!adminsTableBody) return;
    adminsTableBody.innerHTML = '';
    if (!j.success) { adminsTableBody.innerHTML = '<tr><td colspan="5">Error loading admins</td></tr>'; return; }
    j.data.forEach(a => {
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>${a.id}</td>
        <td>${escapeHtml(a.name)}</td>
        <td>${escapeHtml(a.email)}</td>
        <td>${escapeHtml(a.role)}</td>
        <td>
          <button class="btn small" data-action="edit" data-id="${a.id}">Edit</button>
          <button class="btn small" data-action="delete" data-id="${a.id}">Delete</button>
        </td>
      `;
      adminsTableBody.appendChild(tr);
    });

    adminsTableBody.querySelectorAll('button').forEach(btn => {
      btn.addEventListener('click', async () => {
        const id = btn.dataset.id;
        if (btn.dataset.action === 'delete') {
          if (!confirm('Delete this admin?')) return;
          const fd = new FormData();
          fd.append('action','delete');
          fd.append('id', id);
          const r = await fetch('api_admins.php', { method:'POST', body: fd });
          const j = await r.json();
          if (j.success) loadAdmins();
          else alert(j.message || 'Error deleting: ' + (j.message||''));
          return;
        }

        const name = prompt('Name (leave blank to keep)', '');
        const role = prompt('Role (superadmin/admin/viewer)', 'admin');
        if (name === null && role === null) return;
        const fd = new FormData();
        fd.append('action','update');
        fd.append('id', id);
        fd.append('name', name);
        fd.append('role', role);
        const r = await fetch('api_admins.php', { method:'POST', body: fd });
        const j = await r.json();
        if (j.success) loadAdmins();
        else alert(j.message || 'Error updating');
      });
    });
  }

  // Audit logs
  let logsPage = 1, logsPer = 20;
  const logsPrev = document.getElementById('logsPrev');
  const logsNext = document.getElementById('logsNext');
  if (logsPrev) logsPrev.addEventListener('click', () => { if (logsPage>1){ logsPage--; loadLogs(); }});
  if (logsNext) logsNext.addEventListener('click', () => { logsPage++; loadLogs(); });

  async function loadLogs(){
    const res = await fetch(`api_admins.php?action=logs&page=${logsPage}&per_page=${logsPer}`);
    const j = await res.json();
    const tbody = document.querySelector('#logsTable tbody');
    if (!tbody) return;
    tbody.innerHTML = '';
    if (!j.success) { tbody.innerHTML = '<tr><td colspan="7">Error loading logs</td></tr>'; return; }
    j.data.forEach(l => {
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>${l.id}</td>
        <td>${l.created_at}</td>
        <td>${escapeHtml(l.admin_name || l.admin_email || 'system')}</td>
        <td>${escapeHtml(l.action)}</td>
        <td>${escapeHtml(l.table_name || '')}</td>
        <td>${escapeHtml(l.record_id || '')}</td>
        <td>${escapeHtml(l.details || '')}</td>
      `;
      tbody.appendChild(tr);
    });
    if (j.meta) {
      const el = document.getElementById('logsPageInfo');
      if (el) el.innerText = `Page ${j.meta.page} — Total: ${j.meta.total}`;
    }
  }

  // small helper: escape HTML
  function escapeHtml(str){
    if (str === null || str === undefined) return '';
    str = String(str);
    return str.replace(/[&<>"'`=\/]/g, function(s){ return ({
      '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;','/':'&#x2F;','`':'&#x60;','=':'&#x3D;'
    })[s];});
  }

  // initial load
  loadCustomers();
  loadAdmins();
  loadLogs();
});
