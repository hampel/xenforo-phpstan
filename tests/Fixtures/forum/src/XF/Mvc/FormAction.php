<?php

namespace XF\Mvc;

use XF\Db\AbstractAdapter;
use XF\Mvc\Entity\Entity;
use XF\Service\AbstractService;

// As XenForo declares it: every step returns the action and documents nothing.
class FormAction
{
    public function setup(\Closure $setup)
    {
        return $this;
    }

    public function setupEntityInput(Entity $entity, array $input)
    {
        return $this;
    }

    public function validate(\Closure $validate)
    {
        return $this;
    }

    public function validateEntity(Entity $entity)
    {
        return $this;
    }

    public function apply(\Closure $apply)
    {
        return $this;
    }

    public function saveEntity(Entity $entity)
    {
        return $this;
    }

    public function complete(\Closure $complete)
    {
        return $this;
    }

    public function basicEntitySave(Entity $entity, array $input)
    {
        return $this;
    }

    public function basicValidateServiceSave(AbstractService $service, ?\Closure $setup = null)
    {
        return $this;
    }

    public function applyInTransaction(?AbstractAdapter $db = null)
    {
        return $this;
    }

    public function isUsingTransaction()
    {
        return false;
    }

    public function logError($error, $key = null)
    {
        return $this;
    }

    public function run($throwOnError = true)
    {
        return true;
    }
}
