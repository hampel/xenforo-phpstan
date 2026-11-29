<?php

namespace XF\Entity;

/**
 * @property int|null $user_id
 * @property string $username
 * @property string $custom_title_
 * @property-read string|\XF\Phrase $custom_title
 * @property-read UserOption|null $Option
 */
class User extends \XF\Mvc\Entity\Entity
{
    public function isMemberOf(int $groupId): bool
    {
        return false;
    }

    // Undeclared returns, as in XenForo: an extension's `return parent::...()` sees mixed.
    public function canFollowUser(User $user)
    {
        return false;
    }

    public function canViewFullProfile(&$error = null)
    {
        return true;
    }

    public function canViewBasicProfile(&$error = null)
    {
        return true;
    }

    public function hasAdminPermission($permissionId)
    {
        return false;
    }

    public function hasPermission($group, $permission)
    {
        return false;
    }

    public function hasContentPermission($contentType, $contentId, $permission)
    {
        return false;
    }

    public function hasNodePermission($contentId, $permission)
    {
        return false;
    }
}
