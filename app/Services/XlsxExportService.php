<?php

namespace App\Services;

use RuntimeException;

class XlsxExportService
{
    public function download(
        string $filename,
        array $headers,
        array $rows
    ) {
        $xlsx = $this->buildXlsx($headers, $rows);

        return response($xlsx)
            ->header(
                'Content-Type',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            )
            ->header(
                'Content-Disposition',
                'attachment; filename="' . $filename . '"'
            )
            ->header(
                'Content-Length',
                (string) strlen($xlsx)
            );
    }

    protected function buildXlsx(
        array $headers,
        array $rows
    ): string {
        $sheetRows = [];

        // Заголовок
        $headerCells = [];

        foreach ($headers as $header) {
            $headerCells[] = [
                'type' => 'string',
                'value' => (string) $header,
            ];
        }

        $sheetRows[] = $headerCells;

        // Данные
        foreach ($rows as $row) {
            $cells = [];

            foreach ($row as $value) {
                if ($value === null || $value === '') {
                    $cells[] = [
                        'type' => 'string',
                        'value' => '',
                    ];

                    continue;
                }

                if (is_int($value) || is_float($value)) {
                    $cells[] = [
                        'type' => 'number',
                        'value' => (string) $value,
                    ];

                    continue;
                }

                $cells[] = [
                    'type' => 'string',
                    'value' => (string) $value,
                ];
            }

            $sheetRows[] = $cells;
        }

        /*
        |--------------------------------------------------------------------------
        | Общие строки
        |--------------------------------------------------------------------------
        */

        $sharedStrings = [];
        $sharedStringMap = [];

        foreach ($sheetRows as &$row) {
            foreach ($row as &$cell) {
                if ($cell['type'] !== 'string') {
                    continue;
                }

                $value = $cell['value'];

                if (!array_key_exists($value, $sharedStringMap)) {
                    $sharedStringMap[$value] = count($sharedStrings);
                    $sharedStrings[] = $value;
                }

                $cell['shared_index'] = $sharedStringMap[$value];
            }
        }

        unset($row, $cell);

        /*
        |--------------------------------------------------------------------------
        | [Content_Types].xml
        |--------------------------------------------------------------------------
        */

        $contentTypes = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
    <Default Extension="xml" ContentType="application/xml"/>

    <Override
        PartName="/xl/workbook.xml"
        ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"
    />

    <Override
        PartName="/xl/worksheets/sheet1.xml"
        ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"
    />

    <Override
        PartName="/xl/styles.xml"
        ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"
    />

    <Override
        PartName="/xl/sharedStrings.xml"
        ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"
    />

    <Override
        PartName="/docProps/core.xml"
        ContentType="application/vnd.openxmlformats-package.core-properties+xml"
    />

    <Override
        PartName="/docProps/app.xml"
        ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"
    />
</Types>
XML;

        /*
        |--------------------------------------------------------------------------
        | _rels/.rels
        |--------------------------------------------------------------------------
        */

        $rootRels = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships
    xmlns="http://schemas.openxmlformats.org/package/2006/relationships"
>
    <Relationship
        Id="rId1"
        Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument"
        Target="xl/workbook.xml"
    />

    <Relationship
        Id="rId2"
        Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties"
        Target="docProps/core.xml"
    />

    <Relationship
        Id="rId3"
        Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties"
        Target="docProps/app.xml"
    />
</Relationships>
XML;

        /*
        |--------------------------------------------------------------------------
        | xl/workbook.xml
        |--------------------------------------------------------------------------
        */

        $workbook = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook
    xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"
    xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"
>
    <sheets>
        <sheet
            name="Данные"
            sheetId="1"
            r:id="rId1"
        />
    </sheets>
</workbook>
XML;

        /*
        |--------------------------------------------------------------------------
        | xl/_rels/workbook.xml.rels
        |--------------------------------------------------------------------------
        */

        $workbookRels = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships
    xmlns="http://schemas.openxmlformats.org/package/2006/relationships"
>
    <Relationship
        Id="rId1"
        Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet"
        Target="worksheets/sheet1.xml"
    />

    <Relationship
        Id="rId2"
        Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles"
        Target="styles.xml"
    />

    <Relationship
        Id="rId3"
        Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings"
        Target="sharedStrings.xml"
    />
</Relationships>
XML;

        /*
        |--------------------------------------------------------------------------
        | xl/styles.xml
        |--------------------------------------------------------------------------
        */

        $styles = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet
    xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"
>
    <numFmts count="0"/>

    <fonts count="2">
        <font>
            <sz val="11"/>
            <name val="Arial"/>
        </font>

        <font>
            <b/>
            <sz val="11"/>
            <name val="Arial"/>
        </font>
    </fonts>

    <fills count="2">
        <fill>
            <patternFill patternType="none"/>
        </fill>

        <fill>
            <patternFill patternType="gray125"/>
        </fill>
    </fills>

    <borders count="1">
        <border>
            <left/>
            <right/>
            <top/>
            <bottom/>
            <diagonal/>
        </border>
    </borders>

    <cellStyleXfs count="1">
        <xf
            numFmtId="0"
            fontId="0"
            fillId="0"
            borderId="0"
        />
    </cellStyleXfs>

    <cellXfs count="2">
        <xf
            numFmtId="0"
            fontId="0"
            fillId="0"
            borderId="0"
            xfId="0"
        />

        <xf
            numFmtId="0"
            fontId="1"
            fillId="0"
            borderId="0"
            xfId="0"
        />
    </cellXfs>

    <cellStyles count="1">
        <cellStyle
            name="Normal"
            xfId="0"
            builtinId="0"
        />
    </cellStyles>
</styleSheet>
XML;

        /*
        |--------------------------------------------------------------------------
        | xl/sharedStrings.xml
        |--------------------------------------------------------------------------
        */

        $sharedStringsXml =
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<sst ' .
            'xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" ' .
            'count="' . count($sharedStrings) . '" ' .
            'uniqueCount="' . count($sharedStrings) . '">';

        foreach ($sharedStrings as $string) {
            $sharedStringsXml .=
                '<si><t xml:space="preserve">' .
                $this->xmlEscape($string) .
                '</t></si>';
        }

        $sharedStringsXml .= '</sst>';

        /*
        |--------------------------------------------------------------------------
        | xl/worksheets/sheet1.xml
        |--------------------------------------------------------------------------
        */

        $sheetXml =
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<worksheet ' .
            'xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';

        /*
         * ВАЖНО:
         * sheetViews должны идти до sheetData.
         * Из-за неправильного порядка Excel раньше предлагал восстановление.
         */
        $sheetXml .=
            '<sheetViews>' .
            '<sheetView workbookViewId="0">' .
            '</sheetView>' .
            '</sheetViews>';

        $sheetXml .= '<sheetFormatPr defaultRowHeight="15"/>';

        $sheetXml .= '<sheetData>';

        foreach ($sheetRows as $rowIndex => $row) {
            $excelRow = $rowIndex + 1;

            $sheetXml .=
                '<row r="' . $excelRow . '">';

            foreach ($row as $columnIndex => $cell) {
                $columnLetter =
                    $this->columnLetter(
                        $columnIndex + 1
                    );

                $cellReference =
                    $columnLetter . $excelRow;

                $style =
                    $rowIndex === 0
                        ? '1'
                        : '0';

                if ($cell['type'] === 'number') {
                    $sheetXml .=
                        '<c r="' . $cellReference . '" ' .
                        's="' . $style . '" ' .
                        't="n">' .
                        '<v>' .
                        $this->xmlEscape($cell['value']) .
                        '</v>' .
                        '</c>';

                    continue;
                }

                $sheetXml .=
                    '<c r="' . $cellReference . '" ' .
                    's="' . $style . '" ' .
                    't="s">' .
                    '<v>' .
                    $cell['shared_index'] .
                    '</v>' .
                    '</c>';
            }

            $sheetXml .= '</row>';
        }

        $sheetXml .= '</sheetData>';

        // Автофильтр добавляем только после sheetData.
        if (count($headers) > 0) {
            $sheetXml .=
                '<autoFilter ref="A1:' .
                $this->columnLetter(count($headers)) .
                max(1, count($sheetRows)) .
                '"/>';
        }

        $sheetXml .= '</worksheet>';

        /*
        |--------------------------------------------------------------------------
        | Метаданные
        |--------------------------------------------------------------------------
        */

        $coreProperties = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<cp:coreProperties
    xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties"
    xmlns:dc="http://purl.org/dc/elements/1.1/"
>
    <dc:creator>Students System</dc:creator>
</cp:coreProperties>
XML;

        $appProperties = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Properties
    xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties"
    xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes"
>
    <Application>Students System</Application>
</Properties>
XML;

        $files = [
            '[Content_Types].xml' => $contentTypes,
            '_rels/.rels' => $rootRels,
            'xl/workbook.xml' => $workbook,
            'xl/_rels/workbook.xml.rels' => $workbookRels,
            'xl/worksheets/sheet1.xml' => $sheetXml,
            'xl/styles.xml' => $styles,
            'xl/sharedStrings.xml' => $sharedStringsXml,
            'docProps/core.xml' => $coreProperties,
            'docProps/app.xml' => $appProperties,
        ];

        return $this->createZip($files);
    }

    protected function createZip(array $files): string
    {
        $localHeaders = '';
        $centralDirectory = '';
        $offset = 0;

        foreach ($files as $name => $content) {
            $name = str_replace('\\', '/', $name);

            $compressed = gzdeflate(
                $content,
                9
            );

            if ($compressed === false) {
                throw new RuntimeException(
                    'Не удалось сжать XLSX-файл.'
                );
            }

            $crc = crc32($content);

            if ($crc < 0) {
                $crc += 4294967296;
            }

            $compressedSize =
                strlen($compressed);

            $uncompressedSize =
                strlen($content);

            $nameLength =
                strlen($name);

            /*
             * Bit 11 = UTF-8 names.
             */
            $flags = 0x0800;

            /*
             * Local header.
             */
            $localHeader =
                pack(
                    'VvvvvvVVVvv',
                    0x04034b50,
                    20,
                    $flags,
                    8,
                    0,
                    0,
                    $crc,
                    $compressedSize,
                    $uncompressedSize,
                    $nameLength,
                    0
                ) .
                $name .
                $compressed;

            $localHeaders .= $localHeader;

            /*
             * Central directory.
             */
            $centralHeader =
                pack(
                    'VvvvvvvVVVvvvvvVV',
                    0x02014b50,
                    20,
                    20,
                    $flags,
                    8,
                    0,
                    0,
                    $crc,
                    $compressedSize,
                    $uncompressedSize,
                    $nameLength,
                    0,
                    0,
                    0,
                    0,
                    0,
                    $offset
                ) .
                $name;

            $centralDirectory .=
                $centralHeader;

            $offset +=
                strlen($localHeader);
        }

        $centralDirectoryOffset =
            strlen($localHeaders);

        $centralDirectorySize =
            strlen($centralDirectory);

        /*
         * End of central directory.
         */
        $endOfCentralDirectory =
            pack(
                'VvvvvVVv',
                0x06054b50,
                0,
                0,
                count($files),
                count($files),
                $centralDirectorySize,
                $centralDirectoryOffset,
                0
            );

        return
            $localHeaders .
            $centralDirectory .
            $endOfCentralDirectory;
    }

    protected function columnLetter(
        int $number
    ): string {
        $letter = '';

        while ($number > 0) {
            $remainder =
                ($number - 1) % 26;

            $letter =
                chr(65 + $remainder) .
                $letter;

            $number =
                intdiv(
                    $number - 1,
                    26
                );
        }

        return $letter;
    }

    protected function xmlEscape(
        string $value
    ): string {
        return htmlspecialchars(
            $value,
            ENT_XML1 | ENT_QUOTES,
            'UTF-8'
        );
    }
}
