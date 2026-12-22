/*
 * Fails the build when a first visit gets too heavy for a slow phone connection.
 * Sizes are what the network carries (gzip for code, as is for fonts), in KB.
 */
import { readFileSync } from 'node:fs';
import { gzipSync } from 'node:zlib';

const folder = 'public/build/';
const budgets = { shellScripts: 135, shellStyles: 12, eachPage: 40, eachFont: 50 };

const manifest = JSON.parse(readFileSync(`${folder}manifest.json`, 'utf8'));
const gzipSize = (file) => gzipSync(readFileSync(folder + file)).length / 1024;
const rawSize = (file) => readFileSync(folder + file).length / 1024;

/** A file plus everything it always loads with it. */
function withImports(key, seen = new Set()) {
    if (!seen.has(key)) {
        seen.add(key);
        for (const next of manifest[key].imports ?? []) {
            withImports(next, seen);
        }
    }

    return seen;
}

const shell = withImports('resources/js/app.tsx');
const total = (keys) => [...keys].reduce((sum, key) => sum + gzipSize(manifest[key].file), 0);
const styles = [...shell].flatMap((key) => manifest[key].css ?? []);

const checks = [
    ['App scripts', total(shell), budgets.shellScripts],
    ['App styles', [...new Set(styles)].reduce((sum, file) => sum + gzipSize(file), 0), budgets.shellStyles],
];

for (const [key, entry] of Object.entries(manifest)) {
    if (key.includes('/js/pages/')) {
        checks.push([entry.src, total([...withImports(key)].filter((item) => !shell.has(item))), budgets.eachPage]);
    }

    if (entry.file.endsWith('.woff2')) {
        checks.push([entry.file.split('/').at(-1), rawSize(entry.file), budgets.eachFont]);
    }
}

for (const [name, size, limit] of checks) {
    console.log(`${size > limit ? 'TOO BIG' : 'ok     '}  ${size.toFixed(1).padStart(6)} KB of ${limit} KB  ${name}`);
}

if (checks.some(([, size, limit]) => size > limit)) {
    process.exitCode = 1;
}
