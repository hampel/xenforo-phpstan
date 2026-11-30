<?php

declare(strict_types=1);

namespace Hampel\XenForo\PHPStan\Tests\Generator;

use Hampel\XenForo\PHPStan\Generator\Generator;
use Hampel\XenForo\PHPStan\Tests\Fixture;
use PHPUnit\Framework\TestCase;

final class GeneratorTest extends TestCase
{
    private string $out;

    protected function tearDown(): void
    {
        if (isset($this->out)) {
            Fixture::remove($this->out);
        }
    }

    public function testItWritesTheFourFilesExtensionNeonReads(): void
    {
        [$this->out, $summary] = Fixture::generate();

        $this->assertFileExists($this->out . '/' . Generator::ALIASES_STUB);
        $this->assertFileExists($this->out . '/' . Generator::EXTENSIONS_STUB);
        $this->assertFileExists($this->out . '/' . Generator::CLASSES);
        $this->assertFileExists($this->out . '/' . Generator::OPTIONS);
        $this->assertSame(2031370, $summary->versionId);
    }

    public function testTheOptionsFileIsTheForumsOwn(): void
    {
        // PHPStan is told to scan this file for XF\Options, so it has to be XenForo's class
        // and nothing else: the forum's file, byte for byte.
        [$this->out, $summary] = Fixture::generate();

        $this->assertTrue($summary->optionsClass);
        $this->assertFileEquals(Fixture::forum() . '/src/XF/Options.php', $this->out . '/' . Generator::OPTIONS);
    }

    public function testAForumWithNoOptionsClassGetsAFileThatDeclaresNothing(): void
    {
        // XenForo 2.3.0 has no src/XF/Options.php. PHPStan stops on a scan file that does not
        // exist, so the file is written all the same, and it must parse and declare no class.
        $forum = Fixture::forumWithout('src/XF/Options.php');
        $this->out = Fixture::temp('generated');

        try {
            $summary = (new Generator($forum))->generate($this->out);
        } finally {
            Fixture::remove($forum);
        }

        $file = $this->out . '/' . Generator::OPTIONS;
        $this->assertFalse($summary->optionsClass);
        $this->assertFileExists($file);
        $this->assertStringNotContainsString('class', preg_replace('#^//.*$#m', '', (string) file_get_contents($file)) ?? '');

        exec(sprintf('%s -l %s 2>&1', escapeshellarg(PHP_BINARY), escapeshellarg($file)), $output, $status);
        $this->assertSame(0, $status, implode("\n", $output));
    }

    public function testTheAliasStubDeclaresEachLegacyNameAsASubclassOfTheRenamedClass(): void
    {
        [$this->out, $summary] = Fixture::generate();
        $stub = (string) file_get_contents($this->out . '/' . Generator::ALIASES_STUB);

        $this->assertStringContainsString('namespace XF\Repository' . "\n" . '{' . "\n" . "\t" . 'class ActivityLog extends \XF\Repository\ActivityLogRepository {}' . "\n" . "\t" . 'class Attachment extends \XF\Repository\AttachmentRepository {}' . "\n" . "\t" . 'class Node extends \XF\Repository\NodeRepository {}' . "\n" . "\t" . 'class Tag extends \XF\Repository\TagRepository {}' . "\n" . "\t" . 'class User extends \XF\Repository\UserRepository {}' . "\n" . '}', $stub);
        $this->assertStringContainsString("\t" . 'class User extends \XF\Finder\UserFinder {}', $stub);
        $this->assertStringContainsString("\t" . 'class Editor extends \XF\ControllerPlugin\EditorPlugin {}', $stub);

        // An add-on's own renamed class is aliased the same way as core.
        $this->assertStringContainsString('namespace Acme\Demo\Service\Widget' . "\n" . '{' . "\n" . "\t" . 'class Create extends \Acme\Demo\Service\Widget\CreateService {}', $stub);

        // An abstract class is declared abstract...
        $this->assertStringContainsString("\t" . 'abstract class AbstractConfirmation extends \XF\Service\User\AbstractConfirmationService {}', $stub);

        // ...and a name that strips to a reserved word is skipped, not emitted as a parse error.
        $this->assertStringNotContainsString('class Abstract ', $stub);
        $this->assertSame(['XF\ControllerPlugin\Abstract', 'XF\Service\Abstract'], $summary->skippedAliases);

        // The header's count is the count of declarations in the file, not of discoveries.
        $this->assertSame($summary->aliases, preg_match_all('/^\t(?:abstract )?class \w+ extends/m', $stub));
        $this->assertStringContainsString(sprintf('%d aliases, 2 skipped', $summary->aliases), $stub);
        $this->assertSame(1, $summary->abstractAliases);
    }

    public function testAPathThatNamesNoClassIsNotAliased(): void
    {
        // The fixture has a suffixed class under a dot directory, as a git worktree checked out
        // inside an add-on leaves one, and another under a hyphenated directory. Derived from
        // the path, either alias is a namespace PHP cannot parse, and PHPStan drops a scan
        // file it cannot parse without a word: every legacy name in it goes undefined.
        [$this->out] = Fixture::generate();
        $file = $this->out . '/' . Generator::ALIASES_STUB;
        $stub = (string) file_get_contents($file);

        $this->assertStringNotContainsString('.worktrees', $stub);
        $this->assertStringNotContainsString('docs-site', $stub);
        $this->assertStringNotContainsString('Gadget', $stub);

        exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file) . ' 2>&1', $output, $status);
        $this->assertSame(0, $status, implode("\n", $output));
    }

    public function testAClassIsNamedFromItsPathWithEitherSeparator(): void
    {
        $this->assertSame('Repository\\UserRepository', Generator::classAt('Repository/UserRepository'));
        // Windows: the iterator joins the segments below the base with a backslash.
        $this->assertSame('Repository\\UserRepository', Generator::classAt('Repository\\UserRepository'));
        $this->assertSame('Acme\\Demo\\Pub\\Controller\\Demo', Generator::classAt('Acme\\Demo/Pub\\Controller/Demo'));
        $this->assertSame('XF', Generator::classAt('XF'));
        $this->assertNull(Generator::classAt('Acme\\Other\\.worktrees\\some-branch\\Finder\\PageFinder'));
        $this->assertNull(Generator::classAt('Acme/Other/docs-site/Finder/PageFinder'));
    }

    public function testTheExtensionStubDeclaresAnXfcpParentForEveryExtensionInTheInstall(): void
    {
        [$this->out, $summary] = Fixture::generate();
        $stub = (string) file_get_contents($this->out . '/' . Generator::EXTENSIONS_STUB);

        // Named as XenForo's own _output/extension_hint.php names them, including for the
        // add-on that ships without one.
        $this->assertStringContainsString('namespace Acme\Demo\XF\Entity' . "\n" . '{' . "\n" . "\t" . 'class XFCP_User extends \XF\Entity\User {}' . "\n" . '}', $stub);
        $this->assertStringContainsString('namespace Acme\Demo\XF\Repository' . "\n" . '{' . "\n" . "\t" . 'class XFCP_User extends \XF\Repository\User {}' . "\n" . '}', $stub);
        $this->assertStringContainsString('namespace Acme\Other\XF\Entity' . "\n" . '{' . "\n" . "\t" . 'class XFCP_User extends \XF\Entity\User {}' . "\n" . "\t" . 'class XFCP_UserInactive extends \XF\Entity\User {}' . "\n" . '}', $stub);
        // A class the forum does not have, under the fake base XenForo substitutes for a finder.
        $this->assertStringContainsString('namespace Acme\Other\Gallery\Finder' . "\n" . '{' . "\n" . "\t" . 'class XFCP_MediaItemFinder extends \XF\Mvc\Entity\Finder {}' . "\n" . '}', $stub);
        $this->assertSame(5, $summary->extensions);
        $this->assertSame(1, $summary->inactiveExtensions);
        $this->assertSame(1, $summary->fakeBaseExtensions);
    }

    public function testTheClassMapKeysExtensionsByTheClassXenForoResolvesTheRegisteredNameTo(): void
    {
        [$this->out, $summary] = Fixture::generate();
        $data = require $this->out . '/' . Generator::CLASSES;

        $this->assertIsArray($data);
        $this->assertSame(['versionId' => 2031370, 'root' => Fixture::forum()], $data['xenforo']);

        // Every alias the forum reports, declarable or not: the shortcut extension resolves
        // through this, and the stub's skip list is a property of PHP, not of XenForo.
        $this->assertSame([
            'Acme\Demo\Service\Widget\Create' => 'Acme\Demo\Service\Widget\CreateService',
            'Acme\Other\Gallery\Finder\MediaItem' => 'Acme\Other\Gallery\Finder\MediaItemFinder',
            'XF\ControllerPlugin\Abstract' => 'XF\ControllerPlugin\AbstractPlugin',
            'XF\ControllerPlugin\Editor' => 'XF\ControllerPlugin\EditorPlugin',
            'XF\Finder\User' => 'XF\Finder\UserFinder',
            'XF\Repository\ActivityLog' => 'XF\Repository\ActivityLogRepository',
            'XF\Repository\Attachment' => 'XF\Repository\AttachmentRepository',
            'XF\Repository\Node' => 'XF\Repository\NodeRepository',
            'XF\Repository\Tag' => 'XF\Repository\TagRepository',
            'XF\Repository\User' => 'XF\Repository\UserRepository',
            'XF\Service\Abstract' => 'XF\Service\AbstractService',
            'XF\Service\User\AbstractConfirmation' => 'XF\Service\User\AbstractConfirmationService',
            'XF\Service\User\Merge' => 'XF\Service\User\MergeService',
            'XF\Service\User\Registration' => 'XF\Service\User\RegistrationService',
        ], $data['aliases']);

        $this->assertSame(2, $data['format']);
        // The inactive extension is declared above and applied nowhere, so it is not here.
        $this->assertSame([
            'Acme\Gallery\Finder\MediaItemFinder' => [
                ['class' => 'Acme\Other\Gallery\Finder\MediaItemFinder', 'addon' => 'Acme/Other'],
            ],
            'XF\Entity\User' => [
                ['class' => 'Acme\Demo\XF\Entity\User', 'addon' => 'Acme/Demo'],
                ['class' => 'Acme\Other\XF\Entity\User', 'addon' => 'Acme/Other'],
            ],
            'XF\Repository\UserRepository' => [
                ['class' => 'Acme\Demo\XF\Repository\User', 'addon' => 'Acme/Demo'],
            ],
        ], $data['extensions']);
        $this->assertSame(1, $summary->legacyExtensions);
        $this->assertSame(3, $summary->extendedClasses);
    }

    public function testItRefusesADirectoryThatIsNotAForum(): void
    {
        $this->out = Fixture::temp('not-a-forum');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('is not a XenForo root');

        (new Generator($this->out))->generate($this->out . '/out');
    }
}
