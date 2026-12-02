<?php
declare(strict_types=1);

require __DIR__ . '/auth.php';
require_admin();

const EXPORT_STATUSES = ['new', 'contacted', 'trial_booked', 'enrolled', 'closed'];

$filter = in_array($_GET['filter'] ?? '', EXPORT_STATUSES, true) ? $_GET['filter'] : '';
$q      = trim((string)($_GET['q'] ?? ''));

$where  = [];
$params = [];
if ($filter !== '') { $where[] = 'status = :status'; $params[':status'] = $filter; }
if ($q !== '') { $where[] = '(full_name LIKE :q OR phone LIKE :q OR email LIKE :q)'; $params[':q'] = '%' . $q . '%'; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = db()->prepare(
    "SELECT id, created_at, full_name, email, phone, country, course, status, message
     FROM enrollments $whereSql ORDER BY created_at DESC"
);
$stmt->execute($params);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="qudwah-enrollments-' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Urdu/Arabic correctly
fputcsv($out, ['ID', 'Date', 'Name', 'Email', 'Phone', 'Country', 'Course', 'Status', 'Message']);
while ($row = $stmt->fetch()) {
    // Phone is stored as digits only (country code first), so it is safe in spreadsheets
    fputcsv($out, [
        $row['id'], $row['created_at'], $row['full_name'], $row['email'],
                '="' . $row['phone'] . '"', $row['country'], $row['course'], $row['status'], $row['message'],
    ]);
}
fclose($out);
exit;