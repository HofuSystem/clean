import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';

const blade = fs.readFileSync('packages/core/pages/src/resources/views/pages/pages/edit.blade.php', 'utf8');
const start = blade.indexOf('const syncSlotPayload = () => {');
const end = blade.indexOf('\n            };', start);
assert(start >= 0 && end > start);
const expression = blade.slice(blade.indexOf('() =>', start), end + '\n            }'.length);
const input = { value: '' };
const wrapper = { dataset: { cmsOmit: 'true' }, querySelector: () => input };
let entries = [{ slotData: { id: 1, ar: 'أولى', en: 'First' } }, { slotData: { id: 2, ar: 'ثانية', en: 'Second' } }];
const context = {
  slotDraft: [], slotBase: [{ id: 1 }, { id: 2 }],
  slotList: { querySelectorAll: () => entries },
  document: { getElementById: () => wrapper },
};
const sync = vm.runInNewContext(`(${expression})`, context);
entries.reverse();
entries[0].slotData.ar = 'معدلة';
sync();
let payload = JSON.parse(input.value);
assert.deepEqual(payload.slots.map(slot => slot.id), [2, 1]);
assert.equal(payload.slots[0].ar, 'معدلة');
assert.equal(wrapper.dataset.cmsOmit, 'false');
entries = [{ slotData: { id: null, ar: 'جديدة', en: 'New' } }];
sync();
payload = JSON.parse(input.value);
assert.deepEqual(payload.slots, [{ id: null, ar: 'جديدة', en: 'New' }]);
assert.deepEqual(payload.base, [{ id: 1 }, { id: 2 }]);
