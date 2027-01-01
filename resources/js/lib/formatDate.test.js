import test from 'node:test';
import assert from 'node:assert/strict';
import { formatDate } from './formatDate.js';

test('a date is shown as a day, not as a timestamp', () => {
    assert.equal(formatDate('2027-01-11T00:00:00.000000Z'), '11 Jan 2027');
    assert.equal(formatDate('2027-01-11'), '11 Jan 2027');
    assert.equal(formatDate(null), '');
});
