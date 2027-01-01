import test from 'node:test';
import assert from 'node:assert/strict';
import { figures, oversightRows } from './oversight.js';

const stats = {
    students: 4, teams: 2, studentsWithoutTeam: 1, logbookShare: null, logbookSubmitted: 0, logbookExpected: 0,
    weeksWithoutReview: 0, deliverables: {}, milestonesDone: 0, milestonesTotal: 0, gatesPending: 0, proposalsWaiting: 0,
};
const node = (kind, id, children = []) => ({ kind, id, name: id, stats, children });
const team = { kind: 'team', id: 't', name: 'T', stats, behind: [] };
const block = (id) => node('block', id, [team]);
const oversight = (blocks, scope = 'program') => ({
    scope,
    tree: [node('department', 'd', [node('program', 'p', [node('level', 'l', [node('class', 'c', blocks)])])])],
});
const shape = (rows) => rows.map((r) => `${r.depth} ${r.kind} ${r.id}`);

test('a figure that does not exist is not zero', () => {
    const f = figures(stats);

    assert.equal(f.logbook, undefined);
    assert.equal(f.milestones, undefined);
    assert.equal(f.deliverables, 'none');
    assert.equal(figures({ ...stats, logbookShare: 0, logbookExpected: 4 }).logbook, '0% (0/4)');
});

test('it opens at the scope of the viewer, with levels open and teams closed', () => {
    assert.deepEqual(shape(oversightRows(oversight([block('a')]), new Set())), ['0 program p', '1 level l', '2 class c']);
    assert.deepEqual(
        shape(oversightRows(oversight([block('a')], 'department'), new Set())),
        ['0 department d', '1 program p', '2 level l', '3 class c'],
    );
});

test('a toggled row opens or closes', () => {
    assert.deepEqual(shape(oversightRows(oversight([block('a')]), new Set(['l']))), ['0 program p', '1 level l']);
    assert.deepEqual(
        shape(oversightRows(oversight([block('a')]), new Set(['c']))),
        ['0 program p', '1 level l', '2 class c', '3 team c:t'],
    );
});

test('one block shares the row of its class and several get their own', () => {
    const [, , single] = oversightRows(oversight([block('a')]), new Set());
    assert.equal(single.block.id, 'a');
    assert.equal(single.childLabel, 'Teams');

    assert.deepEqual(
        shape(oversightRows(oversight([block('a'), block('b')]), new Set(['c', 'c:b']))),
        ['0 program p', '1 level l', '2 class c', '3 block c:a', '3 block c:b', '4 team c:b:t'],
    );
});

test('a class without a block has no figures', () => {
    const [, , empty] = oversightRows(oversight([]), new Set());

    assert.equal(empty.enrolled, false);
    assert.equal(empty.students, undefined);
    assert.equal(empty.childCount, 0);
});
