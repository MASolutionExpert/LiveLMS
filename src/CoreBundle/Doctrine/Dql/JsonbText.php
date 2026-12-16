<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Doctrine\Dql;

use Doctrine\ORM\Query\AST\Functions\FunctionNode;
use Doctrine\ORM\Query\AST\Node;
use Doctrine\ORM\Query\Parser;
use Doctrine\ORM\Query\SqlWalker;
use Doctrine\ORM\Query\TokenType;

/**
 * Cast a PostgreSQL JSONB expression to TEXT inside DQL predicates.
 *
 * PostgreSQL does not define LIKE/ILIKE operators for jsonb. Keep the cast explicit and
 * PostgreSQL-native rather than changing the JSONB mapping back to a lossy text column.
 */
final class JsonbText extends FunctionNode
{
    private Node $expression;

    public function parse(Parser $parser): void
    {
        $parser->match(TokenType::T_IDENTIFIER);
        $parser->match(TokenType::T_OPEN_PARENTHESIS);
        $this->expression = $parser->StringPrimary();
        $parser->match(TokenType::T_CLOSE_PARENTHESIS);
    }

    public function getSql(SqlWalker $sqlWalker): string
    {
        return 'CAST('.$this->expression->dispatch($sqlWalker).' AS TEXT)';
    }
}
