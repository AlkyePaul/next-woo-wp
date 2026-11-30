#!/usr/bin/env node
// One version for the whole suite, kept in VERSION.
//
//   node scripts/version.mjs 2.1.0        set it everywhere (VERSION, plugin headers,
//                                         *_VERSION constants, theme style.css)
//   node scripts/version.mjs --check      fail if any file disagrees with VERSION
//   node scripts/version.mjs --check v2.1.0   …and with this git tag (used by the release workflow)
import { readFileSync, writeFileSync, readdirSync, existsSync } from "node:fs";
import { join, dirname } from "node:path";
import { fileURLToPath } from "node:url";

const root = join(dirname(fileURLToPath(import.meta.url)), "..");
const files = [
  ...readdirSync(join(root, "plugins")).map((slug) => join(root, "plugins", slug, `${slug}.php`)),
  ...readdirSync(join(root, "themes")).map((slug) => join(root, "themes", slug, "style.css")),
].filter(existsSync);

const header = /^(\s*\*?\s*Version:\s*)(\S+)/m;
const constant = /(define\(\s*'[A-Z0-9_]+_VERSION'\s*,\s*')([^']+)(')/g;

const [arg, tag] = process.argv.slice(2);

if (arg === "--check") {
  const version = readFileSync(join(root, "VERSION"), "utf8").trim();
  const problems = [];
  if (tag && tag.replace(/^v/, "") !== version) problems.push(`tag ${tag} ≠ VERSION ${version}`);
  for (const file of files) {
    const text = readFileSync(file, "utf8");
    const h = text.match(header);
    if (!h || h[2] !== version) problems.push(`${file}: header ${h ? h[2] : "missing"}`);
    for (const c of text.matchAll(constant)) {
      if (c[2] !== version) problems.push(`${file}: constant ${c[2]}`);
    }
  }
  if (problems.length) {
    console.error(`Version mismatch (expected ${version}):\n  ${problems.join("\n  ")}`);
    process.exit(1);
  }
  console.log(`All ${files.length} files at ${version}.`);
} else if (/^\d+\.\d+\.\d+(-[\w.]+)?$/.test(arg ?? "")) {
  writeFileSync(join(root, "VERSION"), `${arg}\n`);
  for (const file of files) {
    const text = readFileSync(file, "utf8");
    writeFileSync(file, text.replace(header, `$1${arg}`).replace(constant, `$1${arg}$3`));
  }
  console.log(`Set ${arg} in VERSION and ${files.length} files. Update CHANGELOG.md, commit, then tag v${arg}.`);
} else {
  console.error("Usage: node scripts/version.mjs <x.y.z> | --check [tag]");
  process.exit(1);
}
