<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$pdo  = db();
$user = current_user();
$id   = get_str('id');
if ($id === '') { flash('error', 'Invalid item.'); redirect('pages/home.php'); }

try {
    $stmt = $pdo->prepare(
        'SELECT i.*, c.name AS category_name,
        u.full_name AS owner_name, u.email AS owner_email, u.id AS owner_id, u.role AS owner_role
         FROM items i
         JOIN categories c ON c.id = i.category_id
         JOIN users u      ON u.id = i.owner_id
         WHERE i.id = :id'
    );
    $stmt->execute([':id' => $id]);
    $item = $stmt->fetch();
} catch (PDOException $e) {
    log_error('item_view: ' . $e->getMessage());
    $item = false;
}
if (!$item) { flash('error', 'Item not found.'); redirect('pages/home.php'); }

$isAdmin = is_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post_str('action');
    try {
        if ($action === 'request' && !$isAdmin) {
            if ($user['id'] === $item['owner_id']) {
                flash('error', 'You cannot rent your own item.');
            } elseif ($item['status'] !== 'Available') {
                flash('error', 'This item is not available right now.');
            } else {
                $rentalMode = post_str('rental_mode') ?: 'day';
                $rentalReturnTime = post_str('rental_return_time');
                $rentalEndDate = post_str('rental_end_date');

                if ($rentalMode === 'hour') {
                    if (!preg_match('/^\d{2}:\d{2}$/', $rentalReturnTime)) {
                        flash('error', 'Please select a valid return time.');
                        redirect('pages/item_view.php?id=' . $item['id']);
                    }
                    $deadlineTs = strtotime(date('Y-m-d') . ' ' . $rentalReturnTime . ':00');
                    if ($deadlineTs === false) {
                        flash('error', 'Please select a valid return time.');
                        redirect('pages/item_view.php?id=' . $item['id']);
                    }
                    if ($deadlineTs <= time()) {
                        $deadlineTs = strtotime('+1 day', $deadlineTs);
                    }
                    $rentalHours = max(1, min(24, (int)ceil(($deadlineTs - time()) / 3600)));
                    $deadline = date('Y-m-d H:i:s', $deadlineTs);
                    $rentalDays = 1;
                    $totalPrice = round(((float)$item['price'] / 24) * $rentalHours, 2);
                    $rentPeriodLabel = $rentalHours . ' hour(s)';
                } else {
                    $endTimestamp = strtotime($rentalEndDate);
                    $todayTimestamp = strtotime(date('Y-m-d'));
                    $rentalDays = $endTimestamp ? (int)ceil(($endTimestamp - $todayTimestamp) / 86400) : 0;
                    if (!$endTimestamp || $rentalDays < 1 || $rentalDays > 365) {
                        flash('error', 'Rental duration must be between 1 and 365 days.');
                        redirect('pages/item_view.php?id=' . $item['id']);
                    }
                    $deadline = date('Y-m-d H:i:s', $endTimestamp);
                    $totalPrice = round((float)$item['price'] * $rentalDays, 2);
                    $rentPeriodLabel = $rentalDays . ' day(s)';
                }

                if (post_str('accept_return_policy') !== '1') {
                    flash('error', 'You must accept the Rental Return Policy before renting.');
                    redirect('pages/item_view.php?id=' . $item['id']);
                }

                // 1. Create the transaction
                $pdo->beginTransaction();
                $txId = next_formatted_id($pdo, 'transactions', 'TXN-', 6);
                $pdo->prepare(
                    'INSERT INTO transactions (id, item_id, owner_id, renter_id, status, rent_period, rent_price, quantity, claim_location, receipt_number, deadline_at)
                     VALUES (:id,:item,:owner,:renter,"requested",:period,:price,:quantity,:location,:receipt,:deadline)'
                )->execute([
                    ':id' => $txId,
                    ':item' => $item['id'], ':owner' => $item['owner_id'],
                    ':renter' => $user['id'], ':period' => $rentPeriodLabel,
                    ':price' => $totalPrice,
                    ':quantity' => 1,
                    ':location' => $item['location'] ?: 'HCDC Campus',
                    ':receipt' => 'CR-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4))),
                    ':deadline' => $deadline,
                ]);

                $ownerLink = $item['owner_role'] === 'admin'
                    ? 'pages/admin/transactions.php?tab=lending'
                    : 'pages/transactions.php?tab=borrowing';
                create_notification(
                    $pdo,
                    (string)$item['owner_id'],
                    'New rental request',
                    $user['full_name'] . ' requested to rent ' . $item['name'] . '.',
                    $ownerLink
                );
                $pdo->commit();

                // 2. Send the automated message
                send_system_message($pdo, $item['id'], $item['owner_id'], $user['id'], $user['id'], 'New Rental Request', [
                    'item_name' => $item['name'],
                    'renter_email' => $user['email']
                ]);

                flash('success', 'Rental request sent to the owner.');
            }
        } elseif ($action === 'message' && !$isAdmin) {
            if ($user['id'] === $item['owner_id']) {
                flash('error', 'You cannot message yourself.');
            } else {
                // Verify user still exists in DB
                $chk = $pdo->prepare('SELECT id FROM users WHERE id = :id LIMIT 1');
                $chk->execute([':id' => $user['id']]);
                if (!$chk->fetch()) {
                    flash('error', 'Your session is invalid. Please sign in again.');
                    redirect('pages/login.php');
                }
                $stmt = $pdo->prepare('SELECT id FROM conversations WHERE item_id = :item AND renter_id = :r LIMIT 1');
                $stmt->execute([':item' => $item['id'], ':r' => $user['id']]);
                $conv = $stmt->fetch();
                if ($conv) {
                    $convId = (string)$conv['id'];
                } else {
                    $convId = next_formatted_id($pdo, 'conversations', 'CONV-', 6);
                    $pdo->prepare('INSERT INTO conversations (id, item_id, owner_id, renter_id) VALUES (:id,:i,:o,:r)')
                        ->execute([':id' => $convId, ':i' => $item['id'], ':o' => $item['owner_id'], ':r' => $user['id']]);
                }
                redirect('pages/conversation.php?id=' . $convId);
            }
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        log_error('item_view action: ' . $e->getMessage());
        flash('error', 'Something went wrong. Please try again.');
    }
    redirect('pages/item_view.php?id=' . $item['id']);
}

$pageTitle = $item['name'] . ' · CrossRent';
require __DIR__ . '/../includes/header.php';
?>
<div class="item-view-wrap">
  <div class="item-detail-grid">
  <div class="item-hero">
    <?php if ($item['image_path']): ?>
      <img src="<?= url($item['image_path']) ?>" alt="<?= e($item['name']) ?>">
    <?php else: ?>
      <div class="listing-placeholder" style="height:100%; display:flex; align-items:center; justify-content:center;">No image</div>
    <?php endif; ?>
  </div>
  
  <div class="item-info">
    <div class="item-meta">
      <span class="listing-category" style="font-size:12px;"><?= e($item['category_name']) ?></span>
    </div>
    
    <h1 class="item-title"><?= e($item['name']) ?></h1>
    <p class="item-price"><?= e(format_price($item['price'])) ?> <span>/ <?= e(strtolower($item['rental_period'])) ?></span></p>

    <?php if (!$isAdmin): ?>
      <form method="post" id="rentalForm" class="rental-date-card">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="request">
        <div class="rental-date-heading">
          <div>
            <span class="info-label">Rental period</span>
            <strong>Choose your return date</strong>
          </div>
          <div class="rental-total">
            <span>Estimated total</span>
            <strong id="rentalTotal">₱<?= number_format((float)$item['price'], 2) ?></strong>
          </div>
        </div>
        <div class="rental-mode-tabs">
          <label><input type="radio" name="rental_mode" value="day" checked><span>Per Day</span></label>
          <label><input type="radio" name="rental_mode" value="hour"><span>Per Hour</span></label>
        </div>
        <div id="dayRentalFields">
          <input type="datetime-local" id="rentalEndDate" name="rental_end_date"
            min="<?= date('Y-m-d\TH:i', strtotime('+1 hour')) ?>"
            max="<?= date('Y-m-d\TH:i', strtotime('+365 days')) ?>"
            required class="input-box rental-date-input" aria-label="Select exact rental return date and time">
        </div>
        <div id="hourRentalFields" style="display:none;">
          <label class="rental-hours-label">Return time
            <input type="time" id="rentalReturnTime" name="rental_return_time" class="input-box rental-hours-input" aria-label="Select return time">
          </label>
        </div>
      </form>
    <?php endif; ?>

    <div class="info-card">
      <p class="info-label">Owner</p>
      <div class="owner-row">
        <div class="owner-avatar"><?= e(strtoupper(substr($item['owner_name'], 0, 1))) ?></div>
        <div>
          <span class="info-value" style="display:block; font-weight: 600;"><?= e($item['owner_name']) ?></span>
          <span class="text-muted" style="font-size: 12px;"><?= e($item['owner_email']) ?></span>
        </div>
      </div>
    </div>

    <div class="info-card">
      <p class="info-label">Description</p>
      <p class="info-value"><?= nl2br(e($item['description'])) ?></p>
    </div>

    <div class="item-meta-grid">
      <div class="info-card">
        <p class="info-label">Location</p>
        <p class="info-value"><i class="fa-solid fa-location-dot text-red"></i> <?= e($item['location'] ?? 'HCDC Campus') ?></p>
      </div>
      
      <?php if ($isAdmin):
        $stockQty = (int)($item['quantity'] ?? 0);
        $isAvail = $stockQty > 0 && strtolower((string)$item['status']) === 'available';
      ?>
        <div class="info-card stock-card <?= $isAvail ? ($stockQty <= 3 ? 'low-stock' : 'in-stock') : 'out-of-stock' ?>">
          <p class="info-label">Stock quantity</p>
          <p class="info-value"><i class="fa-solid fa-circle"></i> <?= $isAvail ? $stockQty . ' left' : 'Out of stock (' . $stockQty . ')' ?></p>
        </div>
      <?php else:
        $available = (int)$item['quantity'] > 0 && $item['status'] === 'Available';
        $stockLabel = (int)$item['quantity'] <= 0 || $item['status'] !== 'Available' ? 'Unavailable' : ((int)$item['quantity'] <= 3 ? 'Low stock · ' . (int)$item['quantity'] . ' left' : 'Available · ' . (int)$item['quantity'] . ' left');
      ?>
        <div class="info-card stock-card <?= $available ? ((int)$item['quantity'] <= 3 ? 'low-stock' : 'in-stock') : 'out-of-stock' ?>">
          <p class="info-label">Availability</p>
          <p class="info-value"><i class="fa-solid fa-circle"></i> <?= $stockLabel ?></p>
        </div>
      <?php endif; ?>

      <div class="info-card posted-card">
        <p class="info-label">Posted On</p>
        <p class="info-value"><i class="fa-regular fa-clock text-red"></i> <?= date('M j, Y', strtotime($item['created_at'])) ?></p>
      </div>
    </div>

    <?php if ($isAdmin): ?>
      <div class="item-admin-actions">
        <a href="<?= url('pages/item_form.php?id=' . $item['id']) ?>" class="tx-action dark">Edit Listing</a>
        <form method="post" action="<?= url('pages/item_delete.php') ?>" onsubmit="return confirm('Delete this listing permanently?');" style="margin:0; display:contents;">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= e((string)$item['id']) ?>">
          <button class="tx-action primary" type="submit">Delete</button>
        </form>
      </div>
    <?php else: ?>
      <div class="rental-policy" style="margin-top: 10px;">
        <label>
          <input type="checkbox" name="accept_return_policy" value="1" form="rentalForm" required>
          <span>I have read and agree to the <a href="<?= url('pages/guidelines.php?return_to=' . urlencode('pages/item_view.php?id=' . $item['id'])) ?>#return-policy">Rental Return Policy</a>.</span>
        </label>
      </div>
      <form method="post" class="item-user-actions">
        <?= csrf_field() ?>
        <button type="submit" name="action" value="message" class="btn-icon" title="Message Owner"><i class="fa-regular fa-comment-dots"></i></button>
        <button type="submit" name="action" value="request" form="rentalForm" class="btn-rent" <?= ((int)$item['quantity'] < 1 || $item['status'] !== 'Available') ? 'disabled style="opacity:0.5; cursor:not-allowed;"' : '' ?>>
          <i class="fa-solid fa-cart-shopping"></i> Rent Now
        </button>
      </form>
    <?php endif; ?>
  </div>
  </div>
</div>

<?php if (!$isAdmin): ?>
  <script>
    const rentalEndDate = document.getElementById('rentalEndDate');
    const rentalReturnTime = document.getElementById('rentalReturnTime');
    const rentalTotal = document.getElementById('rentalTotal');
    const dayRentalFields = document.getElementById('dayRentalFields');
    const hourRentalFields = document.getElementById('hourRentalFields');
    const basePrice = <?= json_encode((float)$item['price']) ?>;
    const hourlyRate = basePrice / 24;

    const pad = value => String(value).padStart(2, '0');
    const tomorrow = new Date(Date.now() + 86400000);
    if (rentalEndDate) {
      rentalEndDate.value = tomorrow.getFullYear() + '-' + pad(tomorrow.getMonth() + 1) + '-' + pad(tomorrow.getDate()) + 'T' + pad(tomorrow.getHours()) + ':' + pad(tomorrow.getMinutes());
    }
    if (rentalReturnTime) {
      const nextHour = new Date(Date.now() + 3600000);
      rentalReturnTime.value = pad(nextHour.getHours()) + ':' + pad(nextHour.getMinutes());
    }

      function formatPeso(amount) {
        return '₱' + amount.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
      }

      function updateRentalTotal() {
        const selectedMode = document.querySelector('input[name="rental_mode"]:checked')?.value || 'day';
        if (selectedMode === 'hour') {
          if (!rentalReturnTime?.value) {
            rentalTotal.textContent = formatPeso(hourlyRate);
            return;
          }
          const [hh, mm] = rentalReturnTime.value.split(':').map(Number);
          const now = new Date();
          const end = new Date();
          end.setHours(hh || 0, mm || 0, 0, 0);
          if (end <= now) end.setDate(end.getDate() + 1);
          const hours = Math.max(1, Math.min(24, Math.ceil((end - now) / 3600000)));
          rentalTotal.textContent = formatPeso(hourlyRate * hours);
        } else {
          if (!rentalEndDate?.value) {
            rentalTotal.textContent = '₱0.00';
            return;
          }
          const today = new Date();
          const end = new Date(rentalEndDate.value);
          const days = Math.max(1, Math.min(365, Math.ceil((end - today) / 86400000)));
          rentalTotal.textContent = formatPeso(basePrice * days);
        }
      }

      document.querySelectorAll('input[name="rental_mode"]').forEach(option => {
        option.addEventListener('change', () => {
          const hourly = option.value === 'hour' && option.checked;
          dayRentalFields.style.display = hourly ? 'none' : 'block';
          hourRentalFields.style.display = hourly ? 'block' : 'none';
          rentalEndDate.required = !hourly;
          rentalReturnTime.required = hourly;
          updateRentalTotal();
        });
      });
      rentalEndDate?.addEventListener('change', updateRentalTotal);
      rentalReturnTime?.addEventListener('change', updateRentalTotal);
      rentalReturnTime?.addEventListener('input', updateRentalTotal);
      updateRentalTotal();
    </script>
  <?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>