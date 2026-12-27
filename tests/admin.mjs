import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

// Flarum wraps plain scripts in an empty module, unlike Node's require().
// Application.bootExtensions reads module.exports.extend before initializers run.
const initializers = new Map();
const app = { initializers: { add: (id, init) => initializers.set(id, init) } };
const context = { module: {}, flarum: { reg: { get: () => app } } };
runInNewContext(readFileSync(new URL('../js/admin.js', import.meta.url), 'utf8'), context);

assert.ok(context.module.exports, 'Flarum needs an exports object to boot the admin panel');
assert.equal(typeof initializers.get('blenderrus-structured-data'), 'function');

// Only the package title stays fixed. Every piece of settings copy must use the translator.
const id = 'blenderrus-structured-data';
const extension = { extra: { 'flarum-extension': { title: 'Structured Data' } } };
const settings = [];
app.data = { extensions: { [id]: extension } };
app.registry = { for: () => ({ registerSetting: (setting) => settings.push(setting) }) };
app.translator = {
  translations: { [id + '.admin.description']: 'translated' },
  trans: (key) => 'translated:' + key,
};
initializers.get(id)();

assert.equal(extension.extra['flarum-extension'].title, 'Structured Data');
assert.equal(extension.description, 'translated:' + id + '.admin.description');
assert.equal(settings.length, 4);
for (const { setting, label, help } of settings) {
  const key = setting.replace(id + '.', id + '.admin.');
  assert.equal(label, 'translated:' + key);
  assert.equal(help, 'translated:' + key + '_help');
}
