<?php
/**
 * Created by PhpStorm.
 * User: ntruman
 * Date: 02/03/2026
 * Time: 17:24
 */

namespace NEMESIS\CSVReader;

final class CSVReader
{
    /** @var string */
    private $file_path;
    /** @var array<int, string> */
    private $header = [];
    private $rows = [];

    private function __construct(string $file_path)
    {
        $this->file_path = $file_path;
    }

    public static function fromFile(string $file_path, bool $has_header = true): self
    {
        if (!file_exists($file_path)) {
            throw new \RuntimeException("CSV file does not exist: {$file_path}");
        }

        if (!is_readable($file_path)) {
            throw new \RuntimeException("CSV file is not readable: {$file_path}");
        }

        $instance = new self($file_path);
        $instance->load($has_header);

        return $instance;
    }

    private function load(bool $has_header): void
    {
        $handle = fopen($this->file_path, "rb");

        if ($handle === false) {
            throw new \RuntimeException("Failed to open CSV file: {$this->file_path}");
        }

        $expected_column_count = null;
        $row_index = 0;

        while (($row = fgetcsv($handle)) !== false) {
            //skip empty lines
            if ($row === [null] || $row === false) {
                continue;
            }

            if ($expected_column_count === null) {
                $expected_column_count = count($row);

                if ($has_header) {
                    $this->header = $row;
                    continue;
                }
            }

            if (count($row) !== $expected_column_count) {
                fclose($handle);

                throw new \RuntimeException(
                    "Row: {$row_index} has " . count($row) . " columns; expected {$expected_column_count}"
                );
            }

            $this->rows[] = $row;
            $row_index++;
        }

        fclose($handle);

        if ($expected_column_count === null) {
            throw new \RuntimeException("CSV file appears to be empty");
        }

        if ($has_header && empty($this->header)) {
            throw new \RuntimeException("CSV header row is missing");
        }
    }

    public function getHeader(): array
    {
        return $this->header;
    }

    public function getRows(): array
    {
        return $this->rows;
    }

    public function getAssoc(): array
    {
        if (empty($this->header)) {
            throw new \RuntimeException("No header defined for associative access");
        }

        $assoc = [];

        foreach ($this->rows as $row) {
            $assoc[] = array_combine($this->header, $row);
        }

        return $assoc;
    }

    public function getColumns(): array
    {
        $columns = [];

        if (!empty($this->header)) {
            $headers = $this->header;
        } else {
            $headers = range(0, (count($this->rows[0]) - 1));
        }

        foreach ($headers as $index => $header)
        {
            $column = [];

            foreach ($this->rows as $row) {
                $column[] = $row[$index];
            }

            $columns[$header] = $column;
        }

        return $columns;
    }

    public function countRows(): int
    {
        return count($this->rows);
    }

    public function countColumns(): int
    {
        if (!empty($this->header)) {
            return count($this->header);
        }

        return empty($this->rows) ? 0 : count($this->rows[0]);
    }

    public function head(int $n = 5): array
    {
        return array_slice($this->rows, 0, $n);
    }

}