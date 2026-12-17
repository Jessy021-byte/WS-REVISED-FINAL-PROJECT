<?php
// Reusable helper functions used across the whole application.
require_once __DIR__ . '/../config/database.php';

/* ---------- Output & URLs ---------- */
// Escapes text before showing it in HTML.
function e(?string $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

// Builds a complete application URL.
function url(string $path = ''): string {
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}
// Redirects to another application page.
function redirect(string $path): void { header('Location: ' . url($path)); exit; }

/* ---------- Logging (file handling) ---------- */
// Writes an error message to the error log.
function log_error(string $msg): void {
    @file_put_contents(LOG_FILE, '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL, FILE_APPEND);
}
// Writes a user activity record to the activity log.
function log_activity(string $action, string $details): void {
    $file = dirname(LOG_FILE) . '/activity.log';
    @file_put_contents($file, '[' . date('Y-m-d H:i:s') . "] $action | $details" . PHP_EOL, FILE_APPEND);
}

/* ---------- Flash messages ---------- */
// Stores a temporary message for the next page.
function flash(string $key, string $msg): void { $_SESSION['flash'][$key] = $msg; }
// Gets and removes a temporary message.
function take_flash(string $key): ?string {
    $m = $_SESSION['flash'][$key] ?? null; unset($_SESSION['flash'][$key]); return $m;
}

/* ---------- CSRF (extra security) ---------- */
// Creates or returns the current CSRF token.
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
// Builds a hidden CSRF input field.
function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}
// Stops the request if the CSRF token is invalid.
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400); die('Invalid request token. Please refresh and try again.');
    }
}

/* ---------- Input helpers ---------- */
// Reads and trims a POST text value.
function post_str(string $k): string { return trim($_POST[$k] ?? ''); }
// Reads and trims a GET text value.
function get_str(string $k): string  { return trim($_GET[$k]  ?? ''); }

/* ---------- Validation ---------- */
// Checks required POST fields and returns errors.
function validate_required(array $fields): array {
    $err = [];
    foreach ($fields as $key => $label) {
        if (trim($_POST[$key] ?? '') === '') $err[$key] = "$label is required.";
    }
    return $err;
}
// Checks whether an email belongs to HCDC.
function validate_hcdc_email(string $email): bool {
    return (bool)preg_match('/^[A-Za-z0-9._%+-]+@hcdc\.edu\.ph$/i', $email);
}
// Checks the minimum password length.
function validate_password(string $pwd): ?string {
    return strlen($pwd) < 8 ? 'Password must be at least 8 characters.' : null;
}
// Checks whether a value is numeric and above a minimum.
function validate_number($value, float $min = 0): ?string {
    if (!is_numeric($value)) return 'Must be a valid number.';
    if ((float)$value < $min) return "Must be at least $min.";
    return null;
}

/* ---------- Formatting ---------- */
// Formats a number as Philippine peso currency.
function format_price($amount): string { return '₱' . number_format((float)$amount, 2); }
// Formats a date and time for display.
function format_datetime(?string $ts): string {
    return $ts ? date('M j, Y · g:i A', strtotime($ts)) : 'Pending';
}
// Formats a timestamp using the datetime helper.
function format_timestamp(?string $ts): string {
    return format_datetime($ts);
}

// Generates the next formatted primary ID (e.g. TXN-000013) for a table.
function next_formatted_id(PDO $pdo, string $table, string $prefix, int $pad): string {
    $prefixLen = strlen($prefix) + 1;
    $stmt = $pdo->query("SELECT IFNULL(MAX(CAST(SUBSTRING(id, {$prefixLen}) AS UNSIGNED)), 0) + 1 FROM `{$table}` WHERE id LIKE '{$prefix}%'");
    $next = (int)$stmt->fetchColumn();
    return $prefix . str_pad((string)$next, $pad, '0', STR_PAD_LEFT);
}

// Creates a notification for a user.
function create_notification(PDO $pdo, string $userId, string $title, string $body, string $link): void {
    if ($userId === '' || !preg_match('#^pages/[A-Za-z0-9_./?=&-]+$#', $link)) {
        throw new InvalidArgumentException('Invalid notification recipient or link.');
    }

    if ($title === 'New message') {
        $find = $pdo->prepare(
            'SELECT id, body FROM notifications
             WHERE user_id = :user_id AND title = :title AND link = :link AND is_read = 0
             ORDER BY created_at DESC LIMIT 1'
        );
        $find->execute([':user_id' => $userId, ':title' => $title, ':link' => $link]);
        $existing = $find->fetch();

        if ($existing) {
            $count = preg_match('/ · (\d+) new messages$/', (string)$existing['body'], $matches)
                ? ((int)$matches[1] + 1)
                : 2;
            $updatedBody = preg_replace('/ · \d+ new messages$/', '', (string)$existing['body']) . ' · ' . $count . ' new messages';
            $update = $pdo->prepare(
                'UPDATE notifications SET body = :body, created_at = CURRENT_TIMESTAMP
                 WHERE id = :id AND user_id = :user_id'
            );
            $update->execute([':body' => $updatedBody, ':id' => (string)$existing['id'], ':user_id' => $userId]);
            return;
        }
    }

    $notificationId = next_formatted_id($pdo, 'notifications', 'NTF-', 6);
    $stmt = $pdo->prepare(
        'INSERT INTO notifications (id, user_id, title, body, link)
         VALUES (:id, :user_id, :title, :body, :link)'
    );
    $stmt->execute([':id' => $notificationId, ':user_id' => $userId, ':title' => $title, ':body' => $body, ':link' => $link]);
}

// Counts a user's unread notifications.
function unread_notification_count(PDO $pdo, string $userId): int {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0');
    $stmt->execute([':user_id' => $userId]);
    return (int)$stmt->fetchColumn();
}

// Builds the notification bell HTML.
function notification_bell(int $unreadCount): string {
    $badge = $unreadCount > 0
        ? '<span class="notification-count">' . ($unreadCount > 99 ? '99+' : $unreadCount) . '</span>'
        : '';

    return '<a class="notification-bell" href="' . e(url('pages/notifications.php')) . '" aria-label="Notifications'
        . ($unreadCount > 0 ? ', ' . $unreadCount . ' unread' : '') . '" title="Notifications">'
        . '<i class="fa-regular fa-bell" aria-hidden="true"></i>' . $badge . '</a>';
}

/* ---------- Data accessors (with JOINs) ---------- */
// Returns a list of greeting quotes.
function get_greeting_quotes(): array {
    return [
        'Rent smart, live better.',
        'Borrow what you need, share what you have.',
        'Your campus marketplace awaits.',
        'Save money. Reduce waste. Rent it.',
        'Trusted rentals within HCDC.',
    ];
}

// Gets all categories from the database.
function get_categories(PDO $pdo): array {
    try { return $pdo->query('SELECT * FROM categories ORDER BY name ASC')->fetchAll(); }
    catch (PDOException $e) { log_error('get_categories: ' . $e->getMessage()); return []; }
}

// Gets items, with optional search and category filters.
function get_items(PDO $pdo, string $search = '', string $categorySlug = ''): array {
    $sql = 'SELECT i.*, c.name AS category_name, c.slug AS category_slug,
                   u.full_name AS owner_name, u.email AS owner_email
            FROM items i
            JOIN categories c ON c.id = i.category_id
            JOIN users u      ON u.id = i.owner_id
            WHERE 1=1';
    $params = [];
    if ($search !== '') {
        // NOTE: use distinct placeholders (native prepares don't allow reuse)
        $sql .= ' AND (i.name LIKE :s1 OR i.description LIKE :s2 OR c.name LIKE :s3)';
        $like = '%' . $search . '%';
        $params[':s1'] = $params[':s2'] = $params[':s3'] = $like;
    }
    if ($categorySlug !== '' && $categorySlug !== 'all') {
        $sql .= ' AND c.slug = :slug';
        $params[':slug'] = $categorySlug;
    }
    $sql .= ' ORDER BY i.created_at DESC';
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (PDOException $e) { log_error('get_items: ' . $e->getMessage()); return []; }
}

/* ---------- File upload (file handling) ---------- */
// Validates and saves an uploaded item image.
function upload_image(array $file, string $prefix = 'item'): array {
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) return [null, null];
    if ($file['error'] !== UPLOAD_ERR_OK) return [null, 'Upload failed. Please try again.'];
    if ($file['size'] > 3 * 1024 * 1024)  return [null, 'Image must be under 3 MB.'];
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $info = @getimagesize($file['tmp_name']);
    if (!$info || !isset($allowed[$info['mime']])) return [null, 'Only JPG, PNG, or WEBP allowed.'];
    if (!is_dir(UPLOAD_DIR)) @mkdir(UPLOAD_DIR, 0775, true);
    $name = $prefix . '_' . bin2hex(random_bytes(6)) . '.' . $allowed[$info['mime']];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) {
        return [null, 'Could not save the uploaded image.'];
    }
    return ['uploads/' . $name, null];
}

/* ---------- Page helpers ---------- */
// Gets the name of the current PHP page.
function current_page(): string { return basename($_SERVER['PHP_SELF'] ?? ''); }

/* ---------- HCDC Program and Course Lists ---------- */
function hcdc_program_course_options(): array {
    return [
        'College of Arts and Sciences' => ['Bachelor of Arts in English', 'Bachelor of Arts in Political Science', 'Bachelor of Science in Psychology'],
        'College of Business and Accountancy' => ['Bachelor of Science in Accountancy', 'Bachelor of Science in Accounting Information System', 'Bachelor of Science in Business Administration', 'Bachelor of Science in Hospitality Management', 'Bachelor of Science in Tourism Management'],
        'College of Engineering and Technology' => ['Bachelor of Science in Computer Science', 'Bachelor of Science in Information Technology', 'Associate in Computer Technology'],
        'College of Criminal Justice Education' => ['Bachelor of Science in Criminology'],
        'College of Engineering and Architecture' => ['Bachelor of Science in Civil Engineering', 'Bachelor of Science in Electrical Engineering', 'Bachelor of Science in Electronics Engineering', 'Bachelor of Science in Mechanical Engineering', 'Bachelor of Science in Architecture'],
        'College of Education' => ['Bachelor of Elementary Education', 'Bachelor of Secondary Education', 'Bachelor of Physical Education', 'Bachelor of Technical-Vocational Teacher Education'],
        'College of Nursing' => ['Bachelor of Science in Nursing'],
        'Senior High School' => ['STEM', 'HUMSS', 'ABM', 'TVL'],
    ];
}

/**
 * Automatically sends a system message to the chat when a transaction updates.
 */
function send_system_message(PDO $pdo, string $itemId, string $ownerId, string $renterId, string $senderId, string $title, array $details) {
    try {
        // 1. Find or create the conversation
        $stmt = $pdo->prepare('SELECT id FROM conversations WHERE item_id = :item AND owner_id = :o AND renter_id = :r');
        $stmt->execute([':item' => $itemId, ':o' => $ownerId, ':r' => $renterId]);
        $convId = $stmt->fetchColumn();

        if (!$convId) {
            $convId = next_formatted_id($pdo, 'conversations', 'CONV-', 6);
            $pdo->prepare('INSERT INTO conversations (id, item_id, owner_id, renter_id) VALUES (:id, :i, :o, :r)')
                ->execute([':id' => $convId, ':i' => $itemId, ':o' => $ownerId, ':r' => $renterId]);
        }

        // 2. Format the message exactly like the screenshot
        $body = "📢 " . strtoupper($title) . "\n\n";
        $body .= "Item: " . $details['item_name'] . "\n";
        if (isset($details['renter_email'])) $body .= "Renter: " . $details['renter_email'] . "\n";
        if (isset($details['owner_email']))  $body .= "Owner: " . $details['owner_email'] . "\n";
        $body .= "Date/Time: " . date('n/j/Y, g:i:s A') . "\n\n";
        $body .= "Check status in Transactions.";

        // 3. Insert the message
        $msgId = next_formatted_id($pdo, 'messages', 'MSG-', 6);
        $pdo->prepare('INSERT INTO messages (id, conversation_id, sender_id, body) VALUES (:id, :c, :s, :t)')
            ->execute([':id' => $msgId, ':c' => $convId, ':s' => $senderId, ':t' => $body]);

        // 4. Bump the conversation to the top
        $pdo->prepare('UPDATE conversations SET updated_at = CURRENT_TIMESTAMP WHERE id = :id')
            ->execute([':id' => $convId]);

    } catch (PDOException $e) {
        log_error('system message failed: ' . $e->getMessage());
    }
}

/**
 * Checks rental transactions for upcoming or overdue deadlines,
 * and sends notifications to renters and owners as needed.
 */
function check_rental_deadline_notifications(PDO $pdo): void {
    $stmt = $pdo->query(
        'SELECT t.id, t.owner_id, t.renter_id, t.deadline_at, i.name AS item_name, o.role AS owner_role
         FROM transactions t JOIN items i ON i.id = t.item_id JOIN users o ON o.id = t.owner_id
         WHERE t.status = "rented" AND t.deadline_at IS NOT NULL'
    );
    foreach ($stmt->fetchAll() as $tx) {
        $deadline = strtotime($tx['deadline_at']);
        $secondsLeft = $deadline - time();
        $link = 'pages/transactions.php?tab=borrowing';
        if ($secondsLeft < 0) {
            $title = 'Rental overdue';
            $body = $tx['item_name'] . ' is overdue. Return it immediately to stop penalty charges.';
        } elseif ($secondsLeft <= 86400) {
            $title = 'Rental deadline approaching';
            $body = $tx['item_name'] . ' is due at ' . date('M j, Y g:i A', $deadline) . '.';
        } else continue;

        $recipients = [
            (string)$tx['renter_id'] => 'pages/transactions.php?tab=borrowing',
            (string)$tx['owner_id'] => ($tx['owner_role'] === 'admin'
                ? 'pages/admin/transactions.php?tab=lending'
                : 'pages/transactions.php?tab=borrowing'),
        ];
        foreach ($recipients as $recipientId => $recipientLink) {
            $existing = $pdo->prepare('SELECT id FROM notifications WHERE user_id = :uid AND title = :title AND link = :link AND is_read = 0 LIMIT 1');
            $existing->execute([':uid' => $recipientId, ':title' => $title, ':link' => $recipientLink]);
            if (!$existing->fetch()) create_notification($pdo, $recipientId, $title, $body, $recipientLink);
        }
    }
}