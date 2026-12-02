<?php
/**
 * Posting Ranking - period boundaries (board time) and archive options.
 *
 * Boundaries are calculated in board time (setting timezoneoffset, hours as float) and
 * returned as Unix timestamps. DST is not handled separately (same as the MyBB board offset).
 */

if (!defined('IN_MYBB')) {
    die('Direct initialization of this file is not allowed.');
}

/**
 * Board time zone offset in hours.
 *
 * @return float
 */
function postranking_board_offset(): float
{
    global $mybb;

    return (float)($mybb->settings['timezoneoffset'] ?? 0);
}

/**
 * Converts a calendar date in board time to a Unix timestamp.
 *
 * @param int  $y Year.
 * @param int  $m Month (1-12).
 * @param int  $d Day (1-31).
 * @param bool $end_of_day true = 23:59:59 of that day, false = 00:00:00.
 * @return int
 */
function postranking_date_to_timestamp(int $y, int $m, int $d, bool $end_of_day): int
{
    $timestamp = gmmktime(0, 0, 0, $m, $d, $y) - (int)round(postranking_board_offset() * 3600);

    return $end_of_day ? $timestamp + 86399 : $timestamp;
}

/**
 * Month name from the MyBB core language file (january ... december).
 *
 * @param int $month 1-12.
 * @return string
 */
function postranking_month_name(int $month): string
{
    global $lang;

    $keys = [
        1 => 'january', 2 => 'february', 3 => 'march', 4 => 'april', 5 => 'may', 6 => 'june',
        7 => 'july', 8 => 'august', 9 => 'september', 10 => 'october', 11 => 'november', 12 => 'december',
    ];
    if (!isset($keys[$month])) {
        return (string)$month;
    }
    $key = $keys[$month];

    return (string)($lang->$key ?? $month);
}

/**
 * Current year and month in board time.
 *
 * @return array [year, month]
 */
function postranking_current_year_month(): array
{
    $board_now = TIME_NOW + (int)round(postranking_board_offset() * 3600);

    return [(int)gmdate('Y', $board_now), (int)gmdate('n', $board_now)];
}

/**
 * Determines the time window of a ranking.
 *
 * @param array  $ranking Ranking row (period_type, period_start, period_end).
 * @param string $period  Requested archive period ("2026" or "2026-03"); validated strictly, invalid = default.
 * @return array start (int|null), end (int|null), key (string), label (string)
 */
function postranking_period_bounds(array $ranking, string $period = ''): array
{
    global $lang, $mybb;

    $type = (string)($ranking['period_type'] ?? 'year');
    list($cur_year, $cur_month) = postranking_current_year_month();

    if ($type === 'all') {
        return [
            'start' => null,
            'end'   => null,
            'key'   => '',
            'label' => (string)($lang->postranking_period_all ?? 'All time'),
        ];
    }

    if ($type === 'custom') {
        $start = (int)($ranking['period_start'] ?? 0);
        $end = (int)($ranking['period_end'] ?? 0);
        $format = (string)($mybb->settings['dateformat'] ?? 'd.m.Y');

        return [
            'start' => $start,
            'end'   => $end,
            'key'   => '',
            'label' => my_date($format, $start) . ' - ' . my_date($format, $end),
        ];
    }

    if ($type === 'month') {
        $year = $cur_year;
        $month = $cur_month;
        if (preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $period, $match)
            && (int)$match[1] >= 1970 && (int)$match[1] <= 2100) {
            $year = (int)$match[1];
            $month = (int)$match[2];
        }
        $next_year = $month === 12 ? $year + 1 : $year;
        $next_month = $month === 12 ? 1 : $month + 1;

        return [
            'start' => postranking_date_to_timestamp($year, $month, 1, false),
            'end'   => postranking_date_to_timestamp($next_year, $next_month, 1, false) - 1,
            'key'   => sprintf('%04d-%02d', $year, $month),
            'label' => postranking_month_name($month) . ' ' . $year,
        ];
    }

    // Default: calendar year.
    $year = $cur_year;
    if (preg_match('/^\d{4}$/', $period) && (int)$period >= 1970 && (int)$period <= 2100) {
        $year = (int)$period;
    }

    return [
        'start' => postranking_date_to_timestamp($year, 1, 1, false),
        'end'   => postranking_date_to_timestamp($year + 1, 1, 1, false) - 1,
        'key'   => sprintf('%04d', $year),
        'label' => (string)$year,
    ];
}

/**
 * Archive list from the earliest countable post of the ranking up to today, newest first.
 * Empty for the period types custom and all.
 *
 * @param array $ranking Ranking row.
 * @return array List of ['key' => string, 'label' => string].
 */
function postranking_period_options(array $ranking): array
{
    global $db;

    $type = (string)($ranking['period_type'] ?? 'year');
    if ($type !== 'year' && $type !== 'month') {
        return [];
    }

    $forums = [];
    foreach ((array)($ranking['forums'] ?? []) as $fid) {
        if ((int)$fid > 0) {
            $forums[] = (int)$fid;
        }
    }

    list($cur_year, $cur_month) = postranking_current_year_month();
    $first_year = $cur_year;
    $first_month = $cur_month;

    if (!empty($forums)) {
        $query = $db->query(
            'SELECT MIN(p.dateline) AS first_post FROM ' . TABLE_PREFIX . 'posts p
             INNER JOIN ' . TABLE_PREFIX . 'threads t ON (t.tid = p.tid)
             WHERE p.visible = 1 AND t.visible = 1 AND p.uid > 0 AND p.fid IN (' . implode(',', $forums) . ')'
        );
        $first = (int)$db->fetch_field($query, 'first_post');
        if ($first > 0) {
            $board_first = $first + (int)round(postranking_board_offset() * 3600);
            $first_year = min($cur_year, (int)gmdate('Y', $board_first));
            $first_month = (int)gmdate('n', $board_first);
            if ($first_year === $cur_year && $first_month > $cur_month) {
                $first_month = $cur_month;
            }
        }
    }

    $options = [];
    if ($type === 'year') {
        for ($year = $cur_year; $year >= $first_year; --$year) {
            $options[] = ['key' => sprintf('%04d', $year), 'label' => (string)$year];
        }

        return $options;
    }

    $year = $cur_year;
    $month = $cur_month;
    while ($year > $first_year || ($year === $first_year && $month >= $first_month)) {
        $options[] = [
            'key'   => sprintf('%04d-%02d', $year, $month),
            'label' => postranking_month_name($month) . ' ' . $year,
        ];
        --$month;
        if ($month < 1) {
            $month = 12;
            --$year;
        }
    }

    return $options;
}
