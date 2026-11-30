<?php

namespace XF\Http;

class Request
{
    public function filter($key, $type = null, $default = null)
    {
        return is_array($key) ? [] : $default;
    }

    /**
     * As XenForo documents it: an upload or a list of them, where one upload asked for is
     * null or false when there is none.
     *
     * @param string $key
     * @param bool $multiple If true, returns an array of uploads for this key
     * @param bool $skipErrors If true, uploads with errors will not be returned
     *
     * @return Upload|Upload[]
     */
    public function getFile($key, $multiple = false, $skipErrors = true)
    {
        return $multiple ? [] : null;
    }

    public function getRequestMethod()
    {
        return strtolower($this->getServer('REQUEST_METHOD'));
    }

    // As XenForo declares it: a trimmed address on every path, undeclared.
    public function getIp($allowProxied = false)
    {
        return trim('127.0.0.1');
    }

    public function getUserAgent()
    {
        return $this->getServer('HTTP_USER_AGENT');
    }

    public function getBasePath()
    {
        return '/';
    }

    public function getFullBasePath()
    {
        return 'https://example.com' . $this->getBasePath();
    }

    public function getServer($key, $fallback = false)
    {
        return $fallback;
    }
}
