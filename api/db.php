<?php
$databaseHost = getenv('DB_HOST') ?: 'localhost';
$databaseName = getenv('DB_NAME') ?: 'resume';
$databaseUser = getenv('DB_USER') ?: 'root';
$databasePassword = getenv('DB_PASSWORD') ?: '';
$databasePort = getenv('DB_PORT') ?: '3306';

if (getenv('VERCEL') === '1') {
	$missingVariables = [];
	foreach (['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASSWORD'] as $variable) {
		if (getenv($variable) === false || getenv($variable) === '') {
			$missingVariables[] = $variable;
		}
	}

	if ($missingVariables) {
		$message = 'Set the required database environment variables in Vercel: ' . implode(', ', $missingVariables) . '.';
		if (defined('API_REQUEST')) {
			header('Content-Type: application/json; charset=utf-8');
			http_response_code(500);
			echo json_encode(['success' => false, 'message' => $message]);
			exit;
		}

		http_response_code(500);
		exit($message);
	}
}

try {
	$pdo = new PDO(
		"mysql:host={$databaseHost};port={$databasePort};dbname={$databaseName};charset=utf8mb4",
		$databaseUser,
		$databasePassword,
		[
			PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
			PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
		]
	);
} catch (PDOException $exception) {
	$message = getenv('VERCEL') === '1'
		? 'Database connection failed. Check the Vercel DB_* variables and confirm the hosted database is reachable.'
		: 'Database connection failed. Import resume.sql in phpMyAdmin, then retry.';

	if (defined('API_REQUEST')) {
		header('Content-Type: application/json; charset=utf-8');
		http_response_code(500);
		echo json_encode([
			'success' => false,
			'message' => $message,
		]);
		exit;
	}

	http_response_code(500);
	exit($message);
}

function e(?string $value): string
{
	return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}