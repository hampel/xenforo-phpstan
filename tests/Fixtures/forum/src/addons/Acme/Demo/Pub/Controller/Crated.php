<?php

namespace Acme\Demo\Pub\Controller;

use XF\Entity\User;
use XF\Mvc\ParameterBag;
use XF\Pub\Controller\AbstractController;

/**
 * One read of each class crates.neon names, by a name nothing declares. Without that file each
 * is reported; with it none is, which is its whole effect and its whole cost.
 */
class Crated extends AbstractController
{
    public function actionCrated(ParameterBag $params, User $user): void
    {
        $id = $params->thread_id;                               // ERROR: a route parameter is magic
        $column = $user->no_such_column;                        // ERROR: no extension declares it
        $option = $this->app()->options()->noSuchOption;        // ERROR: an option is magic
    }
}
