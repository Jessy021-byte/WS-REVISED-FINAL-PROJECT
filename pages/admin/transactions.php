<?php
require_once __DIR__ . '/../../includes/auth.php';
require_admin();

$pdo = db();

// Define tabs: Lending (active), Completed, Cancelled
$allowed_tabs = ['lending', 'completed', 'cancelled'];
$requested_tab = get_str('tab');
$tab = in_array($requested_tab, $allowed_tabs) ? $requested_tab : 'lending';
$dateFrom = get_str('date_from');
$dateTo = get_str('date_to');

// Handle Status Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tx_id'])) {
    csrf_check();
    $txId   = post_str('tx_id');
    $action = post_str('action');
    
    $status = '';
    if ($action === 'approve') $status = 'rented';
    if ($action === 'decline') $status = 'cancelled';
    if ($action === 'complete') $status = 'completed';

    if ($status) {
        try {
            // Fetch tx details for the message
            $stmt = $pdo->prepare(
                'SELECT t.*, i.name AS item_name, r.email AS renter_email, r.full_name AS renter_name, o.role AS owner_role
                 FROM transactions t
                 JOIN items i ON i.id = t.item_id
                 JOIN users r ON r.id = t.renter_id
                 JOIN users o ON o.id = t.owner_id
                 WHERE t.id = :id'
            );
            $stmt->execute([':id' => $txId]);
            $tx = $stmt->fetch();

            if (!$tx || ($action === 'approve' && $tx['status'] !== 'requested')
                || ($action === 'decline' && $tx['status'] !== 'requested')
                || ($action === 'complete' && $tx['status'] !== 'rented')) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                flash('error', 'This transaction can no longer be updated.');
                redirect('pages/admin/transactions.php?tab=' . $tab);
            }

            $pdo->beginTransaction();
            $pdo->prepare(
                'UPDATE transactions SET status = :s,
                    status_changed_at = CURRENT_TIMESTAMP,
                    approved_at = CASE WHEN :s1 = "rented" THEN CURRENT_TIMESTAMP ELSE approved_at END,
                    rented_at = CASE WHEN :s2 = "rented" THEN :rented_at ELSE rented_at END,
                    completed_at = CASE WHEN :s3 = "completed" THEN CURRENT_TIMESTAMP ELSE completed_at END,
                    returned_at = CASE WHEN :s4 = "completed" THEN CURRENT_TIMESTAMP ELSE returned_at END,
                    cancelled_at = CASE WHEN :s5 = "cancelled" THEN CURRENT_TIMESTAMP ELSE cancelled_at END,
                    cancellation_reason = CASE WHEN :s6 = "cancelled" THEN "declined" ELSE cancellation_reason END
                 WHERE id = :id'
            )->execute([
                ':s' => $status, ':s1' => $status, ':s2' => $status, ':s3' => $status,
                ':s4' => $status, ':s5' => $status, ':s6' => $status, ':id' => (string)$tx['id'],
                ':rented_at' => date('Y-m-d H:i:s')
            ]);
            
            if ($status === 'rented') {
                $pdo->prepare('UPDATE items SET quantity = GREATEST(quantity - 1, 0), status = CASE WHEN quantity - 1 <= 0 THEN "Rented" ELSE "Available" END WHERE id = :id')
                    ->execute([':id' => $tx['item_id']]);
                $itemStockStmt = $pdo->prepare('SELECT quantity, status FROM items WHERE id = :id LIMIT 1');
                $itemStockStmt->execute([':id' => $tx['item_id']]);
                $updatedItem = $itemStockStmt->fetch();
                if ($updatedItem && ((int)$updatedItem['quantity'] <= 0 || strtolower((string)$updatedItem['status']) !== 'available')) {
                    $adminIds = $pdo->query("SELECT id FROM users WHERE role = 'admin'")->fetchAll(PDO::FETCH_COLUMN);
                    foreach ($adminIds as $adminId) {
                        create_notification(
                            $pdo,
                            (string)$adminId,
                            'Item out of stock',
                            $tx['item_name'] . ' is now out of stock (0 left).',
                            'pages/admin/items.php'
                        );
                    }
                }
                // Send automated message
                send_system_message($pdo, $tx['item_id'], $tx['owner_id'], $tx['renter_id'], current_user()['id'], 'Rental Approved', [
                    'item_name' => $tx['item_name'], 'renter_email' => $tx['renter_email']
                ]);
            }
            if ($status === 'cancelled') {
                $pdo->prepare('UPDATE items SET status = "Available" WHERE id = :id')->execute([':id' => $tx['item_id']]);
                // Send automated message
                send_system_message($pdo, $tx['item_id'], $tx['owner_id'], $tx['renter_id'], current_user()['id'], 'Rental Declined', [
                    'item_name' => $tx['item_name'], 'renter_email' => $tx['renter_email']
                ]);
            }
            if ($status === 'completed') {
                $latePenalty = 0;
                if (!empty($tx['deadline_at']) && strtotime($tx['deadline_at']) < time()) {
                    $lateHours = (int)ceil((time() - strtotime($tx['deadline_at'])) / 3600);
                    $latePenalty = round($lateHours * (float)($tx['penalty_per_hour'] ?? 10), 2);
                }
                $pdo->prepare('UPDATE transactions SET penalty_amount = :penalty WHERE id = :id')
                    ->execute([':penalty' => $latePenalty, ':id' => (string)$tx['id']]);
                $pdo->prepare('UPDATE items SET quantity = quantity + 1, status = "Available" WHERE id = :id')->execute([':id' => $tx['item_id']]);
                // Send automated message
                send_system_message($pdo, $tx['item_id'], $tx['owner_id'], $tx['renter_id'], current_user()['id'], 'Rental Completed', [
                    'item_name' => $tx['item_name'], 'renter_email' => $tx['renter_email']
                ]);
            }

            $renterTab = $status === 'completed' ? 'completed' : ($status === 'cancelled' ? 'returned' : 'borrowing');
            $renterTitle = $status === 'completed' ? 'Item returned' : ($status === 'cancelled' ? 'Rental request declined' : 'Rental request approved');
            $renterBody = $status === 'completed'
                ? $tx['item_name'] . ' has been marked as returned.'
                : ($status === 'cancelled'
                    ? 'Your request to rent ' . $tx['item_name'] . ' was declined.'
                    : 'Your request to rent ' . $tx['item_name'] . ' was approved.');
            create_notification(
                $pdo,
                (string)$tx['renter_id'],
                $renterTitle,
                $renterBody,
                'pages/transactions.php?tab=' . $renterTab
            );

            if ((string)$tx['owner_id'] !== (string)current_user()['id']) {
                $ownerTab = $status === 'completed' ? 'completed' : ($status === 'cancelled' ? 'cancelled' : 'lending');
                $ownerLink = $tx['owner_role'] === 'admin'
                    ? 'pages/admin/transactions.php?tab=' . $ownerTab
                    : 'pages/transactions.php?tab=' . ($status === 'cancelled' ? 'returned' : ($status === 'completed' ? 'completed' : 'borrowing'));
                $ownerTitle = $status === 'completed' ? 'Rental completed' : ($status === 'cancelled' ? 'Rental request declined' : 'Rental request approved');
                create_notification(
                    $pdo,
                    (string)$tx['owner_id'],
                    $ownerTitle,
                    $tx['renter_name'] . '\'s request for ' . $tx['item_name'] . ' was ' . ($status === 'completed' ? 'marked returned' : ($status === 'cancelled' ? 'declined' : 'approved')) . '.',
                    $ownerLink
                );
            }

            $pdo->commit();
            
            flash('success', 'Transaction updated and notification sent.');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            log_error('admin tx update: ' . $e->getMessage());
            flash('error', 'Action failed.');
        }
    }
    redirect('pages/admin/transactions.php?tab=' . $tab);
}

// Fetch Transactions based on active tab
try {
    $sql = 'SELECT t.*, i.name AS item_name, r.full_name AS renter_name, r.email AS renter_email, o.email AS owner_email
            FROM transactions t
            JOIN items i ON i.id = t.item_id
            JOIN users r ON r.id = t.renter_id
            JOIN users o ON o.id = t.owner_id';
            
    if ($tab === 'lending') {
        $sql .= ' WHERE t.status IN ("requested", "rented")';
    } elseif ($tab === 'completed') {
        $sql .= ' WHERE t.status = "completed"';
    } elseif ($tab === 'cancelled') {
        $sql .= ' WHERE t.status = "cancelled"';
    }
    
    $params = [];
    if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
        $sql .= ' AND 1 = 0';
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
        $sql .= ' AND DATE(t.created_at) >= :date_from';
        $params[':date_from'] = $dateFrom;
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
        $sql .= ' AND DATE(t.created_at) <= :date_to';
        $params[':date_to'] = $dateTo;
    }

    $sql .= ' ORDER BY t.created_at DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $txs = $stmt->fetchAll();
} catch (PDOException $e) {
    log_error('admin tx list: ' . $e->getMessage());
    $txs = [];
}

check_rental_deadline_notifications($pdo);

$pageTitle = 'Transactions · CrossRent';
require __DIR__ . '/../../includes/header.php';
?>

<div class="home-container" style="padding-bottom: 100px;">
  <h2 style="font-size: 24px; font-weight: 700; margin-bottom: 20px;">Transactions</h2>
  
  <!-- TABS -->
  <div class="tabs" style="margin-bottom: 16px; background: transparent;">
    <a href="?tab=lending<?= $dateFrom !== '' ? '&date_from=' . urlencode($dateFrom) : '' ?><?= $dateTo !== '' ? '&date_to=' . urlencode($dateTo) : '' ?>" class="<?= $tab === 'lending' ? 'active' : '' ?>">Lending</a>
    <a href="?tab=completed<?= $dateFrom !== '' ? '&date_from=' . urlencode($dateFrom) : '' ?><?= $dateTo !== '' ? '&date_to=' . urlencode($dateTo) : '' ?>" class="<?= $tab === 'completed' ? 'active' : '' ?>">Completed</a>
    <a href="?tab=cancelled<?= $dateFrom !== '' ? '&date_from=' . urlencode($dateFrom) : '' ?><?= $dateTo !== '' ? '&date_to=' . urlencode($dateTo) : '' ?>" class="<?= $tab === 'cancelled' ? 'active' : '' ?>">Cancelled</a>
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

  <?php if (empty($txs)): ?>
    <div class="empty-state" style="text-align: center; margin-top: 50px; color: #888;">
      <i class="fa-regular fa-receipt" style="font-size: 40px; margin-bottom: 10px; opacity: 0.5;"></i>
      <p><?= ($dateFrom !== '' || $dateTo !== '') ? 'No transactions found for the selected date range.' : 'No ' . e($tab) . ' transactions found.' ?></p>
    </div>
  <?php else: foreach ($txs as $tx): ?>
    <div class="info-card glass-panel tx-card">
      
      <div class="tx-card-header">
        <h3><?= e($tx['item_name']) ?></h3>
        <span class="tx-status <?= e(strtolower($tx['status'])) ?>"><?= e($tx['status'] === 'cancelled' && $tx['cancellation_reason'] === 'declined' ? 'Declined' : ucfirst($tx['status'])) ?></span>
      </div>
      
      <div class="tx-details">
        <div class="tx-detail">Renter<strong><?= e($tx['renter_name']) ?></strong></div>
        <div class="tx-detail">Rental period and fee<strong><?= e($tx['rent_period']) ?> · <?= format_price($tx['rent_price']) ?></strong></div>
        <div class="tx-detail">Claim location<strong><?= e($tx['claim_location'] ?: 'HCDC Campus') ?></strong></div>
        <div class="tx-detail">Receipt number<strong><?= e($tx['receipt_number'] ?: 'Pending') ?></strong></div>
        <?php if ($tx['rented_at']): ?>
          <div class="tx-detail">Rented at<strong><?= e(format_timestamp($tx['rented_at'])) ?></strong></div>
        <?php endif; ?>
        <?php if ($tx['returned_at']): ?>
          <div class="tx-detail">Returned at<strong><?= e(format_timestamp($tx['returned_at'])) ?></strong></div>
        <?php endif; ?>
        <?php if (!empty($tx['deadline_at'])): ?>
          <div class="tx-detail">Exact return deadline<strong><?= e(format_timestamp($tx['deadline_at'])) ?></strong></div>
          <?php if ($tx['status'] === 'rented'): ?>
            <div class="tx-detail countdown-detail" data-deadline="<?= e(date('Y-m-d\TH:i:s', strtotime($tx['deadline_at']))) ?>">
              <span>Time remaining</span><strong class="rental-countdown">Loading...</strong>
            </div>
          <?php endif; ?>
        <?php endif; ?>
        <div class="tx-detail">Requested at<strong><i class="fa-regular fa-calendar"></i> <?= e(format_timestamp($tx['created_at'])) ?></strong></div>
        <?php if ((float)($tx['penalty_amount'] ?? 0) > 0): ?>
          <div class="tx-detail">Late penalty charged<strong style="color:#AF0B01;"><?= format_price($tx['penalty_amount']) ?></strong></div>
        <?php endif; ?>
      </div>
      
      <div class="tx-actions">
        <a href="<?= url('pages/receipt.php?id=' . $tx['id']) ?>" class="tx-action primary">View Receipt</a>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="tx_id" value="<?= e($tx['id']) ?>">
          
          <?php if ($tx['status'] === 'requested'): ?>
            <button name="action" value="approve" class="tx-action dark">Approve</button>
            <button name="action" value="decline" class="tx-action primary">Decline</button>
          
          <?php elseif ($tx['status'] === 'rented'): ?>
            <button name="action" value="complete" class="tx-action dark">Mark Returned</button>
          <?php endif; ?>
          
        </form>
      </div>

    </div>
  <?php endforeach; endif; ?>
</div>

<script>
function updateAdminRentalCountdowns() {
  document.querySelectorAll('.countdown-detail').forEach(card => {
    const remaining = new Date(card.dataset.deadline).getTime() - Date.now();
    const target = card.querySelector('.rental-countdown');
    if (!target) return;
    if (remaining >= 0) {
      const seconds = Math.floor(remaining / 1000);
      const days = Math.floor(seconds / 86400);
      const hours = Math.floor((seconds % 86400) / 3600);
      const minutes = Math.floor((seconds % 3600) / 60);
      target.textContent = (days ? days + 'd ' : '') + hours + 'h ' + minutes + 'm';
      target.style.color = remaining <= 86400000 ? '#AF0B01' : '#27AE60';
    } else {
      const lateHours = Math.ceil(Math.abs(remaining) / 3600000);
      target.textContent = 'OVERDUE · ' + lateHours + ' hour(s) · ₱' + (lateHours * 10).toFixed(2);
      target.style.color = '#AF0B01';
    }
  });
}
updateAdminRentalCountdowns();
setInterval(updateAdminRentalCountdowns, 1000);
</script>

<?php require __DIR__ . '/../../includes/footer.php'; ?>