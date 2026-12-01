<?php

namespace XF\Mvc\Entity;

abstract class Entity implements \ArrayAccess
{
    // As XenForo declares them: every column and relation is answered by magic.
    public function __get($key)
    {
        return $this->get($key);
    }

    public function get($key)
    {
        return null;
    }

    #[\ReturnTypeWillChange]
    public function offsetGet($key)
    {
        return $this->get($key);
    }

    public function getValue($key)
    {
        return null;
    }

    public function toArray($allowGetters = true)
    {
        return [];
    }

    public function getExistingValue($key)
    {
        return null;
    }

    public function getPreviousValue($key)
    {
        return null;
    }

    #[\ReturnTypeWillChange]
    public function offsetSet($key, $value)
    {
    }

    #[\ReturnTypeWillChange]
    public function offsetExists($key)
    {
        return true;
    }

    #[\ReturnTypeWillChange]
    public function offsetUnset($key)
    {
    }

    public function __set($key, $value)
    {
    }

    final public function save($throw = true, $newTransaction = true)
    {
        return true;
    }

    public function getRelation($key)
    {
        return null;
    }

    public function getRelationOrDefault($key, $cascadeSave = true)
    {
        return $this;
    }

    public function getErrors()
    {
        return [];
    }

    /**
     * @template T of Behavior
     *
     * @param class-string<T> $behavior
     *
     * @return T
     */
    public function getBehavior($behavior)
    {
        return new $behavior();
    }

    /**
     * @template T of Finder
     *
     * @param class-string<T> $identifier
     *
     * @return T
     */
    public function finder($identifier)
    {
        return \XF::em()->getFinder($identifier);
    }

    /**
     * @template T of Repository
     *
     * @param class-string<T> $identifier
     *
     * @return T
     */
    public function repository($identifier)
    {
        return \XF::em()->getRepository($identifier);
    }
}
