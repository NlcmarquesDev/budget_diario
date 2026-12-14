<?php
declare(strict_types=1);

/** Meses a exportar conforme o período escolhido. */
function export_months(string $periodo): array
{
    $now = current_month();
    $from = match ($periodo) {
        'mes' => $now,
        'ano' => date('Y') . '-01',
        default => first_month(),
    };
    if ($from > $now) {
        $from = $now;
    }
    $months = [];
    for ($m = $from; $m <= $now; $m = add_months($m, 1)) {
        $months[] = $m;
    }
    return $months;
}

/** Linhas "dia a dia" (só dias registados), valores em euros. */
function export_rows(string $periodo): array
{
    $rows = [];
    foreach (export_months($periodo) as $ym) {
        $md = month_data($ym);
        foreach ($md['rows'] as $r) {
            if ($r['spent'] === null) {
                continue;
            }
            $rows[] = [
                $r['date'],
                dia_semana($r['date']),
                $r['spent'] / 100,
                $md['budget'] === null ? null : $md['budget'] / 100,
                $r['diff'] === null ? null : $r['diff'] / 100,
                $r['cum_spent'] / 100,
                $r['cum_saldo'] === null ? null : $r['cum_saldo'] / 100,
            ];
        }
    }
    return $rows;
}

const EXPORT_HEADER = ['Data', 'Dia', 'Gasto (€)', 'Budget (€)', 'Diferença (€)', 'Gasto acumulado do mês (€)', 'Saldo acumulado do mês (€)'];

function export_csv(string $periodo): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="budget-diario-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM: o Excel abre os acentos corretamente
    fputcsv($out, EXPORT_HEADER, ';', '"', '');
    foreach (export_rows($periodo) as $r) {
        foreach ($r as $i => $v) {
            if (is_float($v) || (is_int($v) && $i >= 2)) {
                $r[$i] = number_format($v, 2, ',', '');
            }
        }
        fputcsv($out, $r, ';', '"', '');
    }
    fclose($out);
    exit;
}

/** Ficheiro .xlsx mínimo, feito à mão (só precisa da extensão zip do PHP). */
function export_xlsx(string $periodo): never
{
    $esc = fn($s) => htmlspecialchars((string) $s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $col = fn(int $i) => chr(65 + $i);

    $rowsXml = '';
    $all = array_merge([EXPORT_HEADER], export_rows($periodo));
    foreach ($all as $ri => $row) {
        $n = $ri + 1;
        $rowsXml .= '<row r="' . $n . '">';
        foreach ($row as $ci => $v) {
            $ref = $col($ci) . $n;
            if ($v === null) {
                continue;
            }
            if (is_float($v) || is_int($v)) {
                $rowsXml .= '<c r="' . $ref . '" s="1"><v>' . $v . '</v></c>';
            } else {
                $style = $ri === 0 ? ' s="2"' : '';
                $rowsXml .= '<c r="' . $ref . '" t="inlineStr"' . $style . '><is><t>' . $esc($v) . '</t></is></c>';
            }
        }
        $rowsXml .= '</row>';
    }

    $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
        . '<cols><col min="1" max="1" width="12" customWidth="1"/><col min="2" max="2" width="7" customWidth="1"/>'
        . '<col min="3" max="7" width="16" customWidth="1"/></cols>'
        . '<sheetData>' . $rowsXml . '</sheetData></worksheet>';

    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
        . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
        . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="4" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
        . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs>'
        . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
        . '</styleSheet>';

    $files = [
        '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>',
        '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>',
        'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Dias" sheetId="1" r:id="rId1"/></sheets></workbook>',
        'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>',
        'xl/worksheets/sheet1.xml' => $sheet,
        'xl/styles.xml' => $styles,
    ];

    $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
    $zip = new ZipArchive();
    $zip->open($tmp, ZipArchive::OVERWRITE);
    foreach ($files as $name => $xml) {
        $zip->addFromString($name, $xml);
    }
    $zip->close();

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="budget-diario-' . date('Y-m-d') . '.xlsx"');
    header('Content-Length: ' . filesize($tmp));
    readfile($tmp);
    unlink($tmp);
    exit;
}

/** Cópia completa da base de dados (serve para backup e para restaurar). */
function export_sqlite(): never
{
    $tmp = tempnam(sys_get_temp_dir(), 'bd');
    unlink($tmp);
    db()->exec('VACUUM INTO ' . db()->quote($tmp));
    header('Content-Type: application/vnd.sqlite3');
    header('Content-Disposition: attachment; filename="budget-diario-' . date('Y-m-d') . '.sqlite"');
    header('Content-Length: ' . filesize($tmp));
    readfile($tmp);
    unlink($tmp);
    exit;
}
