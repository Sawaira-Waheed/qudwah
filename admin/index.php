<?php
declare(strict_types=1);

require __DIR__ . '/auth.php';

const STATUSES = ['new', 'contacted', 'trial_booked', 'enrolled', 'closed'];

$error = '';

// ---------- Login ----------
if (isset($_POST['action']) && $_POST['action'] === 'login') {
    verify_csrf();
    $hash = config()['admin_password_hash'] ?? '';
    if ($hash !== '' && $hash !== 'PASTE_HASH_HERE' && password_verify($_POST['password'] ?? '', $hash)) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        header('Location: index.php');
        exit;
    }
    $error = 'Wrong password, or admin password is not configured in api/config.php.';
}

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

if (!is_admin()) {
    // ---------- Login screen ----------
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex">
  <title>Admin Login | Qudwah</title>
  <link rel="stylesheet" href="admin.css">
</head>
<body class="login-body">
  <form class="login-card" method="post" action="index.php">
    <img src="../assets/images/logo.jpg" alt="Qudwah logo">
    <h1>Admin login</h1>
    <?php if ($error): ?><p class="alert error"><?= e($error) ?></p><?php endif; ?>
    <input type="hidden" name="action" value="login">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label for="password">Password</label>
    <input type="password" id="password" name="password" required autofocus>
    <button type="submit" class="btn">Sign in</button>
  </form>
</body>
</html>
    <?php
    exit;
}

$pdo = db();

// ---------- Status update ----------
if (isset($_POST['action']) && $_POST['action'] === 'status') {
    verify_csrf();
    $status = $_POST['status'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);
    if ($id > 0 && in_array($status, STATUSES, true)) {
        $stmt = $pdo->prepare('UPDATE enrollments SET status = :status WHERE id = :id');
        $stmt->execute([':status' => $status, ':id' => $id]);
    }
    header('Location: index.php?' . http_build_query(array_intersect_key($_GET, ['filter' => 1, 'q' => 1])));
    exit;
}

// ---------- Filters ----------
$filter = in_array($_GET['filter'] ?? '', STATUSES, true) ? $_GET['filter'] : '';
$q      = trim((string)($_GET['q'] ?? ''));

$where  = [];
$params = [];
if ($filter !== '') {
    $where[] = 'status = :status';
    $params[':status'] = $filter;
}
if ($q !== '') {
    $where[] = '(full_name LIKE :q OR phone LIKE :q OR email LIKE :q)';
    $params[':q'] = '%' . $q . '%';
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$list = $pdo->prepare("SELECT * FROM enrollments $whereSql ORDER BY created_at DESC LIMIT 200");
$list->execute($params);
$rows = $list->fetchAll();

// Counts per status for the summary cards
$counts = array_fill_keys(STATUSES, 0);
$total = 0;
foreach ($pdo->query('SELECT status, COUNT(*) AS n FROM enrollments GROUP BY status') as $r) {
    $counts[$r['status']] = (int)$r['n'];
    $total += (int)$r['n'];
}

$token = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex">
  <title>Enrollments | Qudwah Admin</title>
  <link rel="stylesheet" href="admin.css">
</head>
<body>
  <header class="admin-top">
    <div class="wrap bar">
      <strong>Qudwah · Enrollments</strong>
      <nav>
        <a href="export.php?<?= e(http_build_query(['filter' => $filter, 'q' => $q])) ?>">Export CSV</a>
        <a href="index.php?logout=1">Logout</a>
      </nav>
    </div>
  </header>

  <main class="wrap">
    <section class="cards">
      <a class="card <?= $filter === '' ? 'on' : '' ?>" href="index.php"><span>Total</span><strong><?= $total ?></strong></a>
      <?php foreach (STATUSES as $s): ?>
        <a class="card <?= $filter === $s ? 'on' : '' ?>" href="index.php?filter=<?= e($s) ?>">
          <span><?= e(str_replace('_', ' ', ucfirst($s))) ?></span><strong><?= $counts[$s] ?></strong>
        </a>
      <?php endforeach; ?>
    </section>

    <form class="search" method="get" action="index.php">
      <input type="hidden" name="filter" value="<?= e($filter) ?>">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search by name, phone or email">
      <button class="btn" type="submit">Search</button>
    </form>

    <?php if (!$rows): ?>
      <p class="empty">No enrollments found.</p>
    <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Date</th><th>Name</th><th>Contact</th><th>Course</th><th>Message</th><th>Status</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td data-label="Date"><?= e(date('d M Y, H:i', strtotime($r['created_at']))) ?></td>
            <td data-label="Name"><strong><?= e($r['full_name']) ?></strong><small><?= e($r['country']) ?></small></td>
            <td data-label="Contact">
              <a href="https://wa.me/<?= e($r['phone']) ?>" target="_blank" rel="noopener">+<?= e($r['phone']) ?></a>
              <?php if ($r['email']): ?><small><?= e($r['email']) ?></small><?php endif; ?>
            </td>
            <td data-label="Course"><?= e($r['course']) ?></td>
            <td data-label="Message"><?= $r['message'] ? nl2br(e($r['message'])) : '<span class="muted">—</span>' ?></td>
            <td data-label="Status">
              <form method="post" action="index.php?<?= e(http_build_query(['filter' => $filter, 'q' => $q])) ?>" class="status-form">
                <input type="hidden" name="action" value="status">
                <input type="hidden" name="csrf" value="<?= e($token) ?>">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <select name="status" class="status s-<?= e($r['status']) ?>" onchange="this.form.submit()">
                  <?php foreach (STATUSES as $s): ?>
                    <option value="<?= e($s) ?>" <?= $s === $r['status'] ? 'selected' : '' ?>><?= e(str_replace('_', ' ', ucfirst($s))) ?></option>
                  <?php endforeach; ?>
                </select>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </main>
</body>
</html>