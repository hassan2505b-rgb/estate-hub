<?php
require_once __DIR__ . '/includes/functions.php';

unset($_SESSION['user_id']);
session_regenerate_id(true);
flash('success', 'You have been signed out. We hope to see you again soon.');
redirect('index.php');
