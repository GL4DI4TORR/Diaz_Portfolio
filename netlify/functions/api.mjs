import { timingSafeEqual, randomUUID } from "node:crypto";
import { getStore } from "@netlify/blobs";
import mysql from "mysql2/promise";

const noCacheHeaders = {
	"Cache-Control": "no-store",
	"Content-Type": "application/json; charset=utf-8",
};

const resources = {
	profile: {
		table: "profile",
		singleton: true,
		fields: {
			full_name: { type: "string", required: true, max: 100 },
			title: { type: "string", required: true, max: 150 },
			summary: { type: "string", required: true },
			about_title: { type: "string", required: true, max: 255 },
			about_text: { type: "string", required: true },
			profile_image: { type: "string", nullable: true, max: 255 },
		},
	},
	contact: {
		table: "contact",
		singleton: true,
		fields: {
			email: { type: "string", required: true, max: 150, format: "email" },
			phone: { type: "string", nullable: true, max: 40 },
			location: { type: "string", required: true, max: 150 },
			linkedin: { type: "string", nullable: true, max: 255, format: "url" },
			github: { type: "string", nullable: true, max: 255, format: "url" },
		},
	},
	skills: {
		table: "skills",
		fields: {
			skill_name: { type: "string", required: true, max: 100 },
			sort_order: { type: "integer" },
		},
	},
	education: {
		table: "education",
		fields: {
			school: { type: "string", required: true, max: 150 },
			degree: { type: "string", required: true, max: 180 },
			period: { type: "string", required: true, max: 80 },
			description: { type: "string", nullable: true },
			sort_order: { type: "integer" },
		},
	},
	experience: {
		table: "experience",
		fields: {
			job_title: { type: "string", required: true, max: 150 },
			company: { type: "string", required: true, max: 150 },
			period: { type: "string", required: true, max: 80 },
			description: { type: "string", nullable: true },
			sort_order: { type: "integer" },
		},
	},
	projects: {
		table: "projects",
		fields: {
			project_title: { type: "string", required: true, max: 150 },
			description: { type: "string", required: true },
			tools: { type: "string", required: true, max: 255 },
			project_link: { type: "string", nullable: true, max: 255, format: "url" },
			sort_order: { type: "integer" },
		},
	},
};

let pool;

function jsonResponse(status, body) {
	return new Response(JSON.stringify(body), { status, headers: noCacheHeaders });
}

function databasePool() {
	if (pool) return pool;

	const host = process.env.DB_HOST || process.env.TIDB_HOST;
	const database = process.env.DB_NAME || process.env.TIDB_DATABASE;
	const user = process.env.DB_USER || process.env.TIDB_USER;
	const password = process.env.DB_PASSWORD || process.env.TIDB_PASSWORD;
	const missing = Object.entries({ DB_HOST: host, DB_NAME: database, DB_USER: user, DB_PASSWORD: password })
		.filter(([, value]) => !value)
		.map(([name]) => name);

	if (missing.length) {
		const error = new Error(`Missing database settings: ${missing.join(", ")}`);
		error.code = "DB_CONFIG";
		throw error;
	}

	const port = Number(process.env.DB_PORT || process.env.TIDB_PORT || (process.env.TIDB_HOST ? 4000 : 3306));
	if (!Number.isInteger(port) || port < 1 || port > 65535) {
		const error = new Error("Invalid database port");
		error.code = "DB_CONFIG";
		throw error;
	}

	pool = mysql.createPool({
		host,
		port,
		user,
		password,
		database,
		ssl: { minVersion: "TLSv1.2" },
		waitForConnections: true,
		connectionLimit: 2,
		maxIdle: 2,
		idleTimeout: 60000,
		queueLimit: 10,
		connectTimeout: 10000,
	});

	return pool;
}

function validImageReference(value) {
	if (value === "") return true;
	if (value.startsWith("/") || !value.includes("://")) {
		const path = value.startsWith("/") ? value.slice(1) : value;
		const segments = path.split("/");
		if (/^[A-Za-z0-9][A-Za-z0-9._/-]*$/.test(path) && segments.every((segment) => segment && segment !== "." && segment !== "..")) {
			return true;
		}
	}

	try {
		const url = new URL(value);
		return ["http:", "https:"].includes(url.protocol);
	} catch {
		return false;
	}
}

function validateValues(resource, values) {
	if (!values || typeof values !== "object" || Array.isArray(values)) {
		return { _request: "Provide the record fields as an object." };
	}

	const errors = {};
	for (const [field, value] of Object.entries(values)) {
		const definition = resource.fields[field];
		if (!definition) {
			errors[field] = "This field cannot be written.";
			continue;
		}

		if (value === null && definition.nullable) continue;

		if (definition.type === "integer") {
			if (!Number.isInteger(value)) errors[field] = "Must be an integer.";
			continue;
		}

		if (typeof value !== "string") {
			errors[field] = "Must be text.";
			continue;
		}
		if (definition.required && value.trim() === "") {
			errors[field] = "This field is required.";
			continue;
		}
		if (definition.max && [...value].length > definition.max) {
			errors[field] = `Must be no more than ${definition.max} characters.`;
			continue;
		}
		if (definition.format === "email" && value.trim() !== "" && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
			errors[field] = "Must be a valid email address.";
		} else if (definition.format === "url" && value.trim() !== "") {
			try {
				if (!["http:", "https:"].includes(new URL(value).protocol)) {
					errors[field] = "URL must use http or https.";
				}
			} catch {
				errors[field] = "Must be a valid URL.";
			}
		} else if (field === "profile_image" && !validImageReference(value)) {
			errors[field] = "Use an http(s) URL or an uploads/ or /media/ image path.";
		}
	}

	for (const [field, definition] of Object.entries(resource.fields)) {
		if (definition.required && !Object.hasOwn(values, field)) {
			errors[field] = "This field is required.";
		}
	}

	return errors;
}

async function portfolioData(db) {
	const [[profile], [contact], [skills], [education], [experience], [projects]] = await Promise.all([
		db.query("SELECT * FROM profile WHERE id = 1"),
		db.query("SELECT * FROM contact WHERE id = 1"),
		db.query("SELECT * FROM skills ORDER BY sort_order, id"),
		db.query("SELECT * FROM education ORDER BY sort_order, id"),
		db.query("SELECT * FROM experience ORDER BY sort_order, id"),
		db.query("SELECT * FROM projects ORDER BY sort_order, id"),
	]);

	return { profile: profile[0] || null, contact: contact[0] || null, skills, education, experience, projects };
}

function hasAdminAuth(request) {
	const expectedUser = process.env.ADMIN_USER;
	const expectedPassword = process.env.ADMIN_PASSWORD;
	if (!expectedUser || !expectedPassword) return "missing";

	const authorization = request.headers.get("authorization") || "";
	const expected = Buffer.from(`Basic ${Buffer.from(`${expectedUser}:${expectedPassword}`).toString("base64")}`);
	const supplied = Buffer.from(authorization);
	if (supplied.length !== expected.length || !timingSafeEqual(supplied, expected)) return "invalid";
	return "valid";
}

function sameOrigin(request) {
	const origin = request.headers.get("origin");
	if (!origin) return true;
	try {
		return new URL(origin).origin === new URL(request.url).origin;
	} catch {
		return false;
	}
}

function imageType(buffer) {
	if (buffer.length >= 3 && buffer[0] === 0xff && buffer[1] === 0xd8 && buffer[2] === 0xff) return { ext: "jpg", mime: "image/jpeg" };
	if (buffer.subarray(0, 8).equals(Buffer.from([137, 80, 78, 71, 13, 10, 26, 10]))) return { ext: "png", mime: "image/png" };
	if (buffer.subarray(0, 6).toString("ascii").match(/^GIF8[79]a$/)) return { ext: "gif", mime: "image/gif" };
	if (buffer.length >= 12 && buffer.toString("ascii", 0, 4) === "RIFF" && buffer.toString("ascii", 8, 12) === "WEBP") return { ext: "webp", mime: "image/webp" };
	return null;
}

async function saveProfileImage(request, db) {
	const form = await request.formData();
	const file = form.get("file");
	if (!(file instanceof File) || file.size === 0 || file.size > 5 * 1024 * 1024) {
		return jsonResponse(400, { message: "Choose an image smaller than 5 MB." });
	}

	const bytes = Buffer.from(await file.arrayBuffer());
	const type = imageType(bytes);
	if (!type) return jsonResponse(400, { message: "Upload a JPG, PNG, GIF, or WebP image." });

	const key = `profile-${randomUUID()}.${type.ext}`;
	const store = getStore("portfolio-profile-images");
	await store.set(key, new Blob([bytes], { type: type.mime }), { metadata: { contentType: type.mime } });

	try {
		const imagePath = `/media/${key}`;
		await db.execute("UPDATE profile SET profile_image = ? WHERE id = 1", [imagePath]);
		return jsonResponse(200, { success: true, profile_image: imagePath });
	} catch (error) {
		await store.delete(key);
		throw error;
	}
}

async function adminMutation(request, db) {
	if (!sameOrigin(request)) return jsonResponse(403, { message: "Cross-origin changes are not allowed." });

	if (request.headers.get("content-type")?.startsWith("multipart/form-data")) {
		return saveProfileImage(request, db);
	}

	let body;
	try {
		body = await request.json();
	} catch {
		return jsonResponse(400, { message: "Send valid JSON." });
	}

	const resource = resources[body?.resource];
	if (!resource) return jsonResponse(404, { message: "Unknown resource." });
	if (body.action === "delete") {
		if (resource.singleton) return jsonResponse(400, { message: "This record cannot be deleted." });
		const id = Number(body.id);
		if (!Number.isInteger(id) || id < 1) return jsonResponse(400, { message: "A positive record ID is required." });
		const [result] = await db.execute(`DELETE FROM ${resource.table} WHERE id = ?`, [id]);
		if (!result.affectedRows) return jsonResponse(404, { message: "Record not found." });
		return jsonResponse(200, { success: true, message: "Record deleted." });
	}

	if (body.action !== "save") return jsonResponse(400, { message: "Unknown action." });
	const values = body.values;
	const errors = validateValues(resource, values);
	if (Object.keys(errors).length) return jsonResponse(422, { message: "Check the highlighted fields.", errors });

	const fields = Object.keys(values);
	if (resource.singleton) {
		const assignments = fields.map((field) => `${field} = ?`).join(", ");
		await db.execute(`UPDATE ${resource.table} SET ${assignments} WHERE id = 1`, fields.map((field) => values[field]));
		return jsonResponse(200, { success: true, message: "Changes saved." });
	}

	const id = Number(body.id) || 0;
	if (id > 0) {
		const assignments = fields.map((field) => `${field} = ?`).join(", ");
		const [result] = await db.execute(`UPDATE ${resource.table} SET ${assignments} WHERE id = ?`, [...fields.map((field) => values[field]), id]);
		if (!result.affectedRows) {
			const [rows] = await db.execute(`SELECT id FROM ${resource.table} WHERE id = ?`, [id]);
			if (!rows.length) return jsonResponse(404, { message: "Record not found." });
		}
		return jsonResponse(200, { success: true, message: "Changes saved." });
	}

	const columns = fields.join(", ");
	const placeholders = fields.map(() => "?").join(", ");
	const [result] = await db.execute(`INSERT INTO ${resource.table} (${columns}) VALUES (${placeholders})`, fields.map((field) => values[field]));
	return jsonResponse(201, { success: true, message: "Record added.", id: result.insertId });
}

async function serveImage(key) {
	if (!/^profile-[a-f0-9-]+\.(jpg|png|gif|webp)$/.test(key || "")) {
		return new Response("Not found", { status: 404 });
	}

	const blob = await getStore("portfolio-profile-images").get(key, { type: "blob" });
	if (!blob) return new Response("Not found", { status: 404 });
	const extension = key.split(".").pop();
	const contentTypes = { jpg: "image/jpeg", png: "image/png", gif: "image/gif", webp: "image/webp" };
	return new Response(blob, {
		headers: {
			"Cache-Control": "public, max-age=31536000, immutable",
			"Content-Type": contentTypes[extension] || "application/octet-stream",
			"X-Content-Type-Options": "nosniff",
		},
	});
}

export default async function handler(request, context) {
	const path = new URL(request.url).pathname;

	try {
		if (path.startsWith("/media/")) {
			if (request.method !== "GET") return new Response("Method not allowed", { status: 405 });
			return await serveImage(context.params?.key);
		}

		if (path === "/api/portfolio") {
			if (request.method !== "GET") return jsonResponse(405, { message: "Method not allowed." });
			return jsonResponse(200, await portfolioData(databasePool()));
		}

		if (path !== "/api/admin") return jsonResponse(404, { message: "Not found." });
		const auth = hasAdminAuth(request);
		if (auth === "missing") return jsonResponse(503, { message: "Set ADMIN_USER and ADMIN_PASSWORD in Netlify environment variables." });
		if (auth !== "valid") return jsonResponse(401, { message: "The admin username or password is incorrect." });

		const db = databasePool();
		if (request.method === "GET") return jsonResponse(200, await portfolioData(db));
		if (request.method === "POST") return await adminMutation(request, db);
		return jsonResponse(405, { message: "Method not allowed." });
	} catch (error) {
		if (error?.code === "DB_CONFIG") return jsonResponse(503, { message: error.message });
		console.error("Portfolio API request failed:", error?.code || error?.name || "unknown error");
		return jsonResponse(500, { message: "The request could not be completed. Check Netlify function logs and database settings." });
	}
}

export const config = {
	path: ["/api/portfolio", "/api/admin", "/media/:key"],
};
