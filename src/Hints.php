<?php
declare(strict_types=1);

namespace Nexthosting\LogAnalyzer;

/**
 * English texts for the analyzer results and links to the detailed guide for each problem.
 *
 *   title($finding)  short headline of a finding, placeholders filled in
 *   text($finding)   what the problem means and what usually fixes it
 *   guide($finding)  https://logs.nexthosting.app/en/errors/<page> with a full explanation, or null
 *
 * The same texts are used on https://logs.nexthosting.app (English and seven more languages).
 */
final class Hints
{
    public const GUIDE_BASE = 'https://logs.nexthosting.app/en/errors/';

    public const TITLES = array (
  'lua.workshop' => 'Lua error in workshop addon “{addon}”',
  'lua.addon' => 'Lua error in addon “{addon}”',
  'lua.gamemode' => 'Lua error in gamemode “{addon}”',
  'lua.core' => 'Lua error (addon not identifiable)',
  'include' => 'File missing: {file}',
  'net_unpooled' => 'Network message not registered{name}',
  'overflow' => 'Network overflow',
  'edicts' => 'Entity limit reached',
  'hunk' => 'Engine memory full (hunk)',
  'lua_memory' => 'Lua ran out of memory',
  'gslt' => 'Server login token invalid',
  'outdated' => 'Server is out of date',
  'workshop' => 'Workshop download problem',
  'content' => 'Missing models or materials',
  'lag' => 'Server cannot keep up',
  'mapchange' => 'Map change',
  'admin_action' => 'Admin actions (kick/ban)',
  'mc_oom' => 'Out of memory (Java)',
  'mc_lag' => 'Server overloaded (“Can\'t keep up”)',
  'mc_java' => 'Wrong Java version',
  'mc_plugin' => 'Plugin does not load: {plugin}',
  'mc_mods' => 'Mod dependency missing or incompatible',
  'mc_eula' => 'EULA not accepted',
  'mc_crash' => 'Minecraft server crashed',
  'rust_plugin' => 'Plugin error: {plugin}',
  'fivem_script' => 'Script error in resource “{resource}”',
  'fivem_script0' => 'Script error',
  'fivem_resource' => 'Resource does not start: {resource}',
  'fivem_dep' => 'Dependency “{dependency}” missing for {resource}',
  'fivem_license' => 'License key invalid or missing',
  'crash' => 'Server process crashed',
  'oom' => 'Stopped for lack of memory',
  'port' => 'Port in use',
  'offline' => 'Server was stopped',
  'other_errors' => 'Other error messages',
);

    public const TEXTS = array (
  'lua_nil_index' => 'A value the addon works with does not exist (nil). Usually an addon it depends on is missing, the load order is wrong, or the addon does not fit your gamemode version. Check the dependencies on the addon page.',
  'lua_nil_call' => 'A function the addon calls does not exist. Often the addon was written for another version of the gamemode (DarkRP, for example) or a required addon is missing.',
  'lua_type' => 'The addon expects a value of another type – often a missing or mistyped setting in its config file.',
  'lua_overflow' => 'Endless loop: a function keeps calling itself. Often two addons override each other.',
  'lua_badarg' => 'A function got a wrong value – often a broken setting or a missing model/material.',
  'lua_syntax' => 'Syntax error: the file is damaged or was edited incorrectly. Check recently changed config files for missing commas, brackets or quotes.',
  'lua_module' => 'A binary module (gmsv_*.dll) is missing or does not fit the server (Linux, 32 or 64 bit). Upload the matching Linux build.',
  'lua_include' => 'A file is included that does not exist. The addon was uploaded incompletely or a folder is named differently – case matters on Linux.',
  'lua_other' => 'Test whether the error goes away when you remove the addon for a moment, otherwise report it to the addon author (with this link).',
  'include' => 'A file is included that does not exist. The addon was uploaded incompletely or a folder is named differently – case matters on Linux.',
  'net_unpooled' => 'An addon sends a network message that was never registered with util.AddNetworkString on the server. Usually the addon\'s server file is not loaded (see errors above) or the addon is only half installed.',
  'overflow' => 'An addon sends too many or too large network messages. Players get kicked with “overflow”, especially with many players. Look for addons that send big tables to everyone.',
  'edicts' => 'There are too many entities on the map (Source limit 8192). Set prop limits or use a cleanup addon.',
  'hunk' => 'The engine did not have enough memory for map and content. Try another map and reduce large workshop content.',
  'lua_memory' => 'Lua memory is full. Usually an addon collects data endlessly (memory leak). A restart helps for a while; find the addon by removing addons one at a time.',
  'gslt' => 'The game server login token (sv_setsteamaccount) is invalid, expired or banned. Create a new token at steamcommunity.com/dev/managegameservers and enter it.',
  'outdated' => 'Steam reports a newer server version. Restart the server so it updates.',
  'workshop' => 'The server could not load workshop content. Check the collection id (host_workshop_collection), that the collection is public and that every item still exists. After a Steam outage a restart often helps.',
  'content' => 'Models or materials are missing on the server. Players see ERROR signs or purple-black surfaces. Check that all addon content (workshop or FastDL) is present.',
  'lag' => 'The server does not finish its ticks in time. Common causes: an addon with heavy per-tick code, too many entities or too little power for the player count.',
  'mapchange' => 'The map was changed; lines before it belong to the previous map.',
  'admin_action' => 'Kicks and bans of your admin mod. For overview only.',
  'mc_oom' => 'Java ran out of memory. More RAM, fewer mods/plugins or a smaller view distance help.',
  'mc_lag' => 'The server is behind on its ticks. Usual causes are too many entities, big redstone builds, chunk generation or too little CPU/RAM.',
  'mc_java' => 'The server or a plugin needs a newer Java version{java}. Switch the Java version in the server\'s startup settings.',
  'mc_plugin' => 'The plugin usually does not fit the server version or a dependency is missing. Download the build for your version.',
  'mc_mods' => 'A mod needs another mod (or another version). The lines name the missing one – install it in the version for your server and loader.',
  'mc_eula' => 'Set eula=true in the file eula.txt and restart the server.',
  'mc_crash' => 'The Minecraft server crashed. The lines right after it (crash report) usually name the mod or plugin.',
  'rust_plugin' => 'The plugin does not fit the current Rust or Oxide/Carbon version. Update it or remove it for a test.',
  'rust_hook' => 'The plugin throws an exception when called. Update it or check its config.',
  'fivem_script' => 'A script of the resource stopped. Usually a value is missing (nil) because a dependency (framework, oxmysql, ox_lib) starts later, the resource\'s SQL file was not imported or the resource does not fit your framework version.',
  'fivem_resource' => 'FXServer could not start the resource. The reason is in the lines right before – often a missing dependency, a missing fxmanifest.lua or a folder name that does not match ensure in server.cfg.',
  'fivem_dep' => 'The resource needs another one that is missing or starts later. Install it, name the folder exactly as in the message and start it earlier in server.cfg.',
  'fivem_license' => 'Create a new key in the Cfx.re portal (portal.cfx.re) and set it as sv_licenseKey in exactly one place.',
  'crash' => 'The server process crashed. Common triggers are binary modules, broken maps or models. The lines right before often show what was loaded last.',
  'oom' => 'The server was stopped because its memory was full (exit code 137). Check the RAM usage or choose a plan with more RAM.',
  'port' => 'The server could not open its port. Usually it is already running (started twice) or the port is taken. Stop the server completely and start it again.',
  'offline' => 'The server process ended – stopped, restarted or crashed (see the lines before).',
  'other_errors' => 'The analysis does not know these error lines yet. The “Errors” filter shows only them.',
);

    /** analyzer hint key => guide page */
    public const GUIDES = array (
  'mc_oom' => 'minecraft-outofmemoryerror-java-heap-space',
  'mc_lag' => 'minecraft-cant-keep-up-server-overloaded',
  'mc_java' => 'minecraft-unsupportedclassversionerror-java-version',
  'mc_plugin' => 'minecraft-error-occurred-while-enabling-plugin',
  'mc_mods' => 'minecraft-missing-mod-dependencies',
  'mc_eula' => 'minecraft-you-need-to-agree-to-the-eula',
  'mc_crash' => 'minecraft-exception-in-server-tick-loop',
  'lua_nil_index' => 'gmod-attempt-to-index-a-nil-value',
  'lua_nil_call' => 'gmod-attempt-to-call-a-nil-value',
  'include' => 'gmod-couldnt-include-file',
  'lua_include' => 'gmod-couldnt-include-file',
  'net_unpooled' => 'gmod-calling-net-start-with-unpooled-message-name',
  'overflow' => 'gmod-reliable-channel-overflow',
  'edicts' => 'gmod-ed-alloc-no-free-edicts',
  'lua_syntax' => 'gmod-lua-syntax-error-unexpected-symbol',
  'lua_memory' => 'gmod-lua-not-enough-memory',
  'gslt' => 'gmod-invalid-server-login-token',
  'workshop' => 'gmod-workshop-download-failed',
  'content' => 'gmod-error-models-missing-textures',
  'fivem_script' => 'fivem-script-error',
  'fivem_resource' => 'fivem-couldnt-start-resource',
  'fivem_dep' => 'fivem-could-not-find-dependency',
  'fivem_license' => 'fivem-license-key-invalid',
  'rust_plugin' => 'rust-oxide-plugin-error-while-compiling',
  'rust_hook' => 'rust-failed-to-call-hook',
  'port' => 'failed-to-bind-to-port',
  'crash' => 'segmentation-fault-server-crash',
  'oom' => 'exit-code-137-out-of-memory',
);

    public static function title(array $finding): string
    {
        $key = (string) $finding['key'];
        $p = (array) ($finding['params'] ?? []);
        if ($key === 'lua') {
            $key = 'lua.' . ((string) ($p['kind'] ?? 'core') ?: 'core');
        }
        if ($key === 'fivem_script' && ($p['resource'] ?? '') === '') {
            $key = 'fivem_script0';
        }
        $t = self::TITLES[$key] ?? $key;
        $vars = ['{name}' => ($p['name'] ?? '') !== '' ? ' (' . $p['name'] . ')' : ''];
        foreach ($p as $k => $v) {
            if (is_scalar($v) && $k !== 'name') {
                $vars['{' . $k . '}'] = (string) $v;
            }
        }

        return strtr($t, $vars);
    }

    public static function text(array $finding): string
    {
        $p = (array) ($finding['params'] ?? []);
        $t = self::TEXTS[(string) $finding['hint']] ?? '';

        return strtr($t, ['{java}' => ($p['java'] ?? '') !== '' ? ' (Java ' . $p['java'] . ' or newer)' : '']);
    }

    public static function guide(array $finding): ?string
    {
        $slug = self::GUIDES[(string) $finding['hint']] ?? null;

        return $slug === null ? null : self::GUIDE_BASE . $slug;
    }
}
