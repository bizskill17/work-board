<?php
/** Minimal OOXML workbook writer for Math Area downloads (no external dependencies). */
function bb_math_excel_workbook($sheets) {
    $xml = static function ($value) {
        $value = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string)$value);
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    };
    $files = [];
    $workbook = $rels = $types = '';
    $used = [];
    foreach ($sheets as $index => $sheet) {
        $id = $index + 1;
        $name = trim(str_replace(['[',']',':','*','?','/','\\'], ' ', $sheet['name']), " '\t\r\n");
        $name = preg_replace('/[\x00-\x1F]/u', '', $name) ?: 'Math Area';
        $chars = preg_split('//u', $name, -1, PREG_SPLIT_NO_EMPTY);
        $base = rtrim(implode('', array_slice($chars, 0, 31)), "'");
        if (strcasecmp($base, 'History') === 0) $base = 'History Area';
        $name = $base;
        $suffix = 1;
        while (isset($used[function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name)])) {
            $tail = ' ('.(++$suffix).')';
            $name = implode('', array_slice($chars, 0, 31-strlen($tail))).$tail;
        }
        $used[function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name)] = true;
        $workbook .= '<sheet name="'.$xml($name).'" sheetId="'.$id.'" r:id="rId'.$id.'"/>';
        $rels .= '<Relationship Id="rId'.$id.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$id.'.xml"/>';
        $types .= '<Override PartName="/xl/worksheets/sheet'.$id.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $rows = '';
        foreach ($sheet['rows'] as $r => $values) {
            $cells = '';
            foreach ($values as $c => $value) {
                $ref = chr(65+$c).($r+1);
                if (is_int($value) || is_float($value)) {
                    $cells .= '<c r="'.$ref.'" s="1"><v>'.(is_finite((float)$value) ? $value : 0).'</v></c>';
                } else {
                    // Explicit strings preserve phone numbers and prevent formula interpretation.
                    $cells .= '<c r="'.$ref.'" t="inlineStr"><is><t xml:space="preserve">'.$xml($value).'</t></is></c>';
                }
            }
            $rows .= '<row r="'.($r+1).'">'.$cells.'</row>';
        }
        $files['xl/worksheets/sheet'.$id.'.xml'] = '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><cols><col min="1" max="1" width="45" customWidth="1"/><col min="2" max="4" width="22" customWidth="1"/></cols><sheetData>'.$rows.'</sheetData></worksheet>';
    }
    $files['[Content_Types].xml'] = '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'.$types.'</Types>';
    $files['_rels/.rels'] = '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>';
    $files['xl/workbook.xml'] = '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>'.$workbook.'</sheets></workbook>';
    $files['xl/_rels/workbook.xml.rels'] = '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$rels.'<Relationship Id="styles" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
    $files['xl/styles.xml'] = '<?xml version="1.0"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="1"><font><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs><cellXfs count="2"><xf xfId="0"/><xf xfId="0" numFmtId="4" applyNumberFormat="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    // ZIP STORE records: supported even when the server has no ZipArchive extension.
    $zip = $directory = '';
    foreach ($files as $name => $data) {
        $size = strlen($data); $length = strlen($name); $crc = crc32($data); $offset = strlen($zip);
        $zip .= pack('VvvvvvVVVvv', 0x04034b50, 20, 0, 0, 0, 33, $crc, $size, $size, $length, 0).$name.$data;
        $directory .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, 0, 0, 33, $crc, $size, $size, $length, 0, 0, 0, 0, 0, $offset).$name;
    }
    return $zip.$directory.pack('VvvvvVVv', 0x06054b50, 0, 0, count($files), count($files), strlen($directory), strlen($zip), 0);
}
