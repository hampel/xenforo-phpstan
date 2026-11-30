<?php

declare(strict_types=1);

namespace Hampel\XenForo\PHPStan\Type;

use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\Type;

/**
 * $this->repository('Vendor\AddOn:Name'), and the other shortcuts, typed from the identifier.
 * Registered once per class in ShortcutTypes::METHODS - extension.neon names each. A method in
 * ShortcutTypes::COLLECTIONS answers a collection of the entity named.
 */
final class ContainerShortcutExtension implements DynamicMethodReturnTypeExtension
{
    /**
     * @param  class-string  $className
     */
    public function __construct(
        private readonly ShortcutTypes $types,
        private readonly string $className,
    ) {
    }

    /** @return class-string */
    public function getClass(): string
    {
        return $this->className;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        $name = $methodReflection->getName();

        return isset(ShortcutTypes::METHODS[$this->className][$name])
            || ShortcutTypes::collectionKind($this->className, $name) !== null;
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): ?Type
    {
        $args = $methodCall->getArgs();
        if ($args === []) {
            return null;
        }

        $argument = $scope->getType($args[0]->value);
        $collection = ShortcutTypes::collectionKind($this->className, $methodReflection->getName());
        if ($collection !== null) {
            return $this->types->collectionFor($collection, $argument, $scope->getFile());
        }

        [$kind, $nullable] = ShortcutTypes::METHODS[$this->className][$methodReflection->getName()];

        return $this->types->typeFor($kind, $nullable, $argument, $scope->getFile());
    }
}
