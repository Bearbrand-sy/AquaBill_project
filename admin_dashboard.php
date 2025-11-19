<?php
// admin_dashboard.php
require 'config.php';

if (!isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit;
}
$admin = $_SESSION['admin'];
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Admin Dashboard — AquaBill</title>
  <link rel="stylesheet" href="assets/style.css">
  <meta name="viewport" content="width=device-width,initial-scale=1">
</head>
<body class="dashboard-page">
  <header class="topbar">
    <div class="topbar-left">
      <img src="images/water-drop.png" alt="AquaBill" style="height:36px;">
      <span class="brand-name">AquaBill</span>
    </div>
    <div class="topbar-right">
      <span class="admin-name">Welcome, <?php echo htmlspecialchars($admin['name']); ?>!</span>
      <a href="logout.php" class="btn small">Sign Out</a>
    </div>
  </header>

  <div class="container">
    <aside class="sidebar">
      <nav>
        <ul>
          <li class="tab active" data-tab="dashboard">Dashboard</li>
          <li class="tab" data-tab="profile">Profile</li>
          <li class="tab" data-tab="service">Service / Feedback</li>
          <li class="tab" data-tab="admins">Admins</li>
          <li class="tab" data-tab="audit">Audit Logs</li>
        </ul>
      </nav>
    </aside>

    <main class="content">
      <!-- Dashboard: customers + search + pagination -->
      <section id="dashboard" class="tab-content active">
        <h2>Dashboard</h2>
        <p>Here's your water billing information</p>

        <div class="card">
          <div class="card-header">
            <h3>Customers</h3>
            <div style="display:flex;gap:8px;align-items:center">
              <input id="searchInput" placeholder="Search name, email, meter..." style="padding:8px;border-radius:8px;border:1px solid #e6eef4">
              <button id="btnSearch" class="btn">Search</button>
              <button id="btnAddCustomer" class="btn">Add Customer</button>
            </div>
          </div>
          <div class="card-body">
            <table id="customersTable">
              <thead>
                <tr>
                  <th>ID</th><th>Name</th><th>Email</th><th>Address</th><th>Contact</th><th>Meter</th><th>Actions</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>

            <div id="pagination" style="margin-top:12px;display:flex;gap:8px;align-items:center">
              <button id="prevPage" class="btn small">Prev</button>
              <span id="pageInfo">Page 1</span>
              <button id="nextPage" class="btn small">Next</button>
            </div>
          </div>
        </div>
      </section>

      <!-- Profile -->
      <section id="profile" class="tab-content">
        <h2>Profile</h2>
        <div class="card">
          <p><strong>Name:</strong> <?php echo htmlspecialchars($admin['name']); ?></p>
          <p><strong>Email:</strong> <?php echo htmlspecialchars($admin['email']); ?></p>
          <p><strong>Role:</strong> <?php echo htmlspecialchars($admin['role']); ?></p>
        </div>
      </section>

      <!-- Service / Feedback -->
      <section id="service" class="tab-content">
        <h2>Service / Feedback</h2>
        <div class="card" id="serviceList">
          <p>Service requests will appear here (coming from the database).</p>
        </div>
      </section>

      <!-- Admins management -->
      <section id="admins" class="tab-content">
        <h2>Admins</h2>
        <div class="card">
          <div class="card-header">
            <h3>Admin Accounts</h3>
            <button id="btnAddAdmin" class="btn">Add Admin</button>
          </div>
          <div class="card-body">
            <table id="adminsTable">
              <thead>
                <tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Actions</th></tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- Audit logs -->
      <section id="audit" class="tab-content">
        <h2>Audit Logs</h2>
        <div class="card">
          <div class="card-body">
            <table id="logsTable">
              <thead>
                <tr><th>ID</th><th>Time</th><th>Admin</th><th>Action</th><th>Table</th><th>Record</th><th>Details</th></tr>
              </thead>
              <tbody></tbody>
            </table>

            <div id="logsPagination" style="margin-top:8px;display:flex;gap:8px;align-items:center">
              <button id="logsPrev" class="btn small">Prev</button>
              <span id="logsPageInfo">Page 1</span>
              <button id="logsNext" class="btn small">Next</button>
            </div>
          </div>
        </div>
      </section>
    </main>
  </div>

  <!-- Add / Edit Customer Modal -->
  <div id="customerModal" class="modal">
    <div class="modal-content">
      <h3 id="modalTitle">Add Customer</h3>
      <form id="customerForm">
        <input type="hidden" name="id" id="cust_id">
        <label>Full Name
          <input type="text" name="full_name" id="full_name" required>
        </label>
        <label>Email
          <input type="email" name="email" id="cust_email">
        </label>
        <label>Address
          <input type="text" name="address" id="cust_address">
        </label>
        <label>Contact
          <input type="text" name="contact" id="cust_contact">
        </label>
        <label>Meter Number
          <input type="text" name="meter_number" id="cust_meter">
        </label>

        <div class="modal-actions">
          <button type="button" id="cancelModal" class="btn">Cancel</button>
          <button type="submit" class="btn primary" id="saveCustomer">Save</button>
        </div>
      </form>
    </div>
  </div>

  <script src="assets/app.js"></script>
</body>
</html>
