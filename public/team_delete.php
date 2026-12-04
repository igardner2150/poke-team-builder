<?php
require __DIR__ . '/../src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('teams.php');
}
require_csrf();
$user = Auth::requireLogin('teams.php');
$id = (int)($_POST['team_id'] ?? 0);
if (TeamRepository::delete($id, $user['user_id'])) {
    flash('success', 'Team deleted.');
} else {
    flash('error', 'That team was not found.');
}
redirect('teams.php');
