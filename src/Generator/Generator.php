<?php

declare(strict_types=1);

namespace Hampel\XenForo\PHPStan\Generator;

use DateTimeImmutable;
use DateTimeZone;
use FilesystemIterator;
use Hampel\XenForo\PHPStan\Classes;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

/**
 * Writes what PHPStan cannot learn from the forum's source alone.
 *
 * XenForo 2.3 renamed classes with type suffixes - Tools became ToolsController - and aliases
 * each old name at runtime, through an autoloader that calls class_alias(). PHPStan cannot
 * follow that, so an add-on that extends or type-hints a legacy name sees every inherited
 * member as undefined. The forum itself is asked which names it aliases (\XF::getAliasForClass()
 * over every class file), so the stub cannot disagree with the install it was generated against:
 * a filename rule misses the six suffixes the mapping table abbreviates and invents names core
 * never aliases.
 *
 * A class extension's parent, XFCP_<Name>, exists only at runtime too. XenForo writes a hint
 * file for an add-on in development mode, but a packaged add-on ships without one, and the
 * methods an installed add-on's extensions add are reachable from any other add-on. So the hint
 * is regenerated here for every class extension the install declares, from the committed
 * _data/class_extensions.xml files - no database.
 *
 * And XF\Options has to be named to PHPStan as one file, because every add-on's option hint
 * declares an empty class of that name and the directory scan does not settle on XenForo's. A
 * file PHPStan is told to scan must exist, and XenForo 2.3.0 has no such class, so the file
 * named is one written here: the forum's own src/XF/Options.php where it has one, and a file
 * that declares nothing where it does not.
 */
final class Generator
{
    public const ALIASES_STUB = 'legacy-aliases.stub.php';
    public const EXTENSIONS_STUB = 'class-extensions.stub.php';
    public const CLASSES = 'classes.php';
    public const OPTIONS = Classes::OPTIONS;

    /**
     * A runtime alias need not be a declarable class name: 43 of XenForo 2.3.13's strip to
     * `Abstract`. class_alias() accepts it; a source declaration is a parse error. Skipping them
     * costs nothing, because no add-on source could have referenced one either.
     */
    private const RESERVED = [
        'abstract', 'and', 'array', 'as', 'break', 'callable', 'case', 'catch', 'class', 'clone',
        'const', 'continue', 'declare', 'default', 'die', 'do', 'echo', 'else', 'elseif', 'empty',
        'enddeclare', 'endfor', 'endforeach', 'endif', 'endswitch', 'endwhile', 'enum', 'exit',
        'extends', 'final', 'finally', 'fn', 'for', 'foreach', 'function', 'global', 'goto', 'if',
        'implements', 'include', 'include_once', 'instanceof', 'insteadof', 'interface', 'isset',
        'list', 'match', 'namespace', 'new', 'or', 'parent', 'print', 'private', 'protected',
        'public', 'readonly', 'require', 'require_once', 'return', 'self', 'static', 'switch',
        'throw', 'trait', 'try', 'unset', 'use', 'var', 'while', 'xor', 'yield',
    ];

    /** Directories under an add-on that hold no add-on classes. */
    private const SEGMENT = '[A-Za-z_\x80-\xff][A-Za-z0-9_\x80-\xff]*';

    private const SKIPPED = ['vendor', 'node_modules', '_build', '_data', '_output', '_releases', '_no_upload'];

    /** @var array<string, string> class => the file its name was derived from */
    private array $files = [];

    public function __construct(
        private readonly string $root,
    ) {
    }

    public static function isForum(string $root): bool
    {
        return is_file($root . '/src/XF.php') && is_dir($root . '/src/XF');
    }

    public function generate(string $out): Summary
    {
        [$files, , $summary] = $this->build();

        if (! is_dir($out) && ! @mkdir($out, 0775, true)) {
            throw new RuntimeException(sprintf('Could not create %s.', $out));
        }

        // Written only when something other than the date differs, so that running this in
        // front of every analysis costs nothing: PHPStan's result cache records the hash of
        // every stub file and starts over when one has changed, and a new date is a new hash.
        $generated = $this->generatedDate($out . '/' . self::CLASSES);
        if ($generated !== null && $this->differing($out, $files) === []) {
            return $summary->unchanged($generated);
        }

        foreach ($files as $name => $contents) {
            $this->write($out . '/' . $name, $contents);
        }

        return $summary;
    }

    /**
     * How the set at a directory differs from the one generate() would write there now, one
     * line per difference and none when it is current. Nothing is written. The version id and
     * the format are the loader's to refuse; this is what it cannot see without booting the
     * forum: a class extension added, removed or switched off, or a class renamed, since.
     *
     * @return list<string>
     */
    public function differences(string $out): array
    {
        [$files, $now] = $this->build();

        $differing = $this->differing($out, $files);
        if ($differing === []) {
            return [];
        }

        $lines = [];
        if (in_array(self::CLASSES, $differing, true)) {
            $then = @include $out . '/' . self::CLASSES;
            if (is_array($then)) {
                $was = self::extensionLines($then['extensions'] ?? null);
                $is = self::extensionLines($now['extensions']);
                foreach (array_diff($is, $was) as $line) {
                    $lines[] = 'class extension added since: ' . $line;
                }
                foreach (array_diff($was, $is) as $line) {
                    $lines[] = 'class extension removed since: ' . $line;
                }

                $was = is_array($then['aliases'] ?? null) ? $then['aliases'] : [];
                $is = $now['aliases'];
                $added = count(array_diff_key($is, $was));
                $removed = count(array_diff_key($was, $is));
                if ($added + $removed > 0) {
                    $lines[] = sprintf('legacy class names: %d added and %d removed since', $added, $removed);
                }
            }
        }

        foreach ($differing as $name) {
            $lines[] = is_file($out . '/' . $name)
                ? sprintf('%s is not what `generate` would write now', $name)
                : sprintf('%s does not exist', $name);
        }

        return $lines;
    }

    /**
     * The set as it would be written: each file's contents by its name, and what was counted.
     *
     * @return array{array<string, string>, array{aliases: array<string, string>, extensions: array<string, list<array{class: string, addon: string}>>}, Summary}
     */
    private function build(): array
    {
        if (! self::isForum($this->root)) {
            throw new RuntimeException(sprintf('%s is not a XenForo root: no src/XF.php.', $this->root));
        }

        $this->boot();

        $aliases = $this->aliases();
        $extensions = [];
        foreach ($this->extensionFiles() as $file) {
            // The add-on id is the path under src/addons: Vendor/AddOn, or a single segment.
            $addon = str_replace('\\', '/', substr(dirname($file, 2), strlen($this->root . '/src/addons/')));
            foreach (ClassExtension::fromXmlFiles([$file]) as $extension) {
                $extensions[] = [$extension, $addon];
            }
        }

        $now = $this->now();
        $header = [
            'GENERATED by vendor/bin/xenforo-phpstan - do not edit, and do not commit.',
            sprintf('XenForo %d at %s, generated %s.', \XF::$versionId, $this->root, $now),
            'Regenerate after upgrading XenForo or changing a class extension: a stale file',
            'fails as a flood of undefined-method errors naming classes that were renamed.',
        ];

        $aliasStub = new Stub();
        $skipped = [];
        $abstract = 0;
        foreach ($aliases as $alias => $class) {
            $pos = strrpos($alias, '\\');
            $namespace = substr($alias, 0, (int) $pos);
            $short = substr($alias, $pos + 1);

            if (! self::declarable($short)) {
                $skipped[] = $alias;

                continue;
            }

            $shape = $this->shape($class);
            if ($shape === null) {
                $skipped[] = $alias;

                continue;
            }

            if ($shape === 'abstract class') {
                $abstract++;
            }

            $aliasStub->add($namespace, sprintf('%s %s extends \\%s {}', $shape, $short, $class));
        }

        $extensionStub = new Stub();
        $map = [];
        $legacy = 0;
        $inactive = 0;
        $fakeBased = 0;
        foreach ($extensions as [$extension, $addon]) {
            // Extension::extendClass() normalises the registered name through
            // \XF::getClassForAlias(), so an extension of a legacy name applies to the renamed
            // class. The map is keyed the same way.
            $resolved = \XF::getClassForAlias($extension->fromClass);

            // A view, finder or repository is requested through a path that names a fake base
            // class, and XenForo aliases that to the extended name when no such class exists -
            // an optional integration's extension of an add-on this forum does not have. The
            // hint's parent is the fake base then, as the runtime one is; anywhere else XenForo
            // applies no extension at all, and the hint is left naming the class it cannot find.
            $parent = $extension->fromClass;
            $fakeBase = self::fakeBase($resolved);
            if ($fakeBase !== null && ! is_file($this->classFile($resolved))) {
                $parent = $fakeBase;
                $fakeBased++;
            }

            $hint = $extension->hintClass();
            $pos = strrpos($hint, '\\');
            $extensionStub->add(
                substr($hint, 0, (int) $pos),
                sprintf('class %s extends \\%s {}', substr($hint, $pos + 1), $parent),
            );

            // An inactive extension's class still exists, so its parent is declared; XenForo
            // does not apply it, so nothing it adds is offered.
            if (! $extension->active) {
                $inactive++;

                continue;
            }

            if ($resolved !== $extension->fromClass) {
                $legacy++;
            }

            $map[$resolved][] = ['class' => $extension->toClass, 'addon' => $addon];
        }
        ksort($map);

        // XenForo's own file, byte for byte, where the forum has one.
        $source = $this->root . '/src/XF/Options.php';
        $options = is_file($source) ? @file_get_contents($source) : null;
        if ($options === false) {
            throw new RuntimeException(sprintf('Could not read %s.', $source));
        }

        $data = [
            'format' => Classes::FORMAT,
            'xenforo' => ['versionId' => \XF::$versionId, 'root' => $this->root],
            'generated' => $now,
            'aliases' => $aliases,
            'extensions' => $map,
        ];

        $files = [
            self::ALIASES_STUB => $aliasStub->render([
                ...$header,
                sprintf('Source: \XF::getAliasForClass() over src/XF and src/addons. %d aliases, %d skipped as undeclarable names.', $aliasStub->count(), count($skipped)),
            ]),
            self::EXTENSIONS_STUB => $extensionStub->render([
                ...$header,
                sprintf('Source: every _data/class_extensions.xml under src/addons. %d class extensions.', $extensionStub->count()),
            ]),
            self::CLASSES => "<?php\n\n// " . implode("\n// ", $header) . "\n\nreturn " . var_export($data, true) . ";\n",
            self::OPTIONS => $options ?? "<?php\n\n// " . implode("\n// ", [
                ...$header,
                'This XenForo has no src/XF/Options.php: its options are a plain ArrayObject, so',
                'there is no XF\\Options class to declare and this file declares nothing.',
            ]) . "\n",
        ];

        return [$files, $data, new Summary(
            versionId: \XF::$versionId,
            aliases: $aliasStub->count(),
            abstractAliases: $abstract,
            skippedAliases: $skipped,
            extensions: $extensionStub->count(),
            legacyExtensions: $legacy,
            extendedClasses: count($map),
            inactiveExtensions: $inactive,
            fakeBaseExtensions: $fakeBased,
            optionsClass: $options !== null,
            written: true,
            generated: $now,
        )];
    }

    /**
     * Load XenForo itself. \XF::start() registers the autoloader and the alias resolver and
     * connects to nothing: the database is reached lazily, and nothing here asks for it.
     */
    private function boot(): void
    {
        if (! class_exists(\XF::class, false)) {
            require_once $this->root . '/src/XF.php';
        }

        \XF::start($this->root);
    }

    /**
     * Every class the forum aliases, from the class files under src/XF and the add-ons - an
     * add-on that has adopted the suffixed names is aliased the same way as core.
     *
     * @return array<string, string> alias => class
     */
    private function aliases(): array
    {
        $aliases = [];
        foreach ($this->classFiles() as $class => $file) {
            $alias = \XF::getAliasForClass($class);
            if ($alias !== $class) {
                $aliases[$alias] = $class;
                $this->files[$class] = $file;
            }
        }
        ksort($aliases);

        return $aliases;
    }

    /**
     * The class each PHP file under src/XF and src/addons would declare by its path, with the
     * directories that hold no add-on classes skipped.
     *
     * @return iterable<string, string> class => file
     */
    private function classFiles(): iterable
    {
        foreach (['/src/XF' => 'XF\\', '/src/addons' => ''] as $dir => $prefix) {
            $base = $this->root . $dir;
            if (! is_dir($base)) {
                continue;
            }

            /** @var iterable<string, \SplFileInfo> $files */
            $files = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
                new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS),
                fn (\SplFileInfo $file): bool => ! ($file->isDir() && self::skipped($file->getFilename())),
            ));

            foreach ($files as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }

                $class = self::classAt(substr($file->getPathname(), strlen($base) + 1, -4));
                if ($class !== null) {
                    yield $prefix . $class => $file->getPathname();
                }
            }
        }
    }

    /**
     * The class a file would declare, from its path below the directory classes are read from
     * and without its extension, or null when the path names none.
     *
     * A path with a segment that is no identifier names no class XenForo could autoload, and an
     * alias derived from it would be a namespace PHP cannot parse. The separator is the
     * platform's below the base whatever the base was given with: on Windows the iterator joins
     * with a backslash, and from 0.11.1 to 1.3.1 the rule accepted only a slash, so every file
     * below a subdirectory was skipped and the alias stub was written empty.
     */
    public static function classAt(string $relative): ?string
    {
        $relative = str_replace('\\', '/', $relative);
        if (preg_match('#^' . self::SEGMENT . '(?:/' . self::SEGMENT . ')*$#', $relative) !== 1) {
            return null;
        }

        return str_replace('/', '\\', $relative);
    }

    /**
     * The file a class is declared in, by the same path rule classFiles() reads a class from:
     * src/XF for core, src/addons for everything else. Asked of the file rather than of
     * class_exists(), which would load add-on code into the generator.
     */
    private function classFile(string $class): string
    {
        $dir = str_starts_with($class, 'XF\\') ? '/src/XF/' . substr($class, 3) : '/src/addons/' . $class;

        return $this->root . str_replace('\\', '/', $dir) . '.php';
    }

    /**
     * The fake base class XenForo passes for the three kinds of class it requests by name:
     * a view through App::extendClass(), a finder and a repository through the entity manager.
     * Decided by the namespace segment, which is how each kind is named.
     */
    private static function fakeBase(string $class): ?string
    {
        $namespace = explode('\\', $class);
        array_pop($namespace);

        foreach (['View' => 'XF\\Mvc\\View', 'Finder' => 'XF\\Mvc\\Entity\\Finder', 'Repository' => 'XF\\Mvc\\Entity\\Repository'] as $segment => $base) {
            if (in_array($segment, $namespace, true)) {
                return $base;
            }
        }

        return null;
    }

    /** @return list<string> */
    private function extensionFiles(): array
    {
        $files = [
            ...(glob($this->root . '/src/addons/*/_data/class_extensions.xml') ?: []),
            ...(glob($this->root . '/src/addons/*/*/_data/class_extensions.xml') ?: []),
        ];
        sort($files);

        return $files;
    }

    /**
     * How the class is declared, read from its file rather than by loading it: `class`,
     * `abstract class` or `interface`. Null when the file declares no such type, or declares a
     * trait or an enum, which cannot be extended by a stub.
     */
    private function shape(string $class): ?string
    {
        $file = $this->files[$class] ?? null;
        if ($file === null) {
            return null;
        }

        $short = substr($class, (int) strrpos($class, '\\') + 1);
        $source = (string) file_get_contents($file);

        if (preg_match('/^\s*(?:(?:abstract|final|readonly)\s+)*(class|interface|trait|enum)\s+' . preg_quote($short, '/') . '\b/m', $source, $m) !== 1) {
            return null;
        }

        return match ($m[1]) {
            'class' => str_contains($m[0], 'abstract') ? 'abstract class' : 'class',
            'interface' => 'interface',
            default => null,
        };
    }

    /**
     * A directory that holds no add-on classes: the named ones, and any dot directory, which is
     * tooling's - a git worktree under one is a second copy of the whole add-on.
     */
    private static function skipped(string $directory): bool
    {
        return str_starts_with($directory, '.') || in_array($directory, self::SKIPPED, true);
    }

    private static function declarable(string $name): bool
    {
        return preg_match('/^' . self::SEGMENT . '$/', $name) === 1
            && ! in_array(strtolower($name), self::RESERVED, true);
    }

    /**
     * Stated in UTC and labelled, so the header cannot be a day out from the clock on the
     * wall - PHP's CLI timezone is whatever php.ini says, which is not necessarily the box's.
     */
    private function now(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i') . ' UTC';
    }

    /**
     * The files of a set whose contents, their date apart, are not those given.
     *
     * @param  array<string, string>  $files  name => the contents generate() would write
     * @return list<string>
     */
    private function differing(string $out, array $files): array
    {
        $differing = [];
        foreach ($files as $name => $contents) {
            $existing = @file_get_contents($out . '/' . $name);
            if ($existing === false || self::undated($existing) !== self::undated($contents)) {
                $differing[] = $name;
            }
        }

        return $differing;
    }

    /**
     * The extension map of a classes.php as one line per extension, for telling two apart.
     *
     * @return list<string>
     */
    private static function extensionLines(mixed $map): array
    {
        $lines = [];
        foreach (is_array($map) ? $map : [] as $class => $extensions) {
            foreach (is_array($extensions) ? $extensions : [] as $extension) {
                if (is_array($extension) && is_string($extension['class'] ?? null)) {
                    $addon = $extension['addon'] ?? null;
                    $lines[] = sprintf('%s on %s%s', $extension['class'], $class, is_string($addon) ? ' (' . $addon . ')' : '');
                }
            }
        }

        return $lines;
    }

    /** The date a set already there was generated, or null when there is none to read. */
    private function generatedDate(string $classes): ?string
    {
        $existing = @file_get_contents($classes);
        if ($existing === false || preg_match('/generated (\d{4}-\d{2}-\d{2} \d{2}:\d{2} UTC)/', $existing, $m) !== 1) {
            return null;
        }

        return $m[1];
    }

    /**
     * A file's contents without what does not make one set differ from another: its date and
     * the forum's path.
     *
     * The date appears twice in classes.php: in the header, as `generated <date>`, and as the
     * exported `'generated' => '<date>'` entry. 0.10.6 stripped only the first, so a set from an
     * earlier minute always compared as changed and was rewritten, which is what the comparison
     * exists to prevent.
     *
     * The path is in every header and in classes.php's `root` entry, and nothing reads it: the
     * loader is told the root by the add-on's configuration. One forum is reached by more than
     * one path, mounted in a container and seen from its host, and 1.3.0 reported a set
     * generated through one as out of date when checked through the other.
     */
    private static function undated(string $contents): string
    {
        return (string) preg_replace(
            [
                "/('generated' => '|generated )\d{4}-\d{2}-\d{2} \d{2}:\d{2} UTC/",
                '/^(\/\/ XenForo \d+) at .*(, generated \.)$/m',
                "/^(\s*'root' => )'.*',$/m",
            ],
            ['$1', '$1$2', '$1,'],
            $contents,
        );
    }

    private function write(string $path, string $contents): void
    {
        if (@file_put_contents($path, $contents) === false) {
            throw new RuntimeException(sprintf('Could not write %s.', $path));
        }
    }
}
