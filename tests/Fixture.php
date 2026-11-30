<?php

declare(strict_types=1);

namespace Hampel\XenForo\PHPStan\Tests;

use Hampel\XenForo\PHPStan\Generator\Generator;
use Hampel\XenForo\PHPStan\Generator\Summary;

/**
 * The stand-in forum under tests/Fixtures/forum, generated into a fresh temporary directory.
 */
final class Fixture
{
    /**
     * As realpath() gives it, because that is how the command and the loader state the forum
     * in what they print: on Windows this file's directory is written with backslashes, and a
     * path built from it with a slash is the same directory under another spelling.
     */
    public static function forum(): string
    {
        return (string) realpath(__DIR__ . '/Fixtures/forum');
    }

    public static function addon(): string
    {
        return self::forum() . '/src/addons/Acme/Demo';
    }

    public static function temp(string $name): string
    {
        $dir = sys_get_temp_dir() . '/xenforo-phpstan-' . $name . '-' . bin2hex(random_bytes(4));
        mkdir($dir, 0775, true);

        // The temporary directory can be a short name on Windows, which realpath() expands.
        return (string) realpath($dir);
    }

    /** @return array{string, Summary} the directory generated into, and the summary */
    public static function generate(): array
    {
        $out = self::temp('generated');

        return [$out, (new Generator(self::forum()))->generate($out)];
    }

    /** A copy of the stand-in forum with one file left out, for the caller to remove. */
    public static function forumWithout(string $relative): string
    {
        $copy = self::temp('forum');
        $source = self::forum();

        /** @var iterable<string, \SplFileInfo> $files */
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::SELF_FIRST);
        foreach ($files as $file) {
            $path = str_replace('\\', '/', substr($file->getPathname(), strlen($source) + 1));
            if ($path === $relative) {
                continue;
            }

            $file->isDir() ? mkdir($copy . '/' . $path, 0775, true) : copy($file->getPathname(), $copy . '/' . $path);
        }

        return $copy;
    }

    public static function remove(string $dir): void
    {
        /** @var iterable<string, \SplFileInfo> $files */
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($dir);
    }
}
