'use strict';

// The modern console's loadDashboardData() must show the error when the API can't
// be reached. Its catch block used err without naming it, so the handler itself
// failed and the badge kept saying Online.
const assert = require('assert');
const fs = require('fs');
const path = require('path');
const vm = require('vm');

const file = process.argv[2] || path.join(__dirname, '../../web/skins/modern/views/js/console.js');
const src = fs.readFileSync(file, 'utf8').match(/^async function loadDashboardData\(\) \{[\s\S]*?^}/m)[0];

async function shown(fetch) {
  const calls = [];
  const sandbox = {
    fetch,
    document: {getElementById: () => null},
    zmGetApiUrl: (url) => url,
    zmUpdateStorageStat: async () => [],
    zmSetApiStatus: (...args) => calls.push(args),
  };
  vm.createContext(sandbox);
  vm.runInContext(src, sandbox);
  await sandbox.loadDashboardData();
  return calls;
}

(async () => {
  assert.deepStrictEqual(await shown(async () => {
    throw new Error('Failed to fetch');
  }), [[false, 'Failed to fetch']]);
  assert.deepStrictEqual(await shown(async () => ({ok: false, status: 503})), [[false, 'HTTP 503']]);
  console.log('ok');
})().catch((err) => {
  console.error(err);
  process.exit(1);
});
