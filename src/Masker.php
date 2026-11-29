<?php
declare(strict_types=1);

namespace Nexthosting\LogAnalyzer;

/**
 * Removes personal data and secrets before a log is stored. Nothing of the original is kept.
 *
 *   IPv4 of third parties   85.21.104.7      -> 85.21.x.x
 *   IPv6 of third parties   2a01:4f8:c0c:1::2 -> 2a01:4f8:x:x:x:x:x:x
 *   Steam IDs               STEAM_0:1:1234567 -> STEAM_0:1:xxxxxxxx, [U:1:2469] -> [U:1:xxxxxxxx],
 *                           76561198000000000 -> 7656119xxxxxxxxxx, steamcommunity.com/id/name -> …/id/xxxx
 *   E-mail addresses        max@example.org  -> ***@***
 *   Secrets                 sv_setsteamaccount, rcon/sv passwords, -authkey, Discord webhooks, key=/token=/password=
 *
 * Addresses that identify nobody stay readable: loopback, private and link-local ranges, 0.0.0.0, and every
 * address passed in $keep (the game server's own addresses).
 */
final class Masker
{
    /** @var array<string,true> */
    private array $keep = [];

    /** @var array{ip:int, steam:int, email:int, secret:int} */
    private array $counts = ['ip' => 0, 'steam' => 0, 'email' => 0, 'secret' => 0];

    /** @param list<string> $keep */
    public function __construct(array $keep = [])
    {
        foreach ($keep as $ip) {
            $ip = trim((string) $ip);
            if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP) !== false) {
                $this->keep[self::canonical($ip)] = true;
            }
        }
    }

    /** @return array{ip:int, steam:int, email:int, secret:int} */
    public function counts(): array
    {
        return $this->counts;
    }

    public function mask(string $text): string
    {
        $text = $this->secrets($text);
        $text = $this->emails($text);
        $text = $this->steam($text);
        $text = $this->ipv6($text);

        return $this->ipv4($text);
    }

    private function secrets(string $text): string
    {
        $rules = [
            // GSLT on the command line or in server.cfg
            '/((?:\+|\b)sv_setsteamaccount\s+"?)([A-Za-z0-9]{16,})/i',
            // srcds prints the start of the token itself
            "/(logon token ')([^']{6,})/i",
            // workshop auth key of old srcds builds
            '/((?:^|\s)-authkey\s+"?)([A-Za-z0-9]{16,})/im',
            // passwords on the command line / in configs (Source, Rust)
            '/((?:\+|\b)(?:rcon_password|sv_password|rcon\.password|server\.password)\s+"?)([^"\s]+)/i',
            // key=value style secrets (also "key": "value")
            '/((?:\b|_)(?:api[_-]?key|access[_-]?token|auth[_-]?token|secret|password|passwd|license[_-]?key|sv_licenseKey)"?\s*[=:]\s*"?)([^\s"\',;]{6,})/i',
            // FiveM license key
            '/((?:\+|\b)set\s+sv_licenseKey\s+"?)([^\s"]{10,})/i',
        ];
        foreach ($rules as $rule) {
            $text = preg_replace_callback($rule, function (array $m): string {
                $this->counts['secret']++;

                return $m[1] . '********';
            }, $text) ?? $text;
        }
        $text = preg_replace_callback('#(https?://(?:ptb\.|canary\.)?discord(?:app)?\.com/api/webhooks/)\d+/[\w-]+#i', function (array $m): string {
            $this->counts['secret']++;

            return $m[1] . 'xxxx/xxxx';
        }, $text) ?? $text;

        return $text;
    }

    private function emails(string $text): string
    {
        return preg_replace_callback('/(?<![\w.+-])[A-Za-z0-9._%+-]{1,64}@[A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,24}(?![\w-])/', function (): string {
            $this->counts['email']++;

            return '***@***';
        }, $text) ?? $text;
    }

    private function steam(string $text): string
    {
        $rules = [
            ['/\bSTEAM_([0-5]):([01]):\d+/', static fn (array $m): string => 'STEAM_' . $m[1] . ':' . $m[2] . ':xxxxxxxx'],
            ['/\[U:([01]):\d+(?::\d+)?\]/', static fn (array $m): string => '[U:' . $m[1] . ':xxxxxxxx]'],
            ['/(?<!\d)7656119\d{10}(?!\d)/', static fn (): string => '7656119xxxxxxxxxx'],
            ['#(steamcommunity\.com/id/)[A-Za-z0-9_-]{2,32}#i', static fn (array $m): string => $m[1] . 'xxxx'],
        ];
        foreach ($rules as [$re, $fn]) {
            $text = preg_replace_callback($re, function (array $m) use ($fn): string {
                $this->counts['steam']++;

                return $fn($m);
            }, $text) ?? $text;
        }

        return $text;
    }

    private function ipv4(string $text): string
    {
        $octet = '(?:25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)';

        return preg_replace_callback('/(?<![\d.])(' . $octet . ')\.(' . $octet . ')\.(' . $octet . ')\.(' . $octet . ')(?!\.?\d)/', function (array $m): string {
            $ip = $m[0];
            if (isset($this->keep[$ip]) || self::harmless($ip)) {
                return $ip;
            }
            $this->counts['ip']++;

            return $m[1] . '.' . $m[2] . '.x.x';
        }, $text) ?? $text;
    }

    private function ipv6(string $text): string
    {
        return preg_replace_callback('/(?<![0-9A-Za-z:.])(?:[0-9A-Fa-f]{0,4}:){2,7}(?:[0-9A-Fa-f]{0,4}|(?:\d{1,3}\.){3}\d{1,3})(?![0-9A-Za-z:])/', function (array $m): string {
            $ip = $m[0];
            // clock times (12:34:56) and similar are not addresses
            if (!str_contains($ip, '::') && substr_count($ip, ':') < 7) {
                return $ip;
            }
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) === false) {
                return $ip;
            }
            if (isset($this->keep[self::canonical($ip)]) || self::harmless($ip)) {
                return $ip;
            }
            $packed = @inet_pton($ip);
            if ($packed === false) {
                return $ip;
            }
            $groups = str_split(bin2hex($packed), 4);
            $this->counts['ip']++;

            return ltrim($groups[0], '0') . ':' . (ltrim($groups[1], '0') ?: '0') . ':x:x:x:x:x:x';
        }, $text) ?? $text;
    }

    /** Addresses that point to no person: loopback, private, link-local, unspecified, documentation. */
    public static function harmless(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return true;
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return true;
        }
        // IPv6 documentation range 2001:db8::/32
        if (stripos($ip, '2001:db8:') === 0 || stripos($ip, '2001:0db8:') === 0) {
            return true;
        }
        if (str_contains($ip, '.') && !str_contains($ip, ':')) {
            // carrier-grade NAT 100.64.0.0/10
            $p = array_map('intval', explode('.', $ip));

            return $p[0] === 100 && $p[1] >= 64 && $p[1] <= 127;
        }

        return false;
    }

    private static function canonical(string $ip): string
    {
        $packed = @inet_pton($ip);

        return $packed === false ? strtolower($ip) : (string) inet_ntop($packed);
    }
}
