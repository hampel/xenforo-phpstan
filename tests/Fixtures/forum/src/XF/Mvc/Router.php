<?php

namespace XF\Mvc;

class Router
{
    public function buildLink($link, $data = null, array $parameters = [], $hash = null)
    {
        return (string) $link;
    }

    // As XenForo declares it: undocumented, ending in urlencode().
    public function prepareStringForUrl($string, $romanizeOverride = null)
    {
        return urlencode(strval($string));
    }
}
