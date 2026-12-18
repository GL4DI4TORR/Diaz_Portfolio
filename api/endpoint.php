<?php
define('API_REQUEST', true);
require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

function api_respond(int $status, array $body): void
{
	http_response_code($status);
	echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
	exit;
}

function api_error(int $status, string $message, array $details = []): void
{
	$body = ['success' => false, 'message' => $message];
	if ($details) {
		$body['errors'] = $details;
	}
	api_respond($status, $body);
}

set_exception_handler(static function (Throwable $exception): void {
	error_log($exception->getMessage());
	api_error(500, 'The request could not be completed because of a server error.');
});

$resources = [
	'profile' => [
		'table' => 'profile',
		'singleton' => true,
		'fields' => [
			'full_name' => ['type' => 'string', 'required' => true, 'max' => 100],
			'title' => ['type' => 'string', 'required' => true, 'max' => 150],
			'summary' => ['type' => 'string', 'required' => true],
			'about_title' => ['type' => 'string', 'required' => true, 'max' => 255],
			'about_text' => ['type' => 'string', 'required' => true],
			'profile_image' => ['type' => 'string', 'nullable' => true, 'max' => 255],
		],
	],
	'contact' => [
		'table' => 'contact',
		'singleton' => true,
		'fields' => [
			'email' => ['type' => 'string', 'required' => true, 'max' => 150, 'format' => 'email'],
			'phone' => ['type' => 'string', 'nullable' => true, 'max' => 40],
			'location' => ['type' => 'string', 'required' => true, 'max' => 150],
			'linkedin' => ['type' => 'string', 'nullable' => true, 'max' => 255, 'format' => 'url'],
			'github' => ['type' => 'string', 'nullable' => true, 'max' => 255, 'format' => 'url'],
		],
	],
	'skills' => [
		'table' => 'skills',
		'singleton' => false,
		'fields' => [
			'skill_name' => ['type' => 'string', 'required' => true, 'max' => 100],
			'sort_order' => ['type' => 'integer'],
		],
	],
	'education' => [
		'table' => 'education',
		'singleton' => false,
		'fields' => [
			'school' => ['type' => 'string', 'required' => true, 'max' => 150],
			'degree' => ['type' => 'string', 'required' => true, 'max' => 180],
			'period' => ['type' => 'string', 'required' => true, 'max' => 80],
			'description' => ['type' => 'string', 'nullable' => true],
			'sort_order' => ['type' => 'integer'],
		],
	],
	'experience' => [
		'table' => 'experience',
		'singleton' => false,
		'fields' => [
			'job_title' => ['type' => 'string', 'required' => true, 'max' => 150],
			'company' => ['type' => 'string', 'required' => true, 'max' => 150],
			'period' => ['type' => 'string', 'required' => true, 'max' => 80],
			'description' => ['type' => 'string', 'nullable' => true],
			'sort_order' => ['type' => 'integer'],
		],
	],
	'projects' => [
		'table' => 'projects',
		'singleton' => false,
		'fields' => [
			'project_title' => ['type' => 'string', 'required' => true, 'max' => 150],
			'description' => ['type' => 'string', 'required' => true],
			'tools' => ['type' => 'string', 'required' => true, 'max' => 255],
			'project_link' => ['type' => 'string', 'nullable' => true, 'max' => 255, 'format' => 'url'],
			'sort_order' => ['type' => 'integer'],
		],
	],
];

$resourceName = $_GET['resource'] ?? ($defaultResource ?? '');
if (!is_string($resourceName) || !isset($resources[$resourceName])) {
	api_error(404, 'Unknown resource. Use profile, contact, skills, education, experience, or projects.');
}

$resource = $resources[$resourceName];
$table = $resource['table'];
$isSingleton = $resource['singleton'];
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$allowedMethods = $isSingleton ? ['GET', 'PUT', 'PATCH'] : ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'];

if (!in_array($method, $allowedMethods, true)) {
	header('Allow: ' . implode(', ', $allowedMethods));
	api_error(405, 'This method is not allowed for the selected resource.');
}

if ($method !== 'GET') {
	$remoteAddress = $_SERVER['REMOTE_ADDR'] ?? '';
	if (!in_array($remoteAddress, ['127.0.0.1', '::1'], true)) {
		api_error(403, 'Write requests are available only from this machine during local development.');
	}
}

$id = null;
$idWasProvided = isset($_GET['id']);
if ($idWasProvided) {
	$id = filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
	if ($id === false) {
		api_error(400, 'The id must be a positive integer.');
	}
}
if ($isSingleton) {
	if ($idWasProvided && $id !== 1) {
		api_error(404, 'Record not found.');
	}
	$id = 1;
}

if ($method === 'GET') {
	if ($id !== null) {
		$stmt = $pdo->prepare("SELECT * FROM {$table} WHERE id = ?");
		$stmt->execute([$id]);
		$record = $stmt->fetch();
		if (!$record) {
			api_error(404, 'Record not found.');
		}
		api_respond(200, ['success' => true, 'data' => $record]);
	}

	$records = $pdo->query("SELECT * FROM {$table} ORDER BY " . ($table === 'skills' || $table === 'education' || $table === 'experience' || $table === 'projects' ? 'sort_order, id' : 'id'))->fetchAll();
	api_respond(200, ['success' => true, 'data' => $records]);
}

if ($method === 'DELETE') {
	if ($id === null) {
		api_error(400, 'An id is required to delete a record.');
	}
	$stmt = $pdo->prepare("DELETE FROM {$table} WHERE id = ?");
	$stmt->execute([$id]);
	if ($stmt->rowCount() === 0) {
		api_error(404, 'Record not found.');
	}
	api_respond(200, ['success' => true, 'message' => 'Record deleted.', 'data' => ['id' => $id]]);
}

if ($method === 'POST' && $id !== null) {
	api_error(400, 'Do not provide an id when creating a record.');
}
if (($method === 'PUT' || $method === 'PATCH') && $id === null) {
	api_error(400, 'An id is required to update a record.');
}

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (stripos($contentType, 'application/json') !== 0) {
	api_error(415, 'Send request data as application/json.');
}

try {
	$rawBody = file_get_contents('php://input');
	$input = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
} catch (JsonException $exception) {
	api_error(400, 'The request body must contain valid JSON.');
}
$trimmedBody = ltrim($rawBody);
if (!is_array($input) || $trimmedBody === '' || $trimmedBody[0] !== '{') {
	api_error(400, 'The request body must be a JSON object.');
}

$fields = $resource['fields'];
$errors = [];
foreach ($input as $field => $value) {
	if (!isset($fields[$field])) {
		$errors[$field] = 'This field cannot be written.';
		continue;
	}
	$definition = $fields[$field];
	if ($value === null && !empty($definition['nullable'])) {
		continue;
	}
	if ($definition['type'] === 'string') {
		if (!is_string($value)) {
			$errors[$field] = 'Must be a string' . (!empty($definition['nullable']) ? ' or null.' : '.');
		} elseif (!empty($definition['required']) && trim($value) === '') {
			$errors[$field] = 'This field is required.';
		} elseif (isset($definition['max']) && preg_match_all('/./us', $value) > $definition['max']) {
			$errors[$field] = 'Must be no more than ' . $definition['max'] . ' characters.';
		} elseif (isset($definition['format']) && trim($value) !== '' && filter_var($value, $definition['format'] === 'email' ? FILTER_VALIDATE_EMAIL : FILTER_VALIDATE_URL) === false) {
			$errors[$field] = 'Must be a valid ' . $definition['format'] . '.';
		}
	} elseif ($definition['type'] === 'integer' && !is_int($value)) {
		$errors[$field] = 'Must be an integer.';
	}
}

if ($method === 'POST' || $method === 'PUT') {
	foreach ($fields as $field => $definition) {
		if (!empty($definition['required']) && !array_key_exists($field, $input)) {
			$errors[$field] = 'This field is required.';
		}
	}
}
if ($method === 'PATCH' && !$input) {
	$errors['_request'] = 'Provide at least one field to update.';
}
if ($errors) {
	api_error(422, 'The request contains invalid fields.', $errors);
}

if ($method === 'POST') {
	$insertFields = array_keys($input);
	$columns = implode(', ', $insertFields);
	$placeholders = implode(', ', array_fill(0, count($insertFields), '?'));
	$stmt = $pdo->prepare("INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})");
	$stmt->execute(array_values($input));
	$newId = (int) $pdo->lastInsertId();
	$stmt = $pdo->prepare("SELECT * FROM {$table} WHERE id = ?");
	$stmt->execute([$newId]);
	api_respond(201, ['success' => true, 'message' => 'Record created.', 'data' => $stmt->fetch()]);
}

if ($method === 'PUT') {
	foreach ($fields as $field => $definition) {
		if (!array_key_exists($field, $input)) {
			$input[$field] = !empty($definition['nullable']) ? null : ($definition['type'] === 'integer' ? 0 : '');
		}
	}
}

$stmt = $pdo->prepare("SELECT id FROM {$table} WHERE id = ?");
$stmt->execute([$id]);
if (!$stmt->fetch()) {
	api_error(404, 'Record not found.');
}

$updateFields = array_keys($input);
$assignments = implode(', ', array_map(static function (string $field): string {
	return $field . ' = ?';
}, $updateFields));
$stmt = $pdo->prepare("UPDATE {$table} SET {$assignments} WHERE id = ?");
$stmt->execute([...array_values($input), $id]);
$stmt = $pdo->prepare("SELECT * FROM {$table} WHERE id = ?");
$stmt->execute([$id]);
api_respond(200, ['success' => true, 'message' => 'Record updated.', 'data' => $stmt->fetch()]);
