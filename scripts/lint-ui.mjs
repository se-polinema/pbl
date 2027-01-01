/*
 * The banned patterns of PRD-06 (DS-3, DS-14, DS-21). `npm run lint:ui`.
 *
 * lint-ui.allow.json lists the files that are not migrated yet. It only shrinks:
 * a listed file that is clean, or gone, fails the run until it is removed.
 */
import { existsSync, readdirSync, readFileSync } from 'node:fs';
import { dirname, join, relative } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const UI_DIR = 'resources/js/Components/ui/';

const PALETTE = 'gray|slate|zinc|neutral|stone|red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose';

export const RULES = [
    { name: 'raw palette class', pattern: new RegExp(`(?<![\\w-])(?:bg|text|border|ring|from|to|via|divide|outline|fill|stroke|placeholder|decoration|accent|caret)(?:-(?:[trblxyse]|offset))?-(?:${PALETTE})-\\d{2,3}`) },
    { name: 'gradient', pattern: new RegExp(`(?<![\\w-])(?:bg-gradient-|(?:from|via|to)-(?:white|black|transparent|${PALETTE})(?![\\w]))`) },
    { name: 'backdrop blur', pattern: /backdrop-blur/ },
    // Elevation belongs to the components in ui/.
    { name: 'shadow', pattern: /(?<![\w-])(?:drop-)?shadow(?:-(?:sm|md|lg|xl|2xl|inner|none))?(?![\w-])/, outsideUiOnly: true },
    { name: 'emoji or glyph icon', pattern: /(?![\u00a9\u00ae\u2122])[\p{Extended_Pictographic}\u2190-\u21ff\u2605\u2606\u2610-\u2612\u2713-\u2718]|&(?:[lr]arr|times|check|cross|star[f]?);|&#(?:x2[0-9a-f]{3}|9\d{3});/iu },
    { name: 'native dialog', pattern: /(?<![\w.$])(?:window\.)?(?:confirm|alert|prompt)\s*\(/ },
    { name: 'raw HTML paginator label', pattern: /v-html\s*=\s*"[^"]*label/ },
    { name: 'reka-ui outside ui/', pattern: /from\s+['"]reka-ui['"]/, outsideUiOnly: true },
];

/** Comments are not UI. Line numbers are kept. */
const withoutComments = (source) => source
    .replace(/<!--[\s\S]*?-->|\/\*[\s\S]*?\*\//g, (comment) => comment.replace(/[^\n]/g, ''))
    .replace(/^\s*\/\/.*$/gm, '');

export function violations(path, source) {
    const rules = RULES.filter((rule) => !(rule.outsideUiOnly && path.startsWith(UI_DIR)));

    return withoutComments(source).split('\n').flatMap((line, index) => rules
        .filter((rule) => rule.pattern.test(line))
        .map((rule) => ({ path, line: index + 1, rule: rule.name, text: line.trim() })));
}

const sources = (dir) => readdirSync(dir, { withFileTypes: true }).flatMap((entry) => {
    const path = join(dir, entry.name);

    if (entry.isDirectory()) return sources(path);

    return /\.(vue|js)$/.test(entry.name) && !entry.name.endsWith('.test.js') ? [path] : [];
});

function main() {
    const allowed = JSON.parse(readFileSync(join(root, 'scripts/lint-ui.allow.json'), 'utf8'));
    const failures = [];
    const dirty = new Set();

    for (const file of sources(join(root, 'resources/js'))) {
        const path = relative(root, file);
        const found = violations(path, readFileSync(file, 'utf8'));

        if (!found.length) continue;
        dirty.add(path);
        if (!allowed.includes(path)) {
            failures.push(...found.map((v) => `${v.path}:${v.line}  ${v.rule}  ${v.text.slice(0, 100)}`));
        }
    }

    for (const path of allowed) {
        if (path.startsWith(UI_DIR)) failures.push(`${path}  may not be on the allow-list`);
        else if (!dirty.has(path)) failures.push(`${path}  is ${existsSync(join(root, path)) ? 'clean' : 'gone'}: remove it from scripts/lint-ui.allow.json`);
    }

    if (failures.length) {
        console.error(failures.join('\n'));
        console.error(`\nlint:ui failed (${failures.length}).`);
        process.exit(1);
    }

    console.log(`lint:ui passed. ${allowed.length} files still to migrate.`);
}

if (process.argv[1] === fileURLToPath(import.meta.url)) main();
