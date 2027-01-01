import { test } from 'node:test';
import assert from 'node:assert/strict';
import { coverageText, markSummary, REASONS, stripName } from './logbook.js';
import { readFileSync } from 'node:fs';

test('every reason of the enum can be chosen', () => {
    const php = readFileSync(new URL('../../../app/Enums/NoActivityReason.php', import.meta.url), 'utf8');
    const cases = [...php.matchAll(/case \w+\s*=\s*'([^']+)'/g)].map((m) => m[1]);

    assert.deepEqual(REASONS.map((r) => r.value), cases);
});

test('marked days are counted by reason, without the empty ones', () => {
    assert.equal(markSummary({ full_class_day: 2, sick: 0, leave: 1 }), 'Full class day 2, Leave 1');
    assert.equal(markSummary({}), '');
});

test('a week of the strip is named with its status and late mark', () => {
    assert.equal(stripName({ number: 3, status: 'draft', late: false }), 'Week 3: in progress');
    assert.equal(stripName({ number: 4, status: 'submitted', late: true }), 'Week 4: submitted, late');
});

test('coverage says how many of the expected lecturers reviewed', () => {
    assert.equal(coverageText({ reviewed: 2, expected: 3 }), '2 of 3 lecturers reviewed');
    assert.equal(coverageText({ reviewed: 0, expected: 1 }), '0 of 1 lecturer reviewed');
});
