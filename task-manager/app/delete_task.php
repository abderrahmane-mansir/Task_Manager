<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	header('Location: index.php');
	exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id) {
	header('Location: index.php?error=invalid_task');
	exit;
}

$delete = $pdo->prepare('DELETE FROM tasks WHERE id = :id');
$delete->execute(['id' => $id]);

header('Location: index.php?success=task_deleted');
exit;

