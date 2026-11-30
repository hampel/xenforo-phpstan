<?php

declare(strict_types=1);

namespace Hampel\XenForo\PHPStan\Type;

use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\DynamicStaticMethodReturnTypeExtension;
use PHPStan\Type\MixedType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;

/**
 * A core controller's save process, userSaveProcess() and its like, builds a form action,
 * fills it and returns it, with no declared return type: 67 of the 70 in XenForo 2.3.13. An
 * extension's `$form = parent::userSaveProcess($user)` is therefore mixed, and so is every step
 * added to it. This answers FormAction for a *SaveProcess() method that one of XenForo's own
 * controllers declares, through $this-> and parent:: alike.
 *
 * The other three, the custom field ones, are handed the form as their first parameter and
 * return nothing, which is how they are told apart here. An add-on's own save process may
 * return anything and is left alone, as is one that declares its return type.
 */
final class SaveProcessExtension implements DynamicMethodReturnTypeExtension, DynamicStaticMethodReturnTypeExtension
{
    private const FORM_ACTION = 'XF\Mvc\FormAction';

    /**
     * Where XenForo's controllers live. Nothing enforces what a save process returns, so only
     * a method one of these declares is answered for.
     */
    private const DECLARED_IN = ['XF\Admin\Controller\\', 'XF\Pub\Controller\\', 'XF\Api\Controller\\'];

    /**
     * @param  class-string  $className  the controller base class, from extension.neon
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
        return $this->isUndeclaredSaveProcess($methodReflection);
    }

    public function isStaticMethodSupported(MethodReflection $methodReflection): bool
    {
        return $this->isUndeclaredSaveProcess($methodReflection);
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type
    {
        return new ObjectType(self::FORM_ACTION);
    }

    public function getTypeFromStaticMethodCall(MethodReflection $methodReflection, StaticCall $methodCall, Scope $scope): Type
    {
        return new ObjectType(self::FORM_ACTION);
    }

    private function isUndeclaredSaveProcess(MethodReflection $method): bool
    {
        if (! str_ends_with($method->getName(), 'SaveProcess')) {
            return false;
        }

        $declaring = $method->getDeclaringClass()->getName();
        $core = false;
        foreach (self::DECLARED_IN as $namespace) {
            if (strncasecmp($declaring, $namespace, strlen($namespace)) === 0) {
                $core = true;

                break;
            }
        }

        if (! $core) {
            return false;
        }

        $variants = $method->getVariants();
        if (count($variants) !== 1) {
            return false;
        }

        // Handed the form rather than building it: the custom field processes, which return
        // nothing.
        $parameters = $variants[0]->getParameters();
        if ($parameters !== [] && (new ObjectType(self::FORM_ACTION))->isSuperTypeOf($parameters[0]->getType())->yes()) {
            return false;
        }

        $return = $variants[0]->getReturnType();

        return $return instanceof MixedType && ! $return->isExplicitMixed();
    }
}
