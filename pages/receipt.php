<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$pdo = db();
$user = current_user();
$id = get_str('id');

if ($id === '') {
    flash('error', 'Invalid receipt.');
    redirect('pages/transactions.php');
}

$stmt = $pdo->prepare(
    'SELECT t.*, i.name AS item_name,
            o.full_name AS owner_name,
            r.full_name AS renter_name
     FROM transactions t
     JOIN items i ON i.id = t.item_id
     JOIN users o ON o.id = t.owner_id
     JOIN users r ON r.id = t.renter_id
     WHERE t.id = :id'
);
$stmt->execute([':id' => $id]);
$tx = $stmt->fetch();

$isAdmin = is_admin();
$isParty = $tx && ($tx['owner_id'] === $user['id'] || $tx['renter_id'] === $user['id']);
if (!$tx || (!$isAdmin && !$isParty)) {
    http_response_code(404);
    die('Receipt not found.');
}

$pageTitle = 'Rental Receipt · CrossRent';
require __DIR__ . '/../includes/header.php';
?>
<div class="home-container" style="max-width: 680px; padding-bottom: 40px;">
  <div class="receipt-controls">
    <a href="<?= url(is_admin() ? 'pages/admin/transactions.php' : 'pages/transactions.php') ?>" class="receipt-back">
      <i class="fa-solid fa-arrow-left"></i> Back
    </a>
    <button type="button" onclick="window.print()" class="receipt-print"><i class="fa-solid fa-print"></i> Print receipt</button>
  </div>

  <article class="thermal-receipt" id="rentalReceipt">
    <header class="receipt-heading">
      <p class="receipt-store">Cross<span>Rent</span></p>
      <p class="receipt-tagline">CAMPUS RENTAL SERVICE</p>
      <div class="receipt-rule"></div>
      <h1>*** RENTAL RECEIPT ***</h1>
      <div class="receipt-meta">
        <span>RECEIPT: <?= e($tx['id']) ?></span>
        <span>TXN #<?= e($tx['id']) ?></span>
      </div>
    </header>

    <div class="receipt-rule"></div>
    <div class="receipt-data">
      <div class="receipt-row"><span>DATE</span><strong><?= e(format_timestamp($tx['created_at'])) ?></strong></div>
      <div class="receipt-row"><span>STATUS</span><strong class="receipt-status"><?= e(strtoupper($tx['status'] === 'cancelled' && $tx['cancellation_reason'] === 'declined' ? 'Declined' : $tx['status'])) ?></strong></div>
    </div>

    <div class="receipt-rule"></div>
    <div class="receipt-lines">
      <div class="receipt-line receipt-line-head"><span>RENTAL ITEM</span><span>AMOUNT</span></div>
      <div class="receipt-line"><span><?= e($tx['item_name']) ?></span><strong><?= format_price($tx['rent_price']) ?></strong></div>
      <div class="receipt-line receipt-subline"><span>Rental period: <?= e($tx['rent_period']) ?></span><span></span></div>
    </div>

    <div class="receipt-rule"></div>
    <div class="receipt-total">
      <span>RENTAL TOTAL</span>
      <strong><?= format_price($tx['rent_price']) ?></strong>
    </div>

    <div class="receipt-rule"></div>
    <div class="receipt-data">
      <div class="receipt-row receipt-block"><span>RENTER</span><strong><?= e($tx['renter_name']) ?></strong></div>
      <div class="receipt-row receipt-block"><span>OWNER</span><strong><?= e($tx['owner_name']) ?></strong></div>
      <div class="receipt-row receipt-block"><span>CLAIM LOCATION</span><strong><?= e($tx['claim_location'] ?: 'HCDC Campus') ?></strong></div>
      <?php if ($tx['rented_at']): ?>
        <div class="receipt-row"><span>RENTED AT</span><strong><?= e(format_timestamp($tx['rented_at'])) ?></strong></div>
      <?php endif; ?>
      <?php if ($tx['returned_at']): ?>
        <div class="receipt-row"><span>RETURNED AT</span><strong><?= e(format_timestamp($tx['returned_at'])) ?></strong></div>
      <?php endif; ?>
      <?php if (!empty($tx['deadline_at'])): ?>
        <div class="receipt-row"><span>RETURN BY</span><strong><?= e(format_timestamp($tx['deadline_at'])) ?></strong></div>
      <?php endif; ?>
      <?php if ((float)($tx['penalty_amount'] ?? 0) > 0): ?>
        <div class="receipt-row"><span>LATE PENALTY</span><strong><?= format_price($tx['penalty_amount']) ?></strong></div>
      <?php endif; ?>
    </div>

    <div class="receipt-rule"></div>
    <footer class="receipt-thanks">
      RETURN POLICY: RETURN BY THE DEADLINE<br>
      AND IN THE SAME CONDITION RECEIVED
    </footer>
  </article>
</div>
<style>
.receipt-controls {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
  max-width: 430px;
  margin: 0 auto 18px;
}
.receipt-controls .receipt-back { margin: 0; }
.thermal-receipt {
  position: relative;
  max-width: 430px;
  margin: 0 auto;
  padding: 28px 30px;
  color: #242424;
  background: #fff !important;
  border: 1px solid #e2e2e2 !important;
  border-radius: 2px !important;
  box-shadow: 0 12px 35px rgba(0,0,0,.12) !important;
  font-family: "Courier New", monospace;
  font-size: 13px;
}
.receipt-heading { text-align: center; }
.receipt-store {
  margin: 0;
  font-family: Inter, Arial, sans-serif;
  font-size: 22px;
  font-weight: 800;
  letter-spacing: -.04em;
}
.receipt-store span { color: var(--primary); }
.receipt-tagline {
  margin: 3px 0 12px;
  font-size: 10px;
  letter-spacing: .11em;
}
.receipt-heading h1 {
  margin: 12px 0;
  font-family: "Courier New", monospace;
  font-size: 18px;
  letter-spacing: .04em;
}
.receipt-meta {
  display: flex;
  flex-direction: column;
  gap: 4px;
  font-size: 11px;
  overflow-wrap: anywhere;
}
.receipt-rule {
  margin: 14px 0;
  border-top: 1px dashed #555;
}
.receipt-data { display: grid; gap: 9px; }
.receipt-row {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 14px;
}
.receipt-row > span,
.receipt-line-head { color: #555; }
.receipt-row strong {
  max-width: 70%;
  text-align: right;
  overflow-wrap: anywhere;
}
.receipt-status { text-transform: uppercase; }
.receipt-block { display: block; }
.receipt-block strong {
  display: block;
  max-width: none;
  margin-top: 4px;
  text-align: left;
}
.receipt-line {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  margin: 8px 0;
}
.receipt-line > span:first-child { overflow-wrap: anywhere; }
.receipt-line-head {
  font-size: 11px;
  font-weight: 700;
}
.receipt-subline {
  color: #555;
  font-size: 11px;
}
.receipt-total {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  font-size: 15px;
  font-weight: 800;
}
.receipt-thanks {
  text-align: center;
  font-size: 11px;
  font-weight: 700;
  line-height: 1.7;
  letter-spacing: .05em;
}
.receipt-print {
  flex: 0 0 auto;
  min-height: 44px;
  border: 0;
  border-radius: 12px;
  padding: 10px 15px;
  background: var(--primary);
  color: #fff;
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
}
@media (max-width: 480px) {
  .receipt-controls { align-items: flex-start; }
  .thermal-receipt { padding: 22px 18px; }
}
@media print {
  @page { size: 80mm auto; margin: 5mm; }
  body { background: #fff !important; padding: 0 !important; }
  body * { visibility: hidden !important; }
  #rentalReceipt, #rentalReceipt * { visibility: visible !important; }
  #rentalReceipt {
    position: absolute;
    left: 0;
    top: 0;
    width: 70mm;
    max-width: none;
    padding: 4mm;
    border: 0 !important;
    border-radius: 0 !important;
    box-shadow: none !important;
    font-size: 10pt;
  }
  .receipt-controls { display: none !important; }
}
</style>
<?php require __DIR__ . '/../includes/footer.php'; ?>
