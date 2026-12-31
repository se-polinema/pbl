import test from 'node:test';
import assert from 'node:assert/strict';
import { primaryItems } from '../menu.js';

const routes = (roles, can = {}) => primaryItems(roles, can).map((item) => item.routeName);
const staff = { manageStaff: true, manageSettings: true, manageClasses: true };

test('each role gets the dashboard and its own three pages', () => {
    assert.deepEqual(routes(['admin'], staff), ['dashboard', 'blocks.index', 'admin.staff.index', 'admin.settings']);
    assert.deepEqual(routes(['program_coordinator'], staff), ['dashboard', 'blocks.index', 'classes.index', 'projects.index']);
    assert.deepEqual(routes(['kajur']), ['dashboard', 'blocks.index', 'projects.index', 'teams.index']);
    assert.deepEqual(routes(['lecturer']), ['dashboard', 'blocks.index', 'teams.index', 'projects.index']);
    assert.deepEqual(routes(['student']), ['dashboard', 'teams.index', 'projects.index', 'blocks.index']);
    assert.deepEqual(routes(['industry_partner']), routes(['student']));
});

test('the first matching role in the table wins', () => {
    assert.deepEqual(routes(['lecturer', 'program_coordinator'], staff), routes(['program_coordinator'], staff));
});

test('a page the viewer may not open is never offered', () => {
    assert.ok(!routes(['program_coordinator']).includes('classes.index'));
});
