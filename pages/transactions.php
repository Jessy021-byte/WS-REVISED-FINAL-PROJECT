<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$pdo  = db();
$user = current_user();

// STRICT TAB VALIDATION: If the URL says 'lending' or anything else, force it to 'borrowing'
$allowed_tabs = ['borrowing', 'completed', 'returned'];
$requested_tab = get_str('tab');
$tab = in_array($requested_tab, $allowed_tabs) ? $requested_tab : 'borrowing';

$dateFrom = get_str('date_from');
$dateTo = get_str('date_to');

// Handle Status Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $txId   = post_str('tx_id');
    $action = post_str('action');
    
    try {
        $stmt = $pdo->prepare(
            'SELECT t.*, i.name AS item_name, o.role AS owner_role
             FROM transactions t
             JOIN items i ON i.id = t.item_id
             JOIN users o ON o.id = t.owner_id
             WHERE t.id = :id'
        );
        $stmt->execute([':id' => $txId]);
        $tx = $stmt->fetch();
        
        if ($tx) {
            $isOwner  = $tx['owner_id'] === $user['id'];
            $isRenter = $tx['renter_id'] === $user['id'];
            
            if ($isRenter && $tx['status'] === 'requested' && $action === 'cancel') {
                $pdo->beginTransaction();
                $pdo->prepare('UPDATE transactions SET status = "cancelled", cancellation_reason = "user_cancelled", status_changed_at = CURRENT_TIMESTAMP, cancelled_at = CURRENT_TIMESTAMP WHERE id = :id')->execute([':id' => (string)$tx['id']]);
                $pdo->prepare('UPDATE items SET status = "Available" WHERE id = :item')->execute([':item' => $tx['item_id']]);
                $ownerLink = $tx['owner_role'] === 'admin'
                    ? 'pages/admin/transactions.php?tab=cancelled'
                    : 'pages/transactions.php?tab=returned';
                create_notification($pdo, $tx['owner_id'], 'Rental request cancelled', $user['full_name'] . ' cancelled the request for ' . $tx['item_name'] . '.', $ownerLink);
                $pdo->commit();
                flash('success', 'Transaction cancelled.');
            } elseif ($isRenter && $tx['status'] === 'rented' && $action === 'mark_returned') {
                $pdo->beginTransaction();
                $pdo->prepare('UPDATE transactions SET status = "completed", status_changed_at = CURRENT_TIMESTAMP, completed_at = CURRENT_TIMESTAMP, returned_at = CURRENT_TIMESTAMP WHERE id = :id')->execute([':id' => (string)$tx['id']]);
                if (!empty($tx['deadline_at']) && strtotime($tx['deadline_at']) < time()) {
                    $lateHours = (int)ceil((time() - strtotime($tx['deadline_at'])) / 3600);
                    $latePenalty = round($lateHours * (float)($tx['penalty_per_hour'] ?? 10), 2);
                    $pdo->prepare('UPDATE transactions SET penalty_amount = :penalty WHERE id = :id')->execute([':penalty' => $latePenalty, ':id' => (string)$tx['id']]);
                }
                $pdo->prepare('UPDATE items SET quantity = quantity + 1, status = "Available" WHERE id = :item')->execute([':item' => $tx['item_id']]);
                create_notification($pdo, $tx['owner_id'], 'Item returned', $tx['item_name'] . ' was marked as returned by the renter.', 'pages/transactions.php?tab=completed');
                $pdo->commit();
                flash('success', 'Item marked as returned.');
            } elseif ($isOwner && $tx['status'] === 'rented' && $action === 'complete') {
                $pdo->beginTransaction();
                $pdo->prepare('UPDATE transactions SET status = "completed", status_changed_at = CURRENT_TIMESTAMP, completed_at = CURRENT_TIMESTAMP, returned_at = CURRENT_TIMESTAMP WHERE id = :id')->execute([':id' => (string)$tx['id']]);
                $pdo->prepare('UPDATE items SET quantity = quantity + 1, status = "Available" WHERE id = :item')->execute([':item' => $tx['item_id']]);
                if (!empty($tx['deadline_at']) && strtotime($tx['deadline_at']) < time()) {
                    $lateHours = (int)ceil((time() - strtotime($tx['deadline_at'])) / 3600);
                    $latePenalty = round($lateHours * (float)($tx['penalty_per_hour'] ?? 10), 2);
                    $pdo->prepare('UPDATE transactions SET penalty_amount = :penalty WHERE id = :id')->execute([':penalty' => $latePenalty, ':id' => (string)$tx['id']]);
                }
                create_notification($pdo, (string)$tx['renter_id'], 'Item returned', $tx['item_name'] . ' has been marked as returned.', 'pages/transactions.php?tab=completed');
                $pdo->commit();
                flash('success', 'Item marked as returned.');
            }
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        log_error('transaction update: ' . $e->getMessage());
        flash('error', 'Action failed.');
    }
    redirect('pages/transactions.php?tab=' . $tab);
}

// Fetch Transactions
try {
    $sql = 'SELECT t.*, i.name AS item_name,
                   IF(t.owner_id = :display_owner_uid, r.full_name, o.full_name) AS other_name,
                   IF(t.owner_id = :display_email_uid, r.email, o.email) AS other_email
            FROM transactions t
            JOIN items i ON i.id = t.item_id
            JOIN users o ON o.id = t.owner_id
            JOIN users r ON r.id = t.renter_id
            WHERE ';
            
    if ($tab === 'borrowing') {
        $sql .= '(t.renter_id = :borrowing_renter_uid OR t.owner_id = :borrowing_owner_uid) AND t.status IN ("requested", "rented")';
        $filters = [':borrowing_renter_uid' => $user['id'], ':borrowing_owner_uid' => $user['id']];
    } elseif ($tab === 'completed') {
        $sql .= '(t.owner_id = :owner_filter_uid OR t.renter_id = :renter_filter_uid) AND t.status = "completed"';
        $filters = [':owner_filter_uid' => $user['id'], ':renter_filter_uid' => $user['id']];
    } elseif ($tab === 'returned') {
        $sql .= '(t.owner_id = :owner_filter_uid OR t.renter_id = :renter_filter_uid) AND t.status = "cancelled"';
        $filters = [':owner_filter_uid' => $user['id'], ':renter_filter_uid' => $user['id']];
    }
    
    if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
        $sql .= ' AND 1 = 0';
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
        $sql .= ' AND DATE(t.created_at) >= :date_from';
        $filters[':date_from'] = $dateFrom;
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
        $sql .= ' AND DATE(t.created_at) <= :date_to';
        $filters[':date_to'] = $dateTo;
    }
    
    $sql .= ' ORDER BY t.created_at DESC';
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':display_owner_uid' => $user['id'],
        ':display_email_uid' => $user['id'],
    ] + $filters);
    $transactions = $stmt->fetchAll();
} catch (PDOException $e) {
    log_error('transactions list: ' . $e->getMessage());
    $transactions = [];
}

check_rental_deadline_notifications($pdo);

$pageTitle = 'Transactions · CrossRent';
require __DIR__ . '/../includes/header.php';
?>

<div class="home-container" style="padding-bottom: 100px;">
  <h2 style="font-size: 24px; font-weight: 700; margin-bottom: 20px;">Transactions</h2>

  <!-- ONLY 3 TABS -->
  <div class="tabs" style="margin-bottom: 16px; background: transparent;">
    <a href="?tab=borrowing<?= $dateFrom !== '' ? '&date_from=' . urlencode($dateFrom) : '' ?><?= $dateTo !== '' ? '&date_to=' . urlencode($dateTo) : '' ?>" class="<?= $tab === 'borrowing' ? 'active' : '' ?>">Borrowing</a>
    <a href="?tab=completed<?= $dateFrom !== '' ? '&date_from=' . urlencode($dateFrom) : '' ?><?= $dateTo !== '' ? '&date_to=' . urlencode($dateTo) : '' ?>" class="<?= $tab === 'completed' ? 'active' : '' ?>">Completed</a>
    <a href="?tab=returned<?= $dateFrom !== '' ? '&date_from=' . urlencode($dateFrom) : '' ?><?= $dateTo !== '' ? '&date_to=' . urlencode($dateTo) : '' ?>" class="<?= $tab === 'returned' ? 'active' : '' ?>">Cancelled</a>
  </div>

  <form method="get" class="filter-bar">
    <input type="hidden" name="tab" value="<?= e($tab) ?>">
    <label>From<input type="date" name="date_from" value="<?= e($dateFrom) ?>" class="input-box"></label>
    <label>To<input type="date" name="date_to" value="<?= e($dateTo) ?>" class="input-box"></label>
    <button class="btn-primary filter-btn" type="submit">Filter</button>
    <?php if ($dateFrom !== '' || $dateTo !== ''): ?>
      <a href="?tab=<?= e($tab) ?>" class="btn-secondary filter-btn">Clear</a>
    <?php endif; ?>
  </form>

  <div class="list-container" style="padding: 0;">
    <?php if (empty($transactions)): ?>
      <div class="empty-state" style="text-align: center; margin-top: 50px; color: #888;">
        <i class="fa-regular fa-receipt" style="font-size: 40px; margin-bottom: 10px; opacity: 0.5;"></i>
        <p><?= ($dateFrom !== '' || $dateTo !== '') ? 'No records found for the selected date range.' : 'No records found in ' . e($tab) . '.' ?></p>
      </div>
    <?php else: foreach ($transactions as $tx): ?>
      
      <div class="info-card glass-panel tx-card">
        <div class="tx-card-header">
          <h3><?= e($tx['item_name']) ?></h3>
          <span class="tx-status <?= e(strtolower($tx['status'])) ?>"><?= e($tx['status'] === 'cancelled' && $tx['cancellation_reason'] === 'declined' ? 'Declined' : ucfirst($tx['status'])) ?></span>
        </div>
        
        <div class="tx-details">
            <div class="tx-detail"><?= $tx['owner_id'] === $user['id'] ? 'Renter' : 'Owner' ?><strong><?= e($tx['other_name']) ?></strong></div>
            <div class="tx-detail">Rental period and fee<strong><?= e($tx['rent_period']) ?> · <?= format_price($tx['rent_price']) ?></strong></div>
            <div class="tx-detail">Claim location<strong><?= e($tx['claim_location'] ?: 'HCDC Campus') ?></strong></div>
            <div class="tx-detail">Receipt number<strong><?= e($tx['receipt_number'] ?: 'Pending') ?></strong></div>
            <?php if ($tx['rented_at']): ?>
              <div class="tx-detail">Rented at<strong><?= e(format_timestamp($tx['rented_at'])) ?></strong></div>
            <?php endif; ?>
            <?php if ($tx['returned_at']): ?>
              <div class="tx-detail">Returned at<strong><?= e(format_timestamp($tx['returned_at'])) ?></strong></div>
            <?php endif; ?>
            <div class="tx-detail">Requested at<strong><i class="fa-regular fa-clock"></i> <?= e(format_timestamp($tx['created_at'])) ?></strong></div>
            <div class="tx-detail">Quantity<strong><?= (int)($tx['quantity'] ?? 1) ?></strong></div>
            <?php if (!empty($tx['deadline_at'])): ?>
              <div class="tx-detail">Return deadline<strong><?= e(format_timestamp($tx['deadline_at'])) ?></strong></div>
              <?php if ($tx['status'] === 'rented'): ?>
                <div class="tx-detail countdown-detail" data-deadline="<?= e(date('Y-m-d\TH:i:s', strtotime($tx['deadline_at'])))
                ?>">
                  <span>Time remaining</span><strong class="rental-countdown">Loading...</strong>
                </div>
                <div class="tx-detail"><span>Late penalty</span><strong>₱10.00 per hour</strong></div>
              <?php endif; ?>
            <?php endif; ?>
            <?php if ((float)($tx['penalty_amount'] ?? 0) > 0): ?>
              <div class="tx-detail">Late penalty charged<strong style="color:#AF0B01;"><?= format_price($tx['penalty_amount']) ?></strong></div>
            <?php endif; ?>
        </div>
        
        <div class="tx-actions">
          <a href="<?= url('pages/receipt.php?id=' . $tx['id']) ?>" class="tx-action dark">View Receipt</a>
          <?php if ($tab === 'borrowing' && $tx['status'] === 'requested' && $tx['renter_id'] === $user['id']): ?>
            <form method="post">
              <?= csrf_field() ?>
              <input type="hidden" name="tx_id" value="<?= e($tx['id']) ?>">
              <button name="action" value="cancel" class="tx-action primary">Cancel Request</button>
            </form>
          <?php endif; ?>
          <?php if ($tab === 'borrowing' && $tx['status'] === 'rented' && $tx['renter_id'] === $user['id']): ?>
            <form method="post">
              <?= csrf_field() ?>
              <input type="hidden" name="tx_id" value="<?= e((string)$tx['id']) ?>">
              <button name="action" value="mark_returned" class="tx-action primary" onclick="return confirm('Mark this item as returned?');">Mark Returned</button>
            </form>
          <?php endif; ?>
        </div>
      </div>

    <?php endforeach; endif; ?>
  </div>
</div>

<script>
function updateRentalCountdowns() {
  document.querySelectorAll('.countdown-detail').forEach(card => {
    const deadline = new Date(card.dataset.deadline);
    const remaining = deadline.getTime() - Date.now();
    const target = card.querySelector('.rental-countdown');
    if (!target) return;
    if (remaining >= 0) {
      const totalSeconds = Math.floor(remaining / 1000);
      const days = Math.floor(totalSeconds / 86400);
      const hours = Math.floor((totalSeconds % 86400) / 3600);
      const minutes = Math.floor((totalSeconds % 3600) / 60);
      const seconds = totalSeconds % 60;
      target.textContent = (days ? days + 'd ' : '') + hours + 'h ' + minutes + 'm ' + seconds + 's';
      target.style.color = remaining <= 86400000 ? '#AF0B01' : '#27AE60';
    } else {
      const lateHours = Math.ceil(Math.abs(remaining) / 3600000);
      target.textContent = 'OVERDUE · ' + lateHours + ' hour(s) · ₱' + (lateHours * 10).toFixed(2);
      target.style.color = '#AF0B01';
    }
  });
}
updateRentalCountdowns();
setInterval(updateRentalCountdowns, 1000);
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>