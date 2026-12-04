<?php
require __DIR__ . '/../src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    Auth::logout();
    flash('info', 'You are logged out.');
}
redirect('index.php');
