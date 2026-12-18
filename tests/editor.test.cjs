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
    roles: ['name', 'fact', 'description', 'hidden'].map(value => ({ value })),
    singleRoles: ['name', 'description'],
};
const context = { window: { wp: { element: {}, i18n: { __: text => text }, blocks: { registerBlockType() {} } }, uamswpFilteredList: settings } };
vm.runInNewContext(file.replace('registerBlockType( ', 'window.api = { resolveRoles, chooseRole }; registerBlockType( '), context);
const { resolveRoles, chooseRole } = context.window.api;
test('old blocks keep duplicate suggestions and manual overrides in their original places', () => {
    assert.deepEqual(Object.values(resolveRoles(columns, {})), ['name', 'description', 'fact', 'fact']);
    assert.deepEqual(Object.values(resolveRoles(columns, { extra: 'description' })), ['name', 'fact', 'fact', 'description']);
});
test('changing the title leaves exactly one name', () => {
    const chosen = chooseRole(columns, {}, 'extra', 'name');
    assert.deepEqual(Object.values(resolveRoles(columns, chosen)), ['fact', 'description', 'fact', 'name']);
});
