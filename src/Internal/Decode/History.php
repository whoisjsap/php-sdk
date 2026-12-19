<?php
declare(strict_types=1);

namespace WhoisJsonApi\Internal\Decode;

use WhoisJsonApi\Model\HistoryPage;
use WhoisJsonApi\Model\HistoryObservation;
use WhoisJsonApi\Model\HistoryChange;
use WhoisJsonApi\Model\HistoryField;
use WhoisJsonApi\Model\HistoryEvent;
use WhoisJsonApi\Model\HistoryCoverage;
use WhoisJsonApi\Model\HistoryComparison;
use WhoisJsonApi\Model\HistoryPagination;

/** @internal */
final class History
{
    public static function historyPage(\stdClass $row): HistoryPage
    {
        Shape::requireKeys($row, 'domain', 'history_status', 'page_status', 'events', 'observation', 'coverage', 'pagination');
        return new HistoryPage(
            $row->domain,
            $row->history_status,
            $row->page_status,
            array_map(self::historyEvent(...), Shape::items($row->events)),
            $row->observation === null ? null : self::historyObservation($row->observation),
            self::historyCoverage($row->coverage),
            self::historyPagination($row->pagination),
        );
    }

    private static function historyObservation(\stdClass $row): HistoryObservation
    {
        Shape::requireKeys($row, 'source', 'observed_at', 'last_checked_at', 'values', 'comparison');
        Shape::expect($row->values instanceof \stdClass);
        $values = [];
        foreach (get_object_vars($row->values) as $key => $field) {
            $values[$key] = self::historyField($field);
        }
        return new HistoryObservation(
            $row->source,
            $row->observed_at,
            $row->last_checked_at,
            $values,
            self::historyComparison($row->comparison),
        );
    }

    private static function historyChange(\stdClass $row): HistoryChange
    {
        Shape::requireKeys($row, 'path', 'before', 'after');
        return new HistoryChange(
            $row->path,
            self::historyField($row->before),
            self::historyField($row->after),
        );
    }

    private static function historyField(\stdClass $row): HistoryField
    {
        Shape::requireKeys($row, 'state');
        $state = $row->state;
        $value = $row->value ?? null;
        $reason = $row->reason ?? null;
        Shape::expect(($state === 'present' && $value !== null)
            || ($state === 'unavailable' && is_string($reason)));
        return new HistoryField(
            $state,
            $value,
            $reason,
        );
    }

    private static function historyEvent(\stdClass $row): HistoryEvent
    {
        Shape::requireKeys($row, 'source', 'previous_source', 'observed_at', 'previous_observed_at', 'changes');
        return new HistoryEvent(
            $row->source,
            $row->previous_source,
            $row->observed_at,
            $row->previous_observed_at,
            array_map(self::historyChange(...), Shape::items($row->changes)),
        );
    }

    private static function historyCoverage(\stdClass $row): HistoryCoverage
    {
        Shape::requireKeys($row, 'scope', 'observation_count', 'unreadable_observation_count', 'first_observed_at', 'last_observed_at', 'archive_checked_at', 'empty_valid_until');
        return new HistoryCoverage(
            $row->scope,
            $row->observation_count,
            $row->unreadable_observation_count,
            $row->first_observed_at,
            $row->last_observed_at,
            $row->archive_checked_at,
            $row->empty_valid_until,
        );
    }

    private static function historyComparison(\stdClass $row): HistoryComparison
    {
        Shape::requireKeys($row, 'state', 'message');
        return new HistoryComparison(
            $row->state,
            $row->message,
        );
    }

    private static function historyPagination(\stdClass $row): HistoryPagination
    {
        Shape::requireKeys($row, 'limit', 'has_more', 'next_cursor');
        Shape::expect($row->has_more
            ? is_string($row->next_cursor) && trim($row->next_cursor) !== ''
            : $row->next_cursor === null);
        return new HistoryPagination(
            $row->limit,
            $row->has_more,
            $row->next_cursor,
        );
    }
}
