<?php

/**
 * Pre-registration email existence checks. Two layers:
 *
 *  1. hasMxRecord() — pure DNS lookup, works everywhere, no network
 *     restrictions apply. Catches typo'd/non-existent domains
 *     (e.g. "gmial.com", a made-up university domain).
 *
 *  2. checkMailboxExists() — best-effort SMTP probe: connects directly
 *     to the recipient domain's mail server and asks "would you accept
 *     mail for this address?" without actually sending anything
 *     (MAIL FROM / RCPT TO / QUIT, no DATA). Many home/campus networks
 *     block outbound port 25, and some mail servers accept every
 *     recipient regardless (catch-all) — so this returns:
 *       - true  => the server explicitly accepted the address
 *       - false => the server explicitly rejected it (user unknown)
 *       - null  => inconclusive (couldn't connect, timeout, ambiguous
 *                  response, greylisting) — callers should NOT block
 *                  registration on null, only on a definite false.
 */
class EmailValidator
{
    public static function hasMxRecord(string $email): bool
    {
        $domain = self::domainOf($email);
        if ($domain === null) {
            return false;
        }
        return checkdnsrr($domain, 'MX') || checkdnsrr($domain, 'A');
    }

    public static function checkMailboxExists(string $email): ?bool
    {
        $domain = self::domainOf($email);
        if ($domain === null) {
            return null;
        }

        $mxHosts = [];
        $mxWeights = [];
        if (!getmxrr($domain, $mxHosts, $mxWeights)) {
            if (!checkdnsrr($domain, 'A')) {
                return false; // no MX and no A record: nothing to deliver to
            }
            $mxHosts = [$domain];
            $mxWeights = [0];
        }
        array_multisort($mxWeights, $mxHosts);

        $config = require __DIR__ . '/../config/mail.php';
        $fromEmail = $config['from_email'];

        // Try each MX host in priority order until one gives a definite answer.
        foreach (array_slice($mxHosts, 0, 3) as $host) {
            $result = self::probeSmtp($host, $fromEmail, $email);
            if ($result !== null) {
                return $result;
            }
        }

        return null;
    }

    private static function domainOf(string $email): ?string
    {
        $at = strrchr($email, '@');
        if ($at === false || strlen($at) < 2) {
            return null;
        }
        return substr($at, 1);
    }

    private static function probeSmtp(string $host, string $fromEmail, string $toEmail): ?bool
    {
        $timeout = 5;
        $fp = @fsockopen($host, 25, $errno, $errstr, $timeout);
        if (!$fp) {
            return null; // connection blocked/refused: inconclusive, don't block registration
        }
        stream_set_timeout($fp, $timeout);

        $readResponse = function () use ($fp): ?string {
            $line = null;
            do {
                $line = fgets($fp, 515);
                if ($line === false) {
                    return null;
                }
            } while (isset($line[3]) && $line[3] === '-'); // multi-line SMTP response
            return $line;
        };

        $expect = function (int $code) use ($readResponse): bool {
            $line = $readResponse();
            return $line !== null && (int) substr($line, 0, 3) === $code;
        };

        if (!$expect(220)) {
            fclose($fp);
            return null;
        }

        fwrite($fp, 'HELO ' . ($_SERVER['SERVER_NAME'] ?? 'localhost') . "\r\n");
        if (!$expect(250)) {
            fclose($fp);
            return null;
        }

        fwrite($fp, "MAIL FROM: <{$fromEmail}>\r\n");
        if (!$expect(250)) {
            fclose($fp);
            return null;
        }

        fwrite($fp, "RCPT TO: <{$toEmail}>\r\n");
        $line = $readResponse();
        fwrite($fp, "QUIT\r\n");
        fclose($fp);

        if ($line === null) {
            return null;
        }
        $code = (int) substr($line, 0, 3);

        if ($code === 250 || $code === 251) {
            return true;
        }
        // 550/551/553: definitively "no such user". Anything else
        // (450/452 greylisting, etc.) is inconclusive, not a rejection.
        if (in_array($code, [550, 551, 553], true)) {
            return false;
        }

        return null;
    }
}
