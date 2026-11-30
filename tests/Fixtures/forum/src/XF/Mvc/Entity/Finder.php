<?php

namespace XF\Mvc\Entity;

/**
 * @template T of \XF\Mvc\Entity\Entity
 * @implements \IteratorAggregate<string|int, T>
 */
class Finder implements \IteratorAggregate
{
    public function where($condition, $operator = null, $value = null)
    {
        return $this;
    }

    /**
     * @param $field
     * @param string $direction
     *
     * @return Finder
     */
    public function order($field, $direction = 'ASC')
    {
        return $this;
    }

    public function columnSqlName($column, $markFundamental = true)
    {
        return '`xf_table`.`' . $column . '`';
    }

    /**
     * @param string $sqlExpression
     * @param mixed ...$arguments
     * @return static
     */
    public function expression($sqlExpression)
    {
        return new FinderExpression($sqlExpression, array_slice(func_get_args(), 1));
    }

    public function columnUtf8($column)
    {
        return $this->expression('CONVERT (%s USING utf8mb4)', $column);
    }

    public function caseInsensitive($column)
    {
        return $this->columnUtf8($column);
    }

    public function escapeLike($value, $format = null)
    {
        return '';
    }

    public function quote($value, $type = null)
    {
        return "'" . $value . "'";
    }

    public function with($name, $mustExist = false)
    {
        return $this;
    }

    public function limit($limit, $offset = null)
    {
        return $this;
    }

    /**
     * @param int|null $offset
     *
     * @return null|T
     */
    public function fetchOne($offset = null)
    {
        return null;
    }

    /**
     * @param int|null $limit
     * @param int|null $offset
     *
     * @return AbstractCollection<T>
     */
    public function fetch($limit = null, $offset = null)
    {
        return new ArrayCollection();
    }

    /**
     * @return AbstractCollection<T>
     */
    #[\ReturnTypeWillChange]
    public function getIterator()
    {
        return $this->fetch();
    }

    /**
     * @param $pluckFrom
     * @param null $keyedBy
     *
     * @return Finder
     */
    public function pluckFrom($pluckFrom, $keyedBy = null)
    {
        return $this;
    }
}
