<?php

namespace App\Services;

use Shuchkin\SimpleXLSXGen;

final class MissionExport
{
    public static function download(array $board, string $type)
    {
        abort_unless(in_array($type, ['docx', 'xlsx']), 404);
        $month = $board['month'];
        $rows = [['BÁO CÁO NHIỆM VỤ THÁNG '.$month, $board['closed'] ? 'Đã chốt' : 'Chưa chốt'],
            ['Nhiệm vụ', 'Đơn vị', 'Sản phẩm', 'Chỉ tiêu', 'Nguồn', 'ĐVT', 'Loại', 'Tháng trước', 'Kỳ này', 'Kết quả', 'Giải trình']];
        foreach ($board['metrics'] as $metric) {
            $row = $board['approved']->get($metric->id);
            if (! $row) {
                continue;
            }
            $job = $board['missions'][$metric->mission_id];
            $d = $row->data;
            $prior = $board['previous']->get($metric->id);
            $rows[] = [$job->title, $job->unit, $job->product, $metric->name, $metric->source, $metric->measure,
                ['confirmed' => 'Đã xác nhận', 'preliminary' => 'Sơ bộ', 'missing' => 'Chưa có số liệu'][$d['quality']],
                $prior ? MissionBoard::value($prior->data) : '—', MissionBoard::value($d), $d['result'], $d['reason'] ?? ''];
        }
        if ($type === 'xlsx') {
            $content = (string) SimpleXLSXGen::fromArray(array_map(fn ($row) => array_map(fn ($v) => "\0".$v, $row), $rows));
            $mime = 'spreadsheetml.sheet';
        } else {
            $content = self::word($rows);
            $mime = 'wordprocessingml.document';
        }

        return response($content, 200, ['Content-Type' => "application/vnd.openxmlformats-officedocument.$mime", 'Content-Disposition' => "attachment; filename=bao-cao-$month.$type"]);
    }

    public static function committee(array $rows, string $month, string $type)
    {
        if ($type === 'xlsx') {
            $content = (string) SimpleXLSXGen::fromArray(array_map(fn ($row) => array_map(fn ($v) => is_numeric($v) && ! is_string($v) ? $v : "\0".$v, $row), $rows));
            $mime = 'spreadsheetml.sheet';
        } else {
            $content = self::word($rows, true);
            $mime = 'wordprocessingml.document';
        }

        return response($content, 200, ['Content-Type' => "application/vnd.openxmlformats-officedocument.$mime", 'Content-Disposition' => "attachment; filename=bao-cao-ban-chi-dao-$month.$type"]);
    }

    private static function word(array $rows, bool $committee = false): string
    {
        $path = sys_get_temp_dir().'/'.bin2hex(random_bytes(16)).'.zip';
        try {
            $zip = new \PharData($path);
            $zip['[Content_Types].xml'] = '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>';
            $zip['_rels/.rels'] = '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>';
            $xml = '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>';
            $paragraph = function ($text, $bold = false) {
                $style = $bold ? '<w:b/><w:color w:val="214879"/><w:sz w:val="28"/>' : '';

                return '<w:p><w:r><w:rPr>'.$style.'</w:rPr><w:t>'.htmlspecialchars($text, ENT_XML1 | ENT_DISALLOWED, 'UTF-8').'</w:t></w:r></w:p>';
            };
            $xml .= $paragraph(implode(' · ', array_shift($rows)), true);
            if ($committee) {
                foreach ($rows as $row) {
                    if (count($row) === 1 || preg_match('/^[1-8]\. /', $row[0])) {
                        $xml .= $paragraph($row[0], true);
                        if (isset($row[1])) {
                            $xml .= $paragraph($row[1]);
                        }

                        continue;
                    }
                    $xml .= '<w:tbl><w:tblPr><w:tblW w:w="5000" w:type="pct"/></w:tblPr><w:tblGrid>'.str_repeat('<w:gridCol w:w="'.intdiv(9000, count($row)).'"/>', count($row)).'</w:tblGrid><w:tr>';
                    foreach ($row as $cell) {
                        $xml .= '<w:tc>'.$paragraph((string) $cell).'</w:tc>';
                    }
                    $xml .= '</w:tr></w:tbl>';
                }
                $rows = [];
            }
            $labels = array_shift($rows);
            foreach ($rows as $i => $row) {
                $xml .= $paragraph(($i + 1).'. '.$row[3].' · '.$row[8].' '.$row[5], true);
                foreach ([0, 1, 2, 4, 6, 7, 9, 10] as $key) {
                    if ($row[$key] !== '') {
                        $xml .= $paragraph($labels[$key].' — '.$row[$key]);
                    }
                }
            }
            $zip['word/document.xml'] = $xml.'</w:body></w:document>';
            unset($zip);

            return file_get_contents($path);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}
