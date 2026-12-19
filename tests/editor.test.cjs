// Exercise the editor's role decisions without a browser or a WordPress install.
const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { test } = require('node:test');
const vm = require('node:vm');
const file = readFileSync('blocks/filtered-list/index.js', 'utf8');
const columns = [
    { key: 'name', role: 'name' },
    { key: 'description', role: 'description' },
    { key: 'summary', role: 'description' },
    { key: 'extra', role: 'fact' },
];
const settings = {
    roles: ['name', 'fact', 'description', 'detail-filter', 'hidden'].map(value => ({ value })),
    singleRoles: ['name'],
    repeatableRoles: ['description'],
};
const context = { window: { wp: { element: {}, i18n: { __: text => text }, blocks: { registerBlockType() {} } }, uamswpFilteredList: settings } };
vm.runInNewContext(file.replace('registerBlockType( ', 'window.api = { resolveRoles, chooseRole, assignColumns, orderedColumns, fieldRole }; registerBlockType( '), context);
const { resolveRoles, chooseRole, assignColumns, orderedColumns, fieldRole } = context.window.api;
test('old blocks keep duplicate suggestions and manual overrides in their original places', () => {
    assert.deepEqual(Object.values(resolveRoles(columns, {})), ['name', 'description', 'fact', 'fact']);
    assert.deepEqual(Object.values(resolveRoles(columns, { extra: 'description' })), ['name', 'fact', 'fact', 'description']);
});
test('changing the title leaves exactly one name', () => {
    const chosen = chooseRole(columns, {}, 'extra', 'name');
    assert.deepEqual(Object.values(resolveRoles(columns, chosen)), ['fact', 'description', 'fact', 'name']);
});
test('bulk changes include an existing description and leave unrelated roles alone', () => {
    const saved = assignColumns(columns, {}, ['summary', 'extra'], 'description');
    assert.deepEqual(Object.values(resolveRoles(columns, saved)), ['name', 'description', 'description', 'description']);
    const next = assignColumns(columns, saved, ['summary'], 'hidden');
    assert.deepEqual(Object.values(resolveRoles(columns, next)), ['name', 'description', 'hidden', 'description']);
});
test('stale, repeated and new keys keep their own data', () => {
    const ordered = orderedColumns(columns, ['extra', 'gone', 'extra', 'summary']);
    assert.deepEqual(Array.from(ordered, c => c.key), ['extra', 'summary', 'name', 'description']);
});
test('filtering follows a field between card and details without changing other roles', () => {
    assert.equal(fieldRole('description', true), 'detail-filter');
    assert.equal(fieldRole('description', false), 'description');
    assert.equal(fieldRole('fact', true), 'filter');
    assert.equal(fieldRole('fact', false), 'fact');
    assert.equal(fieldRole('keywords', true), 'keywords');
});
test('filtering a description leaves an automatically demoted summary on the card', () => {
    const filtered = assignColumns(columns, {}, ['description'], 'detail-filter');
    assert.deepEqual(Object.values(resolveRoles(columns, filtered)), ['name', 'detail-filter', 'fact', 'fact']);
    const plain = assignColumns(columns, filtered, ['description'], 'description');
    assert.deepEqual(Object.values(resolveRoles(columns, plain)), ['name', 'description', 'fact', 'fact']);
});
