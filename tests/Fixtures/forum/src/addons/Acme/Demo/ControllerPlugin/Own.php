<?php

namespace Acme\Demo\ControllerPlugin;

use XF\ControllerPlugin\AbstractPlugin;

// An add-on's own plugin: nothing makes its action return a reply, and it declares nothing.
class Own extends AbstractPlugin
{
    public function actionOwn()
    {
        return $this->controller->view();
    }
}
