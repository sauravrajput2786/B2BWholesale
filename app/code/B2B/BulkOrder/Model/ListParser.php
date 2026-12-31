<?php

declare(strict_types=1);

namespace B2B\BulkOrder\Model;

/**
 * Turns what the browser sends (table rows and a typed or pasted list) into clean rows.
 */
class ListParser
{
    public const MAX_ROWS = 100;
    private const MAX_TERM_LENGTH = 255;
    private const MAX_QTY = 999999;

    // "name, 20", "name; 20" or two Excel columns; the quantity may be written as 1,000.
    private const LINE_PATTERN = '/^(.+?)\s*[,;\t]\s*(\d{1,3}(?:,\d{3})+|\d+)$/u';

    /**
     * Rows already in the table, sent as JSON.
     *
     * @return array<int, array{id: int, term: string, qty: int}>
     */
    public function parseRows(string $json): array
    {
        $data = json_decode($json, true);
        $rows = [];
        foreach (is_array($data) ? $data : [] as $item) {
            if (!is_array($item)) {
                continue;
            }
            $row = $this->createRow(
                is_scalar($item['id'] ?? null) ? (int) $item['id'] : 0,
                is_scalar($item['term'] ?? null) ? (string) $item['term'] : '',
                is_scalar($item['qty'] ?? null) ? (string) $item['qty'] : ''
            );
            if ($row['id'] > 0 || $row['term'] !== '') {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    /**
     * One product per line. A line without a quantity gets the default one.
     *
     * @return array<int, array{id: int, term: string, qty: int}>
     */
    public function parseText(string $text, int $defaultQty): array
    {
        $rows = [];
        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $hasQty = preg_match(self::LINE_PATTERN, $line, $match) === 1;
            $rows[] = $this->createRow(
                0,
                $hasQty ? $match[1] : rtrim($line, " \t,;"),
                $hasQty ? str_replace(',', '', $match[2]) : (string) $defaultQty
            );
        }

        return array_values(array_filter($rows, static fn (array $row): bool => $row['term'] !== ''));
    }

    /**
     * @return array{id: int, term: string, qty: int}
     */
    private function createRow(int $id, string $term, string $qty): array
    {
        $qty = trim($qty);

        return [
            'id' => max(0, $id),
            'term' => mb_substr(trim($term), 0, self::MAX_TERM_LENGTH),
            // Anything that is not a whole number becomes 0, which the row check reports.
            'qty' => ctype_digit($qty) ? min((int) $qty, self::MAX_QTY) : 0,
        ];
    }
}
