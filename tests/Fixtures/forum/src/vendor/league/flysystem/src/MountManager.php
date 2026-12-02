<?php

namespace League\Flysystem;

class MountManager implements FilesystemInterface
{
    /**
     * @param string $directory
     * @param bool   $recursive
     *
     * @return array
     */
    public function listContents($directory = '', $recursive = false)
    {
        return [];
    }
}
