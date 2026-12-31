import assert from 'node:assert/strict';
import { test } from 'node:test';
import { safeHref } from './safeHref.js';

test('keeps https URLs and paths on this site', () => {
    assert.equal(safeHref('https://example.test/a.png'), 'https://example.test/a.png');
    assert.equal(safeHref('/storage/showcase-covers/a.svg'), '/storage/showcase-covers/a.svg');
});

test('rejects every other scheme and protocol relative URLs', () => {
    for (const url of [
        'javascript:alert(1)', 'JavaScript:alert(1)', ' javascript:alert(1)', 'data:text/html,x',
        'http://example.test', '//example.test', '/\\example.test', '/\t/example.test', 'not a url', '', null, undefined,
    ]) {
        assert.equal(safeHref(url), undefined, String(url));
    }
});
