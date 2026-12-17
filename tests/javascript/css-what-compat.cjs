'use strict';

const assert = require('node:assert/strict');
const cssWhat = require('css-what');
const cssSelect = require('css-select');
const { parseDocument } = require('htmlparser2');
const RenderKid = require('renderkid');

const selector = '.scope > span[data-role="learner"]';
const parsed = cssWhat.parse(selector);
assert.equal(cssWhat.stringify(parsed), selector, 'CSS selector parse/stringify must preserve ordinary selectors');

// Regression for GHSA-4x64-245j-54h4 / CVE-2026-141401: escaped structural
// delimiters must remain escaped when selectors are stringified.
const escapedSelector = '.scope\\{\\} body';
assert.equal(
    cssWhat.stringify(cssWhat.parse(escapedSelector)),
    escapedSelector,
    'CSS structural delimiters must not be emitted as raw stylesheet boundaries',
);
assert.throws(
    () => cssWhat.parse('.scope }body{color:red}x'),
    'malformed raw CSS rule delimiters must be rejected',
);

const document = parseDocument(
    '<main><div class="scope"><span data-role="learner">A</span></div><span data-role="other">B</span></main>',
);
assert.equal(cssSelect.selectAll(selector, document).length, 1, 'css-select must remain compatible with css-what');

// renderkid -> pretty-error -> css-select is the CommonJS consumer chain that
// previously pinned css-what 6.x. Exercise it with the Node 26 runtime in CI.
const rendered = new RenderKid().render('<ul><li>LiveLMS dependency smoke test</li></ul>');
assert.match(rendered, /LiveLMS dependency smoke test/);

console.log(`css-what ${require('css-what/package.json').version}: selector security and CommonJS compatibility OK`);
