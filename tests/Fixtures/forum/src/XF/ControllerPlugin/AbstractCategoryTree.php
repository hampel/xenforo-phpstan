<?php

namespace XF\ControllerPlugin;

// As XenForo declares it: an action a controller delegates to, its reply undeclared.
abstract class AbstractCategoryTree extends AbstractPlugin
{
    public function actionList(array $options = [])
    {
        return $this->controller->view();
    }
}
