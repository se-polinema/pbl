import test from 'node:test';
import assert from 'node:assert/strict';
import { figures, oversightRows } from './oversight.js';

const stats = {
    students: 4, teams: 2, studentsWithoutTeam: 1, logbookShare: null, logbookSubmitted: 0, logbookExpected: 0,
    weeksWithoutReview: 0, deliverables: {}, milestonesDone: 0, milestonesTotal: 0, gatesPending: 0, proposalsWaiting: 0,
};
const block = (id) => ({ id, name: id, stats, teams: [{ id: 't', name: 'T', stats, behind: [] }] });
const group = (blocks) => ({ id: 'c', name: '3A', program: 'TI', stats, blocks });
const shape = (rows) => rows.map((r) => `${r.kind} ${r.id}`);

test('a figure that does not exist is not zero', () => {
    const f = figures(stats);

    assert.equal(f.logbook, undefined);
    assert.equal(f.milestones, undefined);
    assert.equal(f.deliverables, 'none');
    assert.equal(figures({ ...stats, logbookShare: 0, logbookExpected: 4 }).logbook, '0% (0/4)');
});

test('one block shares the row of its class', () => {
    assert.deepEqual(shape(oversightRows([group([block('a')])], new Set())), ['class c']);
    assert.deepEqual(shape(oversightRows([group([block('a')])], new Set(['c']))), ['class c', 'team c:t']);
});

test('several blocks get their own rows and a class without a block has no figures', () => {
    assert.deepEqual(shape(oversightRows([group([block('a'), block('b')])], new Set(['c:b']))), ['class c', 'block c:a', 'block c:b', 'team c:b:t']);

    const [empty] = oversightRows([group([])], new Set());
    assert.equal(empty.enrolled, false);
    assert.equal(empty.students, undefined);
});
