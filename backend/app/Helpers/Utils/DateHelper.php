<?php

namespace App\Helpers\Utils;

use App\Exceptions\Request\InvalidDatetimeInputException;
use Carbon\Carbon;
use DateTime;

/**
 * @property string $date
 * @property int $addDays
 */
class DateHelper
{
    /**
     * parse date
     *
     * @param string|null $date
     * @param int $addDays
     * @return string
     *@throws InvalidDatetimeInputException
     */
    public static function parse(string $date = null, int $addDays = 0): string
    {
        try {
            if ($date === null) {
                return '';
            }
            $result = new Carbon($date);
            $result->addDays($addDays);
            return $result->format('Y-m-d');
        } catch (\Exception $ex) {
            throw new InvalidDatetimeInputException("ERR_TIMESTAMP");
        }
    }

    /**
     * parse date
     *
     * @param string|null $date
     * @param int $addDays
     * @return string
     *@throws InvalidDatetimeInputException
     */
    public static function parseWithTime(string $date = null, int $addDays = 0): string
    {
        try {
            $result = new Carbon($date);
            $result->addDays($addDays);
            return $result->format('Y-m-d H:i:s');
        } catch (\Exception $ex) {
            throw new InvalidDatetimeInputException("ERR_TIMESTAMP");
        }
    }

    /**
     * parse date
     *
     * @param string|null $date
     * @param int $addDays
     * @return string
     *@throws InvalidDatetimeInputException
     */
    public static function parseMd(string $date = null, int $addDays = 0): string
    {
        try {
            $result = new Carbon($date);
            $result->addDays($addDays);
            return $result->format('m-d');
        } catch (\Exception $ex) {
            throw new InvalidDatetimeInputException("ERR_TIMESTAMP");
        }
    }
    public static function parseTime(string $date = null, int $addDays = 0): string
    {
        try {
            $result = new Carbon($date);
            $result->addDays($addDays);
            return $result->format('H:i:s');
        } catch (\Exception $ex) {
            throw new InvalidDatetimeInputException("ERR_TIMESTAMP");
        }
    }

    public static function convertDate($date)
    {
        $date = date_create_from_format('d/m/Y H:i:s', $date);
        return date_format($date, 'Y-m-d H:i');
    }

    public static function isValidDate($dateTime, $format = 'Y-m-d H:i:s')
    {
        $d = DateTime::createFromFormat($format, $dateTime);
        return $d && $d->format($format) === $dateTime;
    }
}
