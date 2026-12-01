<?php
require __DIR__ . '/includes/header.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
require_csrf();
unset($_SESSION['user'], $_SESSION['last_order_number']);
session_regenerate_id(true);
redirect('index.php');
