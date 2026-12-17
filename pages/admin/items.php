<?php
require_once __DIR__ . '/../../includes/auth.php';
require_admin();

$pdo = db();

// Handle Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    csrf_check();
    $id = post_str('delete_id');
    $pdo->prepare('DELETE FROM items WHERE id = :id')->execute([':id' => $id]);
    flash('success', 'Item deleted by admin.');
    redirect('pages/admin/items.php');
}

$items = $pdo->query('SELECT i.*, c.name AS category_name FROM items i JOIN categories c ON c.id = i.category_id ORDER BY i.created_at DESC')->fetchAll();

$pageTitle = 'Manage Items · CrossRent';
require __DIR__ . '/../../includes/header.php';
?>
<div class="home-container" style="padding-bottom: 100px;">
  <div class="admin-page-header">
    <h2>All Items (<?= count($items) ?>)</h2>
    <a href="<?= url('pages/item_form.php') ?>" class="btn-primary admin-add-btn"><i class="fa-solid fa-plus"></i> Add Item</a>
  </div>
  
  <?php if (empty($items)): ?>
    <div class="empty-state" style="text-align: center; margin-top: 50px; color: #888;">
      <i class="fa-solid fa-box-open" style="font-size: 40px; margin-bottom: 10px; opacity: 0.5;"></i>
      <p>No items posted yet.</p>
    </div>
  <?php else: ?>
    <div class="admin-items-grid">
      <?php foreach ($items as $it):
        $stockQuantity = (int)($it['quantity'] ?? 0);
        $isAvailable = $stockQuantity > 0 && strtolower((string)$it['status']) === 'available';
        $stockBadgeClass = $isAvailable ? ($stockQuantity <= 3 ? 'low-stock' : 'in-stock') : 'out-of-stock';
        $stockBadgeText = $isAvailable ? 'Available · ' . $stockQuantity . ' left' : 'Out of stock';
      ?>
        <div class="info-card glass-panel admin-item-card">
          <a href="<?= url('pages/item_view.php?id=' . $it['id']) ?>" class="admin-item-card-media">
            <span class="admin-stock-pill <?= $stockBadgeClass ?>"><?= e($stockBadgeText) ?></span>
            <?php if (!empty($it['image_path'])): ?>
              <img src="<?= url($it['image_path']) ?>" alt="<?= e($it['name']) ?>">
            <?php else: ?>
              <div class="admin-item-thumb-empty"><i class="fa-regular fa-image"></i></div>
            <?php endif; ?>
          </a>
          <div class="admin-item-card-body">
            <span class="listing-category"><?= e($it['category_name']) ?></span>
            <a href="<?= url('pages/item_view.php?id=' . $it['id']) ?>" class="admin-item-card-title"><?= e($it['name']) ?></a>
            <p class="admin-item-card-price"><?= e(format_price($it['price'])) ?> <span>/ <?= e(strtolower($it['rental_period'])) ?></span></p>
          </div>
          <div class="admin-item-actions">
            <a href="<?= url('pages/item_form.php?id=' . $it['id']) ?>" class="tx-action dark admin-item-btn"><i class="fa-solid fa-pen"></i> Edit</a>
            <form method="post" onsubmit="return confirm('Delete this item permanently?');" style="margin:0; flex:1; display:flex;">
              <?= csrf_field() ?>
              <input type="hidden" name="delete_id" value="<?= e((string)$it['id']) ?>">
              <button type="submit" class="tx-action primary admin-item-btn"><i class="fa-solid fa-trash"></i> Delete</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>