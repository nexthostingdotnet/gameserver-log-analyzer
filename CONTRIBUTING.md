# Contributing

Thanks for helping game server admins find their errors faster.

## Report a log line we miss

Open an issue with:

- the game and, if known, the mod loader or framework (Paper, Forge, DarkRP, ESX, QBCore, Oxide …),
- the log excerpt – run it through `gameserver-log-analyzer --mask` first,
- what the real cause turned out to be.

## Add a rule

1. Add the pattern to the game's method in `src/Analyzer.php` and call `$this->add($level, $key, $group, $params, $line, $hint, $link)`.
   Keep it to one line (or the stack frames of an error) so large logs stay fast.
2. Add a title (`TITLES[$key]`) and an explanation (`TEXTS[$hint]`) in `src/Hints.php`: plain words, what it means and what
   usually fixes it.
3. Add a short, realistic sample to `tests/samples.php` with documentation IP addresses (`192.0.2.x`, `198.51.100.x`,
   `203.0.113.x`) and invented names.
4. Run `php tests/run.php`.
