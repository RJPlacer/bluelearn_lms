<?php
require_once __DIR__.'/admin_security.php';
bl_auth_session(); require __DIR__.'/connection.php'; $admin=bl_admin_guard($conn); bl_admin_post();
$reportToPrint=bl_auth_post('report_to_print');
if(!in_array($reportToPrint,['students','courses','tasks'],true))bl_admin_abort(400,'Invalid report.');
bl_admin_log((int)$admin['id'],'report_'.$reportToPrint);
require_once dirname(__DIR__,2).'/TCPDF/tcpdf.php';

// Fetch the report type from the POST request


// Create a new PDF instance
$pdf = new TCPDF('P', PDF_UNIT, 'A4', true, 'UTF-8', false);

$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Reniel Placer');
$pdf->SetTitle('Report: ' . ucfirst($reportToPrint));
$pdf->SetHeaderData('', '', PDF_HEADER_TITLE, PDF_HEADER_STRING);
$pdf->SetHeaderFont(Array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
$pdf->SetFooterFont(Array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));
$pdf->SetDefaultMonospacedFont('Helvetica');
$pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
$pdf->SetMargins(PDF_MARGIN_LEFT, '10', PDF_MARGIN_RIGHT);
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);
$pdf->SetAutoPageBreak(true, 10);
$pdf->SetFont('Helvetica', '', 9);
$pdf->AddPage();

// Add a title to the report
$titleHTML = '
<div style="text-align: center; font-size: 16px; font-weight: bold;">
    ' . ucfirst($reportToPrint) . ' Report
</div>
<div style="border-bottom: 2px solid #000; width: 100%; margin: 5px 0; padding: 5px;"></div>';
$pdf->writeHTML($titleHTML, true, false, true, false, '');

// Initialize the HTML content
$html = '<table cellspacing="3" cellpadding="4" style="margin-top: 20px; padding: 5px;">
            <thead>';

// Determine which report to generate


if ($reportToPrint === 'students') {
    $html .= '<tr>
                <th>User ID</th>
                <th>Username</th>
                <th>Email</th>
                <th>First Name</th>
                <th>Middle Name</th>
                <th>Last Name</th>
                <th>Contact No.</th>
                <th>Date Created</th>
              </tr>
            </thead><tbody>';

    $result = mysqli_query($conn, "SELECT id,username,email,fname,mname,lname,number,created_at FROM users WHERE role = 'student'");
    while ($row = mysqli_fetch_array($result)) {
        $html .= '<tr>
                    <td>' . bl_admin_e($row['id']) . '</td>
                    <td>' . bl_admin_e($row['username']) . '</td>
                    <td>' . bl_admin_e($row['email']) . '</td>
                    <td>' . bl_admin_e($row['fname']) . '</td>
                    <td>' . bl_admin_e($row['mname']) . '</td>
                    <td>' . bl_admin_e($row['lname']) . '</td>
                    <td>' . bl_admin_e($row['number']) . '</td>
                    <td>' . bl_admin_e($row['created_at']) . '</td>
                  </tr>';
    }
} elseif ($reportToPrint === 'courses') {
    $html .= '<tr>
                <th>Course ID</th>
                <th>Course Name</th>
                <th>Description</th>
                <th>Code</th>
                <th>Date Created</th>
              </tr>
            </thead><tbody>';

    $result = mysqli_query($conn, "SELECT id, course_name, course_description, course_code, created_at FROM courses");
    while ($row = mysqli_fetch_array($result)) {
        $html .= '<tr>
                    <td>' . bl_admin_e($row['id']) . '</td>
                    <td>' . bl_admin_e($row['course_name']) . '</td>
                    <td>' . bl_admin_e($row['course_description']) . '</td>
                    <td>' . bl_admin_e($row['course_code']) . '</td>
                    <td>' . bl_admin_e($row['created_at']) . '</td>
                  </tr>';
    }
} elseif ($reportToPrint === 'tasks') {
    $html .= '<tr>
                <th>Task ID</th>
                <th>Task Name</th>
                <th>Deadline</th>
                <th>Grade</th>
              </tr>
            </thead><tbody>';

    $result = mysqli_query($conn, "SELECT id, task_name, task_deadline, grade FROM tasks");
    while ($row = mysqli_fetch_array($result)) {
        $html .= '<tr>
                    <td>' . bl_admin_e($row['id']) . '</td>
                    <td>' . bl_admin_e($row['task_name']) . '</td>
                    <td>' . bl_admin_e($row['task_deadline']) . '</td>
                    <td>' . bl_admin_e($row['grade']) . '</td>
                  </tr>';
    }
} else {
    $html .= '<tr><td colspan="8">No report selected or invalid report type.</td></tr>';
}

$html .= '</tbody></table>';
$pdf->writeHTML($html, true, false, true, false, '');
$pdf->Output($reportToPrint . '_report.pdf', 'I');
?>
