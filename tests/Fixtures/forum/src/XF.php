<?php

/**
 * A stand-in for XenForo's src/XF.php, with the four things the generator asks of the real
 * one: start(), $versionId, and the alias mapping in both directions. The real mapping is a
 * table of namespaces to suffixes; this carries the three suffixes the fixture uses and the
 * same rule - strip the suffix unless the stripped name is itself a class.
 */
class XF
{
    /**
     * As XenForo documents the pair: one block over the first of two properties, which PHPStan
     * reads as neither type.
     *
     * @var string
     * @var int
     */
    public static $version = '2.3.13';

    /** @var int */
    public static $versionId = 2031370; // abbccde = a.b.c d (alpha: 1, beta: 3, RC: 5, stable: 7, PL: 9) e

    // As XenForo declares it: no docblock.
    public static $DS = DIRECTORY_SEPARATOR;

    public static ?XF\AutoLoader $autoLoader = null;

    private const SUFFIXES = ['Repository', 'Finder', 'Service', 'ControllerPlugin' => 'Plugin'];

    public static function start(string $root): void
    {
        require_once __DIR__ . '/XF/AutoLoader.php';

        self::$autoLoader = new XF\AutoLoader($root);
        spl_autoload_register([self::$autoLoader, 'load']);
    }

    /**
     * As XenForo documents it: the class to extend is a class-string, which a name read from a
     * column or held in a variable is not.
     *
     * @template TBase
     * @template TFakeBase
     * @template TSubclass of TBase
     *
     * @param class-string<TBase>          $class
     * @param class-string<TFakeBase>|null $fakeBaseClass
     *
     * @return class-string<TSubclass>
     */
    public static function extendClass($class, $fakeBaseClass = null)
    {
        return $class;
    }

    // As XenForo declares them: three directories, each undeclared.
    protected static $rootDirectory = '.';

    protected static $sourceDirectory = '.';

    public static function getRootDirectory()
    {
        return self::$rootDirectory;
    }

    public static function getSourceDirectory()
    {
        return self::$sourceDirectory;
    }

    public static function getAddOnDirectory()
    {
        return \XF::getSourceDirectory() . self::$DS . 'addons';
    }

    /**
     * @return \League\Flysystem\MountManager
     */
    public static function fs()
    {
        return self::app()->fs();
    }

    // As XenForo declares it: undocumented, delegating to the application.
    public static function config($key = null)
    {
        return (new XF\App())->config($key);
    }

    public static function getAliasForClass(string $class): string
    {
        foreach (self::SUFFIXES as $namespace => $suffix) {
            $namespace = is_string($namespace) ? $namespace : $suffix;
            if (! str_contains($class, '\\' . $namespace . '\\') || ! str_ends_with($class, $suffix)) {
                continue;
            }

            $alias = substr($class, 0, -strlen($suffix));

            return self::$autoLoader?->findFile($alias) ? $class : $alias;
        }

        return $class;
    }

    public static function getClassForAlias(string $alias): string
    {
        foreach (self::SUFFIXES as $namespace => $suffix) {
            $namespace = is_string($namespace) ? $namespace : $suffix;
            if (! str_contains($alias, '\\' . $namespace . '\\') || str_ends_with($alias, $suffix)) {
                continue;
            }

            return self::$autoLoader?->findFile($alias . $suffix) ? $alias . $suffix : $alias;
        }

        return $alias;
    }

    public static function phrase($name, array $params = [], $allowHtml = true)
    {
        return new XF\Phrase();
    }

    public static function app(): XF\App
    {
        return new XF\App();
    }

    public static function em(): XF\Mvc\Entity\Manager
    {
        return self::app()->em();
    }

    /**
     * @template T of \XF\Mvc\Entity\Finder
     *
     * @param class-string<T> $identifier
     *
     * @return T
     */
    public static function finder($identifier)
    {
        return self::app()->finder($identifier);
    }

    /**
     * @template T of \XF\Mvc\Entity\Repository
     *
     * @param class-string<T> $identifier
     *
     * @return T
     */
    public static function repository($identifier)
    {
        return self::app()->repository($identifier);
    }

    /**
     * @template T of \XF\Service\AbstractService
     *
     * @param class-string<T> $class
     * @param mixed ...$args
     *
     * @return T
     */
    public static function service($class)
    {
        return self::app()->service(...func_get_args());
    }
}
