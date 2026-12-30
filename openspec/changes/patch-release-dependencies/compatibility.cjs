const assert = require('node:assert/strict');
const UAParser = require('ua-parser-js');
const desktop = new UAParser('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36');
const mobile = new UAParser('Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1');
assert.equal(desktop.getBrowser().name, 'Chrome');
assert.equal(desktop.getOS().name, 'Windows');
assert.equal(mobile.getOS().name, 'iOS');
assert.equal(mobile.getDevice().type, 'mobile');
console.log('OK desktop and mobile');
