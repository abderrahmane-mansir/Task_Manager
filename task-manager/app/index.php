<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

$statusFilter = (string) ($_GET['status'] ?? 'all');
$priorityFilter = (string) ($_GET['priority'] ?? 'all');
$query = trim((string) ($_GET['q'] ?? ''));

$allowedStatuses = ['all', 'pending', 'completed'];
$allowedPriorities = ['all', 'low', 'medium', 'high'];

if (!in_array($statusFilter, $allowedStatuses, true)) {
	$statusFilter = 'all';
}

if (!in_array($priorityFilter, $allowedPriorities, true)) {
	$priorityFilter = 'all';
}

$where = [];
$params = [];

if ($statusFilter !== 'all') {
	$where[] = 'status = :status';
	$params['status'] = $statusFilter;
}

if ($priorityFilter !== 'all') {
	$where[] = 'priority = :priority';
	$params['priority'] = $priorityFilter;
}

if ($query !== '') {
	$where[] = '(title LIKE :query OR description LIKE :query)';
	$params['query'] = '%' . $query . '%';
}

$whereSql = '';
if ($where) {
	$whereSql = 'WHERE ' . implode(' AND ', $where);
}

$statement = $pdo->prepare(
	"SELECT id, title, description, status, priority, due_date, created_at, updated_at
	 FROM tasks
	 $whereSql
	 ORDER BY
		CASE WHEN status = 'pending' THEN 0 ELSE 1 END,
		CASE priority WHEN 'high' THEN 0 WHEN 'medium' THEN 1 ELSE 2 END,
		CASE WHEN due_date IS NULL OR due_date = '' THEN 1 ELSE 0 END,
		due_date ASC,
		created_at DESC"
);
$statement->execute($params);
$tasks = $statement->fetchAll();

$counts = $pdo->query(
	"SELECT
		COUNT(*) AS total,
		SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
		SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed,
		SUM(CASE WHEN due_date IS NOT NULL AND due_date != '' AND due_date < date('now') AND status = 'pending' THEN 1 ELSE 0 END) AS overdue
	 FROM tasks"
)->fetch();

$statusMessages = [
	'task_added' => 'Task added successfully.',
	'task_updated' => 'Task updated successfully.',
	'task_deleted' => 'Task deleted successfully.',
	'status_updated' => 'Task status updated successfully.',
];

$errorMessages = [
	'title_required' => 'Please enter a task title.',
	'title_too_long' => 'Task title must be 150 characters or less.',
	'invalid_task' => 'The selected task is invalid.',
	'task_not_found' => 'Task not found.',
	'invalid_date' => 'Please use a valid date.',
];

$successKey = (string) ($_GET['success'] ?? '');
$errorKey = (string) ($_GET['error'] ?? '');

function escape(?string $value): string
{
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Task Flow</title>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;700&family=Manrope:wght@400;600;700&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="bg-shape bg-shape-left" aria-hidden="true"></div>
<div class="bg-shape bg-shape-right" aria-hidden="true"></div>

<main class="page">
	<header class="hero">
		<p class="eyebrow">Personal Productivity</p>
		<h1>Task Flow</h1>
		<p class="subtitle">Plan your day with clear priorities, smart filtering, and one-click status updates.</p>
	</header>

	<?php if (isset($statusMessages[$successKey])): ?>
		<div class="flash flash-success"><?= escape($statusMessages[$successKey]) ?></div>
	<?php endif; ?>

	<?php if (isset($errorMessages[$errorKey])): ?>
		<div class="flash flash-error"><?= escape($errorMessages[$errorKey]) ?></div>
	<?php endif; ?>

	<section class="stats">
		<article class="stat-card">
			<p>Total</p>
			<strong><?= (int) ($counts['total'] ?? 0) ?></strong>
		</article>
		<article class="stat-card">
			<p>Pending</p>
			<strong><?= (int) ($counts['pending'] ?? 0) ?></strong>
		</article>
		<article class="stat-card">
			<p>Completed</p>
			<strong><?= (int) ($counts['completed'] ?? 0) ?></strong>
		</article>
		<article class="stat-card stat-warning">
			<p>Overdue</p>
			<strong><?= (int) ($counts['overdue'] ?? 0) ?></strong>
		</article>
	</section>

	<section class="panel form-panel">
		<h2>Add Task</h2>
		<form action="add_task.php" method="post" class="task-form">
			<input type="hidden" name="action" value="create">

			<label>
				Title
				<input type="text" name="title" maxlength="150" required placeholder="What needs to be done?">
			</label>

			<label>
				Description
				<textarea name="description" rows="3" placeholder="Optional details"></textarea>
			</label>

			<div class="row-fields">
				<label>
					Priority
					<select name="priority">
						<option value="low">Low</option>
						<option value="medium" selected>Medium</option>
						<option value="high">High</option>
					</select>
				</label>

				<label>
					Due Date
					<input type="date" name="due_date">
				</label>
			</div>

			<button type="submit" class="btn btn-primary">Add Task</button>
		</form>
	</section>

	<section class="panel">
		<h2>Find Tasks</h2>
		<form method="get" class="filters">
			<input
				type="text"
				name="q"
				value="<?= escape($query) ?>"
				placeholder="Search title or description"
			>

			<select name="status">
				<option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All status</option>
				<option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
				<option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>>Completed</option>
			</select>

			<select name="priority">
				<option value="all" <?= $priorityFilter === 'all' ? 'selected' : '' ?>>All priority</option>
				<option value="high" <?= $priorityFilter === 'high' ? 'selected' : '' ?>>High</option>
				<option value="medium" <?= $priorityFilter === 'medium' ? 'selected' : '' ?>>Medium</option>
				<option value="low" <?= $priorityFilter === 'low' ? 'selected' : '' ?>>Low</option>
			</select>

			<button type="submit" class="btn">Apply</button>
			<a href="index.php" class="btn btn-ghost">Reset</a>
		</form>
	</section>

	<section class="tasks">
		<div class="tasks-header">
			<h2>Your Tasks</h2>
			<p><?= count($tasks) ?> item(s)</p>
		</div>

		<?php if (!$tasks): ?>
			<article class="panel empty-state">
				<h3>No tasks yet</h3>
				<p>Add your first task above and start organizing your day.</p>
			</article>
		<?php else: ?>
			<?php foreach ($tasks as $task): ?>
				<?php
				$isCompleted = $task['status'] === 'completed';
				$isOverdue = !$isCompleted && !empty($task['due_date']) && $task['due_date'] < date('Y-m-d');
				?>
				<article class="task-card <?= $isCompleted ? 'is-completed' : '' ?> <?= $isOverdue ? 'is-overdue' : '' ?>">
					<div class="task-main">
						<h3><?= escape($task['title']) ?></h3>
						<?php if (!empty($task['description'])): ?>
							<p><?= nl2br(escape($task['description'])) ?></p>
						<?php endif; ?>
						<div class="chips">
							<span class="chip chip-<?= escape($task['priority']) ?>"><?= ucfirst(escape($task['priority'])) ?> priority</span>
							<span class="chip chip-status"><?= escape(ucfirst($task['status'])) ?></span>
							<?php if (!empty($task['due_date'])): ?>
								<span class="chip chip-date">Due: <?= escape($task['due_date']) ?></span>
							<?php endif; ?>
						</div>
					</div>

					<div class="task-actions">
						<form action="add_task.php" method="post">
							<input type="hidden" name="action" value="toggle">
							<input type="hidden" name="id" value="<?= (int) $task['id'] ?>">
							<button type="submit" class="btn <?= $isCompleted ? 'btn-ghost' : 'btn-primary' ?>">
								<?= $isCompleted ? 'Mark Pending' : 'Mark Done' ?>
							</button>
						</form>

						<form action="delete_task.php" method="post" onsubmit="return confirm('Delete this task?');">
							<input type="hidden" name="id" value="<?= (int) $task['id'] ?>">
							<button type="submit" class="btn btn-danger">Delete</button>
						</form>
					</div>

					<details class="edit-area">
						<summary>Edit task</summary>
						<form action="add_task.php" method="post" class="task-form compact">
							<input type="hidden" name="action" value="update">
							<input type="hidden" name="id" value="<?= (int) $task['id'] ?>">

							<label>
								Title
								<input type="text" name="title" maxlength="150" value="<?= escape($task['title']) ?>" required>
							</label>

							<label>
								Description
								<textarea name="description" rows="2"><?= escape($task['description']) ?></textarea>
							</label>

							<div class="row-fields">
								<label>
									Priority
									<select name="priority">
										<option value="low" <?= $task['priority'] === 'low' ? 'selected' : '' ?>>Low</option>
										<option value="medium" <?= $task['priority'] === 'medium' ? 'selected' : '' ?>>Medium</option>
										<option value="high" <?= $task['priority'] === 'high' ? 'selected' : '' ?>>High</option>
									</select>
								</label>

								<label>
									Due Date
									<input type="date" name="due_date" value="<?= escape($task['due_date']) ?>">
								</label>
							</div>

							<button type="submit" class="btn">Save Changes</button>
						</form>
					</details>
				</article>
			<?php endforeach; ?>
		<?php endif; ?>
	</section>
</main>
</body>
</html>

