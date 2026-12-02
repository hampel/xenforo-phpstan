<?php

declare(strict_types=1);

namespace Hampel\XenForo\PHPStan\Tests;

use Hampel\XenForo\PHPStan\Generator\Generator;
use PHPUnit\Framework\TestCase;

/**
 * The whole package, end to end: generate against the fixture forum, write the phpstan.neon an
 * add-on would, run the real PHPStan from this package's vendor/bin, and read the result. The
 * fixture controller makes every kind of call this package exists to type, and some that are
 * wrong on purpose; the run passes when exactly those are reported.
 */
final class AnalysisTest extends TestCase
{
    private string $generated;

    private string $work;

    protected function setUp(): void
    {
        [$this->generated] = Fixture::generate();
        $this->work = Fixture::temp('analysis');
    }

    protected function tearDown(): void
    {
        Fixture::remove($this->generated);
        Fixture::remove($this->work);
    }

    public function testOnlyTheGenuineErrorsAreReported(): void
    {
        $result = $this->analyse($this->addonConfig());

        $this->assertArrayHasKey('files', $result, 'PHPStan analysed nothing: ' . json_encode($result));

        $messages = [];
        foreach ($result['files'] ?? [] as $file => $errors) {
            foreach ($errors['messages'] as $error) {
                $messages[] = basename($file) . ':' . $error['line'] . ' ' . $error['message'];
            }
        }

        $this->assertSame([
            // One read of each class crates.neon names; the test below includes that file.
            'Crated.php:17 Access to an undefined property XF\Mvc\ParameterBag::$thread_id.',
            'Crated.php:18 Access to an undefined property XF\Entity\User::$no_such_column.',
            'Crated.php:19 Access to an undefined property XF\Options::$noSuchOption.',
            'Demo.php:34 Call to an undefined method Acme\Demo\Repository\Widget::noSuchMethod().',
            'Demo.php:35 Call to an undefined method Acme\Demo\XF\Entity\User::noSuchMethodEither().',
            // An identifier that cannot be typed leaves PHPStan's own answer, the base type, standing.
            'Demo.php:38 Call to an undefined method XF\Mvc\Entity\Repository::countWidgets().',
            'Demo.php:39 Call to an undefined method XF\Mvc\Entity\Repository::countWidgets().',
            // Two identifiers give a union; this add-on extends the user repository, so its
            // extension is the type, not the core class.
            'Demo.php:43 Call to an undefined method Acme\Demo\Repository\Widget|Acme\Demo\XF\Repository\User::onNeither().',
            // A class name is XenForo's own annotation at work, except within the add-on whose
            // extension comes back - there the type is the extension, as for the identifier.
            'Demo.php:48 Call to an undefined method Acme\Demo\XF\Repository\User::noSuchOnClass().',
            // From an add-on that does not extend it, the core class under the legacy name.
            'Typed.php:155 Access to an undefined property XF\AddOn\AddOn::$titel.',
            'Typed.php:194 Parameter #1 $value of method Acme\Demo\Pub\Controller\Typed::takesInt() expects int, string given.',
            'Typed.php:243 Access to an undefined property XF\Job\JobResult::$complete.',
            // An extension's column and relation, through the core type, with their declared types.
            'Typed.php:256 Parameter #1 $value of method Acme\Demo\Pub\Controller\Typed::takesInt() expects int, string given.',
            'Typed.php:257 Property XF\Entity\User::$AcmeOption is not writable.',
            'Typed.php:268 Parameter #1 $value of method Acme\Demo\Pub\Controller\Typed::takesInt() expects int, string|null given.',
            // A class only a sibling's _build/ copy declares: the build directory is not scanned.
            'Typed.php:274 Instantiated class Acme\Other\Stale not found.',
            'Typed.php:337 Access to an undefined property XF\Options::$boardTitle.',
            // The link shape's type key is one of two strings.
            'Typed.php:485 Parameter #1 $value of method Acme\Demo\Pub\Controller\Typed::takesInt() expects int, string given.',
            // An array read is get(), so it answers with the getter's type, not the raw column's.
            'Typed.php:766 Parameter #1 $value of method Acme\Demo\Pub\Controller\Typed::takesInt() expects int, string|XF\Phrase given.',
            // filter('name', [...]) is a shape, so a key filtered as str is a string.
            'Typed.php:837 Parameter #1 $value of method Acme\Demo\Pub\Controller\Typed::takesInt() expects int, string given.',
            // A listing's entry declares the keys every adapter gives, and no adapter's own.
            'Typed.php:980 Offset \'visibility\' does not exist on array{type: string, path: string, dirname: string, basename: string, filename: string, extension?: string, timestamp?: int, size?: int}.',
            // Container keys the add-on declared, read inside its sub-container: its own keys
            // through $this->container and through itself as an array, the application's
            // through the parent. An undeclared key, and its own key asked of the parent, are not here.
            'Api.php:34 Parameter #1 $value of method Acme\Demo\SubContainer\Api::takesInt() expects int, Acme\Demo\Api\Client given.',
            'Api.php:35 Parameter #1 $value of method Acme\Demo\SubContainer\Api::takesString() expects string, int given.',
            'Api.php:36 Parameter #1 $value of method Acme\Demo\SubContainer\Api::takesString() expects string, int given.',
            'Api.php:44 Parameter #1 $value of method Acme\Demo\SubContainer\Api::takesInt() expects int, Acme\Demo\SubContainer\Api given.',
            // Registered inactive: its parent is declared, nothing it adds is offered.
            'Other.php:20 Call to an undefined method Acme\Other\XF\Entity\User::inactiveMethod().',
            'Other.php:28 Call to an undefined method XF\Repository\User::nope().',
            'Other.php:29 Call to an undefined method XF\Repository\UserRepository::nopeClass().',
            // A class only a worktree under a dot directory declares: dot directories are not scanned.
            'Other.php:31 Instantiated class Acme\Other\Repository\GadgetRepository not found.',
        ], $messages);
    }

    public function testTheCratesFileSilencesAnUndefinedPropertyOnEachClassItNames(): void
    {
        $package = dirname(__DIR__);

        // PHPStan accepts a crate class that does not exist and says nothing, so a mistyped or
        // renamed name in crates.neon would silence nothing and fail nothing.
        preg_match_all('/^\s+- (XF\\\\\S+)$/m', (string) file_get_contents($package . '/crates.neon'), $crated);
        $this->assertSame(['XF\Options', 'XF\Mvc\Entity\Entity', 'XF\Mvc\ParameterBag'], $crated[1]);
        foreach ($crated[1] as $class) {
            $this->assertFileExists($this->forum() . '/src/' . str_replace('\\', '/', $class) . '.php');
        }

        $plain = $this->messages($this->analyse($this->addonConfig()));
        $withCrates = $this->messages($this->analyse(str_replace(
            "- {$package}/extension.neon\n",
            "- {$package}/extension.neon\n    - {$package}/crates.neon\n",
            $this->addonConfig(),
        )));

        $undefined = '/Access to an undefined property XF\\\\(Options|Mvc\\\\ParameterBag|Entity\\\\User)::/';

        // One per class in Crated.php, and the core option in Typed.php.
        $this->assertCount(4, $this->matching($undefined, $plain), implode("\n", $plain));
        $this->assertSame([], $this->matching($undefined, $withCrates), implode("\n", $withCrates));

        // A crate only removes reports. What else it removes differs across the PHPStan range:
        // the lowest release answers a crated entity before any extension, so the added
        // column's type is lost there too.
        $this->assertSame([], array_values(array_diff($withCrates, $plain)));
    }

    public function testTheShortcutArgumentsAreNotReportedAtLevelSix(): void
    {
        // Level 6 asks PHPStan to resolve every template type; the short identifier cannot bind
        // T, and without the second ignore pattern every shortcut call is reported again.
        $result = $this->analyse(str_replace('level: 5', 'level: 6', $this->addonConfig()));

        $this->assertArrayHasKey('files', $result);

        $identifiers = [];
        $messages = [];
        foreach ($result['files'] ?? [] as $errors) {
            foreach ($errors['messages'] as $error) {
                $identifiers[] = $error['identifier'];
                $messages[] = $error['message'];
            }
        }

        $this->assertNotContains('argument.templateType', $identifiers, implode("\n", $identifiers));
        // The class-string report is the one the first ignore pattern exists for; the fixture's
        // deliberate argument errors elsewhere are not it.
        $this->assertSame([], preg_grep('/expects class-string/', $messages), implode("\n", $messages));
    }

    public function testTheCoreStubsHoldAtLevelMax(): void
    {
        // The controller that uses every member stubs/core.stub types, alone, at level max:
        // each call passes the result where only the stubbed type is accepted, so a stub that
        // is missing or wrong is a report here. Twenty-six lines are wrong on purpose.
        $neon = str_replace('level: 5', 'level: max', $this->addonConfig());
        // A callback, because a path is not a replacement string: on Windows it has backslashes.
        $neon = preg_replace_callback(
            '#^(\s+)paths:\n(?:\1\s+- .*\n)+#m',
            fn (array $m): string => "{$m[1]}paths:\n{$m[1]}    - {$this->addon()}/Pub/Controller/Typed.php\n",
            $neon,
        );

        $result = $this->analyse((string) $neon);

        $this->assertArrayHasKey('files', $result, 'PHPStan analysed nothing: ' . json_encode($result));

        $messages = [];
        foreach ($result['files'] ?? [] as $file => $errors) {
            foreach ($errors['messages'] as $error) {
                $messages[] = basename($file) . ':' . $error['line'] . ' ' . $error['message'];
            }
        }

        $this->assertSame([
            'Typed.php:155 Access to an undefined property XF\AddOn\AddOn::$titel.',
            'Typed.php:194 Parameter #1 $value of method Acme\Demo\Pub\Controller\Typed::takesInt() expects int, string given.',
            'Typed.php:196 Parameter #1 $value of method Acme\Demo\Pub\Controller\Typed::takesInt() expects int, mixed given.',
            'Typed.php:243 Access to an undefined property XF\Job\JobResult::$complete.',
            'Typed.php:256 Parameter #1 $value of method Acme\Demo\Pub\Controller\Typed::takesInt() expects int, string given.',
            'Typed.php:257 Property XF\Entity\User::$AcmeOption is not writable.',
            'Typed.php:268 Parameter #1 $value of method Acme\Demo\Pub\Controller\Typed::takesInt() expects int, string|null given.',
            'Typed.php:274 Instantiated class Acme\Other\Stale not found.',
            // A permission is its value, bool or int; a request without a user agent answers false.
            // Both are partial unions, which level 5 lets through and level 7 reports.
            'Typed.php:305 Parameter #1 $value of method Acme\Demo\Pub\Controller\Typed::takesBool() expects bool, bool|int given.',
            'Typed.php:306 Parameter #1 $value of method Acme\Demo\Pub\Controller\Typed::takesString() expects string, string|false given.',
            // container() with no key is the container; a keyed entry is left as XenForo documents it.
            'Typed.php:327 Parameter #1 $value of method Acme\Demo\Pub\Controller\Typed::takesInt() expects int, mixed given.',
            // XF\Options is the real class, scanned by name; an option is still a magic property.
            'Typed.php:337 Access to an undefined property XF\Options::$boardTitle.',
            // func() with $escape false is whatever the function returned; getTempFile() is tempnam().
            'Typed.php:357 Parameter #1 $value of method Acme\Demo\Pub\Controller\Typed::takesString() expects string, mixed given.',
            'Typed.php:358 Parameter #1 $value of method Acme\Demo\Pub\Controller\Typed::takesString() expects string, string|false given.',
            // instantiateEntity() is null only under a non-zero option, which XenForo's int-mask misstates.
            'Typed.php:466 Parameter #1 $value of method Acme\Demo\Pub\Controller\Typed::takesNode() expects XF\Entity\Node, XF\Entity\Node|null given.',
            // getLinkClassTarget()'s type key is one of two strings.
            'Typed.php:485 Parameter #1 $value of method Acme\Demo\Pub\Controller\Typed::takesInt() expects int, string given.',
            // The reader's error reference is a string, a phrase or null, not XenForo's null.
            'Typed.php:523 Parameter #1 $value of method Acme\Demo\Pub\Controller\Typed::takesStringOrPhrase() expects string|XF\Phrase, string|XF\Phrase|null given.',
            // A container key the add-on did not declare stays mixed.
            'Typed.php:547 Parameter #1 $value of method Acme\Demo\Pub\Controller\Typed::takesInt() expects int, mixed given.',
            // An add-on's own controller plugin action is not typed as a core plugin's is.
            'Typed.php:698 Parameter #1 $value of method Acme\Demo\Pub\Controller\Typed::takesReply() expects XF\Mvc\Reply\AbstractReply, mixed given.',
            // A finder asked for by an entity's class is that entity's, so no row is still null.
            'Typed.php:720 Parameter #1 $value of method Acme\Demo\Pub\Controller\Typed::takesNode() expects XF\Entity\Node, XF\Entity\Node|null given.',
            // get() by a name the entity does not declare is left undeclared.
            'Typed.php:753 Parameter #1 $value of method Acme\Demo\Pub\Controller\Typed::takesString() expects string, mixed given.',
            // An array read is get(), so it answers with the getter's type, not the raw column's.
            'Typed.php:766 Parameter #1 $value of method Acme\Demo\Pub\Controller\Typed::takesInt() expects int, string|XF\Phrase given.',
            // A stored value by a name the entity does not declare is left undeclared.
            'Typed.php:779 Parameter #1 $value of method Acme\Demo\Pub\Controller\Typed::takesString() expects string, mixed given.',
            // One configuration key is whatever config.php holds; only the whole array is typed.
            'Typed.php:823 Parameter #1 $value of method Acme\Demo\Pub\Controller\Typed::takesString() expects string, mixed given.',
            // filter('name', [...]) is a shape, so a key filtered as str is a string.
            'Typed.php:837 Parameter #1 $value of method Acme\Demo\Pub\Controller\Typed::takesInt() expects int, string given.',
            // One upload asked for is null or false where no file came.
            'Typed.php:852 Parameter #1 $value of method Acme\Demo\Pub\Controller\Typed::takesUpload() expects XF\Http\Upload, XF\Http\Upload|false|null given.',
            // A core save process that is handed the form returns nothing, and is not typed.
            'Typed.php:931 Cannot call method run() on mixed.',
            // A header read is whatever was set, or false.
            'Typed.php:968 Parameter #1 $value of method Acme\Demo\Pub\Controller\Typed::takesString() expects string, mixed given.',
            // A listing's entry declares the keys every adapter gives, and no adapter's own.
            'Typed.php:980 Offset \'visibility\' does not exist on array{type: string, path: string, dirname: string, basename: string, filename: string, extension?: string, timestamp?: int, size?: int}.',
        ], $messages);
    }

    public function testTheStubsAreNotReportedUnderAPhpFloorBelowEight(): void
    {
        // PHPStan checks a stub against the classes it knows for the analysed PHP version, and
        // below 8.0 that leaves out Stringable, which XenForo's error() documents. An adopter
        // never saw the report only because the stub sits under their excluded vendor/; here
        // it does not, as it would not for a package installed anywhere else.
        $neon = str_replace('level: 5', "level: 5\n    phpVersion: 70400", $this->addonConfig());

        $result = $this->analyse($neon);

        $reported = [];
        foreach ($result['files'] ?? [] as $file => $errors) {
            if (str_ends_with($file, '.stub')) {
                $reported[] = $file;
            }
        }

        $this->assertSame([], $reported);
    }

    public function testAForumWithNoOptionsClassIsStillAnalysed(): void
    {
        // XenForo 2.3.0 has no XF\Options class. Naming the forum's file to PHPStan stopped
        // every run there with "Scanned file ... does not exist" and no analysis at all; the
        // generated file is what is named now, and it exists either way.
        $forum = Fixture::forumWithout('src/XF/Options.php');
        $generated = Fixture::temp('generated');

        try {
            (new Generator($forum))->generate($generated);
            $neon = str_replace(
                [$this->forum(), $this->generated],
                [$forum, $generated],
                $this->addonConfig(),
            );

            $result = $this->analyse($neon);
        } finally {
            Fixture::remove($forum);
            Fixture::remove($generated);
        }

        $this->assertArrayHasKey('totals', $result);
        $this->assertArrayHasKey('files', $result);
    }

    public function testWithoutThisPackageTheSameCodeIsAFlood(): void
    {
        // The control: scanning the forum but with no stubs and no extensions registered.
        $result = $this->analyse(<<<NEON
            parameters:
                level: 5
                tmpDir: {$this->work}/cache
                paths:
                    - {$this->addon()}
                excludePaths:
                    analyseAndScan:
                        - {$this->addon()}/vendor
                scanDirectories:
                    - {$this->forum()}/src/XF
                    - {$this->forum()}/src/addons
                scanFiles:
                    - {$this->forum()}/src/XF.php
            NEON);

        $this->assertArrayHasKey('files', $result);
        $this->assertGreaterThan(10, $result['totals']['file_errors']);
    }

    private function addonConfig(): string
    {
        $package = dirname(__DIR__);

        return <<<NEON
            # What an add-on's own phpstan.neon says, with the forum root given explicitly
            # because this run is not made from inside the forum.
            includes:
                - {$package}/extension.neon

            parameters:
                level: 5
                tmpDir: {$this->work}/cache
                paths:
                    - {$this->addon()}
                    - {$this->forum()}/src/addons/Acme/Other
                excludePaths:
                    analyseAndScan:
                        - {$this->addon()}/vendor (?)
                    analyse:
                        - {$this->addon()}/_output (?)
                        - {$this->addon()}/_releases (?)
                        - {$this->addon()}/_data (?)
                # The add-on's own options, typed from the hint XenForo writes for them.
                stubFiles:
                    - {$this->addon()}/_output/option_hint.php
                xenforo:
                    root: {$this->forum()}
                    generated: {$this->generated}
                    # What the add-on's own container keys hold.
                    container:
                        acme.api: Acme\Demo\SubContainer\Api
                        # Quoted, because NEON reads a bare comma as the next entry.
                        acme.hosts: 'array<int, string>'
                    subContainers:
                        Acme\Demo\SubContainer\Api:
                            client: Acme\Demo\Api\Client
                            retries: int
            NEON;
    }

    /**
     * @return array{totals: array{file_errors: int}, files?: array<string, array{messages: list<array{line: int, message: string, identifier: string}>}>}
     */
    private function analyse(string $neon): array
    {
        $config = $this->work . '/phpstan.neon';
        file_put_contents($config, $neon);

        // Run from the package root, so that PHPStan's launcher loads this package's autoloader
        // and the extension classes resolve - as they do in an add-on that has installed it.
        // stderr is kept apart: PHPStan writes advice there that is not JSON. No shell is
        // involved, so the same call runs on Windows, where `cd` does not change drive and
        // vendor/bin/phpstan is a PHP file nothing knows how to execute by name.
        // Both streams go to files: nothing here reads a pipe, and PHPStan 2.1.22 does not know
        // what proc_open() leaves in its by-reference argument.
        $stdout = $this->work . '/stdout.txt';
        $stderr = $this->work . '/stderr.txt';
        $process = proc_open(
            [PHP_BINARY, dirname(__DIR__) . '/vendor/bin/phpstan', 'analyse', '-c', $config, '--no-progress', '--error-format=json'],
            [1 => ['file', $stdout, 'w'], 2 => ['file', $stderr, 'w']],
            $pipes,
            dirname(__DIR__),
        );
        $this->assertIsResource($process, 'PHPStan could not be started.');
        proc_close($process);
        $output = (string) file_get_contents($stdout);

        $result = json_decode($output, true);

        $this->assertIsArray($result, 'PHPStan did not return JSON: ' . $output . (string) file_get_contents($stderr));

        /** @var array{totals: array{file_errors: int}, files?: array<string, array{messages: list<array{line: int, message: string, identifier: string}>}>} $result */
        return $result;
    }

    /**
     * @param array{files?: array<string, array{messages: list<array{line: int, message: string}>}>} $result
     *
     * @return list<string>
     */
    private function messages(array $result): array
    {
        $messages = [];
        foreach ($result['files'] ?? [] as $file => $errors) {
            foreach ($errors['messages'] as $error) {
                $messages[] = basename($file) . ':' . $error['line'] . ' ' . $error['message'];
            }
        }

        return $messages;
    }

    /**
     * @param list<string> $messages
     *
     * @return list<string>
     */
    private function matching(string $pattern, array $messages): array
    {
        return array_values(array_filter($messages, fn (string $message): bool => preg_match($pattern, $message) === 1));
    }

    private function forum(): string
    {
        return Fixture::forum();
    }

    private function addon(): string
    {
        return Fixture::addon();
    }
}
