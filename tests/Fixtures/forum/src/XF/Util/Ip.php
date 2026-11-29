<?php

namespace XF\Util;

class Ip
{
    /**
     * As XenForo documents it, where no path returns true.
     *
     * @param string|int $ip
     *
     * @return bool|string False on failure, binary data otherwise
     */
    public static function convertIpStringToBinary($ip)
    {
        return inet_pton((string) $ip);
    }

    /**
     * @param string $ip Binary IP data
     * @param bool $shorten
     *
     * @return bool|string
     */
    public static function convertIpBinaryToString($ip, $shorten = true)
    {
        return inet_ntop($ip);
    }

    /**
     * As XenForo documents it, where no path returns true and the array has six fixed keys.
     *
     * @param string $ip Human readable IPv4 or v6 IP
     *
     * @return array|bool False on failure, Otherwise array with following keys:
     *      - printable: human readable version of the IP range
     *      - binary: binary version of provided IP
     *      - cidr: the final CIDR range found/used
     *      - isRange: true if the provided IP actually spans a range
     *      - startRange: binary version of lower bound IP
     *      - endRange: binary version of upper bound IP
     */
    public static function parseIpRangeString($ip)
    {
        $binary = inet_pton($ip);
        if ($binary === false) {
            return false;
        }

        return [
            'printable' => $ip,
            'binary' => $binary,
            'cidr' => 0,
            'isRange' => false,
            'startRange' => $binary,
            'endRange' => $binary,
        ];
    }
}
