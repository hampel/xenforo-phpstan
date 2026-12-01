<?php

namespace XF\Mvc;

/**
 * Route parameters, as XenForo declares the class: read by magic, with nothing documented.
 *
 * @implements \ArrayAccess<string, mixed>
 */
class ParameterBag implements \ArrayAccess
{
    /** @var array<string, mixed> */
    protected $params;

    /**
     * @param array<string, mixed> $params
     */
    public function __construct(array $params = [])
    {
        $this->params = $params;
    }

    #[\ReturnTypeWillChange]
    public function offsetGet($key)
    {
        return $this->params[$key] ?? null;
    }

    public function __get($key)
    {
        return $this->offsetGet($key);
    }

    public function offsetSet($key, $value): void
    {
        $this->params[$key] = $value;
    }

    public function __set($key, $value)
    {
        $this->offsetSet($key, $value);
    }

    public function offsetExists($key): bool
    {
        return array_key_exists($key, $this->params);
    }

    public function offsetUnset($key): void
    {
        unset($this->params[$key]);
    }
}
