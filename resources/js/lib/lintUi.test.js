import test from 'node:test';
import assert from 'node:assert/strict';
import { violations } from '../../../scripts/lint-ui.mjs';

const rules = (source, path = 'resources/js/Pages/A.vue') => violations(path, source).map((v) => v.rule);

test('flags the banned patterns', () => {
    assert.deepEqual(rules('<div class="dark:hover:bg-gray-100">'), ['raw palette class']);
    assert.deepEqual(rules('<div class="border-l-indigo-500">'), ['raw palette class']);
    assert.deepEqual(rules('<div class="bg-gradient-to-r">'), ['gradient']);
    assert.deepEqual(rules('<div class="shadow-sm">'), ['shadow']);
    assert.deepEqual(rules('<p>Hello \u{1F44B}</p>'), ['emoji or glyph icon']);
    assert.deepEqual(rules('<a>View all \u2192</a>'), ['emoji or glyph icon']);
    assert.deepEqual(rules('if (confirm("Sure?")) go();'), ['native dialog']);
    assert.deepEqual(rules(`<span v-${'html'}="link.label" />`), ['raw HTML paginator label']);
});

test('accepts token classes, comments and shadows inside ui/', () => {
    assert.deepEqual(rules('<div class="bg-surface text-muted border-border">'), []);
    assert.deepEqual(rules('<!-- bg-gray-100 -->\n// a \u2192 b\nawait ask({ title });'), []);
    assert.deepEqual(rules('<div class="shadow-lg">', 'resources/js/Components/ui/Dialog.vue'), []);
});
