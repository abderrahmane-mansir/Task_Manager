<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	header('Location: index.php');
	exit;
}

$action = $_POST['action'] ?? 'create';

if ($action === 'toggle') {
	$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

	if (!$id) {
		header('Location: index.php?error=invalid_task');
		exit;
	}

	$statement = $pdo->prepare('SELECT status FROM tasks WHERE id = :id');
	$statement->execute(['id' => $id]);
	$task = $statement->fetch();

	if (!$task) {
		header('Location: index.php?error=task_not_found');
		exit;
	}

	$newStatus = $task['status'] === 'completed' ? 'pending' : 'completed';
	$update = $pdo->prepare('UPDATE tasks SET status = :status, updated_at = CURRENT_TIMESTAMP WHERE id = :id');
	$update->execute([
		'status' => $newStatus,
		'id' => $id,
	]);

	header('Location: index.php?success=status_updated');
	exit;
}

$title = trim((string) ($_POST['title'] ?? ''));
$description = trim((string) ($_POST['description'] ?? ''));
$priority = (string) ($_POST['priority'] ?? 'medium');
$dueDate = trim((string) ($_POST['due_date'] ?? ''));

$validPriorities = ['low', 'medium', 'high'];
if (!in_array($priority, $validPriorities, true)) {
	$priority = 'medium';
}

if ($title === '') {
	header('Location: index.php?error=title_required');
	exit;
}

if (mb_strlen($title) > 150) {
	header('Location: index.php?error=title_too_long');
	exit;
}

if ($dueDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate)) {
	header('Location: index.php?error=invalid_date');
	exit;
}

$dueDate = $dueDate === '' ? null : $dueDate;

if ($action === 'update') {
	$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

	if (!$id) {
		header('Location: index.php?error=invalid_task');
		exit;
	}

	$update = $pdo->prepare(
		'UPDATE tasks
		 SET title = :title,
			 description = :description,
			 priority = :priority,
			 due_date = :due_date,
			 updated_at = CURRENT_TIMESTAMP
		 WHERE id = :id'
	);

	$update->execute([
		'title' => $title,
		'description' => $description,
		'priority' => $priority,
		'due_date' => $dueDate,
		'id' => $id,
	]);

	header('Location: index.php?success=task_updated');
	exit;
}

$insert = $pdo->prepare(
	'INSERT INTO tasks (title, description, status, priority, due_date)
	 VALUES (:title, :description, "pending", :priority, :due_date)'
);

$insert->execute([
	'title' => $title,
	'description' => $description,
	'priority' => $priority,
	'due_date' => $dueDate,
]);

header('Location: index.php?success=task_added');
exit;

