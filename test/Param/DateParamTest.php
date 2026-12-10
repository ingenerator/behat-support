<?php

/**
 * @author    Andrew Coulton <andrew@ingenerator.com>
 */

namespace test\Ingenerator\BehatSupport\Param;

use DateTimeImmutable;
use Ingenerator\BehatSupport\Param\DateParam;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

use function date;

class DateParamTest extends TestCase
{
    public function testItParsesStringToDateTimeImmutable(): void
    {
        $this->assertInstanceOf(
            DateTimeImmutable::class,
            DateParam::parse('today')
        );
    }

    #[TestWith(['Y-m-d tomorrow'])]
    #[TestWith(['Y+1-m-d'])]
    #[TestWith(['Y-(m+1-d'])]
    #[TestWith(['Y-(m*1)-d'])]
    public function testItThrowsOnInvalidSpecification($string): void
    {
        $this->expectException(InvalidArgumentException::class);
        DateParam::parse($string);
    }

    #[TestWith(['today'])]
    #[TestWith(['Y-m-d'])]
    public function testItParsesCurrentDateRelativeToTodayByDefault($string): void
    {
        $this->assertSame(date('Y-m-d 00:00:00'), DateParam::parse($string)->format('Y-m-d H:i:s'));
    }

    #[TestWith(['today'])]
    #[TestWith(['Y-m-d'])]
    public function testItParsesCurrentDateRelativeToOptionalReferenceDate($string): void
    {
        $ref = new DateTimeImmutable('2017-07-21');
        $this->assertEquals($ref, DateParam::parse($string, $ref));
    }

    #[TestWith(['2017-04-18', 'Y-m-09', '2017-04-09 00:00:00'])]
    #[TestWith(['2017-03-18', 'Y-05-d', '2017-05-18 00:00:00'])]
    #[TestWith(['2017-03-18', '2019-m-d', '2019-03-18 00:00:00'])]
    #[TestWith(['2017-03-18', '2019-05-07', '2019-05-07 00:00:00'])]
    public function testItParsesDatesWithSimpleNumericOverrides($ref_date, $string, $expect): void
    {
        $ref_date = DateTimeImmutable::createFromFormat('!Y-m-d', $ref_date);
        $this->assertEquals($expect, DateParam::parse($string, $ref_date)->format('Y-m-d H:i:s'));
    }

    #[TestWith(['2017-04-18', 'Y-m-(d+3)', '2017-04-21 00:00:00'])]
    #[TestWith(['2017-04-18', 'Y-m-(d-3)', '2017-04-15 00:00:00'])]
    #[TestWith(['2017-03-02', 'Y-m-(d-5)', '2017-02-25 00:00:00'])]
    #[TestWith(['2017-03-02', 'Y-(m+1)-d', '2017-04-02 00:00:00'])]
    #[TestWith(['2017-03-02', 'Y-(m-2)-d', '2017-01-02 00:00:00'])]
    #[TestWith(['2017-03-02', 'Y-(m-5)-d', '2016-10-02 00:00:00'])]
    #[TestWith(['2017-03-02', '(Y-2)-(m+1)-d', '2015-04-02 00:00:00'])]
    #[TestWith(['2017-03-02', '(Y+3)-(m-2)-d', '2020-01-02 00:00:00'])]
    #[TestWith(['2017-03-02', '(Y-1)-(m-5)-d', '2015-10-02 00:00:00'])]
    public function testItParsesDatesWithSimpleOffsetsIncludingRolloverOfMonthAndYear(
        $ref_date,
        $string,
        $expect,
    ): void {
        $ref_date = DateTimeImmutable::createFromFormat('!Y-m-d', $ref_date);
        $this->assertEquals($expect, DateParam::parse($string, $ref_date)->format('Y-m-d H:i:s'));
    }

    #[TestWith(['2017-04-18', 'Y-(m+2)-08', '2017-06-08 00:00:00'])]
    #[TestWith(['2017-04-18', '(Y+1)-m-03', '2018-04-03 00:00:00'])]
    #[TestWith(['2017-04-18', 'Y-03-(d+15)', '2017-04-02 00:00:00'])]
    #[TestWith(['2017-11-18', '2018-(m+2)-d', '2019-01-18 00:00:00'])]
    public function testItAppliesNumericOverridesBeforeRelativeOffsetsForRolloverSupport(
        $ref_date,
        $string,
        $expect,
    ): void {
        $ref_date = DateTimeImmutable::createFromFormat('!Y-m-d', $ref_date);
        $this->assertEquals($expect, DateParam::parse($string, $ref_date)->format('Y-m-d H:i:s'));
    }
}
