<?php

declare(strict_types=1);

namespace B2B\QuoteManagement\Model;

use B2B\BulkOrder\Model\ListParser;

/**
 * Turns the table rows and a pasted list into clean rows with a quantity and an asked price.
 */
class RequestParser
{
    public const MAX_ROWS = ListParser::MAX_ROWS;
    private const MAX_TERM_LENGTH = 255;
    private const MAX_QTY = 999999;
    private const MAX_PRICE = 99999999;

    private const QTY = '\d{1,3}(?:,\d{3})+|\d+';
    private const PRICE = '(?:\d{1,3}(?:,\d{3})+|\d+)(?:\.\d+)?';

    // "name, quantity, price"; also ";" or Excel columns. The price may have a currency sign.
    private const LINE_PATTERN = '/^(.+?)\s*[,;\t]\s*(' . self::QTY . ')\s*[,;\t]\s*\p{Sc}?\s*(' . self::PRICE . ')$/u';

    public function __construct(
        private readonly ListParser $listParser
    ) {
    }

    /**
     * @return array<int, array{id: int, term: string, qty: int, price: float}>
     */
    public function parse(string $json, string $text, int $defaultQty): array
    {
        return $this->mergeSame(array_merge($this->parseRows($json), $this->parseText($text, $defaultQty)));
    }

    /**
     * @return array<int, array{id: int, term: string, qty: int, price: float}>
     */
    private function parseRows(string $json): array
    {
        $data = json_decode($json, true);
        $rows = [];
        foreach (is_array($data) ? $data : [] as $item) {
            if (!is_array($item)) {
                continue;
            }
            $values = array_map(static fn ($value): string => is_scalar($value) ? (string) $value : '', $item);
            $rows[] = $this->createRow(
                (int) ($values['id'] ?? 0),
                $values['term'] ?? '',
                $values['qty'] ?? '',
                $values['price'] ?? ''
            );
        }

        return $rows;
    }

    /**
     * @return array<int, array{id: int, term: string, qty: int, price: float}>
     */
    private function parseText(string $text, int $defaultQty): array
    {
        $rows = [];
        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            if (preg_match(self::LINE_PATTERN, trim($line), $match) === 1) {
                $rows[] = $this->createRow(0, $match[1], $match[2], $match[3]);
                continue;
            }
            // Without a price the line is the same as in Bulk Order.
            foreach ($this->listParser->parseText($line, $defaultQty) as $row) {
                $rows[] = $row + ['price' => 0.0];
            }
        }

        return $rows;
    }

    /**
     * A product that is listed again replaces its row: a second quantity is a correction, not an addition.
     *
     * @param array<int, array{id: int, term: string, qty: int, price: float}> $rows
     * @return array<int, array{id: int, term: string, qty: int, price: float}>
     */
    public function mergeSame(array $rows): array
    {
        $merged = [];
        foreach ($rows as $row) {
            if ($row['id'] === 0 && $row['term'] === '') {
                continue;
            }
            $same = $row['id'] > 0 ? 'id:' . $row['id'] : 'term:' . mb_strtolower($row['term']);
            if ($row['price'] <= 0) {
                $row['price'] = $merged[$same]['price'] ?? 0.0;
            }
            $merged[$same] = $row;
        }

        return array_values($merged);
    }

    /**
     * Anything that is not a clean number becomes 0, which the check reports.
     *
     * @return array{id: int, term: string, qty: int, price: float}
     */
    private function createRow(int $id, string $term, string $qty, string $price): array
    {
        $qty = str_replace(',', '', trim($qty));
        $price = str_replace(',', '', trim($price));

        return [
            'id' => max(0, $id),
            'term' => mb_substr(trim($term), 0, self::MAX_TERM_LENGTH),
            'qty' => ctype_digit($qty) ? min((int) $qty, self::MAX_QTY) : 0,
            'price' => preg_match('/^\d+(\.\d+)?$/', $price) === 1
                ? min(round((float) $price, 2), (float) self::MAX_PRICE)
                : 0.0,
        ];
    }
}
