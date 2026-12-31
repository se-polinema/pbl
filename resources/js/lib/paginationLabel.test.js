import assert from 'node:assert/strict';
import { test } from 'node:test';
import { paginationLabel } from './paginationLabel.js';

test('turns the paginator entities into characters and leaves the rest alone', () => {
    assert.equal(paginationLabel('&laquo; Previous'), '\u00ab Previous');
    assert.equal(paginationLabel('Next &raquo;'), 'Next \u00bb');
    assert.equal(paginationLabel('2'), '2');
    assert.equal(paginationLabel('<img src=x>'), '<img src=x>');
});
