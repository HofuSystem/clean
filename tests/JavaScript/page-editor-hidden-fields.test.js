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

const settingEvents = {};
const settingsGroup = { dataset: { cmsOmit: 'true' }, addEventListener: (name, handler) => { settingEvents[name] = handler; } };

const blade = fs.readFileSync('packages/core/pages/src/resources/views/pages/pages/edit.blade.php', 'utf8');
const listenersStart = blade.indexOf("document.querySelectorAll('.website-page-settings-fields').forEach(group => {");
const listenersEnd = blade.indexOf('\n            });', listenersStart);
assert(listenersStart >= 0 && listenersEnd > listenersStart);
vm.runInNewContext(blade.slice(listenersStart, listenersEnd + '\n            });'.length), { document: { querySelectorAll: () => [settingsGroup] } });
assert.equal(settingsGroup.dataset.cmsOmit, 'true');
settingEvents.input();
assert.equal(settingsGroup.dataset.cmsOmit, 'false');
const scriptStart = blade.indexOf('        $(document).ready(function() {');
const scriptEnd = blade.indexOf('    </script>', scriptStart);
assert(scriptStart >= 0 && scriptEnd > scriptStart);
const browserScript = blade.slice(scriptStart, scriptEnd)
  .replace(/\{!!\s*json_encode\(\$sectionsData\)\s*!!\}/g, '{}')
  .replace(/@json\(\$editorGroups\)/g, '{}')
  .replace(/@json\(\(\$item\?->slug \?\? ''\) === 'home'\)/g, 'false')
  .replace(/@json\(auth\(\)->user\(\)\?->can\('[^']+'\) \?\? false\)/g, 'true')
  .replace(/@json\(app\(\)->getLocale\(\) === 'ar' \? '[^']*' : '[^']*'\)/g, '"test"');
new vm.Script(browserScript);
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

const groupStart = blade.indexOf('const refreshGiftGroups = () => {');
const groupEnd = blade.indexOf('\n            };', groupStart);
assert(groupStart >= 0 && groupEnd > groupStart);
const groupExpression = blade.slice(blade.indexOf('() =>', groupStart), groupEnd + '\n            }'.length)
  .replace(/@json\(\(\$item\?->slug \?\? ''\) === 'home'\)/g, 'false');
const deliveryRow = { hidden: false, dataset: { sectionTemplate: 'gift-delivery-item' } };
const slotRow = { hidden: false, dataset: { sectionTemplate: 'gift-slot-item' } };
let groupRows = [deliveryRow, slotRow];
const groupContext = {
  giftNav: { querySelectorAll: () => [] },
  sectionTableBody: { querySelectorAll: () => groupRows },
  giftGroups: { benefits: ['gift-delivery-item', 'gift-slot-item'] },
  giftHeadingTemplates: {}, giftHeadingRow: null, giftHeading: null,
  selectedGiftGroup: 'benefits',
  sectionTemplate: row => row.dataset.sectionTemplate,
  document: { querySelector: () => ({ classList: { toggle: () => {} } }), querySelectorAll: () => [] },
  updateOrderControls: () => {},
};
const refresh = vm.runInNewContext(`(${groupExpression})`, groupContext);
refresh();
assert.equal(deliveryRow.hidden, false);
assert.equal(slotRow.hidden, true);
groupRows = [slotRow];
refresh();
assert.equal(slotRow.hidden, false);
assert.equal(hintHidden, true);
rows.push({ hidden: false, dataset: { id: '2' } });
updateOrder();
assert.equal(handle.hidden, false);
assert.equal(hintHidden, false);
rows[1].hidden = true;
updateOrder();
assert.equal(handle.hidden, true);
