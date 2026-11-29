<?php

namespace XF\Mvc\Entity;

class Structure
{
    public $table;

    public $columns = [];

    public $relations = [];

    public $getters = [];

    public $defaultWith = [];

    public $options = [];

    public $behaviors = [];

    public $columnAliases = [];

    public $withAliases = [];
}
