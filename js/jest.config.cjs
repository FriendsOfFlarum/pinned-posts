const path = require('path');
const config = require('@flarum/jest-config')();

const realtimeDir = path.resolve(__dirname, '../vendor/flarum/realtime/js');

module.exports = {
  ...config,
  roots: [...config.roots, realtimeDir],
  moduleNameMapper: {
    ...config.moduleNameMapper,
    '^ext:flarum/realtime/(.*)$': path.join(realtimeDir, 'src', '$1'),
  },
};
