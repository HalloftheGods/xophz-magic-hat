import test from 'node:test';
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { resolve, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const themeRoot = resolve(dirname(fileURLToPath(import.meta.url)), '..');

function renderBanner({ privacy = '', cookie = '' } = {}) {
  return execFileSync('php', ['-r', `
    define('ABSPATH', '/tmp/');
    class WP_Post {}
    function is_admin() { return false; }
    function is_customize_preview() { return false; }
    function esc_attr($v) { return $v; }
    function esc_url($v) { return $v; }
    function get_page_by_path($slug) { return null; }
    function get_privacy_policy_url() { return ''; }
    function apply_filters($hook, $v) {
      $urls = array('magic_hat_privacy_policy_url' => ${JSON.stringify(privacy)}, 'magic_hat_cookie_policy_url' => ${JSON.stringify(cookie)});
      return $urls[$hook] ?? $v;
    }
    require ${JSON.stringify(resolve(themeRoot, 'inc/class-magic-hat-consent-banner.php'))};
    Magic_Hat_Consent_Banner::render_banner();
  `], { encoding: 'utf8' });
}

const count = (html, text) => html.split(text).length - 1;

test('the notice has a full sentence and a short one for phones, both saying optional cookies are off', () => {
  const html = renderBanner();
  assert.match(html, /<span class="mh-consent-long">[^<]*stay off unless you choose to allow them\.<\/span>/);
  assert.match(html, /<span class="mh-consent-short" hidden>[^<]*only essential cookies unless you allow more\.<\/span>/);
});

test('every choice is still offered, and the notice keeps its name', () => {
  const html = renderBanner();
  for (const id of ['essential', 'customize', 'save', 'accept', 'analytics', 'marketing', 'title']) {
    assert.equal(count(html, `id="mh-consent-${id}"`), 1, id);
  }
  assert.match(html, /aria-labelledby="mh-consent-title"/);
});

test('policy links appear once, and only when the pages exist', () => {
  const both = renderBanner({ privacy: 'https://example.test/privacy/', cookie: 'https://example.test/cookies/' });
  assert.equal(count(both, 'href="https://example.test/privacy/"'), 1);
  assert.equal(count(both, 'href="https://example.test/cookies/"'), 1);
  assert.equal(count(renderBanner(), '<a '), 0);
});

test('the notice styles go out in the page, not as a file that caches can hold on to', () => {
  const calls = JSON.parse(execFileSync('php', ['-r', `
    define('ABSPATH', '/tmp/');
    $calls = array();
    function is_admin() { return false; }
    function is_customize_preview() { return false; }
    function get_template_directory() { return ${JSON.stringify(themeRoot)}; }
    function get_template_directory_uri() { return 'https://example.test/theme'; }
    function wp_register_style($handle, $src) { global $calls; $calls['registered'] = array($handle, $src); }
    function wp_enqueue_style($handle, $src = '') { global $calls; $calls['enqueued'] = array($handle, $src); }
    function wp_add_inline_style($handle, $css) { global $calls; $calls['inline'] = array($handle, $css); }
    function wp_enqueue_script($handle, $src) { global $calls; $calls['script'] = $src; }
    require ${JSON.stringify(resolve(themeRoot, 'inc/class-magic-hat-consent-banner.php'))};
    Magic_Hat_Consent_Banner::enqueue_assets();
    echo json_encode($calls);
  `], { encoding: 'utf8' }));
  const handle = 'magic-hat-consent-banner';
  const css = readFileSync(resolve(themeRoot, 'assets/css/consent-banner.css'), 'utf8');
  assert.deepEqual(calls.registered, [handle, false]);
  assert.deepEqual(calls.enqueued, [handle, '']);
  assert.deepEqual(calls.inline, [handle, css]);
  assert.equal(calls.script, 'https://example.test/theme/assets/js/consent-banner.js');
});

test('the notice styles can sit inside a page', () => {
  const css = readFileSync(resolve(themeRoot, 'assets/css/consent-banner.css'), 'utf8');
  assert.doesNotMatch(css, /<\/style|url\(|@import/i);
});
