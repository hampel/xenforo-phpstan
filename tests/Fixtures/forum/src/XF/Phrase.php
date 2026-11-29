<?php

namespace XF;

class Phrase
{
    public function render(): string
    {
        return '';
    }

    /**
     * As XenForo declares it: no native return type and no Stringable in the class line, so
     * the class is Stringable only as PHP 8 makes any class with this method one.
     *
     * @return string
     */
    public function __toString()
    {
        return $this->render();
    }
}
