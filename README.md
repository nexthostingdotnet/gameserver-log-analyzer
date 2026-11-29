# Game server log analyzer

**Paste a crash log, get the cause in plain words.** A small PHP library and command-line tool that reads the console log of a
Garry's Mod, Minecraft, FiveM, Rust or Source server and tells you what broke, which addon or plugin is to blame and what
usually fixes it.

It is the engine behind **[logs.nexthosting.app](https://logs.nexthosting.app)**, a free log sharing site by
[Nexthosting](https://nexthosting.net). Upload a log there and you get a short link plus the same analysis in the browser.

![Terminal output of gameserver-log-analyzer for a Garry's Mod log](docs/terminal.svg)

[![tests](https://github.com/nexthostingdotnet/gameserver-log-analyzer/actions/workflows/tests.yml/badge.svg)](https://github.com/nexthostingdotnet/gameserver-log-analyzer/actions/workflows/tests.yml)
![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777bb4)
![License: MIT](https://img.shields.io/badge/license-MIT-green)

## What it finds

| Game | Problems |
| --- | --- |
| **Garry's Mod** | Lua errors grouped per addon (path, workshop title, gamemode) with their stack, nil index/call, syntax errors, missing includes, unregistered net messages, network overflows, entity limit (no free edicts), Lua and engine memory, invalid login token (GSLT), workshop download failures, missing models/materials, lag |
| **Minecraft** | `OutOfMemoryError`, "Can't keep up", wrong Java version (`UnsupportedClassVersionError`), plugins that fail to enable, missing mod dependencies, EULA, crash reports |
| **FiveM / RedM** | `SCRIPT ERROR` per resource, missing dependencies, resources that do not start, invalid license key |
| **Rust** | Oxide/Carbon plugins that fail to compile or throw in hooks |
| **All games** | Segmentation fault / exit code 139, out of memory / exit code 137, port already in use, server stopped |

It also collects facts: map, gamemode, player slots, tickrate, admin mod, server version and how many players joined.
Every line gets a class (error, warning, player, info), so a viewer can colour and filter the log.

Each problem has a short explanation and, where one exists, a link to a detailed guide, for example
[Garry's Mod: attempt to index a nil value](https://logs.nexthosting.app/en/errors/gmod-attempt-to-index-a-nil-value) or
[Minecraft: OutOfMemoryError](https://logs.nexthosting.app/en/errors/minecraft-outofmemoryerror-java-heap-space).
All guides: [logs.nexthosting.app/en/errors](https://logs.nexthosting.app/en/errors).

## Remove personal data before you share a log

`Masker` strips what should not end up in a public paste: IP addresses of players (`85.21.x.x`), Steam IDs in all forms,
e-mail addresses and secrets such as the game server login token, RCON and server passwords, `-authkey`, Discord
webhooks, the FiveM license key and `password=`/`token=` values. Private and loopback addresses and the addresses you name
stay readable.

```bash
gameserver-log-analyzer --mask console.log > safe-to-share.log
```

## Command line

Requires PHP 8.1 or newer with `mbstring`. No other dependencies.

```bash
git clone https://github.com/nexthostingdotnet/gameserver-log-analyzer.git
cd gameserver-log-analyzer
php bin/gameserver-log-analyzer examples/garrysmod-lua-error.log
```

or with Composer:

```bash
composer require nexthosting/gameserver-log-analyzer
vendor/bin/gameserver-log-analyzer latest.log
```

| Option | |
| --- | --- |
| `<file>` or `-` | log file, or `-` for standard input (`docker logs mc 2>&1 \| gameserver-log-analyzer -`) |
| `--game=gmod\|minecraft\|rust\|fivem\|source` | skip game detection (useful for short excerpts) |
| `--json` | full result as JSON, with title, explanation and guide link per finding |
| `--mask` | print the log with personal data and secrets removed |
| `--keep-ip=<ip>` | keep this address readable when masking (repeatable) |
| `--no-color` | plain output |

The exit code is `1` when the log contains errors and `0` otherwise, so it fits into scripts and health checks.

## As a library

```php
use Nexthosting\LogAnalyzer\Analyzer;
use Nexthosting\LogAnalyzer\Hints;
use Nexthosting\LogAnalyzer\Masker;

$log = (new Masker(['203.0.113.10']))->mask(file_get_contents('console.log'));
$result = (new Analyzer())->analyze($log);          // optional 2nd argument: game hint, e.g. "Garry's Mod"

echo $result['game'];                                // gmod, minecraft, rust, fivem, source or generic
foreach ($result['findings'] as $finding) {
    echo $finding['level'], ': ', Hints::title($finding), "\n";   // error | warn | info
    echo Hints::text($finding), "\n";
    echo Hints::guide($finding) ?? '', "\n";
    // $finding['lines'] = line numbers, $finding['count'], $finding['params'] (addon, path, message, plugin …)
}
```

`$result['classes']` holds one character per line (`e`, `w`, `p`, `i`) and `$result['counts']` the totals. A 25,000 line log
is analysed in well under a second.

## How it works

Every rule looks at a single line after timestamps and log prefixes are stripped, plus the stack frames that belong to a
Lua, Java or C# error. Lua errors are blamed on the first `addons/<name>/` or `gamemodes/<name>/` path in the error or its
stack, or on the workshop title Garry's Mod prints in brackets. Error lines no rule explains are reported together, so
nothing gets lost.

## Tests

```bash
php tests/run.php
```

The suite runs every sample log from the error guide pages (`tests/samples.php`) through the analyzer and checks that the
expected problem is found, that title, explanation and guide link exist, plus detection, addon blame, masking and speed.

## Contributing

A log line we do not recognise yet is the most useful contribution. Open an issue with the (masked) excerpt and what the
real cause was, or send a pull request with a rule in `src/Analyzer.php`, its texts in `src/Hints.php` and a sample in
`tests/samples.php`. See [CONTRIBUTING.md](CONTRIBUTING.md).

## About

Made by [Nexthosting](https://nexthosting.net), a game server, VPS and web hosting provider from Dresden, Germany. We use
this analyzer in our own game panel and on [logs.nexthosting.app](https://logs.nexthosting.app). Free game server
tools: [tools.nexthosting.app](https://tools.nexthosting.app).

Released under the [MIT License](LICENSE).
