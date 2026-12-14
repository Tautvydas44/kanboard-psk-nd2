<?php

namespace KanboardTests\units\Core;

use Kanboard\Core\DateParser;
use Kanboard\Helper\DateHelper;
use KanboardTests\units\Base;

class DateBoundaryTest extends Base
{
    public function testTimestampThroughPublicParser()
    {
        $parser = new DateParser($this->container);
        $this->assertSame(0, $parser->getTimestamp('not-a-date'));
        $this->assertSame(0, $parser->getTimestamp('2023-02-29 12:00'));
        $this->assertSame(0, $parser->getTimestamp('1969-12-31 23:59'));
        $this->assertSame(0, $parser->getTimestamp('1970-01-01 00:00'));
        $this->assertSame(60, $parser->getTimestamp('1970-01-01 00:01'));
        $this->assertSame(1709208000, $parser->getTimestamp('2024-02-29 12:00'));
    }

    public function testFormatHandlesMixedFieldsWithoutChangingOtherValues()
    {
        $parser = new DateParser($this->container);
        $input = ['when' => '1422206700', 'text' => 'n/a', 'zero' => 0, 'stringZero' => '0', 'empty' => null, 'other' => 42];
        $this->assertSame($input, $parser->format($input, [], 'Y-m-d'));
        $this->assertSame(
            ['when' => '2015-01-25', 'text' => 'n/a', 'zero' => '', 'stringZero' => '', 'empty' => '', 'other' => 42, 'missing' => ''],
            $parser->format($input, ['when', 'text', 'zero', 'stringZero', 'empty', 'missing'], 'Y-m-d')
        );
    }

    public function testAgeThresholds()
    {
        $helper = new DateHelper($this->container);
        $expected = [
            0 => '&lt;15m', 899 => '&lt;15m', 900 => '&lt;30m', 1799 => '&lt;30m',
            1800 => '&lt;1h', 3599 => '&lt;1h', 3600 => '~1h', 86399 => '~23h', 86400 => '1d',
        ];
        foreach ($expected as $elapsed => $label) {
            $this->assertSame($label, $helper->age(100, 100 + $elapsed), "Elapsed seconds: $elapsed");
        }
    }

    public function testAgeUsesCurrentTimeWhenNowIsOmitted()
    {
        $helper = new DateHelper($this->container);
        $this->assertSame('~2h', $helper->age(time() - 7500));
    }

    public function testDateRespectsCustomFormat()
    {
        $this->container['configModel']->save(['application_date_format' => 'd.m.Y']);
        $this->container['memoryCache']->flush();
        $helper = new DateHelper($this->container);
        $this->assertSame('25.01.2015', $helper->date(1422206700));
        $this->assertSame('25.01.2015', $helper->date('2015-01-25'));
        $this->assertSame('', $helper->date('0'));
    }
}
