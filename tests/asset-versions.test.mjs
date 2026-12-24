import test from 'node:test';
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { resolve, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const themeRoot = resolve(dirname(fileURLToPath(import.meta.url)), '..');

/** Runs the front-end enqueue as if a child theme at version 0.1.0 were active over Magic Hat 9.9.9. */
function enqueuedVersions() {
  return JSON.parse(execFileSync('php', ['-r', `
    class Fake_Theme { public $v; function __construct($v) { $this->v = $v; } function get($field) { return $this->v; } }
    function get_template() { return 'xophz-magic-hat'; }
    function wp_get_theme($slug = null) { return new Fake_Theme('xophz-magic-hat' === $slug ? '9.9.9' : '0.1.0'); }
    function get_template_directory() { return ${JSON.stringify(themeRoot)}; }
    function get_template_directory_uri() { return 'https://example.test/parent'; }
    function get_stylesheet_uri() { return 'https://example.test/child/style.css'; }
    $seen = array();
    function wp_enqueue_style($handle, $src = '', $deps = array(), $ver = null) { global $seen; if ($src) $seen[$src] = $ver; }
    function wp_enqueue_script() {}
    $source = file_get_contents(${JSON.stringify(resolve(themeRoot, 'functions.php'))});
    foreach (array('xophz_magic_hat_version', 'xophz_magic_hat_enqueue_styles') as $name) {
      if (preg_match('/^function ' . $name . '\\(.*?^}/ms', $source, $m)) eval($m[0]);
    }
    xophz_magic_hat_enqueue_styles();
    echo json_encode($seen);
  `], { encoding: 'utf8' }));
}

test('Magic Hat files carry the Magic Hat version, even under a child theme', () => {
  const versions = enqueuedVersions();
  for (const file of ['variables', 'header-footer', 'page-layout', 'sections/hero-overlap', 'sections/phone-slider']) {
    assert.equal(versions[`https://example.test/parent/assets/css/${file}.css`], '9.9.9', file);
  }
});

test('the active theme stylesheet keeps its own version', () => {
  assert.equal(enqueuedVersions()['https://example.test/child/style.css'], '0.1.0');
});

test('no stylesheet or script of the theme is labelled with a fixed number', () => {
  const read = (file) => readFileSync(resolve(themeRoot, file), 'utf8');
  assert.doesNotMatch(read('inc/class-magic-hat-local-fonts.php'), /'1\.0\.0'/);
  assert.doesNotMatch(read('inc/customizer/ambient-canvas.php'), /'1\.0\.0'/);
  assert.match(read('app-shell.php'), /local-fonts\.css\?ver=' \. xophz_magic_hat_version\(\)/);
});
