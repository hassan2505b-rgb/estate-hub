<?php
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('properties.php');
}
verify_csrf();

$back = $_SERVER['HTTP_REFERER'] ?? url('properties.php');
if (!preg_match('#^https?://#i', $back)) {
    $back = url('properties.php');
}

$propertyId = (int) ($_POST['property_id'] ?? 0);
$action = ($_POST['action'] ?? 'save') === 'remove' ? 'remove' : 'save';

if ($propertyId <= 0) {
    flash('error', 'Property not found.');
    header('Location: ' . $back);
    exit;
}

$user = current_user();
if (!$user) {
    flash('error', 'Please sign in to save residences to your shortlist.');
    redirect('login.php?redirect=' . urlencode($_SERVER['HTTP_REFERER'] ?? url('properties.php')));
}

$exists = db()->prepare('SELECT id FROM properties WHERE id = ?');
$exists->execute([$propertyId]);
if (!$exists->fetchColumn()) {
    flash('error', 'Property not found.');
    header('Location: ' . $back);
    exit;
}

if ($action === 'remove') {
    $stmt = db()->prepare('DELETE FROM saved_properties WHERE user_id = ? AND property_id = ?');
    $stmt->execute([$user['id'], $propertyId]);
    flash('success', 'Removed from your shortlist.');
} else {
    $stmt = db()->prepare('INSERT IGNORE INTO saved_properties (user_id, property_id) VALUES (?, ?)');
    $stmt->execute([$user['id'], $propertyId]);
    flash('success', 'Saved to your shortlist. View it any time in your account.');
}

header('Location: ' . $back);
exit;
