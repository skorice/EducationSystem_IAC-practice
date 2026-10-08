<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Group;
use App\Models\Organization;
use App\Models\Person;
use App\Models\Program;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class ContractController extends Controller
{
    public function index(Request $request)
    {
        $query = DB::table('contracts as c')
            ->leftJoin('organizations as o', 'o.id', '=', 'c.organization_id')
            ->leftJoin('people as pe', 'pe.id', '=', 'c.person_id')
            ->leftJoin('programs as p', 'p.id', '=', 'c.program_id')
            ->leftJoin('groups as g', 'g.id', '=', 'c.group_id')
            ->select([
                'c.id',
                'c.contract_number',
                'c.contract_date',
                'c.customer_name',
                'c.total_cost',
                'c.status',
                'c.document_path',
                'p.program_name',
                'g.group_name',
                DB::raw("
                    (
                        SELECT COUNT(*)
                        FROM enrollments e
                        WHERE e.group_id = c.group_id
                    ) AS students_count
                "),
            ]);

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('c.contract_number', 'ILIKE', "%{$search}%")
                    ->orWhere('c.customer_name', 'ILIKE', "%{$search}%")
                    ->orWhere('o.full_name', 'ILIKE', "%{$search}%")
                    ->orWhere('o.short_name', 'ILIKE', "%{$search}%")
                    ->orWhere('p.program_name', 'ILIKE', "%{$search}%");
            });
        }

        if ($request->filled('program_id')) {
            $query->where('c.program_id', $request->program_id);
        }

        if ($request->filled('status')) {
            $query->where('c.status', $request->status);
        }

        return response()->json(
            $query->orderByDesc('c.id')->get()
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'group_id' => 'nullable|exists:groups,id',
            'organization_id' => 'nullable|exists:organizations,id',
            'person_id' => 'nullable|exists:people,id',
            'customer_name' => 'required|string|max:255',
            'customer_inn' => 'nullable|string|max:20',
            'customer_kpp' => 'nullable|string|max:20',
            'customer_ogrn' => 'nullable|string|max:20',
            'customer_address' => 'nullable|string',
            'program_id' => 'required|exists:programs,id',
            'cost_per_person' => 'required|numeric|min:0',
            'total_cost' => 'nullable|numeric|min:0',
            'contract_date' => 'required|date',
            'contract_number' => 'nullable|string|max:50',
            'document_path' => 'nullable|string|max:500',
            'note' => 'nullable|string',
            'status' => 'required|in:Проект,Заключен,Расторгнут',
        ]);

        if (empty($data['organization_id']) && empty($data['person_id'])) {
            return response()->json([
                'message' => 'Выберите заказчика',
            ], 422);
        }

        if (!empty($data['organization_id']) && !empty($data['person_id'])) {
            return response()->json([
                'message' => 'Нельзя одновременно выбрать организацию и физическое лицо',
            ], 422);
        }

        // Автоматический номер: Д-YYYY-NNNN.
        $year = now()->year;

        $lastContract = Contract::where(
            'contract_number',
            'like',
            "Д-{$year}-%"
        )
            ->orderByDesc('id')
            ->first();

        $nextNumber = 1;

        if (
            $lastContract &&
            preg_match(
                '/^Д-\d{4}-(\d+)$/u',
                $lastContract->contract_number,
                $matches
            )
        ) {
            $nextNumber = (int) $matches[1] + 1;
        }

        $data['contract_number'] =
            'Д-' . $year . '-' .
            str_pad($nextNumber, 4, '0', STR_PAD_LEFT);

        // Автоматическая общая стоимость.
        if (!empty($data['group_id'])) {
            $studentsCount = DB::table('enrollments')
                ->where('group_id', $data['group_id'])
                ->count();

            $data['total_cost'] =
                (float) $data['cost_per_person'] * $studentsCount;
        } else {
            $data['total_cost'] =
                (float) $data['cost_per_person'];
        }

        $contract = Contract::create($data);

        return response()->json(
            Contract::with([
                'organization',
                'person',
                'program',
                'group',
            ])->find($contract->id),
            201
        );
    }

    public function show($id)
    {
        return response()->json(
            Contract::with([
                'organization',
                'person',
                'program',
                'group.enrollments.person.organization',
            ])->findOrFail($id)
        );
    }

    public function update(Request $request, $id)
    {
        $contract = Contract::findOrFail($id);

        $data = $request->validate([
            'group_id' => 'nullable|exists:groups,id',
            'organization_id' => 'nullable|exists:organizations,id',
            'person_id' => 'nullable|exists:people,id',
            'customer_name' => 'required|string|max:255',
            'customer_inn' => 'nullable|string|max:20',
            'customer_kpp' => 'nullable|string|max:20',
            'customer_ogrn' => 'nullable|string|max:20',
            'customer_address' => 'nullable|string',
            'program_id' => 'required|exists:programs,id',
            'cost_per_person' => 'required|numeric|min:0',
            'total_cost' => 'nullable|numeric|min:0',
            'contract_date' => 'required|date',
            'contract_number' => 'nullable|string|max:50',
            'document_path' => 'nullable|string|max:500',
            'note' => 'nullable|string',
            'status' => 'required|in:Проект,Заключен,Расторгнут',
        ]);

        if (empty($data['organization_id']) && empty($data['person_id'])) {
            return response()->json([
                'message' => 'Выберите заказчика',
            ], 422);
        }

        if (!empty($data['organization_id']) && !empty($data['person_id'])) {
            return response()->json([
                'message' => 'Нельзя одновременно выбрать организацию и физическое лицо',
            ], 422);
        }

        if (empty($data['contract_number'])) {
            $data['contract_number'] = $contract->contract_number;
        }

        if (!empty($data['group_id'])) {
            $studentsCount = DB::table('enrollments')
                ->where('group_id', $data['group_id'])
                ->count();

            $data['total_cost'] =
                (float) $data['cost_per_person'] * $studentsCount;
        } else {
            $data['total_cost'] =
                (float) $data['cost_per_person'];
        }

        $contract->update($data);

        return response()->json(
            Contract::with([
                'organization',
                'person',
                'program',
                'group',
            ])->find($contract->id)
        );
    }

    /*
     * DOCX и PDF создаются через установленный Microsoft Word.
     * Composer, PHPWord, Dompdf и ZipArchive не нужны.
     */
    public function generate($id)
    {
        $contract = $this->getContractForDocument($id);

        $files = $this->generateOfficeFiles($contract);

        return response()->json([
            'message' => 'Документы сформированы',
            'contract' => $contract->fresh(),
            'docx_url' => "/api/contracts/{$contract->id}/docx",
            'pdf_url' => "/api/contracts/{$contract->id}/pdf",
            'document_path' => $files['docx_relative'],
        ]);
    }

    public function docx($id)
    {
        $contract = $this->getContractForDocument($id);

        $files = $this->generateOfficeFiles($contract);

        return response()->download(
            $files['docx_absolute'],
            $this->safeFileName(
                $contract->contract_number . '_Договор.docx'
            ),
            [
                'Content-Type' =>
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ]
        );
    }

    public function pdf($id)
    {
        $contract = $this->getContractForDocument($id);

        $files = $this->generateOfficeFiles($contract);

        return response()->download(
            $files['pdf_absolute'],
            $this->safeFileName(
                $contract->contract_number . '_Договор.pdf'
            ),
            [
                'Content-Type' => 'application/pdf',
            ]
        );
    }

    private function getContractForDocument($id)
    {
        return Contract::with([
            'organization',
            'person',
            'program',
            'group.enrollments.person.organization',
        ])->findOrFail($id);
    }

    /*
     * Создаёт HTML и передаёт его Microsoft Word.
     * Word сохраняет его в настоящий DOCX и PDF.
     */
    private function generateOfficeFiles(Contract $contract): array
    {
        $publicDirectory = 'contracts';

        Storage::disk('public')->makeDirectory(
            $publicDirectory
        );

        $safeNumber = $this->safeFileName(
            $contract->contract_number
        );

        $docxRelative =
            $publicDirectory .
            '/' .
            $safeNumber .
            '.docx';

        $pdfRelative =
            $publicDirectory .
            '/' .
            $safeNumber .
            '.pdf';

        $docxAbsolute =
            Storage::disk('public')->path(
                $docxRelative
            );

        $pdfAbsolute =
            Storage::disk('public')->path(
                $pdfRelative
            );

        $tempDirectory =
            storage_path(
                'app' .
                DIRECTORY_SEPARATOR .
                'contract_temp'
            );

        File::ensureDirectoryExists(
            $tempDirectory
        );

        $htmlPath =
            $tempDirectory .
            DIRECTORY_SEPARATOR .
            'contract_' .
            $contract->id .
            '_' .
            uniqid() .
            '.html';

        File::put(
            $htmlPath,
            $this->buildContractHtml($contract)
        );

        $this->convertWithMicrosoftWord(
            $htmlPath,
            $docxAbsolute,
            $pdfAbsolute
        );

        File::delete($htmlPath);

        $contract->update([
            'document_path' => $docxRelative,
        ]);

        return [
            'docx_relative' => $docxRelative,
            'pdf_relative' => $pdfRelative,
            'docx_absolute' => $docxAbsolute,
            'pdf_absolute' => $pdfAbsolute,
        ];
    }

    private function convertWithMicrosoftWord(
        string $htmlPath,
        string $docxPath,
        string $pdfPath
    ): void {
        if (!function_exists('shell_exec')) {
            abort(
                500,
                'PHP запрещает запуск внешних программ (shell_exec).'
            );
        }

        /*
         * PowerShell-команда запускается через Base64,
         * чтобы русские пути Windows не ломались.
         */
        $html = str_replace(
            "'",
            "''",
            $htmlPath
        );

        $docx = str_replace(
            "'",
            "''",
            $docxPath
        );

        $pdf = str_replace(
            "'",
            "''",
            $pdfPath
        );

        $script = <<<POWERSHELL
\$ErrorActionPreference = 'Stop'

\$htmlPath = '$html'
\$docxPath = '$docx'
\$pdfPath = '$pdf'

\$word = New-Object -ComObject Word.Application
\$word.Visible = \$false
\$word.DisplayAlerts = 0

try {
    \$document = \$word.Documents.Open(\$htmlPath)

    # 12 = wdFormatXMLDocument (.docx)
    \$document.SaveAs2(\$docxPath, 12)

    # 17 = wdExportFormatPDF
    \$document.ExportAsFixedFormat(
        \$pdfPath,
        17
    )

    \$document.Close(\$false)
}
finally {
    \$word.Quit()
}

if (-not (Test-Path -LiteralPath \$docxPath)) {
    throw 'Microsoft Word не создал DOCX-файл.'
}

if (-not (Test-Path -LiteralPath \$pdfPath)) {
    throw 'Microsoft Word не создал PDF-файл.'
}
POWERSHELL;

        $encoded = base64_encode(
            iconv(
                'UTF-8',
                'UTF-16LE',
                $script
            )
        );

        $command =
            'powershell.exe ' .
            '-NoProfile ' .
            '-NonInteractive ' .
            '-ExecutionPolicy Bypass ' .
            '-EncodedCommand ' .
            escapeshellarg($encoded) .
            ' 2>&1';

        $output = shell_exec($command);

        if (
            !is_file($docxPath) ||
            filesize($docxPath) < 1000
        ) {
            abort(
                500,
                'Не удалось создать DOCX через Microsoft Word. ' .
                ($output ?: 'Проверь, установлен ли Microsoft Word.')
            );
        }

        if (
            !is_file($pdfPath) ||
            filesize($pdfPath) < 1000
        ) {
            abort(
                500,
                'DOCX создан, но PDF создать не удалось. ' .
                ($output ?: 'Проверь Microsoft Word.')
            );
        }
    }

    private function buildContractHtml(Contract $contract): string
    {
        $students = $contract->group?->enrollments ?? collect();

        $studentsRows = '';

        foreach ($students->values() as $index => $enrollment) {
            $person = $enrollment->person;

            $fio = collect([
                $person?->last_name,
                $person?->first_name,
                $person?->middle_name,
            ])
                ->filter()
                ->join(' ');

            $studentsRows .=
                '<tr>' .
                '<td>' . ($index + 1) . '</td>' .
                '<td>' . $this->htmlEscape($fio ?: '-') . '</td>' .
                '<td>' . $this->htmlEscape(
                    $person?->proffesion ?: '-'
                ) . '</td>' .
                '</tr>';
        }

        if ($studentsRows === '') {
            $studentsRows =
                '<tr>' .
                '<td colspan="3">Обучающиеся отсутствуют.</td>' .
                '</tr>';
        }

        return '<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Договор ' .
            $this->htmlEscape($contract->contract_number) .
            '</title>

<style>
    body {
        font-family: Arial, sans-serif;
        color: #111827;
        font-size: 12pt;
        line-height: 1.45;
        margin: 35px 45px;
    }

    h1 {
        text-align: center;
        font-size: 20pt;
        margin: 0 0 8px;
    }

    h2 {
        font-size: 14pt;
        margin-top: 22px;
        margin-bottom: 8px;
    }

    .number {
        text-align: center;
        font-size: 14pt;
        font-weight: bold;
        margin-bottom: 22px;
    }

    .date {
        text-align: right;
        margin-bottom: 25px;
    }

    .line {
        margin: 5px 0;
    }

    .label {
        font-weight: bold;
    }

    .total {
        font-weight: bold;
        font-size: 13pt;
        margin-top: 12px;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 10px;
    }

    th,
    td {
        border: 1px solid #999;
        padding: 7px;
        text-align: left;
    }

    th {
        font-weight: bold;
    }

    .signatures {
        margin-top: 65px;
    }
</style>

</head>

<body>

<h1>ДОГОВОР НА ОБУЧЕНИЕ</h1>

<div class="number">
    № ' .
            $this->htmlEscape($contract->contract_number) .
            '
</div>

<div class="date">
    Дата формирования:
    ' .
            $this->formatDate($contract->contract_date) .
            '
</div>

<h2>1. ЗАКАЗЧИК</h2>

<div class="line">
    <span class="label">Наименование:</span>
    ' .
            $this->htmlEscape(
                $contract->customer_name ?: '-'
            ) .
            '
</div>

<div class="line">
    <span class="label">ИНН:</span>
    ' .
            $this->htmlEscape(
                $contract->customer_inn ?: '-'
            ) .
            '
</div>

<div class="line">
    <span class="label">КПП:</span>
    ' .
            $this->htmlEscape(
                $contract->customer_kpp ?: '-'
            ) .
            '
</div>

<div class="line">
    <span class="label">ОГРН:</span>
    ' .
            $this->htmlEscape(
                $contract->customer_ogrn ?: '-'
            ) .
            '
</div>

<div class="line">
    <span class="label">Адрес:</span>
    ' .
            $this->htmlEscape(
                $contract->customer_address ?: '-'
            ) .
            '
</div>

<h2>2. ОБУЧЕНИЕ</h2>

<div class="line">
    <span class="label">Программа:</span>
    ' .
            $this->htmlEscape(
                $contract->program?->program_name ?: '-'
            ) .
            '
</div>

<div class="line">
    <span class="label">Группа:</span>
    ' .
            $this->htmlEscape(
                $contract->group?->group_name ?: '-'
            ) .
            '
</div>

<div class="line">
    <span class="label">
        Стоимость одного обучающегося:
    </span>
    ' .
            $this->money($contract->cost_per_person) .
            '
</div>

<div class="line">
    <span class="label">
        Количество обучающихся:
    </span>
    ' .
            $students->count() .
            '
</div>

<div class="total">
    Общая стоимость:
    ' .
            $this->money($contract->total_cost) .
            '
</div>

<h2>3. ОБУЧАЮЩИЕСЯ</h2>

<table>
    <thead>
        <tr>
            <th style="width: 7%;">№</th>
            <th style="width: 53%;">ФИО</th>
            <th style="width: 40%;">Должность</th>
        </tr>
    </thead>

    <tbody>
        ' .
            $studentsRows .
            '
    </tbody>
</table>

<h2>4. ПРИМЕЧАНИЕ</h2>

<div>
    ' .
            $this->htmlEscape(
                $contract->note ?: 'Примечание отсутствует.'
            ) .
            '
</div>

<div class="signatures">
    Заказчик: ______________________________
    <br><br><br>
    Исполнитель: ____________________________
</div>

</body>
</html>';
    }

    public function organizations()
    {
        return response()->json(
            Organization::orderBy('full_name')
                ->get([
                    'id',
                    'full_name',
                    'short_name',
                    'inn',
                    'kpp',
                    'ogrn',
                    'legal_address',
                ])
        );
    }

    public function people()
    {
        return response()->json(
            Person::where('status', 'Активен')
                ->orderBy('last_name')
                ->get([
                    'id',
                    'last_name',
                    'first_name',
                    'middle_name',
                ])
        );
    }

    public function programs()
    {
        return response()->json(
            Program::where('status', 'Активна')
                ->orderBy('program_name')
                ->get([
                    'id',
                    'program_name',
                    'price',
                ])
        );
    }

    public function groups()
    {
        return response()->json(
            Group::with('program')
                ->orderBy('start_date', 'desc')
                ->get([
                    'id',
                    'group_name',
                    'program_id',
                    'start_date',
                    'end_date',
                ])
        );
    }

    private function formatDate($date): string
    {
        if (!$date) {
            return '-';
        }

        return date('d.m.Y', strtotime($date));
    }

    private function money($value): string
    {
        return number_format(
            (float) $value,
            2,
            ',',
            ' '
        ) . ' руб.';
    }

    private function safeFileName(string $name): string
    {
        return preg_replace(
            '/[^\p{L}\p{N}\._-]+/u',
            '_',
            $name
        );
    }

    private function htmlEscape(string $value): string
    {
        return htmlspecialchars(
            $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }
}
