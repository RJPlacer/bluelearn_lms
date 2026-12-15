<?php

function bl_printable_report(string $type): ?array {
    return match ($type) {
        'students' => [
            'headers' => ['User ID', 'Username', 'Email', 'First Name', 'Middle Name', 'Last Name', 'Contact No.', 'Date Created'],
            'query' => "SELECT id, username, email, fname, mname, lname, number, created_at FROM users WHERE role='student' ORDER BY id",
        ],
        'courses' => [
            'headers' => ['Course ID', 'Course Name', 'Description', 'Code', 'Date Created'],
            'query' => 'SELECT id, course_name, course_description, course_code, created_at FROM courses ORDER BY id',
        ],
        'tasks' => [
            'headers' => ['Task ID', 'Task Name', 'Deadline', 'Grade'],
            'query' => 'SELECT id, task_name, task_deadline, grade FROM tasks ORDER BY id',
        ],
        default => null,
    };
}

function bl_printable_report_pdf(string $type, array $headers, iterable $rows): string {
    require_once dirname(__DIR__, 3).'/dependencies/autoload.php';
    $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
    $pdf->SetCreator('BlueLearn LMS');
    $pdf->SetTitle(ucfirst($type).' Report');
    $pdf->SetMargins(15, 10, 15);
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->SetAutoPageBreak(true, 10);
    $pdf->SetFont('helvetica', '', 9);
    $pdf->AddPage();

    $escape = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    // The template contains only local text and tables. No database value becomes markup or a resource URL.
    // Keep the equal-width columns of the original reports; the new engine
    // otherwise chooses column widths based on the longest cell.
    $width = sprintf('%.4F%%', 100 / max(1, count($headers)));
    $html = '<h1 style="text-align:center">'.ucfirst($type).' Report</h1><table style="width:100%;table-layout:fixed" cellspacing="3" cellpadding="4"><thead><tr>';
    foreach ($headers as $header) {
        $html .= '<th width="'.$width.'">'.$escape($header).'</th>';
    }
    $html .= '</tr></thead><tbody>';
    foreach ($rows as $row) {
        $html .= '<tr>';
        foreach ($row as $value) {
            $html .= '<td width="'.$width.'">'.$escape($value).'</td>';
        }
        $html .= '</tr>';
    }
    $pdf->writeHTML($html.'</tbody></table>', true, false, true, false, '');
    return $pdf->Output($type.'_report.pdf', 'S');
}
