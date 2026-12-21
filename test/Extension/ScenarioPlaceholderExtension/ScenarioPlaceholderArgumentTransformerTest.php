<?php

namespace test\Ingenerator\BehatSupport\Extension\ScenarioPlaceholderExtension;

use Behat\Behat\Definition\Call\DefinitionCall;
use Behat\Behat\Definition\Definition;
use Behat\Behat\Transformation\Scope\TransformationScope;
use Behat\Gherkin\Node\FeatureNode;
use Behat\Gherkin\Node\PyStringNode;
use Behat\Gherkin\Node\StepNode;
use Behat\Gherkin\Node\TableNode;
use Behat\Testwork\Environment\Environment;
use Composer\InstalledVersions;
use DateTimeImmutable;
use Ingenerator\BehatSupport\Extension\ScenarioPlaceholderExtension\ScenarioPlaceholderArgumentTransformer;
use Ingenerator\BehatSupport\Extension\ScenarioPlaceholderExtension\ScenarioPlaceholderManager;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

class ScenarioPlaceholderArgumentTransformerTest extends TestCase
{
    private ScenarioPlaceholderManager $manager;

    private static bool $isBehat3;

    public function testItIsInitialisable(): void
    {
        $this->assertInstanceOf(ScenarioPlaceholderArgumentTransformer::class, $this->newSubject());
    }

    /**
     * @return array<string, array{PyStringNode|TableNode|string|DateTimeImmutable, bool}>
     */
    public static function provider_expected_type_support(): array
    {
        return [
            'string' => ['foo', true],
            'table' => [TableNode::fromList(['anything']), true],
            'pystring' => [new PyStringNode(['a string'], 152), true],
            'unexpected' => [new DateTimeImmutable(), false],
        ];
    }

    #[DataProvider('provider_expected_type_support')]
    public function testItSupportsExpectedArgumentTypes($argumentValue, bool $expect): void
    {
        $subject = $this->newSubject();
        $this->assertSame(
            $expect,
            $subject->supportsDefinitionAndArgument(
                $this->stubTransformationScope(),
                0,
                $argumentValue
            )
        );
    }

    #[TestWith(['{{reverse:Bill}}', 'lliB'])]
    #[TestWith(['John and {{reverse:Bill}}', 'John and lliB'])]
    #[TestWith(['John, {{reverse:Bill}}, and Peter', 'John, lliB, and Peter'])]
    public function testItCanTransformSimpleStringsUsingTheManager($argumentValue, $expect): void
    {
        $subject = $this->newSubject();
        $this->assertSame($expect, $subject->transformArgument($this->stubTransformationScope(), 0, $argumentValue));
    }

    /**
     * @return array<string, array{TableNode, TableNode}>
     */
    public static function provider_parse_tables(): array
    {
        return [
            'one cell' => [
                new TableNode([['one', '{{reverse:Bill}}']]),
                new TableNode([['one', 'lliB']]),
            ],
            'multiple cells' => [
                new TableNode(
                    [
                        ['one', 'two', 'three'],
                        ['any', '{{reverse:Bill}}', '{{date:Y-m-(d+1)}}'],
                        ['any', '{{reverse:Peter}}', '{{date:Y-m-(d-1)}}'],
                    ]
                ),
                new TableNode(
                    [
                        ['one', 'two', 'three'],
                        ['any', 'lliB', new DateTimeImmutable('tomorrow')->format('Y-m-d')],
                        ['any', 'reteP', new DateTimeImmutable('yesterday')->format('Y-m-d')],
                    ]
                ),
            ],
            'partial cell content' => [
                new TableNode([['one'], ['at {{reverse:Bill}} home']]),
                new TableNode([['one'], ['at lliB home']]),
            ],
        ];
    }

    #[DataProvider('provider_parse_tables')]
    public function testItCanTransformTablesUsingTheManager(TableNode $argument, TableNode $expect): void
    {
        $subject = $this->newSubject();
        $transformed = $subject->transformArgument($this->stubTransformationScope(), 0, $argument);
        $this->assertEquals($expect, $transformed);
        $this->assertNotSame($transformed, $argument, 'Returns a new instance with modified values');
    }

    /**
     * @return array<string, array{PyStringNode, PyStringNode}>
     */
    public static function provider_parse_pystrings(): array
    {
        return [
            'one replacement' => [
                new PyStringNode(['{{reverse:Bill}}'], 123),
                new PyStringNode(['lliB'], 123),
            ],
            'multiple replacements' => [
                new PyStringNode(['I have {{reverse:Bill}} and', 'also {{reverse:John}}'], 293),
                new PyStringNode(['I have lliB and', 'also nhoJ'], 293),
            ],
        ];
    }

    #[DataProvider('provider_parse_pystrings')]
    public function testItCanTransformPystringsUsingTheManager(PyStringNode $argument, PyStringNode $expect): void
    {
        $subject = $this->newSubject();
        $transformed = $subject->transformArgument($this->stubTransformationScope(), 0, $argument);
        $this->assertEquals($expect, $transformed);
        $this->assertNotSame($transformed, $argument, 'Returns a new instance with modified values');
    }

    public static function provider_unchanged(): array
    {
        return [
            [new PyStringNode(['nothing', 'to change', 'here'], 203)],
            [new TableNode([['value', 'key'], ['original', 'not {changed}']])],
        ];
    }

    #[DataProvider('provider_unchanged')]
    public function testItReturnsOriginalInstancesIfTableOrPystringUnchanged(PyStringNode|TableNode $input): void
    {
        $this->assertSame($input, $this->newSubject()->transformArgument($this->stubTransformationScope(), 0, $input));
    }

    public function testItThrowsIfCalledWithUnexpectedArgType(): void
    {
        $subject = $this->newSubject();
        $definitionCall = $this->stubTransformationScope();
        $argumentValue = new DateTimeImmutable();
        $this->assertFalse($subject->supportsDefinitionAndArgument($definitionCall, 0, $argumentValue));
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('DateTimeImmutable');
        $subject->transformArgument($definitionCall, 0, $argumentValue);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = new ScenarioPlaceholderManager();
        $this->manager->registerCallback('reverse', strrev(...));
    }

    public static function setUpBeforeClass(): void
    {
        $behatVersion = InstalledVersions::getVersion('behat/behat');
        if ($behatVersion === null) {
            throw new UnexpectedValueException('Could not determine installed Behat version');
        }
        self::$isBehat3 = version_compare($behatVersion, '4.0', '<');

        parent::setUpBeforeClass();
    }

    private function newSubject(): ScenarioPlaceholderArgumentTransformer
    {
        return new ScenarioPlaceholderArgumentTransformer($this->manager);
    }

    private function stubTransformationScope(): TransformationScope|DefinitionCall
    {
        if (self::$isBehat3) {
            return new DefinitionCall(
                $this->createStub(Environment::class),
                $this->createStub(FeatureNode::class),
                $this->createStub(StepNode::class),
                $this->createStub(Definition::class),
                []
            );
        }

        return $this->createStub(TransformationScope::class);
    }
}
