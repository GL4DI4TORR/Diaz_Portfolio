<?php
$databaseHost = 'localhost';
$databaseName = 'resume';
$databaseUser = 'root';
$databasePassword = '';

try {
	$pdo = new PDO(
		"mysql:host={$databaseHost};dbname={$databaseName};charset=utf8mb4",
		$databaseUser,
		$databasePassword,
		[
			PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
			PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
		]
	);
} catch (PDOException $exception) {
	if (defined('API_REQUEST')) {
		header('Content-Type: application/json; charset=utf-8');
		http_response_code(500);
		echo json_encode([
			'success' => false,
			'message' => 'Database connection failed. Import resume.sql in phpMyAdmin, then retry.',
		]);
		exit;
	}

	http_response_code(500);
	exit('Database connection failed. Import resume.sql in phpMyAdmin, then refresh this page.');
}

function e(?string $value): string
{
	return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}