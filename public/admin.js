const loginPanel = document.getElementById("login-panel");
const loginForm = document.getElementById("login-form");
const loginError = document.getElementById("login-error");
const adminContent = document.getElementById("admin-content");
const adminStatus = document.getElementById("admin-status");
const adminError = document.getElementById("admin-error");
const profileForm = document.getElementById("profile-form");
const contactForm = document.getElementById("contact-form");
const collections = document.getElementById("collection-panels");

let authorization = "";
let portfolio;

const collectionDefinitions = [
	{ resource: "skills", title: "Skills", fields: [{ key: "skill_name", label: "Skill name" }] },
	{ resource: "education", title: "Education", fields: [{ key: "school", label: "School" }, { key: "degree", label: "Degree" }, { key: "period", label: "Period" }, { key: "description", label: "Description", multiline: true }] },
	{ resource: "experience", title: "Experience", fields: [{ key: "job_title", label: "Job title" }, { key: "company", label: "Company" }, { key: "period", label: "Period" }, { key: "description", label: "Description", multiline: true }] },
	{ resource: "projects", title: "Projects", fields: [{ key: "project_title", label: "Project title" }, { key: "description", label: "Description", multiline: true }, { key: "tools", label: "Tools used" }, { key: "project_link", label: "Project link", inputType: "url" }] },
];

function setMessage(element, message) {
	element.textContent = message;
	element.hidden = !message;
}

function setFormValues(form, values) {
	for (const [name, value] of Object.entries(values)) {
		const field = form.elements.namedItem(name);
		if (field && field.type !== "file" && field.type !== "checkbox") field.value = value ?? "";
	}
}

async function apiRequest(path, { method = "GET", body, formData } = {}) {
	const headers = { Authorization: authorization };
	if (body !== undefined) headers["Content-Type"] = "application/json";
	const response = await fetch(path, {
		method,
		headers,
		body: formData || (body === undefined ? undefined : JSON.stringify(body)),
	});
	const result = await response.json().catch(() => ({}));
	if (!response.ok) {
		if (response.status === 401) {
			authorization = "";
			loginPanel.hidden = false;
			adminContent.hidden = true;
			setMessage(loginError, "Sign-in expired. Please sign in again.");
		}
		throw new Error(result.message || "The request failed.");
	}
	return result;
}

function imageReference(value) {
	if (!value) return "";
	if (value.startsWith("/") || !value.includes("://")) {
		const path = value.startsWith("/") ? value.slice(1) : value;
		const segments = path.split("/");
		if (/^[A-Za-z0-9][A-Za-z0-9._/-]*$/.test(path) && segments.every((segment) => segment && segment !== "." && segment !== "..")) {
			return `/${path}`;
		}
	}
	try {
		const url = new URL(value);
		return ["http:", "https:"].includes(url.protocol) ? url.href : "";
	} catch {
		return "";
	}
}

function renderCollections() {
	collections.replaceChildren();
	for (const definition of collectionDefinitions) {
		const section = document.createElement("section");
		section.className = "admin-panel";
		const heading = document.createElement("h2");
		heading.textContent = definition.title;
		section.append(heading);

		for (const item of portfolio[definition.resource]) {
			const form = createRecordForm(definition, item, true);
			section.append(form);
		}
		section.append(createRecordForm(definition, {}, false));
		collections.append(section);
	}
}

function createField(definition, value = "") {
	const label = document.createElement("label");
	label.append(document.createTextNode(definition.label));
	const input = definition.multiline ? document.createElement("textarea") : document.createElement("input");
	input.name = definition.key;
	input.value = value ?? "";
	if (!definition.multiline) input.type = definition.inputType || "text";
	if (definition.key !== "project_link") input.required = true;
	label.append(input);
	return label;
}

function createRecordForm(definition, item, editing) {
	const form = document.createElement("form");
	form.className = editing ? "admin-form record-form" : "admin-form add-form";
	form.dataset.resource = definition.resource;
	if (editing) form.dataset.id = String(item.id);
	for (const field of definition.fields) form.append(createField(field, item[field.key]));

	const save = document.createElement("button");
	save.className = "button";
	save.type = "submit";
	save.textContent = editing ? "Save changes" : `Add ${definition.title.toLowerCase()}`;
	form.append(save);
	if (editing) {
		const remove = document.createElement("button");
		remove.className = "delete-button";
		remove.type = "button";
		remove.textContent = "Delete this record";
		remove.addEventListener("click", async () => {
			if (!window.confirm(`Delete this ${definition.title.toLowerCase()} record?`)) return;
			try {
				await apiRequest("/api/admin", {
					method: "POST",
					body: { action: "delete", resource: definition.resource, id: item.id },
				});
				await loadAdminData();
				setMessage(adminStatus, "Record deleted.");
			} catch (error) {
				setMessage(adminError, error.message);
			}
		});
		form.append(remove);
	}
	form.addEventListener("submit", (event) => {
		event.preventDefault();
		saveRecord(form, definition.resource, editing ? item.id : 0);
	});
	return form;
}

async function loadAdminData() {
	portfolio = await apiRequest("/api/admin");
	setFormValues(profileForm, portfolio.profile || {});
	setFormValues(contactForm, portfolio.contact || {});
	const preview = document.getElementById("profile-preview");
	const src = imageReference(portfolio.profile?.profile_image);
	preview.hidden = !src;
	if (src) {
		preview.src = src;
		preview.onerror = () => { preview.hidden = true; };
	}
	renderCollections();
	loginPanel.hidden = true;
	adminContent.hidden = false;
	setMessage(loginError, "");
}

async function saveRecord(form, resource, id) {
	setMessage(adminError, "");
	setMessage(adminStatus, "");
	const values = Object.fromEntries(new FormData(form).entries());
	try {
		await apiRequest("/api/admin", { method: "POST", body: { action: "save", resource, id, values } });
		await loadAdminData();
		setMessage(adminStatus, "Changes saved.");
	} catch (error) {
		setMessage(adminError, error.message);
	}
}

loginForm.addEventListener("submit", async (event) => {
	event.preventDefault();
	setMessage(loginError, "");
	const fields = new FormData(loginForm);
	const username = String(fields.get("username") || "");
	const password = String(fields.get("password") || "");
	const credentialBytes = new TextEncoder().encode(`${username}:${password}`);
	const credentialBinary = Array.from(credentialBytes, (byte) => String.fromCharCode(byte)).join("");
	authorization = `Basic ${btoa(credentialBinary)}`;
	try {
		await loadAdminData();
		loginForm.reset();
	} catch (error) {
		authorization = "";
		setMessage(loginError, error.message);
	}
});

profileForm.addEventListener("submit", async (event) => {
	event.preventDefault();
	setMessage(adminError, "");
	setMessage(adminStatus, "");
	const values = Object.fromEntries(new FormData(profileForm).entries());
	const file = profileForm.elements.namedItem("profile_image").files[0];
	try {
		if (file) {
			const formData = new FormData();
			formData.append("file", file);
			const uploaded = await apiRequest("/api/admin", { method: "POST", formData });
			values.profile_image = uploaded.profile_image;
		} else if (profileForm.elements.namedItem("remove_image").checked) {
			values.profile_image = "";
		} else {
			values.profile_image = portfolio.profile.profile_image || "";
		}
		delete values.remove_image;
		delete values.profile_image_file;
		await apiRequest("/api/admin", {
			method: "POST",
			body: { action: "save", resource: "profile", id: 1, values },
		});
		await loadAdminData();
		setMessage(adminStatus, "Profile saved.");
	} catch (error) {
		setMessage(adminError, error.message);
	}
});

contactForm.addEventListener("submit", (event) => {
	event.preventDefault();
	saveRecord(contactForm, "contact", 1);
});

document.getElementById("sign-out").addEventListener("click", () => {
	authorization = "";
	adminContent.hidden = true;
	loginPanel.hidden = false;
	loginForm.reset();
	setMessage(adminStatus, "");
	setMessage(loginError, "You have signed out.");
});
