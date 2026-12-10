<?php

/**
 * @author    Craig Gosman <craig@ingenerator.com>
 */

namespace test\Ingenerator\BehatSupport\Table;

use Behat\Gherkin\Node\TableNode;
use Ingenerator\BehatSupport\Table\HashTableNode;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class HashTableNodeTest extends TestCase
{
    public function testItParsesArrayToTableNode(): void
    {
        $hash_table_node = HashTableNode::withRows([[1, 2, 3], ['A', 'B', 'C']]);
        $this->assertInstanceOf(HashTableNode::class, $hash_table_node);
        $this->assertInstanceOf(TableNode::class, $hash_table_node);
    }

    public function testItThrowsIfRowsDontMatch(): void
    {
        $this->expectException(InvalidArgumentException::class);
        HashTableNode::withRows([[1, 2, 3, 4], ['A', 'B']]);
    }
}
