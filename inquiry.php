<?php
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('properties.php');
}
verify_csrf();

$propertyId = (int) ($_POST['property_id'] ?? 0);
$name       = trim((string) ($_POST['name'] ?? ''));
$email      = trim((string) ($_POST['email'] ?? ''));
$phone      = trim((string) ($_POST['phone'] ?? ''));
$message    = trim((string) ($_POST['message'] ?? ''));

$errors = [];
if (mb_strlen($name) < 2) {
    $errors[] = 'Please enter your name.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address.';
}
if ($phone !== '' && !preg_match('/^[0-9+\-\s()]{6,20}$/', $phone)) {
    $errors[] = 'Please enter a valid phone number.';
}

$stmt = db()->prepare('SELECT id, title, slug FROM properties WHERE id = ?');
$stmt->execute([$propertyId]);
$property = $stmt->fetch();

if (!$property && $propertyId > 0) {
    $errors[] = 'Property not found.';
}

$back = $property ? 'property.php?slug=' . rawurlencode($property['slug']) . '#enquire' : 'properties.php';

if ($errors) {
    $_SESSION['inquiry_old'] = ['name' => $name, 'email' => $email, 'phone' => $phone, 'message' => $message];
    flash('error', implode(' ', $errors));
    redirect($back);
}

$insert = db()->prepare(
    'INSERT INTO inquiries (property_id, name, email, phone, message) VALUES (?, ?, ?, ?, ?)'
);
$insert->execute([
    $property ? (int) $property['id'] : null,
    $name,
    $email,
    $phone !== '' ? $phone : null,
    $message !== '' ? $message : null,
]);

flash('success', 'Thank you — your enquiry has reached our advisory desk. We will reply within one working day.');
redirect($back);
