<?php

declare(strict_types=1);

namespace Hampel\XenForo\PHPStan\Type;

use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\MixedType;
use PHPStan\Type\Type;

/**
 * The conditions XenForo's own finders add - isValidUser(), inForum(), skipIgnored() and the
 * rest - return $this and declare nothing, so at level 7 and above the next call in a chain
 * was on mixed. This answers the type the method was called on, which keeps the finder and the
 * entity it finds through the chain.
 *
 * The list is a reading of XenForo 2.3.13, not a rule: every method named returns $this on
 * every path, or the result of a sibling that does, and a finder method that returns anything
 * else is not named. A stub would say the same and cannot: each finder class would need its
 * `@extends` restated, and with it a stub declaration of every entity found. Re-read
 * src/XF/Finder when XenForo adds a finder; a method it comes to declare is left alone here.
 */
final class FinderConditionExtension implements DynamicMethodReturnTypeExtension
{
    /**
     * By the class that declares them, under XenForo 2.3's names; a legacy name is a subclass
     * and inherits the method with its declaring class.
     *
     * @var array<string, list<string>>
     */
    public const METHODS = [
        'XF\\Finder\\ConversationMessageFinder' => ['earlierThan', 'inConversation'],
        'XF\\Finder\\ConversationUserFinder' => ['forList', 'forUser', 'orderForUser'],
        'XF\\Finder\\FeedFinder' => ['isDue'],
        'XF\\Finder\\MemberStatFinder' => ['activeOnly', 'cacheableOnly'],
        'XF\\Finder\\NewsFeedFinder' => ['applyPrivacyChecks', 'beforeFeedId', 'byUser', 'forUser'],
        'XF\\Finder\\NodeFinder' => ['descendantOf', 'listable'],
        'XF\\Finder\\PhraseFinder' => ['fromAddOn', 'orderTitle', 'searchText', 'searchTitle'],
        'XF\\Finder\\PhraseMapFinder' => ['isPhraseState', 'isPhraseStateExtended', 'orderTitle'],
        'XF\\Finder\\PostFinder' => ['applyVisibilityChecksInThread', 'inThread', 'isNotFirstPost', 'newerThan', 'onPage', 'orderByDate', 'skipIgnored'],
        'XF\\Finder\\ProfilePostCommentFinder' => ['applyVisibilityChecksForProfilePost', 'forProfilePost', 'newerThan'],
        'XF\\Finder\\ProfilePostFinder' => ['applyVisibilityChecksForProfile', 'newerThan', 'onProfile'],
        'XF\\Finder\\ReportFinder' => ['forContentUser', 'inTimeFrame', 'isActive'],
        'XF\\Finder\\RouteFilterFinder' => ['orderLength'],
        'XF\\Finder\\SessionActivityFinder' => ['activeOnly', 'applyMemberVisibilityRestriction', 'restrictType', 'withFullUser'],
        'XF\\Finder\\SpamTriggerLogFinder' => ['forContent'],
        'XF\\Finder\\TemplateFinder' => ['fromAddOn', 'orderTitle', 'searchTemplate', 'searchTitle'],
        'XF\\Finder\\TemplateMapFinder' => ['isTemplateState', 'isTemplateStateExtended', 'orderTitle'],
        'XF\\Finder\\ThreadFinder' => ['applyForumDefaultOrder', 'applyVisibilityChecksInForum', 'inForum', 'skipIgnored', 'unreadOnly', 'watchedOnly', 'withReadData'],
        'XF\\Finder\\UserFinder' => ['isBirthday', 'isRecentlyActive', 'isValidUser'],
        'XF\\Finder\\UsernameChangeFinder' => ['recentOnly', 'visibleOnly'],
    ];

    /**
     * @param  class-string  $className  the finder base class, from extension.neon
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
        $declaring = $methodReflection->getDeclaringClass()->getName();
        foreach (self::METHODS as $class => $methods) {
            if (strcasecmp($class, $declaring) !== 0) {
                continue;
            }

            if (! in_array($methodReflection->getName(), $methods, true)) {
                return false;
            }

            $variants = $methodReflection->getVariants();
            if (count($variants) !== 1) {
                return false;
            }

            $return = $variants[0]->getReturnType();

            return $return instanceof MixedType && ! $return->isExplicitMixed();
        }

        return false;
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type
    {
        return $scope->getType($methodCall->var);
    }
}
