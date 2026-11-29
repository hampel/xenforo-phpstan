<?php

declare(strict_types=1);

namespace Hampel\XenForo\PHPStan\Type;

use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\MixedType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

/**
 * $user->getRelationOrDefault('Auth') typed from the receiver's own `@property-read UserAuth|null
 * $Auth`: XenForo's entities declare every relation that way, and an add-on's extension declares
 * its own relations the same way, so the name says what comes back. getRelation() keeps the
 * declared nullability; getRelationOrDefault() creates the default, so null is removed. A name
 * the receiver does not declare, or a crate's mixed, answers null and the call stays undeclared:
 * returning Entity instead made every column read on the result a report from level 2.
 *
 * get('username') is answered the same way and for the same reason: Entity::__get() is
 * `return $this->get($key)`, so the call is the property read by another spelling, and the
 * receiver's `@property` line for the name is its type, a column or relation an extension adds
 * included. offsetGet() is the same one line, so `$user['username']` is answered too.
 *
 * getValue('username') reads the column past any getter. XenForo's own property generator
 * declares a column that has a getter twice, the raw value as `$username_` and the getter's as
 * `$username`, so the underscored line is the type where the entity declares one and the plain
 * line where it does not. getExistingValue() and getPreviousValue() read the same column the
 * same way, from the stored or the previous values in place of the pending ones, and each falls
 * back to the column's default and then null exactly as getValue() does, so they take its type.
 */
final class RelationReturnTypeExtension implements DynamicMethodReturnTypeExtension
{
    private const METHODS = [
        'get' => true,
        'offsetGet' => true,
        'getValue' => true,
        'getExistingValue' => true,
        'getPreviousValue' => true,
        'getRelation' => true,
        'getRelationOrDefault' => false,
    ];

    /** The methods that read a column past its getter. */
    private const STORED = ['getValue' => true, 'getExistingValue' => true, 'getPreviousValue' => true];

    /**
     * @param  class-string  $className  the entity base class, from extension.neon
     */
    public function __construct(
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
        return isset(self::METHODS[$methodReflection->getName()]);
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): ?Type
    {
        $args = $methodCall->getArgs();
        if ($args === []) {
            return null;
        }

        $names = $scope->getType($args[0]->value)->getConstantStrings();
        if ($names === []) {
            return null;
        }

        $receiver = $scope->getType($methodCall->var);
        $nullable = self::METHODS[$methodReflection->getName()];
        $stored = isset(self::STORED[$methodReflection->getName()]);
        $types = [];
        foreach ($names as $name) {
            $property = $name->getValue();
            if ($stored && $receiver->hasProperty($property . '_')->yes()) {
                $property .= '_';
            }

            if (! $receiver->hasProperty($property)->yes()) {
                return null;
            }

            $type = $receiver->getProperty($property, $scope)->getReadableType();
            if ($type->isSuperTypeOf(new MixedType())->yes()) {
                // A crate answers mixed for any name; that is no better than undeclared.
                return null;
            }

            $types[] = $nullable ? $type : TypeCombinator::removeNull($type);
        }

        return TypeCombinator::union(...$types);
    }
}
