<?php
require_once __DIR__ . '/api/db.php';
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
	<title><?php echo e($profile['full_name']); ?> | Resume Portfolio</title>
	<link rel="stylesheet" href="style.css?v=<?php echo filemtime(__DIR__ . '/style.css'); ?>">
</head>
<body>
	<header class="site-header" id="top">
		<div class="container header-content">
			<a class="logo" href="index.php"><span class="logo-mark">ND</span><span class="logo-name">Novi Diaz<span class="logo-dot">.</span></span></a>
			<nav aria-label="Main navigation">
				<a href="#about">About</a>
				<a href="#skills">Skills</a>
				<a href="#projects">Projects</a>
				<a href="#contact">Contact</a>
				<a class="nav-admin" href="admin.php">Manage site <span aria-hidden="true">↗</span></a>
			</nav>
		</div>
	</header>

	<main>
		<section class="hero">
			<div class="container hero-layout">
				<div class="hero-content">
					<p class="eyebrow"><span class="availability-dot"></span> ONLINE PORTFOLIO <span class="eyebrow-divider">/</span> RESUME</p>
					<h1><?php echo e($profile['full_name']); ?><span class="hero-period">.</span></h1>
					<p class="role"><?php echo e($profile['title']); ?></p>
					<p class="intro"><?php echo e($profile['summary']); ?></p>
					<div class="hero-actions">
						<a class="button" href="#projects">Explore my work <span aria-hidden="true">↘</span></a>
						<a class="hero-text-link" href="#about">A little about me <span aria-hidden="true">↓</span></a>
					</div>
					<div class="hero-meta"><span>BASED IN</span><strong><?php echo e($contact['location']); ?></strong></div>
				</div>
				<div class="hero-art" aria-label="Profile portrait">
					<div class="art-orbit orbit-one"></div>
					<div class="art-orbit orbit-two"></div>
					<div class="art-stamp">DESIGN<br>BUILD<br>REPEAT<span>✳</span></div>
					<div class="portrait-frame">
						<?php if (!empty($profile['profile_image'])): ?>
							<img src="<?php echo e($profile['profile_image']); ?>" alt="<?php echo e($profile['full_name']); ?>" class="hero-image">
						<?php else: ?>
							<div class="portrait-placeholder" aria-hidden="true"><?php echo e(strtoupper(substr($profile['full_name'], 0, 1))); ?></div>
						<?php endif; ?>
					</div>
					<p class="art-caption"><span>01</span> CREATIVE MIND / DEVELOPER</p>
				</div>
			</div>
			<div class="hero-bottom container"><span>SCROLL TO EXPLORE</span><span class="scroll-line"></span><span>01 — 06</span></div>
		</section>

		<section id="about" class="section">
			<div class="container two-columns">
				<div>
					<p class="section-label">01 / ABOUT ME</p>
					<h2 class="display-heading"><?php echo e($profile['about_title']); ?></h2>
				</div>
				<div class="section-copy">
					<p><?php echo e($profile['about_text']); ?></p>
					<p>I’m drawn to thoughtful interfaces, useful ideas, and the little details that make a digital experience feel human.</p>
					<a class="inline-link" href="#contact">Let’s make something meaningful <span aria-hidden="true">↗</span></a>
				</div>
			</div>
		</section>

		<section id="skills" class="section section-light">
			<div class="container">
				<div class="skills-heading">
					<div>
						<p class="section-label">02 / THE TOOLKIT</p>
						<h2 class="display-heading">Curious by nature.<br><span>Always learning.</span></h2>
					</div>
					<p class="skills-note">A growing collection of tools I use to turn ideas into useful things.</p>
				</div>
				<div class="skills-list">
					<?php foreach ($skills as $number => $skill): ?>
						<span><small><?php echo str_pad((string) ($number + 1), 2, '0', STR_PAD_LEFT); ?></small><?php echo e($skill['skill_name']); ?><b aria-hidden="true">↗</b></span>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<section id="projects" class="section">
			<div class="container">
				<div class="section-heading">
					<div>
						<p class="section-label">03 / SELECTED WORK</p>
						<h2 class="display-heading">Made with curiosity<span class="hero-period">.</span></h2>
					</div>
					<p class="section-aside"><?php echo count($projects); ?> projects <span>— a few things I’ve been working on.</span></p>
				</div>
				<div class="project-grid">
					<?php foreach ($projects as $number => $project):
						$projectLink = filter_var($project['project_link'], FILTER_VALIDATE_URL)
							&& in_array(strtolower((string) parse_url($project['project_link'], PHP_URL_SCHEME)), ['http', 'https'], true)
							? $project['project_link']
							: '';
					?>
						<article class="project-card">
							<div class="project-card-top"><p class="project-number">PROJECT / <?php echo str_pad((string) ($number + 1), 2, '0', STR_PAD_LEFT); ?></p><?php if ($projectLink): ?><a class="project-arrow project-link" href="<?php echo e($projectLink); ?>" target="_blank" rel="noopener noreferrer" aria-label="View <?php echo e($project['project_title']); ?> project">↗</a><?php else: ?><span class="project-arrow" aria-hidden="true">↗</span><?php endif; ?></div>
							<div><h3><?php echo e($project['project_title']); ?></h3><p class="project-description"><?php echo e($project['description']); ?></p></div>
							<p class="project-tools"><?php echo e($project['tools']); ?></p>
						</article>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<section id="resume" class="section section-light">
			<div class="container resume-columns">
				<div>
					<p class="section-label">04 / EDUCATION</p>
					<?php foreach ($education as $item): ?>
						<div class="timeline-item"><p class="timeline-period"><?php echo e($item['period']); ?></p><h3><?php echo e($item['degree']); ?></h3><p><?php echo e($item['school']); ?></p><p class="muted"><?php echo e($item['description']); ?></p></div>
					<?php endforeach; ?>
				</div>
				<div>
					<p class="section-label">05 / EXPERIENCE</p>
					<?php foreach ($experience as $item): ?>
						<div class="timeline-item"><p class="timeline-period"><?php echo e($item['period']); ?></p><h3><?php echo e($item['job_title']); ?></h3><p><?php echo e($item['company']); ?></p><p class="muted"><?php echo e($item['description']); ?></p></div>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<section id="contact" class="contact-section">
			<div class="container contact-content">
				<div>
					<p class="section-label">06 / GET IN TOUCH</p>
					<h2 class="display-heading">Have a good<br>idea? <span>Let’s talk.</span></h2>
				</div>
				<div class="contact-details">
					<p class="contact-note">Open to new ideas, good conversations, and opportunities to grow.</p>
					<p class="contact-location"><span>BASED IN</span><?php echo e($contact['location']); ?></p>
					<?php if (!empty($contact['phone'])): ?><p><?php echo e($contact['phone']); ?></p><?php endif; ?>
					<a class="email-link" href="https://mail.google.com/mail/?view=cm&amp;fs=1&amp;to=<?php echo rawurlencode($contact['email']); ?>" target="_blank" rel="noopener"><?php echo e($contact['email']); ?> <span aria-hidden="true">↗</span></a>
					<div class="social-links">
						<?php if (!empty($contact['github'])): ?><a href="<?php echo e($contact['github']); ?>" target="_blank" rel="noopener">GitHub <span aria-hidden="true">↗</span></a><?php endif; ?>
						<?php if (!empty($contact['linkedin'])): ?><a href="<?php echo e($contact['linkedin']); ?>" target="_blank" rel="noopener">LinkedIn <span aria-hidden="true">↗</span></a><?php endif; ?>
					</div>
				</div>
			</div>
		</section>
	</main>

	<footer>
		<div class="container footer-content">
			<p><span class="footer-mark">ND</span> <?php echo e($profile['full_name']); ?> <span class="footer-divider">/</span> PERSONAL ONLINE RESUME</p>
			<a href="#top">BACK TO TOP ↑</a>
			<p>&copy; <?php echo date('Y'); ?></p>
		</div>
	</footer>
</body>
</html>
