import { cp, mkdir } from "node:fs/promises";

await mkdir("public/uploads", { recursive: true });
await cp("style.css", "public/style.css");
await cp("uploads", "public/uploads", { recursive: true });
