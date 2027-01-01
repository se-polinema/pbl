/* DS-4: contrast of the token pairs in both color sets. */
import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const css = readFileSync(new URL('../../css/app.css', import.meta.url), 'utf8');

const tokens = (selector) => Object.fromEntries(
    [...css.match(new RegExp(`\\n    ${selector} \\{([\\s\\S]*?)\\n    \\}`))[1].matchAll(/--color-([\w-]+): (\d+) (\d+) (\d+);/g)]
        .map(([, name, ...rgb]) => [name, rgb.map(Number)]),
);

const luminance = (rgb) => rgb
    .map((c) => c / 255)
    .map((c) => (c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4))
    .reduce((sum, c, i) => sum + c * [0.2126, 0.7152, 0.0722][i], 0);

const ratio = (a, b) => {
    const [high, low] = [luminance(a), luminance(b)].sort((x, y) => y - x);

    return (high + 0.05) / (low + 0.05);
};

const surfaces = ['canvas', 'surface', 'surface-raised', 'surface-sunken'];
const statuses = ['success', 'warning', 'danger', 'info'];

/** [foreground, background, minimum] */
const pairs = [
    ...surfaces.flatMap((bg) => ['text', 'text-muted', 'accent', 'danger-text', 'warning-text', 'success-text'].map((fg) => [fg, bg, 4.5])),
    ...['text', 'text-muted', 'accent'].map((fg) => [fg, 'accent-subtle', 4.5]),
    ['accent-contrast', 'accent', 4.5],
    ['accent-contrast', 'accent-hover', 4.5],
    ['danger-contrast', 'danger', 4.5],
    ...statuses.map((s) => [`${s}-text`, `${s}-subtle`, 4.5]),
    // Control borders, focus ring and status marks.
    ...surfaces.flatMap((bg) => ['border-strong', 'focus', ...statuses].map((fg) => [fg, bg, 3])),
];

for (const [set, selector] of [['light', ':root'], ['dark', '\\.dark']]) {
    test(`${set} tokens meet WCAG AA`, () => {
        const t = tokens(selector);
        const failing = pairs
            .filter(([fg, bg, min]) => !(ratio(t[fg], t[bg]) >= min))
            .map(([fg, bg, min]) => `${fg} on ${bg}: ${ratio(t[fg], t[bg]).toFixed(2)} < ${min}`);

        assert.deepEqual(failing, []);
    });
}
