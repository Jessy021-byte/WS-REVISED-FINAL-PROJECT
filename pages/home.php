<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$pdo          = db();
$user         = current_user();
$search       = get_str('q');
$categorySlug = get_str('category');
$myListings   = get_str('my_listings'); // Added for drawer link
$items        = get_items($pdo, $search, $categorySlug);
$categories   = get_categories($pdo);

$pageTitle = 'Home · CrossRent';
require __DIR__ . '/../includes/header.php';

$rentedItems = [];
try {
  $rentedStmt = $pdo->prepare('SELECT item_id, deadline_at, rented_at FROM transactions WHERE renter_id = :uid AND status = "rented"');
  $rentedStmt->execute([':uid' => (string)$user['id']]);
  foreach ($rentedStmt->fetchAll() as $rented) {
    $rentedItems[(string)$rented['item_id']] = $rented;
  }
} catch (PDOException $e) {
  log_error('home rented items: ' . $e->getMessage());
}
?>
<div class="home-container">
  <div class="greeting-header">
    <div class="hcdc-dropdown">HCDC <i class="fa-solid fa-chevron-down"></i></div>
    <h1 class="greeting-text">Find what you need, Crossian.</h1>
  </div>

  <form class="search-bar" method="get" action="<?= url('pages/home.php') ?>">
    <i class="fa-solid fa-magnifying-glass"></i>
    <input type="text" name="q" value="<?= e($search) ?>" placeholder="Search items for rent...">
  </form>

  <h3 class="section-label">Categories</h3>
  <div class="category-row">
    <a href="<?= url('pages/home.php?q=' . urlencode($search)) ?>" class="chip <?= empty($categorySlug) ? 'active' : '' ?>">
      <i class="fa-solid fa-border-all"></i> All
    </a>
    <?php foreach ($categories as $c):
      if (in_array(strtolower(trim((string)$c['name'])), ['others', 'other'], true)) continue;
    ?>
      <a href="<?= url('pages/home.php?category=' . urlencode($c['slug']) . '&q=' . urlencode($search)) ?>" class="chip <?= $categorySlug === $c['slug'] ? 'active' : '' ?>">
        <i class="fa-solid fa-book"></i> <?= e($c['name']) ?>
      </a>
    <?php endforeach; ?>
  </div>

  <h3 class="section-label"><?= $search !== '' ? 'Search Results' : 'All Items' ?></h3>
  
  <div class="listings-grid">
    <?php if (empty($items)): ?>
      <div class="empty-state">No listings found.</div>
    <?php else: foreach ($items as $it): ?>
      <a class="listing-card" href="<?= url('pages/item_view.php?id=' . $it['id']) ?>">
        <div class="listing-image">
          <?php
            $stockQuantity = (int)($it['quantity'] ?? 0);
            $isAvailable = $stockQuantity > 0 && strtolower($it['status']) === 'available';
          ?>
          <?php $rentedByUser = !is_admin() && isset($rentedItems[(string)$it['id']]); ?>
          <span class="listing-stock-badge <?= $rentedByUser ? 'rented' : ($isAvailable ? 'in-stock' : 'out-of-stock') ?>">
            <?= $rentedByUser ? 'Rented' : ($isAvailable ? 'Available · ' . $stockQuantity . ' left' : 'Out of stock') ?>
          </span>
          <?php if ($it['image_path']): ?>
            <img src="<?= url($it['image_path']) ?>" alt="<?= e($it['name']) ?>">
          <?php else: ?>
            <div class="listing-placeholder">No image</div>
          <?php endif; ?>
        </div>
        <div class="listing-body">
          <div class="listing-top-row">
            <span class="listing-category"><?= e($it['category_name']) ?></span>
          </div>
          <p class="listing-name"><?= e($it['name']) ?></p>
          <p class="listing-price"><?= e(format_price($it['price'])) ?> <span>/ <?= e(strtolower($it['rental_period'])) ?></span></p>
        </div>
      </a>
    <?php endforeach; endif; ?>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>