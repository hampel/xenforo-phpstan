<?php

declare(strict_types=1);

namespace Hampel\XenForo\PHPStan\Generator;

final class Summary
{
    /**
     * @param  list<string>  $skippedAliases
     */
    public function __construct(
        public readonly int $versionId,
        public readonly int $aliases,
        public readonly int $abstractAliases,
        public readonly array $skippedAliases,
        public readonly int $extensions,
        public readonly int $legacyExtensions,
        public readonly int $extendedClasses,
        public readonly int $inactiveExtensions,
        public readonly int $fakeBaseExtensions,
        public readonly bool $optionsClass,
        public readonly bool $written,
        public readonly string $generated,
    ) {
    }

    /** The same counts for a set that was already there and was left as it was. */
    public function unchanged(string $generated): self
    {
        return new self(
            $this->versionId,
            $this->aliases,
            $this->abstractAliases,
            $this->skippedAliases,
            $this->extensions,
            $this->legacyExtensions,
            $this->extendedClasses,
            $this->inactiveExtensions,
            $this->fakeBaseExtensions,
            $this->optionsClass,
            false,
            $generated,
        );
    }
}
