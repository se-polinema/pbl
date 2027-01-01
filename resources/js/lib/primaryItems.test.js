import test from 'node:test';
import assert from 'node:assert/strict';
import { primaryItems, visibleGroups } from '../menu.js';

const routes = (roles, can = {}) => primaryItems(roles, can).map((item) => item.routeName);
const main = (can) => visibleGroups(can)[0].items.map((item) => item.routeName);
const staff = { manageStaff: true, manageSettings: true, manageClasses: true };
const lecturer = { review: true };
const student = { ownTeam: true };
const coordinator = { manageClasses: true, approvals: true, moderateShowcase: true };
const all = (can) => visibleGroups(can).flatMap((group) => group.items).map((item) => item.routeName);

test('each role gets the dashboard and its own three pages', () => {
    assert.deepEqual(routes(['admin'], staff), ['dashboard', 'blocks.index', 'admin.staff.index', 'admin.settings']);
    assert.deepEqual(routes(['program_coordinator'], coordinator), ['dashboard', 'approvals.index', 'blocks.index', 'classes.index']);
    assert.deepEqual(routes(['kajur']), ['dashboard', 'blocks.index', 'projects.index', 'teams.index']);
    assert.deepEqual(routes(['lecturer'], lecturer), ['dashboard', 'review.index', 'blocks.index', 'teams.index']);
    assert.deepEqual(routes(['student'], student), ['dashboard', 'my.logbook', 'my.tasks', 'my.team']);
    assert.deepEqual(routes(['industry_partner']), ['dashboard', 'teams.index', 'projects.index', 'blocks.index']);
});

test('lecturers and students have their own main menu, in order', () => {
    assert.deepEqual(main(lecturer), ['dashboard', 'review.index', 'blocks.index', 'teams.index', 'projects.index', 'notifications.index']);
    assert.deepEqual(main(student), ['dashboard', 'my.logbook', 'my.tasks', 'my.team', 'projects.index', 'notifications.index', 'blocks.index', 'my.history']);
    assert.deepEqual(main({}), ['dashboard', 'blocks.index', 'projects.index', 'teams.index', 'notifications.index']);
});

test('the coordinator menu holds their pages once, decisions first', () => {
    assert.deepEqual(all(coordinator), [
        'dashboard', 'approvals.index', 'blocks.index', 'classes.index', 'teams.index', 'projects.index',
        'notifications.index', 'showcase.moderation',
    ]);
});

test('a lecturer who coordinates a block has Approvals after the Review queue', () => {
    assert.deepEqual(main({ review: true, approvals: true }).slice(0, 3), ['dashboard', 'review.index', 'approvals.index']);
});

test('the first matching role in the table wins', () => {
    assert.deepEqual(routes(['lecturer', 'program_coordinator'], coordinator), routes(['program_coordinator'], coordinator));
});

test('a page the viewer may not open is never offered', () => {
    assert.ok(!routes(['program_coordinator']).includes('classes.index'));
    assert.ok(!routes(['kaprodi']).includes('review.index'));
});
