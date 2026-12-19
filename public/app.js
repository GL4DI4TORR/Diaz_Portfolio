const byId = (id) => document.getElementById(id);

function setText(id, value) {
	byId(id).textContent = value ?? "";
}

function safeWebUrl(value) {
	try {
		const url = new URL(value);
		return ["http:", "https:"].includes(url.protocol) ? url.href : "";
	} catch {
		return "";
	}
}

function safeImageUrl(value) {
	if (!value) return "";
	if (value.startsWith("/") || !value.includes("://")) {
		const path = value.startsWith("/") ? value.slice(1) : value;
		const segments = path.split("/");
		if (/^[A-Za-z0-9][A-Za-z0-9._/-]*$/.test(path) && segments.every((segment) => segment && segment !== "." && segment !== "..")) {
			return `/${path}`;
		}
	}
	return safeWebUrl(value);
}

function renderSkills(skills) {
	const list = byId("skills-list");
	list.replaceChildren();
	skills.forEach((skill, index) => {
		const item = document.createElement("span");
		const number = document.createElement("small");
		number.textContent = String(index + 1).padStart(2, "0");
		const name = document.createTextNode(skill.skill_name);
		const arrow = document.createElement("b");
		arrow.setAttribute("aria-hidden", "true");
		arrow.textContent = "↗";
		item.append(number, name, arrow);
		list.append(item);
	});
}

function renderProjects(projects) {
	const grid = byId("project-grid");
	grid.replaceChildren();
	projects.forEach((project, index) => {
		const linkUrl = safeWebUrl(project.project_link || "");
		const card = document.createElement(linkUrl ? "a" : "article");
		card.className = `project-card${linkUrl ? " project-link" : ""}`;
		if (linkUrl) {
			card.href = linkUrl;
			card.target = "_blank";
			card.rel = "noopener noreferrer";
			card.setAttribute("aria-label", `View ${project.project_title} project (opens in a new tab)`);
		}

		const top = document.createElement("div");
		top.className = "project-card-top";
		const number = document.createElement("p");
		number.className = "project-number";
		number.textContent = `PROJECT / ${String(index + 1).padStart(2, "0")}`;
		const arrow = document.createElement("span");
		arrow.className = "project-arrow";
		arrow.textContent = "↗";
		arrow.setAttribute("aria-hidden", "true");
		top.append(number, arrow);

		const content = document.createElement("div");
		const title = document.createElement("h3");
		title.textContent = project.project_title;
		const description = document.createElement("p");
		description.className = "project-description";
		description.textContent = project.description;
		content.append(title, description);

		const tools = document.createElement("p");
		tools.className = "project-tools";
		tools.textContent = project.tools;
		card.append(top, content, tools);
		grid.append(card);
	});
	setText("project-count", String(projects.length));
}

function renderTimeline(targetId, items, titleKey, organizationKey) {
	const target = byId(targetId);
	target.replaceChildren();
	items.forEach((item) => {
		const entry = document.createElement("div");
		entry.className = "timeline-item";
		const period = document.createElement("p");
		period.className = "timeline-period";
		period.textContent = item.period;
		const title = document.createElement("h3");
		title.textContent = item[titleKey];
		const organization = document.createElement("p");
		organization.textContent = item[organizationKey];
		const description = document.createElement("p");
		description.className = "muted";
		description.textContent = item.description || "";
		entry.append(period, title, organization, description);
		target.append(entry);
	});
}

function renderSocialLink(container, label, value) {
	const url = safeWebUrl(value || "");
	if (!url) return;
	const link = document.createElement("a");
	link.href = url;
	link.target = "_blank";
	link.rel = "noopener noreferrer";
	link.textContent = `${label} ↗`;
	container.append(link);
}

function showError(message) {
	const error = byId("site-error");
	error.textContent = message;
	error.hidden = false;
}

async function loadPortfolio() {
	try {
		const response = await fetch("/api/portfolio");
		if (!response.ok) throw new Error("Portfolio data could not be loaded.");
		const data = await response.json();
		if (!data.profile || !data.contact) throw new Error("The portfolio database is missing its profile or contact record.");

		const { profile, contact } = data;
		document.title = `${profile.full_name} | Resume Portfolio`;
		setText("profile-name", profile.full_name);
		setText("profile-title", profile.title);
		setText("profile-summary", profile.summary);
		setText("contact-location-hero", contact.location);
		setText("about-title", profile.about_title);
		setText("about-text", profile.about_text);
		setText("contact-location", contact.location);
		setText("contact-phone", contact.phone || "");
		byId("contact-phone").hidden = !contact.phone;
		setText("footer-name", profile.full_name);
		setText("copyright-year", String(new Date().getFullYear()));

		const email = byId("contact-email");
		email.href = `https://mail.google.com/mail/?view=cm&fs=1&to=${encodeURIComponent(contact.email)}`;
		email.replaceChildren(document.createTextNode(contact.email), document.createElement("span"));
		email.lastElementChild.setAttribute("aria-hidden", "true");
		email.lastElementChild.textContent = "↗";

		const imageUrl = safeImageUrl(profile.profile_image);
		if (imageUrl) {
			const image = byId("profile-image");
			image.src = imageUrl;
			image.alt = profile.full_name;
			image.hidden = false;
			byId("profile-placeholder").hidden = true;
			image.addEventListener("error", () => {
				image.hidden = true;
				byId("profile-placeholder").hidden = false;
			}, { once: true });
		} else {
			byId("profile-placeholder").textContent = [...profile.full_name][0]?.toUpperCase() || "N";
		}

		renderSkills(data.skills);
		renderProjects(data.projects);
		renderTimeline("education-list", data.education, "degree", "school");
		renderTimeline("experience-list", data.experience, "job_title", "company");
		const socials = byId("social-links");
		socials.replaceChildren();
		renderSocialLink(socials, "GitHub", contact.github);
		renderSocialLink(socials, "LinkedIn", contact.linkedin);
	} catch (error) {
		showError(`${error.message} Check the Netlify Function and database environment settings.`);
	}
}

loadPortfolio();
