<?php

namespace XF\Template;

// As XenForo declares it: the markup undeclared, $escape set false by reference.
class Templater
{
    protected $defaultParams = [];

    public function addDefaultParam($name, $value)
    {
        $this->defaultParams[$name] = $value;
    }

    public function fnAvatar($templater, &$escape, $user, $size, $canonical = false, $attributes = [])
    {
        $escape = false;

        return '';
    }

    // As XenForo declares the pair: a macro's output, undeclared.
    public function callMacro($template, $name, array $arguments, array $globalVars, ?MacroState $macroState = null)
    {
        return '';
    }

    public function callAdsMacro($position, array $arguments, array $globalVars)
    {
        return $this->callMacro('public:_ads', $position, $arguments, $globalVars);
    }

    // As XenForo declares it: the result escaped unless told otherwise, and undeclared either way.
    public function func($name, array $arguments = [], $escape = true)
    {
        $value = $this->fnAvatar($this, $escape, ...$arguments);

        return $escape ? htmlspecialchars($value) : $value;
    }

    // As XenForo declares the form helpers: markup built onto a literal, undeclared.
    public function formRow($contentHtml, array $rowOptions, $controlId = null)
    {
        return '<dl class="formRow">' . $contentHtml . '</dl>';
    }

    public function formTextBox(array $controlOptions)
    {
        return '<input type="text" />';
    }

    public function formTextBoxRow(array $controlOptions, array $rowOptions)
    {
        return $this->formRow($this->formTextBox($controlOptions), $rowOptions);
    }

    public function formSelectRow(array $controlOptions, array $choices, array $rowOptions)
    {
        $controlHtml = '<select></select>';

        return $controlHtml ? $this->formRow($controlHtml, $rowOptions) : '';
    }
}
