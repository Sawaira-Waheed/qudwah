<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

// Sirf ye courses allow honge (form ke options se match karte hain)
const ALLOWED_COURSES = [
    'Noorani Qaida',
    'Daily Prayers & Masnoon Supplications',
    'Nazra & Quranic Tajweed',
    'Quranic Translation & Tafseer',
    'Hadith Studies & Seerah',
    'Not sure yet',
];

/** JSON response bhej kar script rok deta hai. */
function respond(int $code, array $body): void
{
    http_response_code($code);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Request ka data JSON se lega, nahi to form fields se. */
function requestData(): array
{
    $json = json_decode(file_get_contents('php://input') ?: '', true);
    return is_array($json) ? $json : $_POST;
}

/** Text ko saaf karta hai: spaces hatata hai, HTML tags nikalta hai, length limit lagata hai. */
function clean(mixed $value, int $max): string
{
    $value = is_string($value) ? trim(strip_tags($value)) : '';
    return mb_substr($value, 0, $max);
}

// Sirf POST request qabool hogi
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['ok' => false, 'message' => 'Method not allowed.']);
}

$data = requestData();

// Honeypot: insaan ye hidden field nahi bharta, bot bharta hai
if (!empty($data['website'])) {
    respond(200, ['ok' => true, 'message' => 'JazakAllah Khair!']);
}

$name    = clean($data['name'] ?? '', 120);
$email   = clean($data['email'] ?? '', 190);
$phone   = preg_replace('/\D/', '', (string)($data['phone'] ?? '')) ?? '';
$country = clean($data['country'] ?? '', 80);
$course  = clean($data['course'] ?? '', 150);
$message = clean($data['message'] ?? '', 1000);

// Validation
$errors = [];
if (mb_strlen($name) < 2) {
    $errors['name'] = 'Please enter your name.';
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please enter a valid email.';
}
if (strlen($phone) < 7 || strlen($phone) > 15) {
    $errors['phone'] = 'Please enter a valid mobile number.';
}
if (!in_array($course, ALLOWED_COURSES, true)) {
    $errors['course'] = 'Please choose a course.';
}

if ($errors) {
    respond(422, ['ok' => false, 'message' => 'Please check the form.', 'errors' => $errors]);
}

$ip  = $_SERVER['REMOTE_ADDR'] ?? null;
$pdo = db();

// Spam rok: ek IP se 10 minute mein zyada se zyada 5 submissions
$check = $pdo->prepare(
    'SELECT COUNT(*) FROM enrollments
     WHERE ip_address = :ip AND created_at > (NOW() - INTERVAL 10 MINUTE)'
);
$check->execute([':ip' => $ip]);
if ((int)$check->fetchColumn() >= 5) {
    respond(429, ['ok' => false, 'message' => 'Too many requests. Please WhatsApp us instead.']);
}

// Data save karein (prepared statement se SQL injection se bachav)
$insert = $pdo->prepare(
    'INSERT INTO enrollments (full_name, email, phone, country, course, message, ip_address, user_agent)
     VALUES (:name, :email, :phone, :country, :course, :message, :ip, :ua)'
);
$insert->execute([
    ':name'    => $name,
    ':email'   => $email !== '' ? $email : null,
    ':phone'   => $phone,
    ':country' => $country,
    ':course'  => $course,
    ':message' => $message !== '' ? $message : null,
    ':ip'      => $ip,
    ':ua'      => mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
]);

respond(201, ['ok' => true, 'message' => 'JazakAllah Khair! Our team will contact you soon.']);