CREATE DATABASE IF NOT EXISTS resume;
USE resume;

DROP TABLE IF EXISTS projects;
DROP TABLE IF EXISTS experience;
DROP TABLE IF EXISTS education;
DROP TABLE IF EXISTS skills;
DROP TABLE IF EXISTS contact;
DROP TABLE IF EXISTS profile;

CREATE TABLE profile (
	id TINYINT UNSIGNED PRIMARY KEY,
	full_name VARCHAR(100) NOT NULL,
	title VARCHAR(150) NOT NULL,
	summary TEXT NOT NULL,
	about_title VARCHAR(255) NOT NULL,
	about_text TEXT NOT NULL,
	profile_image VARCHAR(255) DEFAULT NULL,
	updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE contact (
	id TINYINT UNSIGNED PRIMARY KEY,
	email VARCHAR(150) NOT NULL,
	phone VARCHAR(40) DEFAULT NULL,
	location VARCHAR(150) NOT NULL,
	linkedin VARCHAR(255) DEFAULT NULL,
	github VARCHAR(255) DEFAULT NULL,
	updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE skills (
	id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
	skill_name VARCHAR(100) NOT NULL,
	sort_order INT NOT NULL DEFAULT 0,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE education (
	id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
	school VARCHAR(150) NOT NULL,
	degree VARCHAR(180) NOT NULL,
	period VARCHAR(80) NOT NULL,
	description TEXT,
	sort_order INT NOT NULL DEFAULT 0,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE experience (
	id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
	job_title VARCHAR(150) NOT NULL,
	company VARCHAR(150) NOT NULL,
	period VARCHAR(80) NOT NULL,
	description TEXT,
	sort_order INT NOT NULL DEFAULT 0,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE projects (
	id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
	project_title VARCHAR(150) NOT NULL,
	description TEXT NOT NULL,
	tools VARCHAR(255) NOT NULL,
	project_link VARCHAR(255) DEFAULT NULL,
	sort_order INT NOT NULL DEFAULT 0,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO profile (id, full_name, title, summary, about_title, about_text) VALUES
(1, 'Novi Diaz', 'Computer Science Student',
'A 4th year Computer Science student interested in building practical, data-driven web applications.',
'Bachelor of Science in Computer Science student at Western Mindanao State University.',
'I am a Front-End Developer enthusiast who enjoys designing user interfaces and developing simple websites.',
'profile.svg');

INSERT INTO contact (id, email, phone, location, linkedin, github) VALUES
(1, 'novidiaz60@gmail.com', '', 'Zamboanga City, Philippines', '', '');

INSERT INTO skills (skill_name, sort_order) VALUES
('PHP', 1), ('MySQL', 2), ('Python', 3), ('C++', 4), ('HTML', 5), ('CSS', 6), ('Git', 7);

INSERT INTO education (school, degree, period, description, sort_order) VALUES
('Western Mindanao State University', 'Bachelor of Science in Computer Science', '2022 - Present', 'Currently completing my fourth year of study.', 1);

INSERT INTO experience (job_title, company, period, description, sort_order) VALUES
('Front-End Developer Enthusiast', 'Academic and personal projects', '2023 - Present', 'Designing user interfaces and developing simple, data-driven websites.', 1);

INSERT INTO projects (project_title, description, tools, project_link, sort_order) VALUES
('WMSU Homepage', 'We developed a newly created with improved layouts and dashboard of the WMSU portal as part of our ACT Internship Project.', 'PHP, HTML, CSS, JS', '', 1),
('F.A.L.S - File Access Logger System', 'A Project that is about file logging system. The user will know what, when, and how the files have been changed seen in an audit log feature.', 'C#, PHP, CSS', '', 2),
('TrashUp', 'TrashUp is a mobile “Trash-to-Cash” platform that helps Zamboanga City barangays turn verified, photo-confirmed community cleanups into digital rewards for residents.', 'HTML, CSS, JS', 'https://trashup.online/', 0),
('Barangay Community Reporting System', 'a barangay-level web-based information system developed for Barangay Calarian, Zamboanga City. Designed with a mobile-friendly resident portal and a role-restricted staff, administrator, and partner-agency workspace, the platform is accessed through standard web browsers without requiring residents to download a native mobile application or create a user account.', 'PHP, Blade, Python, CSS', 'https://github.com/GraziellaMS21/Barangay-Reporting-System', 0),
('WMSU Garments', 'The WMSU Garment Shop is an online system for Western Mindanao State University students to browse uniforms and graduation togas, check sizes, prices, and stock, and place reservations before visiting the shop. Students can track their orders, while staff manage inventory, restocking, reservations, and toga rentals. Payment is handled in person at the cashier.', 'PHP, CSS, HTML, JAVASCRIPT', 'http://localhost/garments/', 3);
