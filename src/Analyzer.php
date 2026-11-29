<?php
declare(strict_types=1);

namespace Nexthosting\LogAnalyzer;

/**
 * Reads a server log line by line and returns
 *   - the game it most likely comes from,
 *   - one class per line for colours and filters (e = error, w = warning, p = player, i = info),
 *   - findings: grouped problems with a hint key (texts in I18n) and the line numbers,
 *   - facts: map, player limit, tickrate, gamemode, admin mod, joins …
 *
 * Garry's Mod gets the deepest treatment (Lua errors with addon blame, includes, net messages, workshop,
 * overflows, crashes, missing content, admin mods). Minecraft, Rust and Source servers get the common
 * patterns. Every rule works on one line (plus the stack frames below a Lua/Java error), so a 25 000 line
 * log is analysed in well under a second.
 */
final class Analyzer
{
    /** Bump when rules change: stored analyses of an older version are recomputed when viewed. */
    public const VERSION = 2;

    public const GAMES = [
        'gmod' => "Garry's Mod",
        'minecraft' => 'Minecraft',
        'rust' => 'Rust',
        'fivem' => 'FiveM',
        'source' => 'Source-Server',
        'generic' => '',
    ];

    // Background articles (German) on nexthosting.net
    private const LINK_GMOD_PERF = 'https://nexthosting.net/blog/garrys-mod-server-mieten-tickrate-slots-und-performance-erklart';
    private const LINK_LAG = 'https://nexthosting.net/blog/warum-laggt-mein-gameserver-ursachen-einfach-erklart';
    private const LINK_MC_LAG = 'https://nexthosting.net/blog/minecraft-server-laggt-die-haufigsten-ursachen-und-losungen';
    private const LINK_MC_RAM = 'https://nexthosting.net/blog/wie-viel-ram-braucht-ein-minecraft-server-rechner-empfehlung';
    private const LINK_MC_MODS = 'https://nexthosting.net/blog/minecraft-server-mit-mods-was-du-bei-forge-und-fabric-beachten-musst';
    private const LINK_MC_PLUGINS = 'https://nexthosting.net/blog/minecraft-server-mit-plugins-die-wichtigsten-grundlagen';

    private const MAX_LINES_PER_FINDING = 50;

    /** @var array<string, array> */
    private array $findings = [];
    private string $classes = '';
    /** @var array<int,true> line numbers already explained by a finding */
    private array $claimed = [];
    private array $facts = [];
    /** @var array<string,string> workshop title => id, collected from mount/download lines */
    private array $workshop = [];
    /** @var array<string,string> workshop id => title as printed */
    private array $titles = [];
    private ?array $pending = null;
    /** @var array<string,true> names of players that joined */
    private array $players = [];
    private string $game = 'generic';

    /**
     * @return array{version:int, game:string, classes:string, counts:array{e:int,w:int,p:int,i:int}, findings:list<array>, facts:array}
     */
    public function analyze(string $text, string $gameHint = ''): array
    {
        $this->findings = [];
        $this->classes = '';
        $this->claimed = [];
        $this->facts = ['maps' => [], 'admin' => []];
        $this->players = [];
        $this->workshop = [];
        $this->titles = [];
        $this->pending = null;

        $lines = $text === '' ? [] : explode("\n", $text);
        $this->game = self::normalizeGame($gameHint) ?? self::detect($lines);

        // workshop titles first, so Lua errors of workshop addons can link to their page
        foreach ($lines as $line) {
            if (preg_match('/workshop|mount|download|added|loaded/i', $line) === 1) {
                $this->collectWorkshop($line);
            }
        }

        $prev = 'i';
        foreach ($lines as $idx => $line) {
            $no = $idx + 1;
            $s = self::strip($line);
            $class = $this->line($no, $s, $prev);
            $this->classes .= $class;
            $prev = $class;
        }
        $this->flushPending();
        $this->leftoverErrors();
        // names of failed workshop items, when the log mentioned them while downloading
        $titles = $this->titles;
        foreach ($this->findings as &$f) {
            foreach ((array) ($f['params']['ids'] ?? []) as $wid) {
                if (isset($titles[$wid])) {
                    $f['params']['titles'][$wid] = $titles[$wid];
                }
            }
        }
        unset($f);

        $counts = ['e' => 0, 'w' => 0, 'p' => 0, 'i' => 0];
        foreach (count_chars($this->classes, 1) as $byte => $n) {
            $counts[chr($byte)] = ($counts[chr($byte)] ?? 0) + $n;
        }

        $findings = array_values($this->findings);
        $rank = ['error' => 0, 'warn' => 1, 'info' => 2];
        usort($findings, static fn (array $a, array $b): int => [$rank[$a['level']], $a['lines'][0] ?? 0] <=> [$rank[$b['level']], $b['lines'][0] ?? 0]);

        if ($this->players !== []) {
            $this->facts['players'] = count($this->players);
        }
        $facts = array_filter($this->facts, static fn ($v) => $v !== [] && $v !== 0 && $v !== '' && $v !== null);

        return [
            'version' => self::VERSION,
            'game' => $this->game,
            'classes' => $this->classes,
            'counts' => $counts,
            'findings' => $findings,
            'facts' => $facts,
        ];
    }

    public static function normalizeGame(string $hint): ?string
    {
        $h = strtolower($hint);
        if ($h === '') {
            return null;
        }
        foreach (['garry' => 'gmod', 'gmod' => 'gmod', 'minecraft' => 'minecraft', 'paper' => 'minecraft', 'forge' => 'minecraft', 'fabric' => 'minecraft', 'spigot' => 'minecraft', 'rust' => 'rust', 'fivem' => 'fivem', 'redm' => 'fivem', 'counter-strike' => 'source', 'cs2' => 'source', 'csgo' => 'source', 'team fortress' => 'source', 'source' => 'source'] as $needle => $game) {
            if (str_contains($h, $needle)) {
                return $game;
            }
        }

        return isset(self::GAMES[$h]) ? $h : null;
    }

    /** @param list<string> $lines */
    public static function detect(array $lines): string
    {
        $sample = implode("\n", array_slice($lines, 0, 4000));
        $score = [
            'gmod' => preg_match_all('/garrysmod|garry\'s mod|\[ERROR\] (?:addons|lua|gamemodes)\/|gamemodes\/\w+\/|\+gamemode\b|DarkRP|ULib|\bULX\b|host_workshop_collection|\.lua:\d+:/i', $sample),
            'minecraft' => preg_match_all('/\[Server thread\/|\[main\/(?:INFO|WARN|ERROR)\]|Starting minecraft server|Done \(\d+[.,]\d+s\)! For help|net\.minecraft|\bPaper\b|Spigot|Fabric Loader|\bForge\b|\[minecraft\/|Preparing spawn area/i', $sample),
            'rust' => preg_match_all('/RustDedicated|\[Oxide\]|\[Carbon\]|Facepunch|Server startup complete|SaveRestore|Rust\.\w+|Loading Prefab Bundle/i', $sample),
            'fivem' => preg_match_all('/FXServer|\bcitizen[-:]|txAdmin|cfx\.re|\[ +(?:c-scripting|resources)|SCRIPT ERROR|\[\s*script:[\w\-]+\]|fxmanifest/i', $sample),
            'source' => preg_match_all('/\bsrcds\b|VAC secure mode|Network: IP \S+, mode|Host_Error|Steam Game Server|server_srv\.so|Counter-Strike|Team Fortress/i', $sample),
        ];
        arsort($score);
        $best = (string) array_key_first($score);

        return $score[$best] >= 2 ? $best : 'generic';
    }

    /** Removes timestamps and log prefixes so the rules see the message itself. */
    public static function strip(string $line): string
    {
        return (string) preg_replace(
            '/^(?:L \d\d\/\d\d\/\d{4} - \d\d:\d\d:\d\d: |\[?\d{4}-\d\d-\d\d[ T]\d\d:\d\d:\d\d(?:[.,]\d+)?(?:Z|[+-]\d\d:?\d\d)?\]?:?\s+|\[\d\d:\d\d:\d\d(?:[.,]\d+)?\]\s*|\d\d:\d\d:\d\d(?:[.,]\d+)?\s+)/',
            '',
            $line
        );
    }

    private function line(int $no, string $s, string $prev): string
    {
        $t = trim($s);
        if ($t === '') {
            $this->flushPending();

            return 'i';
        }

        // Stack frames under a Lua error: "  1. func - addons/foo/lua/bar.lua:12"
        if ($this->pending !== null && preg_match('/^\s*\d+\.\s+(\S+)\s+-\s+(.+?):(-?\d+)\s*$/', $s, $m) === 1) {
            $this->pending['frames'][] = $m[2];
            $this->pending['lines'][] = $no;

            return 'e';
        }
        $this->flushPending();

        // Java / C# stack traces belong to the error above them
        if (($prev === 'e' || $prev === 'w') && preg_match('/^\s+at [\w$.<>\/]+[(\[]|^\s*Caused by: |^\s+\.\.\. \d+ more|^\s+at \S+ \(|^\s*\(Filename: /', $s) === 1) {
            $this->claimed[$no] = true;

            return $prev;
        }

        if ($this->game === 'gmod' || $this->game === 'source' || $this->game === 'generic') {
            $c = $this->gmod($no, $t);
            if ($c !== null) {
                return $c;
            }
        }
        if ($this->game === 'minecraft' || $this->game === 'generic') {
            $c = $this->minecraft($no, $t);
            if ($c !== null) {
                return $c;
            }
        }
        if ($this->game === 'fivem' || $this->game === 'generic') {
            // "> handler (@res/file.lua:12)" under a SCRIPT ERROR belongs to it
            if ($prev === 'e' && preg_match('#^(?:\[[^\]]{1,40}\]\s*)?>\s+\S.*\(@[\w\-.]+/#', $t) === 1) {
                $this->claimed[$no] = true;

                return 'e';
            }
            $c = $this->fivem($no, $t);
            if ($c !== null) {
                return $c;
            }
        }
        if ($this->game === 'rust' || $this->game === 'generic') {
            $c = $this->rust($no, $t);
            if ($c !== null) {
                return $c;
            }
        }
        $c = $this->common($no, $t);
        if ($c !== null) {
            return $c;
        }

        return self::classify($t);
    }

    /** Fallback colour of a line nobody explained. */
    public static function classify(string $t): string
    {
        // upper-case markers are log levels; "error" in running text is not
        if (preg_match('/\[ERROR\]|\/ERROR\]|\bERROR\b|\bSEVERE\b|\bFATAL\b|\w(?:Exception|Error)\b(?!s)|Traceback|Lua Error/', $t) === 1
            || preg_match('/^(?:error|fatal)\b|\berror:|\bstack traceback\b|\bpanic:/i', $t) === 1) {
            return 'e';
        }
        if (preg_match('/\[WARN(?:ING)?\]|\/WARN\]|\bWARN(?:ING)?\b/', $t) === 1
            || preg_match('/^warning\b|\bwarning:|\bdeprecated\b|\bcouldn\'t\b|\bcould not\b|\bfailed\b|\bunable to\b|\bmissing\b|\bnot found\b|\btimed out\b/i', $t) === 1) {
            return 'w';
        }
        if (self::isPlayer($t)) {
            return 'p';
        }

        return 'i';
    }

    private static function isPlayer(string $t): bool
    {
        return preg_match('/^Client "[^"]*" (?:connected|spawned)|^Dropped .+ from server|"[^"<]*<\d+><[^>]*><[^>]*>" (?:connected|entered the game|disconnected|say|say_team|joined team|changed name)|\bhas (?:joined|left) the (?:game|server)\b|\b(?:joined|left) the game\b|\blogged in with entity id\b|\blost connection:|\/7656119(?:\d{10}|x{10})\/.+ (?:joined|disconnecting)|\[CHAT\]|\bkicked\b|\bbanned\b|\bhas connected\b|\bhas disconnected\b|\bPlayer .+ (?:connected|disconnected)/i', $t) === 1;
    }

    // ------------------------------------------------------------------ Garry's Mod / Source

    private function gmod(int $no, string $t): ?string
    {
        // Lua error header: "[ERROR] addons/x/lua/y.lua:12: msg" or "[Addon title] lua/y.lua:12: msg" or "Lua Error: …"
        if (preg_match('/^(?:\[(?<tag>[^\]]{1,80})\]\s+|Lua Error:\s+|\*\*\*\s+)?(?<path>(?:addons|gamemodes|lua|data|bin)\/[^\s:]+?\.lua|[\w\/.-]+\.lua|\[string "[^"]{0,120}"\]|\[C\]):(?<line>-?\d+):\s*(?<msg>.+)$/', $t, $m) === 1
            && (!isset($m['tag']) || $m['tag'] === '' || !preg_match('/^(?:\d\d:\d\d|INFO|DEBUG)/i', $m['tag']))) {
            $tag = trim((string) ($m['tag'] ?? ''));
            $this->pending = [
                'tag' => strcasecmp($tag, 'ERROR') === 0 ? '' : $tag,
                'path' => $m['path'],
                'lno' => (int) $m['line'],
                'msg' => trim($m['msg']),
                'frames' => [],
                'lines' => [$no],
            ];

            return 'e';
        }

        if (preg_match('/Couldn\'t include file \'([^\']+)\'/i', $t, $m) === 1) {
            $this->add('warn', 'include', $m[1], ['file' => $m[1]], $no, 'include', null);

            return 'w';
        }
        if (preg_match('/Calling net\.Start with unpooled message name!?\s*(?:\[?["\']?([\w.\-]+)["\']?\]?)?/i', $t, $m) === 1) {
            $this->add('error', 'net_unpooled', $m[1] ?? '', ['name' => $m[1] ?? ''], $no, 'net_unpooled', null);

            return 'e';
        }
        if (preg_match('/overflow(?:ed)?\b.*(?:reliable|channel|buffer|snapshot|net)|(?:reliable|channel|buffer|snapshot)\b.*overflow|SZ_GetSpace|NET_SendPacket.*fail|Netchannel: failed|Disconnect:? .*overflow|net message .*too (?:big|large)|exceeded (?:the )?(?:max(?:imum)? )?(?:net|message) (?:size|length)/i', $t) === 1) {
            $this->add('warn', 'overflow', '', [], $no, 'overflow', self::LINK_GMOD_PERF);

            return 'w';
        }
        if (preg_match('/ED_Alloc: no free edicts|edict limit|CUtlRBTree overflow|\bno free edicts\b/i', $t) === 1) {
            $this->add('error', 'edicts', '', [], $no, 'edicts', self::LINK_GMOD_PERF);

            return 'e';
        }
        if (preg_match('/Hunk_Alloc|Engine hunk overflow|Mod_LoadModel|Host_Error: .*(?:hunk|memory)/i', $t) === 1) {
            $this->add('error', 'hunk', '', [], $no, 'hunk', null);

            return 'e';
        }
        if (preg_match('/Lua Panic|not enough memory|lua_atpanic|LuaJIT.*memory/i', $t) === 1) {
            $this->add('error', 'lua_memory', '', [], $no, 'lua_memory', self::LINK_GMOD_PERF);

            return 'e';
        }
        if (preg_match('/Invalid (?:Steam )?(?:game ?server )?(?:login )?token|GSLT.{0,40}(?:invalid|expired|banned)|Invalid server login token/i', $t) === 1) {
            $this->add('error', 'gslt', '', [], $no, 'gslt', null);

            return 'e';
        }
        if (preg_match('/MasterRequestRestart|Your server (?:needs to be restarted|is out of date)|server is out of date/i', $t) === 1) {
            $this->add('warn', 'outdated', '', [], $no, 'outdated', null);

            return 'w';
        }
        if (preg_match('/workshop.{0,80}\b(?:fail\w*|error|couldn\'t|could not|unable|invalid|timed? ?out|not found|missing)\b|\b(?:fail\w*|error|couldn\'t|could not|unable)\b.{0,60}workshop|UGC .{0,40}fail|host_workshop_collection.{0,40}(?:invalid|not found|failed)|Steam (?:API|Workshop|UGC).{0,40}(?:fail|error)|ISteamUGC/i', $t) === 1) {
            preg_match('/\b(\d{8,11})\b/', $t, $id);
            $this->add('warn', 'workshop', '', ['ids' => isset($id[1]) ? [$id[1]] : []], $no, 'workshop', null);

            return 'w';
        }
        if (preg_match('/Model missing|Missing (?:Vgui )?material|Error! .{0,60}missing|Couldn\'t find (?:model|sound|material)|Failed to load sound|Error loading model|Material .{0,80} (?:not found|missing)|Unable to (?:load|find) (?:model|material)|SOLID_VPHYSICS static prop with no vphysics model|Attempted to precache unknown particle system|model .{0,80} not found/i', $t) === 1) {
            $this->add('info', 'content', '', [], $no, 'content', null);

            return 'w';
        }
        if (preg_match('/Server (?:is )?lagging|SV_Think.{0,20}lag|took (\d{3,}) ?ms|tick(?:s)? (?:behind|took too long)|Lua code took/i', $t) === 1) {
            $this->add('warn', 'lag', '', [], $no, 'lag', self::LINK_LAG);

            return 'w';
        }

        // facts
        if (preg_match('/(?:^|\s)[-+]maxplayers\s+(\d{1,3})\b|maxplayers set to (\d+)|\((\d{1,3}) max\)|Players:\s*\d+\s*\((\d{1,3}) max\)/i', $t, $m) === 1) {
            $this->facts['maxplayers'] = (int) ($m[1] ?: ($m[2] ?? '') ?: ($m[3] ?? '') ?: ($m[4] ?? ''));
        }
        if (preg_match('/(?:^|\s)-tickrate\s+(\d{2,3})\b|\btickrate(?: set to|:)?\s+(\d{2,3})\b/i', $t, $m) === 1) {
            $this->facts['tickrate'] = (int) ($m[1] ?: $m[2]);
        }
        if (preg_match('/(?:^|\s)\+gamemode\s+"?([\w-]{2,40})|^Gamemode:?\s+"?([\w-]{2,40})|Loading gamemode\s+"?([\w-]{2,40})/i', $t, $m) === 1) {
            $this->facts['gamemode'] = $m[1] ?: ($m[2] ?? '') ?: ($m[3] ?? '');
        }
        if (preg_match('/(?:^|\s)\+map\s+"?([\w\-]{3,64})|Started map "([\w\-]{3,64})"|Changing level to\s+"?([\w\-]{3,64})|(?:^|\s)changelevel\s+"?([\w\-]{3,64})|^Map:\s+"?([\w\-]{3,64})|Loading map "([\w\-]{3,64})"/i', $t, $m) === 1) {
            $map = '';
            foreach (array_slice($m, 1) as $v) {
                if ($v !== '') {
                    $map = $v;
                    break;
                }
            }
            if ($map !== '' && !in_array($map, $this->facts['maps'], true) && count($this->facts['maps']) < 6) {
                $this->facts['maps'][] = $map;
            }
            if (preg_match('/Changing level|changelevel/i', $t) === 1) {
                $this->add('info', 'mapchange', '', [], $no, 'mapchange', null);
            }
        }
        foreach (['ULX' => '/\[ULX\]|\bULib\b|\bulx\s+\w+/i', 'SAM' => '/\[SAM\]|\bsam\s+(?:ban|kick|goto|bring)\b/i', 'FAdmin' => '/\bFAdmin\b/i', 'ServerGuard' => '/\bServerGuard\b/i', 'xAdmin' => '/\bxAdmin\b/'] as $name => $re) {
            if (preg_match($re, $t) === 1 && !in_array($name, $this->facts['admin'], true)) {
                $this->facts['admin'][] = $name;
            }
        }
        if (preg_match('/\b(?:ulx|sam|fadmin)\b.{0,40}\b(?:banned|kicked|ban|kick)\b|\b(?:banned|kicked)\b.{0,60}\b(?:by|for)\b/i', $t) === 1) {
            $this->add('info', 'admin_action', '', [], $no, 'admin_action', null);
            $this->claimed[$no] = true;

            return 'p';
        }

        return null;
    }

    private function collectWorkshop(string $line): void
    {
        // "Mounting addon 'Title' (123456789)", "[Workshop] Downloading 'Title' (123456789)", "Added Workshop: Title (1234)"
        if (preg_match('/(?:mount\w*|download\w*|added|loaded)\b[^\'"\d]{0,30}["\']([^"\']{2,80})["\']\s*\(?\s*(\d{8,11})\s*\)?/i', $line, $m) === 1
            || preg_match('/(?:mount\w*|download\w*|added|loaded)\b.{0,30}?\b(\d{8,11})\b\s*[-:(]?\s*["\']?([^"\'()]{2,80}?)["\']?\s*\)?\s*$/i', $line, $n) === 1) {
            if (isset($m[2])) {
                $this->workshop[mb_strtolower(trim($m[1]))] = $m[2];
                $this->titles[$m[2]] = trim($m[1]);
            } elseif (isset($n[2]) && !in_array($n[1], $this->workshop, true) && preg_match('/fail|error|k_E\w+|timeout/i', $line) !== 1) {
                $this->workshop[mb_strtolower(trim($n[2]))] = $n[1];
                $this->titles[$n[1]] ??= trim($n[2]);
            }
        }
    }

    private function flushPending(): void
    {
        if ($this->pending === null) {
            return;
        }
        $p = $this->pending;
        $this->pending = null;

        // who is to blame: the addon title GMod printed, else the first addon/gamemode path in the error or its stack
        $addon = $p['tag'];
        $kind = $addon !== '' ? 'workshop' : '';
        if ($addon === '') {
            foreach (array_merge([$p['path']], $p['frames']) as $path) {
                if (preg_match('#^addons/([^/]+)/#', $path, $m) === 1) {
                    $addon = $m[1];
                    $kind = 'addon';
                    break;
                }
                if (preg_match('#^gamemodes/([^/]+)/#', $path, $m) === 1) {
                    $addon = $m[1];
                    $kind = 'gamemode';
                    break;
                }
            }
        }
        if ($addon === '') {
            $kind = 'core';
        }
        $ws = $kind === 'workshop' ? ($this->workshop[mb_strtolower($addon)] ?? null) : null;

        $hint = 'lua_other';
        $msg = $p['msg'];
        $rules = [
            'lua_nil_index' => '/attempt to index (?:a nil value|field \'[^\']+\' \(a nil value\)|global \'[^\']+\' \(a nil value\)|local \'[^\']+\' \(a nil value\)|upvalue \'[^\']+\' \(a nil value\)|a boolean value|a number value)/',
            'lua_nil_call' => '/attempt to call (?:a nil value|field|global|method|local|upvalue)/',
            'lua_type' => '/attempt to (?:compare|perform arithmetic|concatenate|get length)/',
            'lua_overflow' => '/stack overflow/',
            'lua_badarg' => '/bad argument #\d+/',
            'lua_syntax' => '/unexpected symbol|\'end\' expected|\'\)\' expected|\'=\' expected|unfinished string|malformed number|near \'|<eof>/',
            'lua_module' => '/module \'[^\']+\' not found|Couldn\'t load module|binary module/i',
            'net_unpooled' => '/unpooled message name/i',
            'lua_include' => '/Couldn\'t include file|include file|File not found/i',
        ];
        foreach ($rules as $key => $re) {
            if (preg_match($re, $msg) === 1) {
                $hint = $key;
                break;
            }
        }
        $norm = preg_replace('/\d+/', '#', $msg) ?? $msg;
        // the stack frames belong to this error; the finding points to the error line itself (one per occurrence)
        foreach ($p['lines'] as $n) {
            $this->claimed[$n] = true;
        }
        $this->add('error', 'lua', $addon . '|' . $p['path'] . '|' . $norm, [
            'addon' => $addon,
            'kind' => $kind,
            'path' => $p['path'] . ':' . $p['lno'],
            'message' => mb_substr($msg, 0, 240),
            'ws' => $ws,
        ], $p['lines'][0], $hint, null);
    }

    // ------------------------------------------------------------------ Minecraft

    private function minecraft(int $no, string $t): ?string
    {
        if (preg_match('/java\.lang\.OutOfMemoryError|OutOfMemoryError: Java heap space|There is insufficient memory for the Java Runtime/i', $t) === 1) {
            $this->add('error', 'mc_oom', '', [], $no, 'mc_oom', self::LINK_MC_RAM);

            return 'e';
        }
        if (preg_match('/Can\'t keep up! Is the server overloaded\? Running (\d+)ms or (\d+) ticks behind/i', $t, $m) === 1) {
            $this->add('warn', 'mc_lag', '', [], $no, 'mc_lag', self::LINK_MC_LAG);

            return 'w';
        }
        if (preg_match('/UnsupportedClassVersionError|compiled by a more recent version of the Java Runtime \(class file version (\d+)/i', $t, $m) === 1) {
            $java = isset($m[1]) ? ((int) $m[1] - 44) : 0;
            $this->add('error', 'mc_java', '', ['java' => $java > 0 ? (string) $java : ''], $no, 'mc_java', null);

            return 'e';
        }
        if (preg_match('/Could not load \'(plugins\/[^\']+)\'|Error occurred while enabling (\S+)|Error occurred while loading (\S+)|Could not load plugin \'?([^\'\s]+)/i', $t, $m) === 1) {
            $name = '';
            foreach (array_slice($m, 1) as $v) {
                if ($v !== '') {
                    $name = $v;
                    break;
                }
            }
            $this->add('error', 'mc_plugin', $name, ['plugin' => $name], $no, 'mc_plugin', self::LINK_MC_PLUGINS);

            return 'e';
        }
        if (preg_match('/Missing or unsupported mandatory dependencies|Incompatible mods? found|Mod (\S+) requires|requires (?:version )?\S+ of (\S+)|Unmet dependency|Missing mods:|depends on .{0,40} which is missing/i', $t) === 1) {
            $this->add('error', 'mc_mods', '', [], $no, 'mc_mods', self::LINK_MC_MODS);

            return 'e';
        }
        if (preg_match('/You need to agree to the EULA/i', $t) === 1) {
            $this->add('error', 'mc_eula', '', [], $no, 'mc_eula', null);

            return 'e';
        }
        if (preg_match('/Exception in server tick loop|Encountered an unexpected exception|---- Minecraft Crash Report ----|This crash report has been saved to/i', $t) === 1) {
            $this->add('error', 'mc_crash', '', [], $no, 'mc_crash', null);

            return 'e';
        }
        if (preg_match('/Starting minecraft server version (\S+)|Loading Minecraft (\S+) with Fabric|This server is running (\S+ version \S+)/i', $t, $m) === 1) {
            $this->facts['version'] = $m[1] ?: ($m[2] ?? '') ?: ($m[3] ?? '');
        }
        if (preg_match('/^(?:\[[^\]]*\/INFO\]:?\s*)?(\S{3,16}) joined the game/i', $t, $m) === 1) {
            $this->players[$m[1]] = true;

            return 'p';
        }
        if (preg_match('/(\S{3,16}) (?:left the game|lost connection)/i', $t) === 1) {

            return 'p';
        }

        return null;
    }

    // ------------------------------------------------------------------ Rust

    private function rust(int $no, string $t): ?string
    {
        if (preg_match('/(?:Error while compiling|Failed to compile|Unable to load|Failed to load plugin|Failed to initialize plugin)[:\s]+\'?([\w.]+?)(?:\.cs)?\b/i', $t, $m) === 1) {
            $this->add('error', 'rust_plugin', $m[1], ['plugin' => $m[1]], $no, 'rust_plugin', null);

            return 'e';
        }
        if (preg_match('/\b(NullReferenceException|IndexOutOfRangeException|KeyNotFoundException|InvalidCastException)\b/', $t, $m) === 1 && preg_match('/\b(?:in plugin|Failed to call hook|Exception while calling)\b.{0,80}\'?([A-Z][\w]+)/', $t, $p) === 1) {
            $this->add('error', 'rust_plugin', $p[1], ['plugin' => $p[1]], $no, 'rust_hook', null);

            return 'e';
        }
        if (preg_match('/\/7656119(?:\d{10}|x{10})\/(.+?) joined \[/i', $t, $m) === 1) {
            $this->players[$m[1]] = true;

            return 'p';
        }
        if (preg_match('/\/7656119(?:\d{10}|x{10})\/.+ disconnecting:/i', $t) === 1) {

            return 'p';
        }

        return null;
    }

    // ------------------------------------------------------------------ FiveM / RedM

    private function fivem(int $no, string $t): ?string
    {
        if (preg_match('/SCRIPT ERROR:?\s+(?:in\s+)?@?([\w\-.]+)\/([^\s:]+):(\d+):\s*(.+)$/', $t, $m) === 1) {
            $this->add('error', 'fivem_script', $m[1] . '|' . (preg_replace('/\d+/', '#', $m[4]) ?? ''), [
                'resource' => $m[1],
                'path' => '@' . $m[1] . '/' . $m[2] . ':' . $m[3],
                'message' => mb_substr(trim($m[4]), 0, 240),
            ], $no, 'fivem_script', null);

            return 'e';
        }
        if (preg_match('/SCRIPT ERROR/', $t) === 1) {
            $this->add('error', 'fivem_script', '', ['resource' => ''], $no, 'fivem_script', null);

            return 'e';
        }
        if (preg_match('/Could not find dependency ([\w\-.]+?) for resource ([\w\-.]+?)\.?$/i', $t, $m) === 1) {
            $this->add('error', 'fivem_dep', $m[2] . '|' . $m[1], ['dependency' => $m[1], 'resource' => $m[2]], $no, 'fivem_dep', null);

            return 'e';
        }
        if (preg_match('/Couldn\'t start resource ([\w\-.]+?)\.?$/i', $t, $m) === 1) {
            $this->add('error', 'fivem_resource', $m[1], ['resource' => $m[1]], $no, 'fivem_resource', null);

            return 'e';
        }
        if (preg_match('/license key.{0,60}(?:invalid|failed|not (?:valid|specified|set))|No license key (?:was )?specified|sv_licenseKey.{0,40}(?:invalid|not set|missing|required)/i', $t) === 1) {
            $this->add('error', 'fivem_license', '', [], $no, 'fivem_license', null);

            return 'e';
        }

        return null;
    }

    // ------------------------------------------------------------------ all games

    private function common(int $no, string $t): ?string
    {
        if (preg_match('/Segmentation fault|SIGSEGV|core dumped|signal 11\b|Exit code:? 139\b|exit status 139|terminate called after throwing|Engine Error|FATAL ERROR|Host_Error|Fatal error|Unhandled exception/i', $t) === 1) {
            $this->add('error', 'crash', '', [], $no, 'crash', null);

            return 'e';
        }
        if (preg_match('/Exit code:? 137\b|exit status 137|OOMKilled|Killed process|out of memory/i', $t) === 1) {
            $this->add('error', 'oom', '', [], $no, 'oom', null);

            return 'e';
        }
        if (preg_match('/Couldn\'t allocate any server IP port|Port \d+ was unavailable|Address already in use|WSAEADDRINUSE|FAILED TO BIND TO PORT|bind\(\) failed|Unable to bind/i', $t) === 1) {
            $this->add('error', 'port', '', [], $no, 'port', null);

            return 'e';
        }
        if (preg_match('/Server marked as offline|container@pterodactyl~ Server marked as offline/i', $t) === 1) {
            $this->add('info', 'offline', '', [], $no, 'offline', null);

            return 'w';
        }
        if (preg_match('/^Client "([^"]*)" connected|"([^"<]*)<\d+><[^>]*><[^>]*>" (?:connected|entered the game)|^(.{2,32}?) has (?:joined the (?:game|server)|connected)\b/i', $t, $m) === 1) {
            $name = ($m[1] ?? '') !== '' ? $m[1] : (($m[2] ?? '') !== '' ? $m[2] : ($m[3] ?? ''));
            if ($name !== '') {
                $this->players[$name] = true;
            }

            return 'p';
        }
        if (preg_match('/^Dropped .+ from server|"[^"<]*<\d+><[^>]*><[^>]*>" disconnected|\bhas left the (?:game|server)\b|\bhas disconnected\b/i', $t) === 1) {

            return 'p';
        }

        return null;
    }

    /** Error lines no rule explained: one quiet finding that points to the filter. */
    private function leftoverErrors(): void
    {
        $lines = [];
        $len = strlen($this->classes);
        for ($i = 0; $i < $len; $i++) {
            if ($this->classes[$i] === 'e' && !isset($this->claimed[$i + 1])) {
                $lines[] = $i + 1;
            }
        }
        if ($lines !== []) {
            $this->add('info', 'other_errors', '', [], $lines, 'other_errors', null);
        }
    }

    /** @param int|list<int> $lines */
    private function add(string $level, string $key, string $group, array $params, int|array $lines, string $hint, ?string $link): void
    {
        $id = $key . ':' . $group;
        $lines = (array) $lines;
        foreach ($lines as $n) {
            $this->claimed[$n] = true;
        }
        if (!isset($this->findings[$id])) {
            $this->findings[$id] = [
                'level' => $level,
                'key' => $key,
                'hint' => $hint,
                'params' => $params,
                'count' => 0,
                'lines' => [],
                'link' => $link,
            ];
        }
        $f = &$this->findings[$id];
        $f['count']++;
        if (isset($params['ids']) && $params['ids'] !== []) {
            $f['params']['ids'] = array_values(array_unique(array_merge($f['params']['ids'] ?? [], $params['ids'])));
        }
        foreach ($lines as $n) {
            if (count($f['lines']) < self::MAX_LINES_PER_FINDING) {
                $f['lines'][] = $n;
            }
        }
        unset($f);
    }
}
