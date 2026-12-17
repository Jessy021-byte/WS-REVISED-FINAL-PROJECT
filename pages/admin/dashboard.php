<?php
require_once __DIR__ . '/../../includes/auth.php';
require_admin();

$pdo = db();

// Quick Stats
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalItems = $pdo->query("SELECT COUNT(*) FROM items")->fetchColumn();
$pendingTx  = $pdo->query("SELECT COUNT(*) FROM transactions WHERE status = 'requested'")->fetchColumn();

$pageTitle = 'Admin Dashboard · CrossRent';
require __DIR__ . '/../../includes/header.php';
?>

<div class="home-container" style="padding-bottom: 120px;">
  <div class="admin-page-header" style="margin-bottom: 20px;">
    <h2 style="font-size: 24px; font-weight: 700; margin: 0;">Dashboard Overview</h2>
    <a href="<?= url('pages/admin/export.php') ?>" class="info-card admin-export-link" style="margin: 0;">
      <i class="fa-solid fa-file-csv"></i> Download CSV Report
    </a>
  </div>
  
  <!-- Stats Row -->
  <div class="admin-stats-grid">
    <div class="info-card admin-stat-card">
      <h3 style="color: var(--primary);"><?= $totalUsers ?></h3>
      <p class="text-muted">Users</p>
    </div>
    
    <div class="info-card admin-stat-card">
      <h3 style="color: var(--dark);"><?= $totalItems ?></h3>
      <p class="text-muted">Items</p>
    </div>
    
    <div class="info-card admin-stat-card admin-stat-pending">
      <h3 style="color: #E65100;"><?= $pendingTx ?></h3>
      <p class="text-muted">Pending</p>
    </div>
  </div>

  <h3 class="admin-section-title">Management</h3>
  
  <!-- Menu List -->
  <div class="admin-menu-list">
    <a href="<?= url('pages/admin/items.php') ?>" class="info-card admin-menu-link">
      <div class="admin-menu-label">
        <i class="fa-solid fa-box-open text-dark"></i> Items
      </div>
      <i class="fa-solid fa-chevron-right text-muted"></i>
    </a>

    <a href="<?= url('pages/admin/transactions.php') ?>" class="info-card admin-menu-link">
      <div class="admin-menu-label">
        <i class="fa-solid fa-arrow-right-arrow-left text-dark"></i> Transactions
      </div>
      <i class="fa-solid fa-chevron-right text-muted"></i>
    </a>
    
    <a href="<?= url('pages/admin/categories.php') ?>" class="info-card admin-menu-link">
      <div class="admin-menu-label">
        <i class="fa-solid fa-tags text-dark"></i> Categories
      </div>
      <i class="fa-solid fa-chevron-right text-muted"></i>
    </a>
    
    <a href="<?= url('pages/admin/users.php') ?>" class="info-card admin-menu-link">
      <div class="admin-menu-label">
        <i class="fa-solid fa-users-gear text-dark"></i> Users
      </div>
      <i class="fa-solid fa-chevron-right text-muted"></i>
    </a>
  </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>