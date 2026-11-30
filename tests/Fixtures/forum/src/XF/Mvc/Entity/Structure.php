<?php

namespace XF\Mvc\Entity;

class Structure
{
    public $shortName;

    public $contentType;

    public $table;

    public $primaryKey;

    public $columns = [];

    public $relations = [];

    public $getters = [];

    public $defaultWith = [];

    public $options = [];

    public $behaviors = [];

    public $columnAliases = [];

    public $withAliases = [];
}
