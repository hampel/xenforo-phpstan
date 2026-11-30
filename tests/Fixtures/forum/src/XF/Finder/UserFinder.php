<?php

namespace XF\Finder;

/**
 * @extends \XF\Mvc\Entity\Finder<\XF\Entity\User>
 */
class UserFinder extends \XF\Mvc\Entity\Finder
{
    // As XenForo declares it: the finder returned, with no return type.
    public function isValidUser($recentlyActive = false)
    {
        return $this;
    }
}
