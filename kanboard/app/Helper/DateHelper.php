<?php

namespace Kanboard\Helper;

use DateTime;
use Kanboard\Core\Base;

/**
 * DateTime helpers
 *
 * @package helper
 * @author  Frederic Guillot
 */
class DateHelper extends Base
{
    private const QUARTER_HOUR = 900;
    private const HALF_HOUR = 1800;
    private const HOUR = 3600;
    private const DAY = 86400;

    /**
     * Get formatted time
     *
     * @access public
     * @param  integer $value
     * @return string
     */
    public function time($value)
    {
        return date($this->configModel->get('application_time_format', 'H:i'), $value);
    }

    /**
     * Get formatted date
     *
     * @access public
     * @param  int|string $value
     * @return string
     */
    public function date($value)
    {
        if (empty($value)) {
            return '';
        }

        if (! ctype_digit((string) $value)) {
            $value = strtotime($value);
        }

        return date($this->dateParser->getUserDateFormat(), $value);
    }

    /**
     * Get formatted  datetime
     *
     * @access public
     * @param  integer $value
     * @return string
     */
    public function datetime($value)
    {
        return date($this->dateParser->getUserDateTimeFormat(), $value);
    }

    /**
     * Get duration in seconds into human format
     *
     * @access public
     * @param  integer  $seconds
     * @return string
     */
    public function duration($seconds)
    {
        if ($seconds == 0) {
            return 0;
        }

        $dtF = new DateTime("@0");
        $dtT = new DateTime("@$seconds");

        $format = sprintf("%%a %s, %%h %s, %%i %s, %%s %s", t('days'), t('hours'), t('minutes'), t('seconds'));
        return $dtF->diff($dtT)->format($format);
    }

    /**
     * Get duration in hours into human format
     *
     * @access public
     * @param  float  $hours
     * @return string
     */
    public function durationHours($hours)
    {
        return sprintf('%0.2f %s', round($hours, 2), t('hours'));
    }

    /**
     * Get the age of an item in quasi human readable format.
     * Return a minute range, approximate hours or elapsed days.
     *
     * @access public
     * @param  integer    $timestamp    Unix timestamp of the artifact for which age will be calculated
     * @param  integer    $now          Compare with this timestamp (Default value is the current unix timestamp)
     * @return string
     */
    public function age($timestamp, $now = null)
    {
        $elapsed = ($now ?? time()) - $timestamp;

        if ($elapsed < self::QUARTER_HOUR) {
            return t('<15m');
        }
        if ($elapsed < self::HALF_HOUR) {
            return t('<30m');
        }
        if ($elapsed < self::HOUR) {
            return t('<1h');
        }
        if ($elapsed < self::DAY) {
            return '~' . t('%dh', $elapsed / self::HOUR);
        }

        return t('%dd', $elapsed / self::DAY);
    }

    /**
     * Get all hours for day
     *
     * @access public
     * @return array
     */
    public function getDayHours()
    {
        $values = array();

        foreach (range(0, 23) as $hour) {
            foreach (array(0, 30) as $minute) {
                $time = sprintf('%02d:%02d', $hour, $minute);
                $values[$time] = $time;
            }
        }

        return $values;
    }

    /**
     * Get all days of a week
     *
     * @access public
     * @return array
     */
    public function getWeekDays()
    {
        $values = array();

        foreach (range(1, 7) as $day) {
            $values[$day] = $this->getWeekDay($day);
        }

        return $values;
    }

    /**
     * Get the localized day name from the day number
     *
     * @access public
     * @param  integer   $day  Day number
     * @return string
     */
    public function getWeekDay($day)
    {
        return date('l', strtotime('next Monday +'.($day - 1).' days'));
    }
}
