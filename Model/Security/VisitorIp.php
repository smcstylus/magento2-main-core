<?php
/**
 * SMCstylus_MainCore – The visitor's real address, behind Cloudflare too.
 *
 * Behind Cloudflare every request comes from one of its servers; the visitor's
 * address is in the CF-Connecting-IP header. The header is believed only when the
 * connection really comes from Cloudflare: anyone can send it straight to the
 * server, and a forged address would then pass rate limits and records of consent.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Security;

use Magento\Framework\App\RequestInterface;

class VisitorIp
{
    /**
     * Cloudflare's networks, from https://www.cloudflare.com/ips-v4 and /ips-v6 (2026-10-29).
     * They change rarely; a new range only means its visitors are seen by Cloudflare's address.
     */
    public const CLOUDFLARE = [
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
        '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
        '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
        '2a06:98c0::/29', '2c0f:f248::/32',
    ];

    /** @var RequestInterface */
    private RequestInterface $request;

    /**
     * @param RequestInterface $request
     */
    public function __construct(RequestInterface $request)
    {
        $this->request = $request;
    }

    public function get(): string
    {
        return self::resolve(
            (string)$this->request->getServer('REMOTE_ADDR'),
            (string)$this->request->getServer('HTTP_CF_CONNECTING_IP')
        );
    }

    /**
     * The connection's address, or Cloudflare's CF-Connecting-IP when the connection is Cloudflare's.
     */
    public static function resolve(string $remote, string $cfHeader): string
    {
        $remote = trim($remote);
        $cfHeader = trim($cfHeader);
        if ($cfHeader !== '' && filter_var($cfHeader, FILTER_VALIDATE_IP) && self::isCloudflare($remote)) {
            return $cfHeader;
        }

        return $remote;
    }

    public static function isCloudflare(string $ip): bool
    {
        foreach (self::CLOUDFLARE as $range) {
            if (self::inRange($ip, $range)) {
                return true;
            }
        }

        return false;
    }

    private static function inRange(string $ip, string $cidr): bool
    {
        [$network, $bits] = explode('/', $cidr);
        $ipBin = @inet_pton($ip);
        $netBin = @inet_pton($network);
        if ($ipBin === false || $netBin === false || strlen($ipBin) !== strlen($netBin)) {
            return false;
        }
        $bits = (int)$bits;
        $bytes = intdiv($bits, 8);
        if (strncmp($ipBin, $netBin, $bytes) !== 0) {
            return false;
        }
        $rest = $bits % 8;
        if ($rest === 0) {
            return true;
        }
        $mask = (0xFF << (8 - $rest)) & 0xFF;

        return (ord($ipBin[$bytes]) & $mask) === (ord($netBin[$bytes]) & $mask);
    }
}
