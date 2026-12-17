<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$pdo = db();
$user = current_user();
check_rental_deadline_notifications($pdo);

$notificationFilter = get_str('filter');
if (!in_array($notificationFilter, ['all','read','unread'], true)) $notificationFilter = 'all';

$dateFrom = get_str('date_from');
$dateTo = get_str('date_to');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post_str('action');

    try {
        if ($action === 'read_all') {
            $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = :user_id AND is_read = 0');
            $stmt->execute([':user_id' => $user['id']]);
            flash('success', 'All notifications marked as read.');
            redirect('pages/notifications.php');
        }

        if ($action === 'open') {
            $notificationId = post_str('notification_id');
            $stmt = $pdo->prepare('SELECT link, title FROM notifications WHERE id = :id AND user_id = :user_id');
            $stmt->execute([':id' => $notificationId, ':user_id' => $user['id']]);
            $notification = $stmt->fetch();
            $link = $notification['link'] ?? false;

            if ($link === false) {
                flash('error', 'Notification not found.');
                redirect('pages/notifications.php');
            }

            if (($notification['title'] ?? '') === 'New message') {
                $matching = $pdo->prepare('SELECT id, body FROM notifications WHERE user_id = :user_id AND title = "New message" AND link = :link');
                $matching->execute([':user_id' => $user['id'], ':link' => $link]);
                foreach ($matching->fetchAll() as $chatNotification) {
                    $cleanBody = preg_replace('/ · \d+ new messages$/', '', (string)$chatNotification['body']);
                    $pdo->prepare('UPDATE notifications SET is_read = 1, body = :body WHERE id = :id AND user_id = :user_id')
                        ->execute([':body' => $cleanBody, ':id' => (string)$chatNotification['id'], ':user_id' => $user['id']]);
                }
            } else {
                $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :user_id')
                    ->execute([':id' => $notificationId, ':user_id' => $user['id']]);
            }

            if (!preg_match('#^pages/[A-Za-z0-9_./?=&-]+$#', $link)) {
                log_error('Invalid notification link for notification ' . $notificationId);
                flash('error', 'Could not open this notification.');
                redirect('pages/notifications.php');
            }

            redirect($link);
        }

        flash('error', 'Invalid notification action.');
    } catch (PDOException $e) {
        log_error('notification update: ' . $e->getMessage());
        flash('error', 'Could not update notifications.');
    }

    redirect('pages/notifications.php');
}

$query = 'SELECT id, title, body, link, is_read, created_at
          FROM notifications
          WHERE user_id = :user_id';

if ($notificationFilter === 'read') {
    $query .= ' AND is_read = 1';
} elseif ($notificationFilter === 'unread') {
    $query .= ' AND is_read = 0';
}

if ($dateFrom) {
    $query .= ' AND DATE(created_at) >= :date_from';
}

if ($dateTo) {
    $query .= ' AND DATE(created_at) <= :date_to';
}

$query .= ' ORDER BY created_at DESC
            LIMIT 100';

$stmt = $pdo->prepare($query);
$params = [':user_id' => $user['id']];

if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
    $params[':date_from'] = $dateFrom;
}

if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
    $params[':date_to'] = $dateTo;
}

$stmt->execute($params);
$rawNotifications = $stmt->fetchAll();
$groupedNotifications = [];
foreach ($rawNotifications as $notification) {
    $isUnreadMessage = ($notification['title'] === 'New message') && !(int)$notification['is_read'];
    $key = $isUnreadMessage
        ? 'message|' . $notification['link']
        : 'notification|' . $notification['id'];

    if ($isUnreadMessage && isset($groupedNotifications[$key])) {
        $groupedNotifications[$key]['is_read'] = (int)$groupedNotifications[$key]['is_read'] && (int)$notification['is_read'];
        $existingCount = 1;
        if (preg_match('/ · (\d+) new messages$/', (string)$groupedNotifications[$key]['body'], $matches)) {
            $existingCount = (int)$matches[1];
        }
        $newCount = preg_match('/ · (\d+) new messages$/', (string)$notification['body'], $matches)
            ? (int)$matches[1]
            : 1;
        $baseBody = preg_replace('/ · \d+ new messages$/', '', (string)$groupedNotifications[$key]['body']);
        $groupedNotifications[$key]['body'] = $baseBody . ' · ' . ($existingCount + $newCount) . ' new messages';
        continue;
    }

    $groupedNotifications[$key] = $notification;
}
$notifications = array_values($groupedNotifications);

$pageTitle = 'Notifications · CrossRent';
require __DIR__ . '/../includes/header.php';
?>
<section class="home-container notifications-page">
  <header class="notifications-heading">
    <div>
      <h1>Notifications</h1>
      <p class="text-muted">Updates about your rentals and messages.</p>
    </div>
    <?php if (unread_notification_count($pdo, (string)$user['id']) > 0): ?>
      <form method="post">
        <?= csrf_field() ?>
        <button type="submit" name="action" value="read_all" class="notifications-read-all">Mark all read</button>
      </form>
    <?php endif; ?>
  </header>

  <nav class="notification-filters tabs" style="margin-bottom:14px;">
    <a class="<?= $notificationFilter === 'all' ? 'active' : '' ?>" href="?filter=all<?= $dateFrom !== '' ? '&date_from=' . urlencode($dateFrom) : '' ?><?= $dateTo !== '' ? '&date_to=' . urlencode($dateTo) : '' ?>">All</a>
    <a class="<?= $notificationFilter === 'unread' ? 'active' : '' ?>" href="?filter=unread<?= $dateFrom !== '' ? '&date_from=' . urlencode($dateFrom) : '' ?><?= $dateTo !== '' ? '&date_to=' . urlencode($dateTo) : '' ?>">Unread</a>
    <a class="<?= $notificationFilter === 'read' ? 'active' : '' ?>" href="?filter=read<?= $dateFrom !== '' ? '&date_from=' . urlencode($dateFrom) : '' ?><?= $dateTo !== '' ? '&date_to=' . urlencode($dateTo) : '' ?>">Read</a>
  </nav>

  <form method="get" class="notification-date-filter">
    <input type="hidden" name="filter" value="<?= e($notificationFilter) ?>">
    <label>From<input type="date" name="date_from" value="<?= e($dateFrom) ?>" class="input-box"></label>
    <label>To<input type="date" name="date_to" value="<?= e($dateTo) ?>" class="input-box"></label>
    <button type="submit">Filter</button>
    <?php if ($dateFrom !== '' || $dateTo !== ''): ?>
      <a href="?filter=<?= e($notificationFilter) ?>">Clear</a>
    <?php endif; ?>
  </form>

  <?php if (!$notifications): ?>
    <div class="notifications-empty">
      <i class="fa-regular fa-bell-slash" aria-hidden="true"></i>
      <strong>You're all caught up</strong>
      <span>New rental and message updates will appear here.</span>
    </div>
  <?php else: ?>
    <div class="notifications-list">
      <?php foreach ($notifications as $notification):
        $messageCount = 1;
        if (!$notification['is_read'] && preg_match('/ · (\d+) new messages$/', (string)$notification['body'], $countMatch)) {
            $messageCount = (int)$countMatch[1];
        }
        $notificationBody = preg_replace('/ · \d+ new messages$/', '', (string)$notification['body']);
      ?>
        <form method="post" class="notification-form">
          <?= csrf_field() ?>
          <input type="hidden" name="notification_id" value="<?= e((string)$notification['id']) ?>">
          <button type="submit" name="action" value="open" class="notification-item <?= $notification['is_read'] ? 'is-read' : 'is-unread' ?>">
            <span class="notification-icon"><i class="fa-regular fa-bell" aria-hidden="true"></i></span>
            <span class="notification-copy">
              <strong><?= e($notification['title']) ?></strong>
              <span><?= e($notificationBody) ?></span>
              <time><?= e(format_timestamp($notification['created_at'])) ?></time>
            </span>
            <?php if (!$notification['is_read']): ?><span class="notification-unread-dot" aria-label="Unread"></span><?php endif; ?>
            <?php if (!$notification['is_read'] && $messageCount > 1): ?><span class="notification-message-count"><?= $messageCount ?></span><?php endif; ?>
          </button>
        </form>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
