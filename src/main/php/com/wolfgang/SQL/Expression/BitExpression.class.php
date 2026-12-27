<?php

namespace Wolfgang\SQL\Expression;

//Wolfgang
use Wolfgang\Exceptions\IllegalStateException;
use Wolfgang\Application\Application;

/**
 *
 * @author Ramone Burrell <ramone@ramoneburrell.com>
 * @since Version 1.0.11
 */
final class BitExpression extends Expression
{
    /**
     *
     * {@inheritdoc}
     * @see \Wolfgang\SQL\Expression\CharacterExpression::__toString()
     */
    public function __toString()
    {
        $expression = null;

        try {
            if (is_int($this->expression)) {
                $expression = $this->expression;
            } elseif (is_string($this->expression)) {
                $expression = "b'{$this->expression}'";
            } else {
                throw new IllegalStateException("Expression is not a string nor an integer");
            }
        } catch (\Exception $e) {
            Application::getInstance()->respond($e);
        }

        return $expression;
    }
}
