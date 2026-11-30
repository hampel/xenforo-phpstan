<?php

declare(strict_types=1);

namespace Hampel\XenForo\PHPStan\Tests\Generator;

use Hampel\XenForo\PHPStan\Generator\Command;
use Hampel\XenForo\PHPStan\Tests\Fixture;
use PHPUnit\Framework\TestCase;

final class CommandTest extends TestCase
{
    private string $out;

    protected function setUp(): void
    {
        $this->out = Fixture::temp('command');
    }

    protected function tearDown(): void
    {
        Fixture::remove($this->out);
    }

    /** @return array{int, string, string} exit code, stdout, stderr */
    private function runCommand(string ...$args): array
    {
        $stdout = fopen('php://memory', 'w+');
        $stderr = fopen('php://memory', 'w+');
        $this->assertNotFalse($stdout);
        $this->assertNotFalse($stderr);

        $code = (new Command())->run(['xenforo-phpstan', ...array_values($args)], $stdout, $stderr);
        rewind($stdout);
        rewind($stderr);

        return [$code, (string) stream_get_contents($stdout), (string) stream_get_contents($stderr)];
    }

    public function testGenerateReportsWhatItWroteAndWhere(): void
    {
        [$code, $stdout, $stderr] = $this->runCommand('generate', '--root=' . Fixture::forum(), '--out=' . $this->out);

        $this->assertSame(0, $code, $stderr);
        $this->assertSame('', $stderr);
        $this->assertStringContainsString('XenForo 2031370 at ' . Fixture::forum(), $stdout);
        $this->assertStringContainsString('legacy-aliases.stub.php: 12 legacy class names (1 abstract), 2 skipped as undeclarable', $stdout);
        $this->assertStringContainsString('class-extensions.stub.php: 5 class extensions of 3 classes, 1 registered on a legacy name, 1 inactive, 1 on a class the forum does not have', $stdout);
        $this->assertStringContainsString('written to ' . $this->out, $stdout);
        $this->assertFileExists($this->out . '/classes.php');
    }

    public function testASecondRunWritesNothingWhenNothingChanged(): void
    {
        $this->runCommand('generate', '--root=' . Fixture::forum(), '--out=' . $this->out);
        $files = [$this->out . '/legacy-aliases.stub.php', $this->out . '/class-extensions.stub.php', $this->out . '/classes.php'];
        // Dated in another minute, in the header of all three and in classes.php's exported
        // entry, as a set generated earlier is: a second run in the same minute proves nothing.
        $before = [];
        foreach ($files as $file) {
            $dated = (string) preg_replace('/\d{4}-\d{2}-\d{2} \d{2}:\d{2} UTC/', '2000-01-01 00:00 UTC', (string) file_get_contents($file));
            $this->assertNotFalse(file_put_contents($file, $dated));
            $before[$file] = $dated;
            $this->assertTrue(touch($file, time() - 100));
        }
        $this->assertSame(2, substr_count($before[$this->out . '/classes.php'], '2000-01-01 00:00 UTC'));

        [$code, $stdout, $stderr] = $this->runCommand('generate', '--root=' . Fixture::forum(), '--out=' . $this->out);

        $this->assertSame(0, $code, $stderr);
        $this->assertStringNotContainsString('written to', $stdout);
        $this->assertStringContainsString('unchanged at ' . $this->out . ', generated 2000-01-01 00:00 UTC', $stdout);
        clearstatcache();
        foreach ($files as $file) {
            $this->assertSame($before[$file], file_get_contents($file), $file);
            $this->assertLessThan(time() - 50, filemtime($file), $file . ' was rewritten');
        }
    }

    public function testASetThatDiffersBeyondItsDateIsRewritten(): void
    {
        $this->runCommand('generate', '--root=' . Fixture::forum(), '--out=' . $this->out);
        $file = $this->out . '/class-extensions.stub.php';
        $this->assertNotFalse(file_put_contents($file, "<?php\n// a set from before an extension was added\n"));

        [$code, $stdout, $stderr] = $this->runCommand('generate', '--root=' . Fixture::forum(), '--out=' . $this->out);

        $this->assertSame(0, $code, $stderr);
        $this->assertStringContainsString('written to ' . $this->out, $stdout);
        $this->assertStringContainsString('class XFCP_', (string) file_get_contents($file));
    }

    public function testCheckReportsACurrentSetAndWritesNothing(): void
    {
        $this->runCommand('generate', '--root=' . Fixture::forum(), '--out=' . $this->out);
        $before = (string) file_get_contents($this->out . '/classes.php');

        [$code, $stdout, $stderr] = $this->runCommand('generate', '--check', '--root=' . Fixture::forum(), '--out=' . $this->out);

        $this->assertSame(0, $code, $stderr);
        $this->assertSame('', $stderr);
        $this->assertStringContainsString('XenForo 2031370 at ' . Fixture::forum(), $stdout);
        $this->assertMatchesRegularExpression('#classes\.php is current, generated \d{4}-\d{2}-\d{2} \d{2}:\d{2} UTC: 14 aliases, 4 class extensions of 3 classes#', $stdout);
        $this->assertSame($before, file_get_contents($this->out . '/classes.php'));
    }

    public function testCheckReportsAMissingSet(): void
    {
        [$code, $stdout, $stderr] = $this->runCommand('generate', '--check', '--root=' . Fixture::forum(), '--out=' . $this->out);

        $this->assertSame(1, $code);
        $this->assertSame('', $stdout);
        $this->assertStringContainsString($this->out . '/classes.php does not exist', $stderr);
        $this->assertFileDoesNotExist($this->out . '/classes.php');
    }

    public function testCheckReportsASetGeneratedForAnotherVersion(): void
    {
        $this->runCommand('generate', '--root=' . Fixture::forum(), '--out=' . $this->out);
        $file = $this->out . '/classes.php';
        $stale = str_replace("'versionId' => 2031370", "'versionId' => 2020000", (string) file_get_contents($file));
        $this->assertNotFalse(file_put_contents($file, $stale));

        [$code, $stdout, $stderr] = $this->runCommand('generate', '--check', '--root=' . Fixture::forum(), '--out=' . $this->out);

        $this->assertSame(1, $code);
        $this->assertSame('', $stdout);
        $this->assertStringContainsString('was generated for XenForo 2020000, but the forum at ' . Fixture::forum() . ' is 2031370', $stderr);
        $this->assertSame($stale, file_get_contents($file));
    }

    public function testCheckReportsASetFromAnOlderRelease(): void
    {
        $this->assertNotFalse(file_put_contents(
            $this->out . '/classes.php',
            "<?php return ['xenforo' => ['versionId' => 2031370, 'root' => '/x'], 'aliases' => [], 'extensions' => []];",
        ));

        [$code, , $stderr] = $this->runCommand('generate', '--check', '--root=' . Fixture::forum(), '--out=' . $this->out);

        $this->assertSame(1, $code);
        $this->assertStringContainsString('was written by an older release of this package', $stderr);
    }

    public function testCheckReportsAClassExtensionAddedSinceTheSetWasGenerated(): void
    {
        $this->runCommand('generate', '--root=' . Fixture::forum(), '--out=' . $this->out);
        // The set as it was before Acme/Demo registered its extension of the user repository:
        // same XenForo, same format, so the loader accepts it and PHPStan would run on it.
        $classes = $this->out . '/classes.php';
        $data = require $classes;
        $this->assertIsArray($data);
        $this->assertIsArray($data['extensions']);
        unset($data['extensions']['XF\\Repository\\UserRepository']);
        $stale = "<?php\n\nreturn " . var_export($data, true) . ";\n";
        $this->assertNotFalse(file_put_contents($classes, $stale));

        [$code, $stdout, $stderr] = $this->runCommand('generate', '--check', '--root=' . Fixture::forum(), '--out=' . $this->out);

        $this->assertSame(1, $code);
        $this->assertSame('', $stdout);
        $this->assertStringContainsString('is out of date for the forum at ' . Fixture::forum(), $stderr);
        $this->assertStringContainsString('class extension added since: Acme\\Demo\\XF\\Repository\\User on XF\\Repository\\UserRepository (Acme/Demo)', $stderr);
        $this->assertStringNotContainsString('removed since', $stderr);
        $this->assertStringContainsString('classes.php is not what `generate` would write now', $stderr);
        $this->assertSame($stale, file_get_contents($classes));
    }

    public function testCheckReportsAStubThatIsNotTheForums(): void
    {
        $this->runCommand('generate', '--root=' . Fixture::forum(), '--out=' . $this->out);
        // An extension switched off since changes only the hint stub's counterpart in the map;
        // one whose parent changed, or a set an earlier release wrote, changes only a stub.
        $stub = $this->out . '/class-extensions.stub.php';
        $this->assertNotFalse(file_put_contents($stub, "<?php\n// a set from before an extension was added\n"));

        [$code, , $stderr] = $this->runCommand('generate', '--check', '--root=' . Fixture::forum(), '--out=' . $this->out);

        $this->assertSame(1, $code);
        $this->assertStringContainsString('class-extensions.stub.php is not what `generate` would write now', $stderr);
        $this->assertStringNotContainsString('classes.php is not', $stderr);
        $this->assertStringNotContainsString('since:', $stderr);
    }

    public function testCheckAcceptsASetGeneratedInAnotherMinute(): void
    {
        $this->runCommand('generate', '--root=' . Fixture::forum(), '--out=' . $this->out);
        foreach (['legacy-aliases.stub.php', 'class-extensions.stub.php', 'classes.php'] as $name) {
            $file = $this->out . '/' . $name;
            $dated = (string) preg_replace('/\d{4}-\d{2}-\d{2} \d{2}:\d{2} UTC/', '2000-01-01 00:00 UTC', (string) file_get_contents($file));
            $this->assertNotFalse(file_put_contents($file, $dated));
        }

        [$code, $stdout, $stderr] = $this->runCommand('generate', '--check', '--root=' . Fixture::forum(), '--out=' . $this->out);

        $this->assertSame(0, $code, $stderr);
        $this->assertStringContainsString('classes.php is current, generated 2000-01-01 00:00 UTC', $stdout);
    }

    public function testCheckAcceptsASetGeneratedThroughAnotherPathToTheForum(): void
    {
        // The same forum by two paths, as one mounted in a container is from its host.
        $elsewhere = Fixture::forumWithout('no-such-file');
        $this->runCommand('generate', '--root=' . $elsewhere, '--out=' . $this->out);
        $this->assertStringContainsString($elsewhere, (string) file_get_contents($this->out . '/classes.php'));
        Fixture::remove($elsewhere);

        [$code, $stdout, $stderr] = $this->runCommand('generate', '--check', '--root=' . Fixture::forum(), '--out=' . $this->out);

        $this->assertSame(0, $code, $stderr);
        $this->assertStringContainsString('is current', $stdout);
    }

    public function testADirectoryWithoutXenForoInItIsRefusedByName(): void
    {
        [$code, , $stderr] = $this->runCommand('generate', '--root=' . $this->out);

        $this->assertSame(1, $code);
        $this->assertStringContainsString($this->out . ' is not a XenForo root', $stderr);
    }

    public function testAnythingButGenerateIsUsage(): void
    {
        [$code, , $stderr] = $this->runCommand('frobnicate');
        $this->assertSame(2, $code);
        $this->assertStringContainsString('Usage: xenforo-phpstan generate', $stderr);

        [$code, $stdout] = $this->runCommand('--help');
        $this->assertSame(0, $code);
        $this->assertStringContainsString('Usage: xenforo-phpstan generate', $stdout);
    }
}
