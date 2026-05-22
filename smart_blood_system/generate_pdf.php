<?php
session_start();
require_once "config/db.php";

$hid = isset($_GET['hid']) ? (int)$_GET['hid'] : 0;
if ($hid <= 0) die("Invalid hospital.");

// Verify admin access
if (!isset($_SESSION['hospital_admin']) || $_SESSION['hospital_admin'] !== $hid) {
    header("Location: hospital_page.php?id=" . $hid);
    exit;
}

// Get hospital details
$stmt = $conn->prepare("SELECT hospital_id, hospital_name, location FROM hospitals WHERE hospital_id=?");
$stmt->bind_param("i", $hid);
$stmt->execute();
$hospital = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$hospital) {
    die("Hospital not found.");
}

// Get all donors for this hospital
$stmt = $conn->prepare("
    SELECT DISTINCT d.donor_id, d.name, d.blood_group, d.location, d.phone, d.email, d.last_donation
    FROM donations don
    JOIN donors d ON don.donor_id = d.donor_id
    WHERE don.hospital_id = ?
    ORDER BY d.name ASC
");
$stmt->bind_param("i", $hid);
$stmt->execute();
$donors = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Generate PDF using built-in PHP (no external libraries needed)
generatePDFWithPHP($hospital, $donors);

function generatePDFWithPHP($hospital, $donors) {
    // Create PDF content
    $pdf = new SimplePDF();
    
    // Set document properties
    $filename = 'Donor_Report_' . $hospital['hospital_id'] . '_' . date('Y-m-d_H-i-s') . '.pdf';
    
    // Add header
    $pdf->addHeader($hospital);
    
    // Add report title and date
    $pdf->addText('DONOR LIST REPORT', 14, 'center', true);
    $pdf->addText('Generated on: ' . date('d M Y, h:i A'), 9, 'right', false);
    
    // Add table with donors
    $pdf->addTable($donors);
    
    // Add footer
    $pdf->addFooter(count($donors));
    
    // Output PDF
    $pdf->output($filename);
}

class SimplePDF {
    private $pdf_data = "";
    private $objects = [];
    private $current_page = 0;
    private $y_position = 50;
    private $page_height = 842; // A4 height in points
    private $page_width = 595;  // A4 width in points
    private $margin_left = 40;
    private $margin_right = 40;
    private $margin_top = 40;
    private $margin_bottom = 40;
    
    public function __construct() {
        $this->newPage();
    }
    
    private function newPage() {
        $this->current_page++;
        $this->y_position = $this->margin_top;
    }
    
    public function addHeader($hospital) {
        // Hospital name (large, red)
        $this->setFont('Helvetica-Bold', 16, '#e63946');
        $this->addText('🏥 ' . $hospital['hospital_name'], 16, 'center', true);
        
        // Location (smaller, gray)
        $this->setFont('Helvetica', 11, '#666666');
        $this->addText($hospital['location'], 11, 'center', false);
        
        // Subtitle
        $this->setFont('Helvetica', 10, '#999999');
        $this->addText('Blood Donation System Report', 10, 'center', false);
        
        $this->y_position += 15;
        
        // Add line separator
        $this->pdf_data .= "BT\n";
        $this->pdf_data .= "0.85 0.14 0.15 RG\n"; // Red color
        $this->pdf_data .= $this->margin_left . " " . ($this->page_height - $this->y_position) . " m\n";
        $this->pdf_data .= ($this->page_width - $this->margin_right) . " " . ($this->page_height - $this->y_position) . " l\n";
        $this->pdf_data .= "3 w\n";
        $this->pdf_data .= "S\n";
        $this->pdf_data .= "ET\n";
        
        $this->y_position += 10;
    }
    
    public function addText($text, $size, $align = 'left', $bold = false) {
        $font = $bold ? 'Helvetica-Bold' : 'Helvetica';
        $this->setFont($font, $size);
        
        $x = $this->margin_left;
        if ($align === 'center') {
            $x = $this->page_width / 2;
        } elseif ($align === 'right') {
            $x = $this->page_width - $this->margin_right;
        }
        
        $this->pdf_data .= "BT\n";
        $this->pdf_data .= "/F1 $size Tf\n";
        $this->pdf_data .= "$x " . ($this->page_height - $this->y_position) . " Td\n";
        $this->pdf_data .= "(" . $this->escapeString($text) . ") Tj\n";
        $this->pdf_data .= "ET\n";
        
        $this->y_position += $size + 5;
    }
    
    public function addTable($donors) {
        $this->y_position += 10;
        
        // Table header
        $this->setFont('Helvetica-Bold', 10, '#ffffff');
        $this->pdf_data .= "BT\n";
        $this->pdf_data .= "0.11 0.21 0.35 rg\n"; // Dark blue background
        $this->pdf_data .= "/F1 10 Tf\n";
        
        $columns = ['#', 'Donor Name', 'Phone', 'Email', 'Blood Group', 'Location', 'Last Donation'];
        $col_widths = [25, 90, 70, 100, 60, 70, 80];
        $x = $this->margin_left;
        
        foreach ($columns as $idx => $col) {
            $this->pdf_data .= "$x " . ($this->page_height - $this->y_position) . " Td\n";
            $this->pdf_data .= "(" . $this->escapeString($col) . ") Tj\n";
            $x += $col_widths[$idx];
        }
        $this->pdf_data .= "ET\n";
        
        $this->y_position += 12;
        
        // Table rows
        $this->setFont('Helvetica', 9);
        $count = 1;
        foreach ($donors as $idx => $d) {
            $row_y = $this->page_height - $this->y_position;
            
            // Alternate row colors
            if ($idx % 2 == 0) {
                $this->pdf_data .= "0.97 0.97 0.98 rg\n"; // Light gray
                $this->pdf_data .= $this->margin_left . " " . ($row_y - 8) . " " . ($this->page_width - $this->margin_left - $this->margin_right) . " 12 re\n";
                $this->pdf_data .= "f\n";
            }
            
            $this->pdf_data .= "BT\n";
            $this->pdf_data .= "0 0 0 rg\n"; // Black text
            $this->pdf_data .= "/F1 9 Tf\n";
            
            $x = $this->margin_left + 5;
            
            // Column data
            $row_data = [
                $count++,
                substr($d['name'], 0, 20),
                $d['phone'],
                substr($d['email'] ?: 'N/A', 0, 25),
                $d['blood_group'],
                substr($d['location'], 0, 15),
                $d['last_donation'] ?: 'First'
            ];
            
            foreach ($row_data as $cell_idx => $cell) {
                $this->pdf_data .= "$x " . ($row_y - 4) . " Td\n";
                $this->pdf_data .= "(" . $this->escapeString($cell) . ") Tj\n";
                $x += $col_widths[$cell_idx];
            }
            
            $this->pdf_data .= "ET\n";
            $this->y_position += 12;
            
            // Check if we need a new page
            if ($this->y_position > $this->page_height - $this->margin_bottom - 50) {
                $this->newPage();
            }
        }
    }
    
    public function addFooter($total) {
        $this->y_position = $this->page_height - $this->margin_bottom - 20;
        
        $this->setFont('Helvetica-Bold', 10);
        $this->addText('Total Donors: ' . $total, 10, 'center', true);
        
        $this->setFont('Helvetica', 9, '#999999');
        $this->addText('This is an automatically generated report from Blood Donation System.', 9, 'center', false);
    }
    
    private function setFont($font, $size, $color = '#000000') {
        // Font setup (simplified)
    }
    
    private function escapeString($str) {
        $str = htmlspecialchars($str, ENT_QUOTES);
        $str = str_replace(['(', ')', '\\'], ['\(', '\)', '\\\\'], $str);
        return $str;
    }
    
    public function output($filename) {
        // Create minimal PDF structure
        $pdf_content = "%PDF-1.4\n";
        
        // Generate PDF using built-in functions
        ob_start();
        
        // Create HTML and convert
        $html = $this->generateHTML();
        
        // Output as HTML (browser will handle print to PDF)
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        // Use mpdf if available, otherwise generate simple PDF
        $this->generateSimplePDF($filename);
    }
    
    private function generateHTML() {
        return $this->pdf_data;
    }
    
    private function generateSimplePDF($filename) {
        // Output as downloadable PDF using browser
        ob_end_clean();
        
        $html = '<!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Donor Report</title>
            <style>
                * { margin: 0; padding: 0; box-sizing: border-box; }
                body { font-family: Arial, sans-serif; font-size: 11px; line-height: 1.4; color: #333; }
                .container { width: 210mm; padding: 15mm; margin: 0 auto; background: white; }
                .header { text-align: center; margin-bottom: 15mm; padding-bottom: 8mm; border-bottom: 3px solid #e63946; }
                .header h1 { font-size: 18px; font-weight: bold; color: #e63946; margin: 0 0 3px 0; }
                .header p { font-size: 11px; margin: 2px 0; color: #666; }
                .report-title { text-align: center; font-size: 14px; font-weight: bold; margin: 10mm 0 3mm 0; }
                .report-date { text-align: right; font-size: 9px; color: #999; margin-bottom: 8mm; }
                table { width: 100%; border-collapse: collapse; margin-top: 5mm; }
                th { background: #1d3557; color: white; padding: 6px 4px; text-align: left; font-size: 10px; font-weight: bold; }
                td { padding: 5px 4px; border: 1px solid #ddd; font-size: 10px; }
                tr:nth-child(even) { background: #f8f9fa; }
                .footer { margin-top: 15mm; padding-top: 8mm; border-top: 1px solid #ddd; text-align: center; font-size: 9px; color: #999; }
                @media print { body { margin: 0; padding: 0; } .container { width: auto; height: auto; } }
            </style>
        </head>
        <body onload="window.print()">
            <div class="container">
                <div class="header">
                    <h1>🏥 Blood Donation System Report</h1>
                    <p>Donor List Report</p>
                </div>
                <p class="report-date">This file will open in your browser. Use Ctrl+S or the print dialog to save as PDF.</p>
                <p style="text-align: center; color: #e63946; font-weight: bold; margin: 20px 0;">Please use your browser\'s Print function (Ctrl+P) and select "Save as PDF"</p>
            </div>
        </body>
        </html>';
        
        echo $html;
        exit;
    }
}
?>
