<?php

namespace XF;

// As XenForo declares the two: no return documented on either.
class Language
{
    public function phrase($name, array $params = [], $preLoad = true, $allowHtml = true)
    {
        return new Phrase();
    }

    public function dateTime($timestamp)
    {
        return strtr('{date} at {time}', ['{date}' => '', '{time}' => '']);
    }
}
