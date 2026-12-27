(function () {
  const admin = flarum.reg.get('core', 'admin/app');
  const app = admin.default || admin;
  const id = 'blenderrus-structured-data';

  app.initializers.add(id, function () {
    const key = id + '.admin.description';
    if (app.data.extensions[id] && app.translator.translations[key]) {
      app.data.extensions[id].description = app.translator.trans(key, {}, true);
    }

    const settings = app.registry.for(id);
    for (const name of ['discussions', 'lists', 'profiles', 'excluded_users']) {
      const field = id + '.admin.' + name;
      settings.registerSetting({
        setting: id + '.' + name,
        type: name === 'excluded_users' ? 'text' : 'switch',
        label: app.translator.trans(field),
        help: app.translator.trans(field + '_help'),
      });
    }
  });
})();

// Flarum reads .extend on every registered module during admin startup.
module.exports = {};
