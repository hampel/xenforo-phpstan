<?php

namespace XF\Util;

// As XenForo declares them: the paths undeclared, and getTempFile() returning tempnam() unchecked.
class File
{
    public static function getTempDir()
    {
        return sys_get_temp_dir();
    }

    public static function getTempFile($autoCleanUp = true)
    {
        return tempnam(static::getTempDir(), 'xf');
    }

    public static function getNamedTempFile($fileName, $autoCleanUp = true)
    {
        return static::getTempDir() . '/' . $fileName;
    }

    public static function getCodeCachePath()
    {
        return static::canonicalizePath('internal_data/code_cache');
    }

    public static function canonicalizePath($path, $root = null)
    {
        if ($root === null) {
            $root = \XF::getRootDirectory();
        }

        return $root . '/' . $path;
    }

    public static function stripRootPathPrefix($path, $root = null)
    {
        if ($root === null) {
            $root = \XF::getRootDirectory();
        }

        return strpos($path, $root) === 0 ? strval(substr($path, strlen($root))) : $path;
    }

    public static function createTempDir($autoCleanUp = true)
    {
        return static::getTempDir() . '/xf' . uniqid();
    }
}
