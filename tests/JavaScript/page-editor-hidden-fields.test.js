import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';

const source = fs.readFileSync('public/control/js/custom/crud/form.js', 'utf8');
const start = source.indexOf('  function getFormData(form) {');
const end = source.indexOf('  function populateForm(form, data) {', start);
assert(start >= 0 && end > start);
const getFormData = vm.runInNewContext(`(${source.slice(start, end).trim()})`, { $: value => value });

function field(name, value, omitted = false) {
  return {
    attr: () => name,
    val: () => value,
    closest: () => ({ length: omitted ? 1 : 0 }),
    is: () => false,
    find: () => ({ html: () => value }),
  };
}
const inputs = [field('translations[ar][title]', 'عنوان'), field('translations[ar][small_title]', 'قديم', true), field('images', 'old.webp', true)];
const editors = [field('translations[ar][description]', '<p>وصف</p>'), field('translations[en][description]', 'old', true)];
const form = { find: selector => ({ each: callback => (selector === 'div[name]' ? editors : inputs).forEach(item => callback.call(item)) }) };
const result = getFormData(form);
assert.equal(result.translations.ar.title, 'عنوان');
assert.equal(result.translations.ar.description, '<p>وصف</p>');
assert.equal(Object.hasOwn(result.translations.ar, 'small_title'), false);
assert.equal(Object.hasOwn(result.translations, 'en'), false);
assert.equal(Object.hasOwn(result, 'images'), false);

const blade = fs.readFileSync('packages/core/pages/src/resources/views/pages/pages/edit.blade.php', 'utf8');
const orderStart = blade.indexOf('const updateOrderControls = () => {');
const orderEnd = blade.indexOf('\n            };', orderStart);
assert(orderStart >= 0 && orderEnd > orderStart);
const orderExpression = blade.slice(blade.indexOf('() =>', orderStart), orderEnd + '\n            }'.length);
let rows = [{ hidden: false, dataset: { id: '1' } }];
const handle = { hidden: false };
let hintHidden = false;
const body = { querySelectorAll: selector => selector === 'tr' ? rows : [handle] };
const document = { querySelector: () => ({ classList: { toggle: (_name, value) => { hintHidden = value; } } }) };
const updateOrder = vm.runInNewContext(`(${orderExpression})`, { sectionTableBody: body, document, $: () => ({ data: () => null }) });
updateOrder();
assert.equal(handle.hidden, true);
assert.equal(hintHidden, true);
rows.push({ hidden: false, dataset: { id: '2' } });
updateOrder();
assert.equal(handle.hidden, false);
assert.equal(hintHidden, false);
rows[1].hidden = true;
updateOrder();
assert.equal(handle.hidden, true);
