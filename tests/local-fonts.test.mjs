import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync, existsSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { resolve, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = dirname(fileURLToPath(import.meta.url));
const themeRoot = resolve(__dirname, '..');
const localFontsPhp = resolve(themeRoot, 'inc/class-magic-hat-local-fonts.php');
const localFontsCss = resolve(themeRoot, 'assets/css/local-fonts.css');

test('Magic_Hat_Local_Fonts resolves local stylesheet without Google Fonts URLs', () => {
  const bootstrap = `
    define('ABSPATH', '/tmp/');
    function get_template_directory_uri() { return 'https://example.test/wp-content/themes/xophz-magic-hat'; }
    require_once ${JSON.stringify(localFontsPhp)};
    echo json_encode(array(
      'url' => Magic_Hat_Local_Fonts::get_stylesheet_url(),
      'families' => Magic_Hat_Local_Fonts::get_bundled_families(),
    ));
  `;
  const res = JSON.parse(execFileSync('php', ['-r', bootstrap], { encoding: 'utf8' }));
  assert.equal(res.url, 'https://example.test/wp-content/themes/xophz-magic-hat/assets/css/local-fonts.css');
  assert.equal(res.url.includes('fonts.googleapis.com'), false);
  assert.ok(res.families.includes('Inter'));
  assert.ok(res.families.includes('Chakra Petch'));
  assert.ok(res.families.includes('JetBrains Mono'));
});

test('local-fonts.css references only existing local woff2 files', () => {
  const css = readFileSync(localFontsCss, 'utf8');
  assert.equal(css.includes('fonts.googleapis.com'), false);
  assert.equal(css.includes('fonts.gstatic.com'), false);
  const matches = [...css.matchAll(/url\("\.\.\/fonts\/([^"]+\.woff2)"\)/g)];
  assert.ok(matches.length >= 10);
  for (const [, filename] of matches) {
    assert.equal(existsSync(resolve(themeRoot, 'assets/fonts', filename)), true, `Missing ${filename}`);
  }
});

test('Magic Hat theme files contain zero fonts.googleapis.com references', () => {
  const targets = [
    'app-shell.php',
    'assets/app/index.html',
    'inc/customizer/css-generator.php',
    'inc/customizer/controls/class-font-control.php',
    'inc/stylebook-template.php',
    'assets/js/customizer-preview-header-footer.js',
  ];
  for (const rel of targets) {
    const content = readFileSync(resolve(themeRoot, rel), 'utf8');
    assert.equal(content.includes('fonts.googleapis.com'), false, `Found Google Fonts in ${rel}`);
    assert.equal(content.includes('fonts.gstatic.com'), false, `Found gstatic in ${rel}`);
  }
});
