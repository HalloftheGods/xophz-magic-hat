import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const hero = readFileSync(new URL('../inc/hero.php', import.meta.url), 'utf8');

test('opening section columns shrink to the screen on very small phones', () => {
  const columns = hero.match(/grid-template-columns: repeat\(auto-fit, minmax\(.*?, 1fr\)\)/g);
  assert.equal(columns.length, 2);
  for (const rule of columns) assert.match(rule, /minmax\(min\(\d+px, 100%\), 1fr\)/);
});
