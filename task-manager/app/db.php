<?php
/*$host = getenv('DB_HOST');
$dbname = getenv('DB_NAME');
$user = getenv('DB_USER');
$pass = getenv('DB_PASSWORD');
?>
<?php*/
declare(strict_types=1);

$dbFile = __DIR__ . '/tasks.sqlite';

try {
	$pdo = new PDO('sqlite:' . $dbFile);
	$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
	$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

	$pdo->exec(
		'CREATE TABLE IF NOT EXISTS tasks (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			title TEXT NOT NULL,
			description TEXT DEFAULT "",
			status TEXT NOT NULL DEFAULT "pending",
			priority TEXT NOT NULL DEFAULT "medium",
			due_date TEXT DEFAULT NULL,
			created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
		)'
	);

	$pdo->exec('CREATE INDEX IF NOT EXISTS idx_tasks_status ON tasks(status)');
	$pdo->exec('CREATE INDEX IF NOT EXISTS idx_tasks_priority ON tasks(priority)');
	$pdo->exec('CREATE INDEX IF NOT EXISTS idx_tasks_due_date ON tasks(due_date)');
} catch (PDOException $exception) {
	http_response_code(500);
	echo 'Database error: ' . htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8');
	exit;
}

