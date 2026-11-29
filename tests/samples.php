<?php
// Real-looking log excerpts (documentation addresses, invented names) with the hints the analyzer must find.
// Same samples as the error guide pages on https://logs.nexthosting.app/en/errors
return array (
  'minecraft-outofmemoryerror-java-heap-space' => 
  array (
    'game' => 'minecraft',
    'hints' => 
    array (
      0 => 'mc_oom',
    ),
    'sample' => '[14:02:11] [Server thread/INFO]: Starting minecraft server version 1.21.1
[14:02:11] [Server thread/INFO]: Loading properties
[14:02:19] [Server thread/INFO]: Preparing level "world"
[14:02:31] [Server thread/INFO]: Done (19.412s)! For help, type "help"
[14:37:52] [Server thread/WARN]: Can\'t keep up! Is the server overloaded? Running 4120ms or 82 ticks behind
[14:38:40] [Server thread/ERROR]: Encountered an unexpected exception
java.lang.OutOfMemoryError: Java heap space
	at java.base/java.util.Arrays.copyOf(Arrays.java:3537)
	at net.minecraft.world.level.chunk.storage.RegionFile.write(RegionFile.java:220)
[14:38:41] [Server thread/INFO]: Stopping server',
  ),
  'minecraft-cant-keep-up-server-overloaded' => 
  array (
    'game' => 'minecraft',
    'hints' => 
    array (
      0 => 'mc_lag',
    ),
    'sample' => '[18:20:03] [Server thread/INFO]: Starting minecraft server version 1.21.4
[18:20:15] [Server thread/INFO]: Done (11.902s)! For help, type "help"
[18:41:27] [Server thread/INFO]: Mia_Baut joined the game
[18:52:09] [Server thread/WARN]: Can\'t keep up! Is the server overloaded? Running 2541ms or 50 ticks behind
[18:55:44] [Server thread/WARN]: Can\'t keep up! Is the server overloaded? Running 5307ms or 106 ticks behind
[18:58:12] [Server thread/WARN]: Can\'t keep up! Is the server overloaded? Running 3018ms or 60 ticks behind',
  ),
  'minecraft-unsupportedclassversionerror-java-version' => 
  array (
    'game' => 'minecraft',
    'hints' => 
    array (
      0 => 'mc_java',
    ),
    'sample' => 'container@pterodactyl~ java -Xms128M -Xmx4096M -jar server.jar nogui
Error: LinkageError occurred while loading main class io.papermc.paperclip.Main
	java.lang.UnsupportedClassVersionError: io/papermc/paperclip/Main has been compiled by a more recent version of the Java Runtime (class file version 65.0), this version of the Java Runtime only recognizes class file versions up to 61.0
container@pterodactyl~ Server marked as offline...',
  ),
  'minecraft-error-occurred-while-enabling-plugin' => 
  array (
    'game' => 'minecraft',
    'hints' => 
    array (
      0 => 'mc_plugin',
    ),
    'sample' => '[09:14:02] [Server thread/INFO]: Starting minecraft server version 1.21.4
[09:14:05] [Server thread/INFO]: This server is running Paper version 1.21.4-212
[09:14:09] [Server thread/INFO]: [Essentials] Enabling Essentials v2.21.0
[09:14:09] [Server thread/INFO]: [ShopGUIPlus] Enabling ShopGUIPlus v1.98.2
[09:14:10] [Server thread/ERROR]: Error occurred while enabling ShopGUIPlus v1.98.2 (Is it up to date?)
java.lang.NoClassDefFoundError: net/milkbowl/vault/economy/Economy
	at net.brcdev.shopgui.ShopGuiPlugin.onEnable(ShopGuiPlugin.java:187)
[09:14:10] [Server thread/INFO]: [ShopGUIPlus] Disabling ShopGUIPlus v1.98.2',
  ),
  'minecraft-missing-mod-dependencies' => 
  array (
    'game' => 'minecraft',
    'hints' => 
    array (
      0 => 'mc_mods',
    ),
    'sample' => '[10:02:14] [main/INFO]: Loading Minecraft 1.21.1 with Fabric Loader 0.16.9
[10:02:15] [main/ERROR]: Incompatible mods found!
net.fabricmc.loader.impl.FormattedException: Some of your mods are incompatible with the game or each other!
A potential solution has been determined, this may resolve your problem:
	 - Install fabric-api, any version.
More details:
	 - Mod \'Sodium Extra\' (sodium-extra) 0.6.0 requires any version of fabric-api, which is missing!',
  ),
  'minecraft-you-need-to-agree-to-the-eula' => 
  array (
    'game' => 'minecraft',
    'hints' => 
    array (
      0 => 'mc_eula',
    ),
    'sample' => '[12:00:01] [ServerMain/INFO]: Environment: Environment[sessionHost=https://sessionserver.mojang.com, servicesHost=https://api.minecraftservices.com, name=PROD]
[12:00:02] [ServerMain/WARN]: Failed to load eula.txt
[12:00:02] [ServerMain/INFO]: You need to agree to the EULA in order to run the server. Go to eula.txt for more info.
container@pterodactyl~ Server marked as offline...',
  ),
  'minecraft-exception-in-server-tick-loop' => 
  array (
    'game' => 'minecraft',
    'hints' => 
    array (
      0 => 'mc_crash',
    ),
    'sample' => '[21:15:40] [Server thread/INFO]: Starting minecraft server version 1.20.1
[21:15:52] [Server thread/INFO]: Done (12.044s)! For help, type "help"
[22:03:17] [Server thread/ERROR]: Encountered an unexpected exception
net.minecraft.ReportedException: Ticking block entity
	at net.minecraft.server.MinecraftServer.tickChildren(MinecraftServer.java:1032)
Caused by: java.lang.NullPointerException: Cannot invoke "net.minecraft.world.level.Level.getBlockState()" because "level" is null
	at com.example.pipes.block.PipeBlockEntity.tick(PipeBlockEntity.java:88)
[22:03:17] [Server thread/ERROR]: This crash report has been saved to: /home/container/crash-reports/crash-2026-11-14_22.03.17-server.txt',
  ),
  'gmod-attempt-to-index-a-nil-value' => 
  array (
    'game' => 'gmod',
    'hints' => 
    array (
      0 => 'lua_nil_index',
    ),
    'sample' => 'Loading gamemode darkrp
[DarkRP] Loaded 34 jobs, 18 shipments, 6 categories
[ERROR] addons/vehicle_shop/lua/vshop/sv_spawn.lua:58: attempt to index a nil value
  1. SpawnCar - addons/vehicle_shop/lua/vshop/sv_spawn.lua:58
   2. func - addons/vehicle_shop/lua/vshop/sv_net.lua:21
    3. unknown - lua/includes/extensions/net.lua:38',
  ),
  'gmod-attempt-to-call-a-nil-value' => 
  array (
    'game' => 'gmod',
    'hints' => 
    array (
      0 => 'lua_nil_call',
    ),
    'sample' => 'Loading gamemode darkrp
[ERROR] addons/hud_classic/lua/autorun/client/cl_hud.lua:112: attempt to call field \'formatMoney\' (a nil value)
  1. fn - addons/hud_classic/lua/autorun/client/cl_hud.lua:112
   2. unknown - addons/ulib/lua/ulib/shared/hook.lua:109',
  ),
  'gmod-couldnt-include-file' => 
  array (
    'game' => 'gmod',
    'hints' => 
    array (
      0 => 'include',
      1 => 'lua_include',
    ),
    'sample' => 'Mounting addon \'Advanced Doors\' (1987654321)
Loading gamemode darkrp
Couldn\'t include file \'advdoors/sh_config.lua\' (File not found) (@addons/advanced_doors/lua/autorun/sh_advdoors.lua (line 14))
Couldn\'t include file \'advdoors/sv_doors.lua\' (File not found) (@addons/advanced_doors/lua/autorun/sh_advdoors.lua (line 18))',
  ),
  'gmod-calling-net-start-with-unpooled-message-name' => 
  array (
    'game' => 'gmod',
    'hints' => 
    array (
      0 => 'net_unpooled',
    ),
    'sample' => 'Loading gamemode darkrp
[ERROR] addons/advanced_doors/lua/advdoors/sv_net.lua:41: Calling net.Start with unpooled message name! [http://goo.gl/qcx0y]
  1. Start - [C]:-1
   2. SyncDoors - addons/advanced_doors/lua/advdoors/sv_net.lua:41
    3. unknown - addons/advanced_doors/lua/advdoors/sv_net.lua:77',
  ),
  'gmod-reliable-channel-overflow' => 
  array (
    'game' => 'gmod',
    'hints' => 
    array (
      0 => 'overflow',
    ),
    'sample' => 'Client "Kai" connected (203.0.113.24:27005).
WARNING: netchan reliable channel overflowed for Kai
Dropped Kai from server (Disconnect: reliable channel overflow)
Client "Lena" connected (203.0.113.77:27005).',
  ),
  'gmod-ed-alloc-no-free-edicts' => 
  array (
    'game' => 'gmod',
    'hints' => 
    array (
      0 => 'edicts',
    ),
    'sample' => 'Loading gamemode sandbox
Started map "gm_construct"
Client "Tom" connected (203.0.113.9:27005).
ED_Alloc: no free edicts
Host_Error: ED_Alloc: no free edicts',
  ),
  'gmod-lua-syntax-error-unexpected-symbol' => 
  array (
    'game' => 'gmod',
    'hints' => 
    array (
      0 => 'lua_syntax',
    ),
    'sample' => 'Loading gamemode darkrp
[ERROR] addons/darkrpmodification/lua/darkrp_customthings/jobs.lua:87: unexpected symbol near \'TEAM_MEDIC\'
  1. unknown - addons/darkrpmodification/lua/darkrp_customthings/jobs.lua:0',
  ),
  'gmod-lua-not-enough-memory' => 
  array (
    'game' => 'gmod',
    'hints' => 
    array (
      0 => 'lua_memory',
    ),
    'sample' => 'Loading gamemode darkrp
Started map "rp_downtown_v4c"
Lua Panic! Something went horribly wrong!
not enough memory
Segmentation fault (core dumped)',
  ),
  'gmod-invalid-server-login-token' => 
  array (
    'game' => 'gmod',
    'hints' => 
    array (
      0 => 'gslt',
    ),
    'sample' => 'Network: IP 0.0.0.0, mode MP, dedicated Yes, ports 27015 SV / 27005 CL
Initializing Steam libraries for secure Internet server
Logging into Steam gameserver account with logon token \'9A3Fxxxxxxxxxxxxxxxxxxxxxxxxxxxx\'
Invalid server login token. Please check your sv_setsteamaccount setting.
VAC secure mode is activated.',
  ),
  'gmod-workshop-download-failed' => 
  array (
    'game' => 'gmod',
    'hints' => 
    array (
      0 => 'workshop',
    ),
    'sample' => 'Workshop: Downloading collection 2918716243 (23 items)
	Downloading \'Simple Inventory\' (2234567890)
	Downloading \'Modern Police Cars\' (2851204137)
[Workshop] Failed to download addon 2851204137 (k_EResultTimeout)
Workshop: 22 of 23 items mounted',
  ),
  'gmod-error-models-missing-textures' => 
  array (
    'game' => 'gmod',
    'hints' => 
    array (
      0 => 'content',
    ),
    'sample' => 'Started map "rp_downtown_v4c"
Model missing: models/sentry/vehicles/police_car.mdl
Error loading model models/props_custom/shopsign01.mdl
Missing material: maps/rp_downtown_v4c/brick/brickwall_02',
  ),
  'fivem-script-error' => 
  array (
    'game' => 'fivem',
    'hints' => 
    array (
      0 => 'fivem_script',
    ),
    'sample' => '[    c-scripting-core] Creating script environments for esx_policejob
[           resources] Started resource esx_policejob
[  script:esx_policejob] SCRIPT ERROR: @esx_policejob/server/main.lua:112: attempt to index a nil value (field \'job\')
[  script:esx_policejob] > handler (@esx_policejob/server/main.lua:112)
[  script:esx_policejob] > Citizen.CreateThread (@es_extended/imports.lua:35)',
  ),
  'fivem-couldnt-start-resource' => 
  array (
    'game' => 'fivem',
    'hints' => 
    array (
      0 => 'fivem_resource',
    ),
    'sample' => '[    c-scripting-core] Creating script environments for oxmysql
[           resources] Started resource oxmysql
[           resources] Started resource es_extended
[           resources] Couldn\'t start resource esx_garage.
[           resources] Started resource esx_policejob',
  ),
  'fivem-could-not-find-dependency' => 
  array (
    'game' => 'fivem',
    'hints' => 
    array (
      0 => 'fivem_dep',
    ),
    'sample' => '[    c-scripting-core] Creating script environments for oxmysql
[           resources] Started resource oxmysql
[           resources] Could not find dependency ox_lib for resource ox_inventory.
[           resources] Couldn\'t start resource ox_inventory.',
  ),
  'fivem-license-key-invalid' => 
  array (
    'game' => 'fivem',
    'hints' => 
    array (
      0 => 'fivem_license',
    ),
    'sample' => '[ citizen-server-impl] Server FXServer-master v1.0.0.12345 linux
[         svadhesive] Authenticating server license key...
[         svadhesive] Server license key authentication failed. Your license key is invalid or was revoked.
[ citizen-server-impl] Shutting down server.',
  ),
  'rust-oxide-plugin-error-while-compiling' => 
  array (
    'game' => 'rust',
    'hints' => 
    array (
      0 => 'rust_plugin',
    ),
    'sample' => 'RustDedicated 2026.11.06 (2614) Server startup complete
[Oxide] 18:04 [Info] Loaded plugin Kits v4.4.2 by devalpha
[Oxide] 18:04 [Error] Error while compiling: BetterChat.cs(212,34): error CS1061: Type `BasePlayer\' does not contain a definition for `IPlayerName\'
[Oxide] 18:04 [Info] Loaded plugin Vanish v1.8.6 by devbeta',
  ),
  'rust-failed-to-call-hook' => 
  array (
    'game' => 'rust',
    'hints' => 
    array (
      0 => 'rust_hook',
    ),
    'sample' => 'RustDedicated 2026.11.06 (2614) Server startup complete
[Oxide] 19:12 [Error] Failed to call hook \'OnPlayerConnected\' on plugin \'Welcomer v2.1.0\' (NullReferenceException: Object reference not set to an instance of an object)
  at Oxide.Plugins.Welcomer.OnPlayerConnected (BasePlayer player) [0x0002c] in <a1b2c3d4>:0',
  ),
  'failed-to-bind-to-port' => 
  array (
    'game' => 'all',
    'hints' => 
    array (
      0 => 'port',
    ),
    'sample' => '[16:44:02] [Server thread/INFO]: Starting Minecraft server on 0.0.0.0:25565
[16:44:02] [Server thread/WARN]: **** FAILED TO BIND TO PORT!
[16:44:02] [Server thread/WARN]: The exception was: java.net.BindException: Address already in use
[16:44:02] [Server thread/WARN]: Perhaps a server is already running on that port?',
  ),
  'segmentation-fault-server-crash' => 
  array (
    'game' => 'all',
    'hints' => 
    array (
      0 => 'crash',
    ),
    'sample' => 'Started map "rp_downtown_v4c"
Client "Jonas" connected (203.0.113.51:27005).
./srcds_run: line 343:  1187 Segmentation fault      (core dumped) $HL_CMD
Add "-debug" to the ./srcds_run command line to generate a debug.log to help with solving this problem
container@pterodactyl~ Server marked as offline...',
  ),
  'exit-code-137-out-of-memory' => 
  array (
    'game' => 'all',
    'hints' => 
    array (
      0 => 'oom',
    ),
    'sample' => '[20:31:15] [Server thread/INFO]: Saving chunks for level \'ServerLevel[world]\'/minecraft:overworld
container@pterodactyl~ Server process exited with code 137 (OOMKilled: true)
container@pterodactyl~ Exit code: 137
container@pterodactyl~ Server marked as offline...',
  ),
);
