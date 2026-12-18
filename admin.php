<?php
if (getenv('VERCEL') === '1') {
	$adminUser = getenv('ADMIN_USER');
	$adminPassword = getenv('ADMIN_PASSWORD');

	if ($adminUser === false || $adminUser === '' || $adminPassword === false || $adminPassword === '') {
		http_response_code(503);
		exit('Admin access is not configured. Set ADMIN_USER and ADMIN_PASSWORD in the Vercel project settings.');
	}

	$providedUser = $_SERVER['PHP_AUTH_USER'] ?? '';
	$providedPassword = $_SERVER['PHP_AUTH_PW'] ?? '';
	if (!hash_equals($adminUser, $providedUser) || !hash_equals($adminPassword, $providedPassword)) {
		header('WWW-Authenticate: Basic realm="Portfolio admin"');
		http_response_code(401);
		exit('Authentication required.');
	}
}

require_once __DIR__ . '/api/db.php';

$message = '';
$error = '';

function post_value(string $key): string
{
	return trim($_POST[$key] ?? '');
}

function upload_profile_image(string $currentImage): string
{
	if (!isset($_FILES['profile_image']) || $_FILES['profile_image']['error'] === UPLOAD_ERR_NO_FILE) {
		return isset($_POST['remove_image']) ? '' : $currentImage;
	}

	$file = $_FILES['profile_image'];
	if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) {
		throw new RuntimeException('Please choose an image smaller than 5 MB.');
	}

	$imageInfo = getimagesize($file['tmp_name']);
	$allowedTypes = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
	if ($imageInfo === false || !isset($allowedTypes[$imageInfo[2]])) {
		throw new RuntimeException('Please upload a JPG, PNG, GIF, or WebP image.');
	}

	$uploadDirectory = __DIR__ . '/uploads';
	if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true)) {
		throw new RuntimeException('The uploads folder could not be created.');
	}

	$fileName = 'profile-' . bin2hex(random_bytes(8)) . '.' . $allowedTypes[$imageInfo[2]];
	if (!move_uploaded_file($file['tmp_name'], $uploadDirectory . '/' . $fileName)) {
		throw new RuntimeException('The image could not be saved.');
	}

	return 'uploads/' . $fileName;
}

try {
	if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
		$action = $_POST['action'] ?? '';
		$id = (int) ($_POST['id'] ?? 0);

		if ($action === 'save_profile') {
			$currentProfileImage = $pdo->query('SELECT profile_image FROM profile WHERE id = 1')->fetchColumn();
			$profileImage = upload_profile_image((string) $currentProfileImage);
			$stmt = $pdo->prepare('UPDATE profile SET full_name = ?, title = ?, summary = ?, about_title = ?, about_text = ?, profile_image = ? WHERE id = 1');
			$stmt->execute([post_value('full_name'), post_value('title'), post_value('summary'), post_value('about_title'), post_value('about_text'), $profileImage]);
			$message = 'Profile section updated.';
		} elseif ($action === 'save_contact') {
			$stmt = $pdo->prepare('UPDATE contact SET email = ?, phone = ?, location = ?, linkedin = ?, github = ? WHERE id = 1');
			$stmt->execute([post_value('email'), post_value('phone'), post_value('location'), post_value('linkedin'), post_value('github')]);
			$message = 'Contact section updated.';
		} elseif ($action === 'update_skill_section') {
			$deleteId = (int) ($_POST['delete_id'] ?? 0);
			$stmt = $pdo->prepare('UPDATE skills SET skill_name = ? WHERE id = ?');
			if ($deleteId > 0) {
				$pdo->prepare('DELETE FROM skills WHERE id = ?')->execute([$deleteId]);
			} else {
				foreach ($_POST['items'] ?? [] as $itemId => $item) {
					$stmt->execute([trim($item['skill_name'] ?? ''), (int) $itemId]);
				}
			}
			$message = $deleteId > 0 ? 'Skill deleted.' : 'Skills section updated.';
		} elseif ($action === 'update_education_section') {
			$deleteId = (int) ($_POST['delete_id'] ?? 0);
			$stmt = $pdo->prepare('UPDATE education SET school = ?, degree = ?, period = ?, description = ? WHERE id = ?');
			if ($deleteId > 0) {
				$pdo->prepare('DELETE FROM education WHERE id = ?')->execute([$deleteId]);
			} else {
				foreach ($_POST['items'] ?? [] as $itemId => $item) {
					$stmt->execute([trim($item['school'] ?? ''), trim($item['degree'] ?? ''), trim($item['period'] ?? ''), trim($item['description'] ?? ''), (int) $itemId]);
				}
			}
			$message = $deleteId > 0 ? 'Education record deleted.' : 'Education section updated.';
		} elseif ($action === 'update_experience_section') {
			$deleteId = (int) ($_POST['delete_id'] ?? 0);
			$stmt = $pdo->prepare('UPDATE experience SET job_title = ?, company = ?, period = ?, description = ? WHERE id = ?');
			if ($deleteId > 0) {
				$pdo->prepare('DELETE FROM experience WHERE id = ?')->execute([$deleteId]);
			} else {
				foreach ($_POST['items'] ?? [] as $itemId => $item) {
					$stmt->execute([trim($item['job_title'] ?? ''), trim($item['company'] ?? ''), trim($item['period'] ?? ''), trim($item['description'] ?? ''), (int) $itemId]);
				}
			}
			$message = $deleteId > 0 ? 'Experience record deleted.' : 'Experience section updated.';
		} elseif ($action === 'update_project_section') {
			$deleteId = (int) ($_POST['delete_id'] ?? 0);
			$stmt = $pdo->prepare('UPDATE projects SET project_title = ?, description = ?, tools = ?, project_link = ? WHERE id = ?');
			if ($deleteId > 0) {
				$pdo->prepare('DELETE FROM projects WHERE id = ?')->execute([$deleteId]);
			} else {
				foreach ($_POST['items'] ?? [] as $itemId => $item) {
					$stmt->execute([trim($item['project_title'] ?? ''), trim($item['description'] ?? ''), trim($item['tools'] ?? ''), trim($item['project_link'] ?? ''), (int) $itemId]);
				}
			}
			$message = $deleteId > 0 ? 'Project deleted.' : 'Projects section updated.';
		} elseif ($action === 'save_skill') {
			if ($id > 0) {
				$stmt = $pdo->prepare('UPDATE skills SET skill_name = ? WHERE id = ?');
				$stmt->execute([post_value('skill_name'), $id]);
			} else {
				$stmt = $pdo->prepare('INSERT INTO skills (skill_name) VALUES (?)');
				$stmt->execute([post_value('skill_name')]);
			}
			$message = 'Skill saved.';
		} elseif ($action === 'delete_skill') {
			$pdo->prepare('DELETE FROM skills WHERE id = ?')->execute([$id]);
			$message = 'Skill deleted.';
		} elseif ($action === 'save_education') {
			$data = [post_value('school'), post_value('degree'), post_value('period'), post_value('description')];
			if ($id > 0) {
				$stmt = $pdo->prepare('UPDATE education SET school = ?, degree = ?, period = ?, description = ? WHERE id = ?');
				$stmt->execute([...$data, $id]);
			} else {
				$pdo->prepare('INSERT INTO education (school, degree, period, description) VALUES (?, ?, ?, ?)')->execute($data);
			}
			$message = 'Education record saved.';
		} elseif ($action === 'delete_education') {
			$pdo->prepare('DELETE FROM education WHERE id = ?')->execute([$id]);
			$message = 'Education record deleted.';
		} elseif ($action === 'save_experience') {
			$data = [post_value('job_title'), post_value('company'), post_value('period'), post_value('description')];
			if ($id > 0) {
				$stmt = $pdo->prepare('UPDATE experience SET job_title = ?, company = ?, period = ?, description = ? WHERE id = ?');
				$stmt->execute([...$data, $id]);
			} else {
				$pdo->prepare('INSERT INTO experience (job_title, company, period, description) VALUES (?, ?, ?, ?)')->execute($data);
			}
			$message = 'Experience record saved.';
		} elseif ($action === 'delete_experience') {
			$pdo->prepare('DELETE FROM experience WHERE id = ?')->execute([$id]);
			$message = 'Experience record deleted.';
		} elseif ($action === 'save_project') {
			$data = [post_value('project_title'), post_value('description'), post_value('tools'), post_value('project_link')];
			if ($id > 0) {
				$stmt = $pdo->prepare('UPDATE projects SET project_title = ?, description = ?, tools = ?, project_link = ? WHERE id = ?');
				$stmt->execute([...$data, $id]);
			} else {
				$pdo->prepare('INSERT INTO projects (project_title, description, tools, project_link) VALUES (?, ?, ?, ?)')->execute($data);
			}
			$message = 'Project saved.';
		} elseif ($action === 'delete_project') {
			$pdo->prepare('DELETE FROM projects WHERE id = ?')->execute([$id]);
			$message = 'Project deleted.';
		}
	}
} catch (RuntimeException $exception) {
	$error = $exception->getMessage();
} catch (PDOException $exception) {
	$error = 'The record could not be saved. Check that all required fields are completed.';
}

$profile = $pdo->query('SELECT * FROM profile WHERE id = 1')->fetch();
$contact = $pdo->query('SELECT * FROM contact WHERE id = 1')->fetch();
$skills = $pdo->query('SELECT * FROM skills ORDER BY sort_order, id')->fetchAll();
$education = $pdo->query('SELECT * FROM education ORDER BY sort_order, id')->fetchAll();
$experience = $pdo->query('SELECT * FROM experience ORDER BY sort_order, id')->fetchAll();
$projects = $pdo->query('SELECT * FROM projects ORDER BY sort_order, id')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Resume CMS | <?php echo e($profile['full_name']); ?></title>
	<link rel="stylesheet" href="style.css?v=<?php echo filemtime(__DIR__ . '/style.css'); ?>">
</head>
<body>
	<header class="site-header">
		<div class="container header-content">
			<a class="logo" href="index.php">Resume CMS<span>.</span></a>
			<a class="text-link" href="index.php">View landing page</a>
		</div>
	</header>
	<main class="admin-page">
		<div class="container">
			<p class="section-label">BACKEND / CONTENT MANAGEMENT</p>
			<h1>Manage my resume</h1>
			<p class="admin-intro">Create, read, update, and delete the content shown on the public resume.</p>
			<?php if ($message): ?><p class="success-message"><?php echo e($message); ?></p><?php endif; ?>
			<?php if ($error): ?><p class="error-message"><?php echo e($error); ?></p><?php endif; ?>

			<section class="admin-panel"><h2>Profile section</h2>
				<form method="post" enctype="multipart/form-data" class="admin-form"><input type="hidden" name="action" value="save_profile">
					<label>Full name<input name="full_name" value="<?php echo e($profile['full_name']); ?>" required></label>
					<label>Professional title<input name="title" value="<?php echo e($profile['title']); ?>" required></label>
					<label>Summary<textarea name="summary" required><?php echo e($profile['summary']); ?></textarea></label>
					<label>About heading<textarea name="about_title" required><?php echo e($profile['about_title']); ?></textarea></label>
					<label>About text<textarea name="about_text" required><?php echo e($profile['about_text']); ?></textarea></label>
					<label>Profile image<input type="file" name="profile_image" accept="image/jpeg,image/png,image/gif,image/webp"><small>Choose a JPG, PNG, GIF, or WebP image from your computer.</small></label>
					<?php if (!empty($profile['profile_image'])): ?><img class="admin-image-preview" src="<?php echo e($profile['profile_image']); ?>" alt="Current profile image"><label class="checkbox-label"><input type="checkbox" name="remove_image" value="1"> Remove current image</label><?php endif; ?>
					<button class="button" type="submit">Save profile</button>
				</form>
			</section>

			<section class="admin-panel"><h2>Contact section</h2>
				<form method="post" class="admin-form"><input type="hidden" name="action" value="save_contact">
					<label>Email<input type="email" name="email" value="<?php echo e($contact['email']); ?>" required></label>
					<label>Phone<input name="phone" value="<?php echo e($contact['phone']); ?>"></label>
					<label>Location<input name="location" value="<?php echo e($contact['location']); ?>" required></label>
					<label>LinkedIn URL<input type="url" name="linkedin" value="<?php echo e($contact['linkedin']); ?>"></label>
					<label>GitHub URL<input type="url" name="github" value="<?php echo e($contact['github']); ?>"></label>
					<button class="button" type="submit">Save contact</button>
				</form>
			</section>

			<?php
			$sections = [
				['title' => 'Skills', 'items' => $skills, 'action' => 'skill', 'fields' => [['skill_name', 'Skill name', 'text']], 'labels' => ['skill_name' => 'skill_name']],
				['title' => 'Education', 'items' => $education, 'action' => 'education', 'fields' => [['school', 'School', 'text'], ['degree', 'Degree', 'text'], ['period', 'Period', 'text'], ['description', 'Description', 'textarea']], 'labels' => ['school' => 'school', 'degree' => 'degree', 'period' => 'period', 'description' => 'description']],
				['title' => 'Experience', 'items' => $experience, 'action' => 'experience', 'fields' => [['job_title', 'Job title', 'text'], ['company', 'Company', 'text'], ['period', 'Period', 'text'], ['description', 'Description', 'textarea']], 'labels' => ['job_title' => 'job_title', 'company' => 'company', 'period' => 'period', 'description' => 'description']],
				['title' => 'Projects', 'items' => $projects, 'action' => 'project', 'fields' => [['project_title', 'Project title', 'text'], ['description', 'Description', 'textarea'], ['tools', 'Tools used', 'text'], ['project_link', 'Project link', 'url']], 'labels' => ['project_title' => 'project_title', 'description' => 'description', 'tools' => 'tools', 'project_link' => 'project_link']]
			];
			foreach ($sections as $section): ?>
				<section class="admin-panel"><h2><?php echo e($section['title']); ?></h2>
					<form method="post" class="admin-form grouped-form">
						<input type="hidden" name="action" value="update_<?php echo $section['action']; ?>_section">
						<?php foreach ($section['items'] as $item): ?>
							<div class="record-form">
								<?php foreach ($section['fields'] as $field): $optional = $field[0] === 'project_link'; ?><label><?php echo e($field[1]); ?><?php if ($field[2] === 'textarea'): ?><textarea name="items[<?php echo $item['id']; ?>][<?php echo $field[0]; ?>]"<?php echo $optional ? '' : ' required'; ?>><?php echo e($item[$field[0]]); ?></textarea><?php else: ?><input type="<?php echo $field[2]; ?>" name="items[<?php echo $item['id']; ?>][<?php echo $field[0]; ?>]" value="<?php echo e($item[$field[0]]); ?>"<?php echo $optional ? '' : ' required'; ?>><?php endif; ?></label><?php endforeach; ?>
								<button class="delete-button" type="submit" name="delete_id" value="<?php echo $item['id']; ?>">Delete this record</button>
							</div>
						<?php endforeach; ?>
						<?php if ($section['items']): ?><button class="button" type="submit">Save <?php echo strtolower($section['title']); ?> changes</button><?php endif; ?>
					</form>
					<form method="post" class="admin-form add-form"><input type="hidden" name="action" value="save_<?php echo $section['action']; ?>"><input type="hidden" name="id" value="0">
						<?php foreach ($section['fields'] as $field): $optional = $field[0] === 'project_link'; ?><label><?php echo e($field[1]); ?><?php if ($field[2] === 'textarea'): ?><textarea name="<?php echo $field[0]; ?>"<?php echo $optional ? '' : ' required'; ?>></textarea><?php else: ?><input type="<?php echo $field[2]; ?>" name="<?php echo $field[0]; ?>"<?php echo $optional ? '' : ' required'; ?>><?php endif; ?></label><?php endforeach; ?><button class="button" type="submit">Add <?php echo strtolower($section['title']); ?></button>
					</form>
				</section>
			<?php endforeach; ?>
		</div>
	</main>
</body>
</html>