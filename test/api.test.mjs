import assert from "node:assert/strict";
import { test } from "node:test";
import handler from "../netlify/functions/api.mjs";

const variableNames = [
	"DB_HOST",
	"DB_NAME",
	"DB_PORT",
	"DB_USER",
	"DB_PASSWORD",
	"TIDB_HOST",
	"TIDB_DATABASE",
	"TIDB_PORT",
	"TIDB_USER",
	"TIDB_PASSWORD",
	"ADMIN_USER",
	"ADMIN_PASSWORD",
];

test("API configuration and admin access guards", async (t) => {
	const previousValues = Object.fromEntries(variableNames.map((name) => [name, process.env[name]]));
	for (const name of variableNames) delete process.env[name];

	try {
		await t.test("public API reports missing database settings", async () => {
			const response = await handler(new Request("https://portfolio.test/api/portfolio"), { params: {} });
			assert.equal(response.status, 503);
			assert.match((await response.json()).message, /DB_HOST/);
		});

		await t.test("admin API requires configured credentials", async () => {
			const response = await handler(new Request("https://portfolio.test/api/admin"), { params: {} });
			assert.equal(response.status, 503);
			assert.match((await response.json()).message, /ADMIN_USER/);
		});

		await t.test("admin API rejects invalid credentials before connecting to the database", async () => {
			process.env.ADMIN_USER = "site-admin";
			process.env.ADMIN_PASSWORD = "test-password";
			const response = await handler(new Request("https://portfolio.test/api/admin", {
				headers: { Authorization: `Basic ${Buffer.from("wrong:wrong").toString("base64")}` },
			}), { params: {} });
			assert.equal(response.status, 401);
		});

		await t.test("valid admin credentials then report missing database settings", async () => {
			const response = await handler(new Request("https://portfolio.test/api/admin", {
				headers: { Authorization: `Basic ${Buffer.from("site-admin:test-password").toString("base64")}` },
			}), { params: {} });
			assert.equal(response.status, 503);
			assert.match((await response.json()).message, /DB_HOST/);
		});

		await t.test("admin API rejects cross-origin writes", async () => {
			process.env.DB_HOST = "127.0.0.1";
			process.env.DB_NAME = "resume";
			process.env.DB_USER = "test-user";
			process.env.DB_PASSWORD = "test-password";
			const response = await handler(new Request("https://portfolio.test/api/admin", {
				method: "POST",
				headers: {
					Authorization: `Basic ${Buffer.from("site-admin:test-password").toString("base64")}`,
					Origin: "https://attacker.test",
					"Content-Type": "application/json",
				},
				body: JSON.stringify({ action: "save", resource: "skills", values: { skill_name: "test" } }),
			}), { params: {} });
			assert.equal(response.status, 403);
		});

		await t.test("admin API validates submitted fields before writing", async () => {
			const response = await handler(new Request("https://portfolio.test/api/admin", {
				method: "POST",
				headers: {
					Authorization: `Basic ${Buffer.from("site-admin:test-password").toString("base64")}`,
					Origin: "https://portfolio.test",
					"Content-Type": "application/json",
				},
				body: JSON.stringify({ action: "save", resource: "skills", values: { skill_name: "" } }),
			}), { params: {} });
			assert.equal(response.status, 422);
			assert.equal((await response.json()).errors.skill_name, "This field is required.");
		});
	} finally {
		for (const name of variableNames) {
			if (previousValues[name] === undefined) delete process.env[name];
			else process.env[name] = previousValues[name];
		}
	}
});
