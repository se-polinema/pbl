import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { STORAGE_KEY, TEXT_SIZES, normalizeTextSize } from './textSize.js';

const read = (path) => readFileSync(new URL(path, import.meta.url), 'utf8');

test('an unknown or missing choice falls back to the default', () => {
    assert.equal(normalizeTextSize(null), 'default');
    assert.equal(normalizeTextSize('huge'), 'default');
    assert.equal(normalizeTextSize('large'), 'large');
});

test('every size other than the default has a scale in the stylesheet', () => {
    const css = read('../../css/app.css');

    for (const { key } of TEXT_SIZES.filter((size) => size.key !== 'default')) {
        assert.match(css, new RegExp(`data-text-size='${key}'\\]\\s*\\{\\s*--text-scale:`), key);
    }
});

test('the pre-paint script reads the same storage key', () => {
    assert.ok(read('../../views/app.blade.php').includes(`getItem('${STORAGE_KEY}')`));
});
