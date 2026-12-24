/**
 * Pages drawn by the Hall app answer 200, not WordPress's 404. The list mirrors STATIC_ROUTES and
 * matchDynamicRoute in apps/hall-of-the-gods/src/composables/useHallRouter.ts.
 * Run with `node --test tests/hall-routes.test.mjs`.
 */
import test from 'node:test';
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { resolve, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const appMode = resolve(dirname(fileURLToPath(import.meta.url)), '../inc/class-magic-hat-app-mode.php');

function matches(paths) {
  const code = `
    define( 'ABSPATH', '/tmp/' );
    function add_action() {}
    function add_filter() {}
    require_once ${JSON.stringify(appMode)};
    echo json_encode( array_map( array( 'Magic_Hat_App_Mode', 'is_hall_spa_route' ), json_decode( $argv[1] ) ) );
  `;
  const found = JSON.parse(execFileSync('php', ['-r', code, '--', JSON.stringify(paths)], { encoding: 'utf8' }));
  return paths.filter((_, index) => found[index]);
}

test('knows the Pacts pages, their old Sprints names and the other Hall pages', () => {
  const pages = ['pacts', 'pacts/12', '/Pacts/', 'sprints', 'sprints/12', 'forge', 'works', 'gods', 'parties/3', 'forums/topic/9'];
  assert.deepEqual(matches(pages), pages);
});

test('leaves everything else to WordPress', () => {
  assert.deepEqual(matches(['', 'forum', 'pact', 'pacts/12/terms', 'pacts/a b', 'pacts/..', 'terms', 'nope/pacts', 'parties/0']), []);
});
