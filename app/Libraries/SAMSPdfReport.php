<?php
/**
 * SAMS PDF Generator
 * Lightweight PDF generation using TCPDF-compatible approach
 * Institutional branding for Nursing and Midwifery Training College, Dadiesoaba
 */

class SAMSPdfReport {
    private $title;
    private $orientation;
    private $pageSize;
    private $institutionName = 'Nursing and Midwifery Training College, Dadiesoaba';
    private $motto = 'Premiering Excellence with Knowledge & Care';
    private $location = 'Dadiesoaba, Ahafo Region';
    private $logoPath = '/assets/images/logo.png';
    
    public function __construct($title = 'SAMS Report', $orientation = 'P', $pageSize = 'A4') {
        $this->title = $title;
        $this->orientation = $orientation; // P=Portrait, L=Landscape
        $this->pageSize = $pageSize;
    }
    
    /**
     * Generate PDF using HTML to PDF conversion
     * This is a lightweight approach using DomPDF or similar
     */
    public function generateFromHTML($htmlContent, $filename = 'report.pdf') {
        // Create full HTML document with styling
        $html = $this->buildHTMLDocument($htmlContent);
        
        // Set headers for PDF download
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Pragma: public');
        
        // For now, we'll use wkhtmltopdf or similar approach
        // This requires either wkhtmltopdf installed or DomPDF library
        
        // Alternative: Generate using built-in approach
        $this->generatePDFFromHTML($html);
    }
    
    /**
     * Build complete HTML document with institutional branding
     */
    private function buildHTMLDocument($content) {
        $date = date('F d, Y \\at H:i');
        
        $html = '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . htmlspecialchars($this->title) . '</title>
    <style>
        @page {
            margin: 15mm;
            size: ' . $this->pageSize . ' ' . ($this->orientation === 'L' ? 'landscape' : 'portrait') . ';
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 10pt;
            line-height: 1.4;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 3px solid #0EA5E9;
        }
        .logo {
            width: 80px;
            height: 80px;
            margin: 0 auto 10px;
            display: block;
        }
        .institution-name {
            font-size: 16pt;
            font-weight: bold;
            color: #2d5016;
            margin-bottom: 3px;
            text-transform: uppercase;
        }
        .motto {
            font-size: 9pt;
            color: #666;
            font-style: italic;
            margin-bottom: 2px;
        }
        .location {
            font-size: 8pt;
            color: #888;
        }
        .report-title {
            font-size: 14pt;
            font-weight: bold;
            color: #0EA5E9;
            text-align: center;
            margin: 20px 0 10px;
            text-transform: uppercase;
        }
        .metadata {
            background: #f8f9fa;
            padding: 10px;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            margin-bottom: 15px;
            font-size: 9pt;
        }
        .metadata p { margin: 3px 0; }
        .metadata strong { color: #333; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
            font-size: 9pt;
        }
        table thead {
            background: #0EA5E9;
            color: white;
        }
        table th {
            padding: 8px 6px;
            text-align: left;
            font-weight: 600;
            border: 1px solid #0284C7;
        }
        table td {
            padding: 6px;
            border: 1px solid #e2e8f0;
        }
        table tbody tr:nth-child(even) {
            background: #f8fafc;
        }
        table tbody tr:hover {
            background: #e0f2fe;
        }
        .footer {
            position: fixed;
            bottom: 10mm;
            left: 15mm;
            right: 15mm;
            text-align: center;
            font-size: 8pt;
            color: #888;
            border-top: 1px solid #ddd;
            padding-top: 5px;
        }
        .page-number:after {
            content: counter(page);
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 3px;
            font-size: 8pt;
            font-weight: 600;
        }
        .badge-success { background: #10B981; color: white; }
        .badge-warning { background: #F59E0B; color: white; }
        .badge-danger { background: #EF4444; color: white; }
        .badge-info { background: #0EA5E9; color: white; }
        .summary-box {
            background: #e0f2fe;
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
        }
        .summary-box h4 {
            color: #0284C7;
            margin-bottom: 5px;
        }
    </style>
</head>
<body>
    <div class="header">
        ' . $this->getLogoHTML() . '
        <div class="institution-name">' . $this->institutionName . '</div>
        <div class="motto">' . $this->motto . '</div>
        <div class="location">' . $this->location . '</div>
    </div>
    
    <div class="report-title">' . htmlspecialchars($this->title) . '</div>
    
    <div class="metadata">
        <p><strong>Generated:</strong> ' . $date . '</p>
        <p><strong>Generated By:</strong> Student Attendance Management System (SAMS)</p>
    </div>
    
    ' . $content . '
    
    <div class="footer">
        <p>© ' . date('Y') . ' ' . $this->institutionName . ' | Page <span class="page-number"></span></p>
        <p style="font-size: 7pt; color: #aaa;">This is a computer-generated document. No signature is required.</p>
    </div>
</body>
</html>';
        
        return $html;
    }
    
    /**
     * Generate PDF using wkhtmltopdf or DomPDF
     * Falls back to HTML output if libraries not available
     */
    private function generatePDFFromHTML($html) {
        // Check if DomPDF is available (composer require dompdf/dompdf)
        $autoloadPath = __DIR__ . '/../../vendor/autoload.php';
        if (file_exists($autoloadPath)) {
            require_once $autoloadPath;
            
            // Use dynamic class loading to avoid linter warnings when library is not installed
            $dompdfClass = '\\Dompdf\\Dompdf';
            if (class_exists($dompdfClass)) {
                $dompdf = new $dompdfClass(['enable_remote' => false]);
                $dompdf->loadHtml($html);
                $dompdf->setPaper($this->pageSize, strtolower($this->orientation === 'L' ? 'landscape' : 'portrait'));
                $dompdf->render();
                echo $dompdf->output();
                return;
            }
        }
        
        // Check if wkhtmltopdf is available
        if ($this->isWkhtmltopdfAvailable()) {
            $this->generateWithWkhtmltopdf($html);
            return;
        }
        
        // Fallback: Output HTML with print stylesheet (browser can save as PDF)
        echo $html;
        echo '<script>window.print();</script>';
    }
    
    /**
     * Check if wkhtmltopdf is installed
     */
    private function isWkhtmltopdfAvailable() {
        $output = [];
        $returnVar = 0;
        exec('wkhtmltopdf --version 2>&1', $output, $returnVar);
        return $returnVar === 0;
    }
    
    /**
     * Generate PDF using wkhtmltopdf command
     */
    private function generateWithWkhtmltopdf($html) {
        $tmpHtml = tempnam(sys_get_temp_dir(), 'sams_pdf_') . '.html';
        $tmpPdf = tempnam(sys_get_temp_dir(), 'sams_pdf_') . '.pdf';
        
        file_put_contents($tmpHtml, $html);
        
        $orientation = $this->orientation === 'L' ? '--orientation Landscape' : '--orientation Portrait';
        $command = "wkhtmltopdf $orientation --page-size {$this->pageSize} --enable-local-file-access \"$tmpHtml\" \"$tmpPdf\" 2>&1";
        
        exec($command, $output, $returnVar);
        
        if ($returnVar === 0 && file_exists($tmpPdf)) {
            echo file_get_contents($tmpPdf);
            unlink($tmpPdf);
        } else {
            // Fallback to HTML
            echo $html;
        }
        
        unlink($tmpHtml);
    }
    
    /**
     * Get logo HTML for PDF header
     */
    private function getLogoHTML() {
        // Get absolute path to logo
        $logoFullPath = __DIR__ . '/../../public' . $this->logoPath;
        
        // Check if logo file exists
        if (file_exists($logoFullPath)) {
            // Read and encode logo as base64 for embedding in PDF
            $imageData = base64_encode(file_get_contents($logoFullPath));
            $mimeType = 'image/png';
            
            // If using SVG, try to convert or use PNG
            if (pathinfo($logoFullPath, PATHINFO_EXTENSION) === 'svg') {
                // Use PNG version instead for better PDF compatibility
                $pngPath = str_replace('.svg', '.png', $logoFullPath);
                if (file_exists($pngPath)) {
                    $imageData = base64_encode(file_get_contents($pngPath));
                }
            }
            
            return '<img src="data:' . $mimeType . ';base64,' . $imageData . '" class="logo" alt="College Logo" />';
        }
        
        // Fallback: Return empty div if logo not found
        return '<div class="logo"></div>';
    }
    
    /**
     * Generate table HTML for reports
     */
    public static function generateTable($headers, $rows, $alignments = []) {
        $html = '<table>';
        
        // Headers
        $html .= '<thead><tr>';
        foreach ($headers as $index => $header) {
            $align = isset($alignments[$index]) ? ' class="text-' . $alignments[$index] . '"' : '';
            $html .= '<th' . $align . '>' . htmlspecialchars($header) . '</th>';
        }
        $html .= '</tr></thead>';
        
        // Body
        $html .= '<tbody>';
        foreach ($rows as $row) {
            $html .= '<tr>';
            foreach ($row as $index => $cell) {
                $align = isset($alignments[$index]) ? ' class="text-' . $alignments[$index] . '"' : '';
                $html .= '<td' . $align . '>' . $cell . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody>';
        
        $html .= '</table>';
        
        return $html;
    }
}
