const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { test } = require('node:test');
const vm = require('node:vm');

// A native dialog queues its close event. Its open flag changes immediately.
function dialogFixture() {
    const dialog = new EventTarget();
    dialog.showModal = () => {};
    const body = { innerHTML: 'Details for the next record' };
    const elements = {
        '[data-fl-dialog]': dialog,
        '[data-fl-dialog-body]': body,
        '[data-fl-close]': new EventTarget(),
    };
    const root = {
        dataset: {},
        classList: { add() {} },
        querySelector: selector => elements[selector],
        querySelectorAll: () => [],
    };
    const document = {
        querySelectorAll: () => [root],
        documentElement: { classList: { remove() {} } },
    };
    vm.runInNewContext(readFileSync('blocks/filtered-list/view.js', 'utf8'), {
        document, window: new EventTarget(),
    });
    return { dialog, body };
}

test('a closed dialog releases its old content', () => {
    const { dialog, body } = dialogFixture();
    dialog.open = false;
    dialog.dispatchEvent(new Event('close'));
    assert.equal(body.innerHTML, '');
});

test('a late close event cannot erase the next record', () => {
    const { dialog, body } = dialogFixture();
    dialog.open = true;
    dialog.dispatchEvent(new Event('close'));
    assert.equal(body.innerHTML, 'Details for the next record');
});
