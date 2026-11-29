<?php
declare(strict_types=1);

// Test runner without dependencies: php tests/run.php
require __DIR__ . '/../src/Analyzer.php';
require __DIR__ . '/../src/Masker.php';
require __DIR__ . '/../src/Hints.php';

use Nexthosting\LogAnalyzer\Analyzer;
use Nexthosting\LogAnalyzer\Hints;
use Nexthosting\LogAnalyzer\Masker;

$fail = 0;
$pass = 0;
$check = static function (bool $ok, string $name) use (&$fail, &$pass): void {
    if ($ok) {
        $pass++;
    } else {
        $fail++;
        fwrite(STDERR, "FAIL $name\n");
    }
};

// 1) every guide sample: game detected, expected hint found, texts and guide link present
foreach (require __DIR__ . '/samples.php' as $slug => $s) {
    // the excerpts are short, so the game is given like a panel would (detection is tested below)
    $r = (new Analyzer())->analyze($s['sample'], $s['game'] === 'all' ? '' : $s['game']);
    $hints = array_column($r['findings'], 'hint');
    $found = array_intersect($s['hints'], $hints);
    $check($found !== [], "$slug: none of " . implode(',', $s['hints']) . ' found (got ' . implode(',', $hints) . ')');
    foreach ($r['findings'] as $f) {
        if (in_array($f['hint'], $s['hints'], true)) {
            $check(Hints::title($f) !== '' && !str_contains(Hints::title($f), '{'), "$slug: title of {$f['hint']}");
            $check(Hints::text($f) !== '', "$slug: text of {$f['hint']}");
            $check(Hints::guide($f) !== null, "$slug: guide link of {$f['hint']}");
        }
    }
    $check(strlen($r['classes']) === count(explode("\n", $s['sample'])), "$slug: one class per line");
}

// 2) detection on fuller logs
$check((new Analyzer())->analyze("[14:02:11] [Server thread/INFO]: Starting minecraft server version 1.21.1
[14:02:31] [Server thread/INFO]: Done (19.734s)! For help, type \"help\"
")['game'] === 'minecraft', 'detect minecraft');
$check((new Analyzer())->analyze("[ERROR] addons/x/lua/autorun/a.lua:1: attempt to call a nil value
Loading gamemode darkrp
")['game'] === 'gmod', 'detect gmod');
$check((new Analyzer())->analyze('hello', "Garry's Mod")['game'] === 'gmod', 'game hint wins');

// 3) Lua error is blamed on its addon
$r = (new Analyzer())->analyze("[ERROR] addons/coolhud/lua/autorun/client/hud.lua:42: attempt to index a nil value\n  1. draw - addons/coolhud/lua/autorun/client/hud.lua:42\n   2. unknown - lua/includes/modules/hook.lua:84\n");
$f = $r['findings'][0] ?? [];
$check(($f['params']['addon'] ?? '') === 'coolhud' && ($f['hint'] ?? '') === 'lua_nil_index', 'lua addon blame');
$check(Hints::title($f) === 'Lua error in addon “coolhud”', 'lua title: ' . Hints::title($f));

// 4) masking
$m = new Masker(['203.0.113.10']);
$out = $m->mask("Client connected from 198.51.100.23:27005\nserver 203.0.113.10 STEAM_0:1:1234567 76561198000000001 mail admin@example.org\nsv_setsteamaccount ABCDEF0123456789ABCDEF0123456789\nlocal 127.0.0.1 and 192.168.1.5\n");
$check(!str_contains($out, '198.51.100.23') && str_contains($out, '198.51.'), 'third-party IP masked');
$check(str_contains($out, '203.0.113.10'), 'kept own IP');
$check(!str_contains($out, '1234567') && !str_contains($out, '76561198000000001'), 'steam ids masked');
$check(!str_contains($out, 'admin@example.org'), 'email masked');
$check(!str_contains($out, 'ABCDEF0123456789ABCDEF0123456789'), 'token masked');
$check(str_contains($out, '127.0.0.1') && str_contains($out, '192.168.1.5'), 'private ranges stay');

// 5) speed: 25 000 lines well under a few seconds
$big = str_repeat("[12:00:00] [Server thread/INFO]: Steve joined the game\n[12:00:01] [Server thread/WARN]: Can't keep up! Is the server overloaded? Running 2500ms or 50 ticks behind\n", 12500);
$t = microtime(true);
(new Analyzer())->analyze($big);
$check(microtime(true) - $t < 5, 'speed 25k lines');

echo "$pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
