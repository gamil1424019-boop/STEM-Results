<?php
// STEM Results Portal - PHP Version
// Main application file (index.php)

error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: text/html; charset=utf-8');

class STEMResultsPortal {
    private $csv_data = null;
    private $csv_file = "results.csv";
    
    public function __construct() {
        $this->loadCSVData();
    }
    
    private function loadCSVData() {
        try {
            echo "Loading CSV file...\n";
            
            // Check if CSV file exists
            if (!file_exists($this->csv_file)) {
                echo "❌ results.csv not found - creating sample data\n";
                $this->createSampleData();
                return true;
            }
            
            // Try different encodings
            $encodings = ['UTF-8', 'ISO-8859-1', 'Windows-1256'];
            
            foreach ($encodings as $encoding) {
                try {
                    $content = file_get_contents($this->csv_file);
                    if ($encoding !== 'UTF-8') {
                        $content = mb_convert_encoding($content, 'UTF-8', $encoding);
                    }
                    
                    $lines = explode("\n", trim($content));
                    if (count($lines) > 0) {
                        $headers = str_getcsv(array_shift($lines));
                        $this->csv_data = [];
                        
                        foreach ($lines as $line) {
                            if (trim($line)) {
                                $row = str_getcsv($line);
                                $assoc_row = [];
                                for ($i = 0; $i < count($headers); $i++) {
                                    $assoc_row[trim($headers[$i])] = isset($row[$i]) ? trim($row[$i]) : '';
                                }
                                $this->csv_data[] = $assoc_row;
                            }
                        }
                        
                        echo "✅ CSV loaded with encoding: $encoding\n";
                        break;
                    }
                } catch (Exception $e) {
                    echo "Failed with $encoding: " . $e->getMessage() . "\n";
                    continue;
                }
            }
            
            if ($this->csv_data === null) {
                throw new Exception("Could not load CSV with any encoding");
            }
            
            echo "✅ CSV loaded successfully: " . count($this->csv_data) . " rows\n";
            return true;
            
        } catch (Exception $e) {
            echo "❌ Error loading CSV: " . $e->getMessage() . "\n";
            $this->csv_data = [];
            return false;
        }
    }
    
    private function createSampleData() {
        $this->csv_data = [
            [
                'seating_no' => 'A001',
                'arabic_name' => 'أحمد محمد',
                'total_score' => '450',
                'status' => 'PASS'
            ],
            [
                'seating_no' => 'A002',
                'arabic_name' => 'فاطمة علي',
                'total_score' => '380',
                'status' => 'PASS'
            ],
            [
                'seating_no' => 'A003',
                'arabic_name' => 'محمد حسن',
                'total_score' => '420',
                'status' => 'PASS'
            ],
            [
                'seating_no' => 'A004',
                'arabic_name' => 'سارة أحمد',
                'total_score' => '350',
                'status' => 'FAIL'
            ],
            [
                'seating_no' => 'A005',
                'arabic_name' => 'علي محمود',
                'total_score' => '400',
                'status' => 'PASS'
            ]
        ];
        echo "✅ Sample data created\n";
    }
    
    private function findColumn($keywords) {
        if (empty($this->csv_data)) {
            return null;
        }
        
        $headers = array_keys($this->csv_data[0]);
        
        foreach ($headers as $col) {
            $col_lower = strtolower($col);
            foreach ($keywords as $keyword) {
                if (strpos($col_lower, $keyword) !== false) {
                    return $col;
                }
            }
        }
        
        // Return first column if no match found
        return $headers[0] ?? null;
    }
    
    private function cleanText($text) {
        return trim(preg_replace('/[^\p{L}\p{N}\p{P}\p{Z}]/u', '', $text));
    }
    
    private function isPassingScore($score) {
        try {
            $score_num = floatval(str_replace(['%', ','], '', $score));
            return $score_num >= 250;
        } catch (Exception $e) {
            return false;
        }
    }
    
    public function searchStudent($seat_number) {
        try {
            if (empty($this->csv_data)) {
                return ['error' => 'No data available'];
            }
            
            $seat_number = trim($seat_number);
            if (empty($seat_number)) {
                return ['error' => 'Seat number required'];
            }
            
            // Find relevant columns
            $seat_col = $this->findColumn(['seat', 'id', 'seating']);
            $name_col = $this->findColumn(['name', 'arabic']);
            $score_col = $this->findColumn(['total', 'score', 'degree']);
            $status_col = $this->findColumn(['status', 'result', 'pass']);
            
            // Search for student
            $student_found = null;
            $student_index = null;
            
            foreach ($this->csv_data as $index => $row) {
                if (strtoupper(trim($row[$seat_col] ?? '')) === strtoupper($seat_number)) {
                    $student_found = $row;
                    $student_index = $index;
                    break;
                }
            }
            
            if ($student_found === null) {
                return ['error' => "Student with seat number '$seat_number' not found"];
            }
            
            // Calculate rank (position + 1)
            $rank = $student_index + 1;
            
            // Get student name
            $student_name = $student_found[$name_col] ?? "Unknown";
            if (!empty($student_name) && !in_array($student_name, ["", "N/A"])) {
                $student_name = $this->cleanText($student_name);
            } else {
                $student_name = "Name not available";
            }
            
            // Get score
            $total_score = $student_found[$score_col] ?? "N/A";
            
            // Get status
            $status = "UNKNOWN";
            if (!empty($student_found[$status_col] ?? '')) {
                $status = strtoupper($student_found[$status_col]);
            } elseif ($this->isPassingScore($total_score)) {
                $status = "PASS";
            } else {
                $status = "FAIL";
            }
            
            return [
                'seatNumber' => $student_found[$seat_col] ?? "N/A",
                'seating_no' => $student_found[$seat_col] ?? "N/A",
                'name' => $student_name,
                'arabic_name' => $student_name,
                'totalScore' => $total_score,
                'total' => $total_score,
                'maxScore' => 500,
                'status' => $status,
                'rank' => $rank,
                'index' => $student_index
            ];
            
        } catch (Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }
    
    public function getDebugInfo() {
        return [
            'status' => empty($this->csv_data) ? 'error' : 'success',
            'total_rows' => count($this->csv_data),
            'columns' => empty($this->csv_data) ? [] : array_keys($this->csv_data[0]),
            'sample_data' => array_slice($this->csv_data, 0, 3),
            'files' => [
                'csv_exists' => file_exists($this->csv_file),
                'html_exists' => file_exists('index.html')
            ]
        ];
    }
    
    public function generatePDF($student_data) {
        // Simple PDF generation using FPDF or similar library
        // For now, return a simple text response
        $seat_number = $student_data['seatNumber'] ?? 'unknown';
        $name = $student_data['name'] ?? 'N/A';
        $total_score = $student_data['totalScore'] ?? 'N/A';
        $max_score = $student_data['maxScore'] ?? 500;
        $status = $student_data['status'] ?? 'N/A';
        $rank = $student_data['rank'] ?? 'N/A';
        
        $pdf_content = "STEM G12 OFFICIAL RESULTS\n\n";
        $pdf_content .= "Student Information:\n";
        $pdf_content .= "Seat Number: $seat_number\n";
        $pdf_content .= "Name: $name\n";
        $pdf_content .= "Total Score: $total_score/$max_score\n";
        $pdf_content .= "Status: $status\n";
        $pdf_content .= "Rank: #$rank\n\n";
        $pdf_content .= "Generated on: " . date('Y-m-d H:i:s') . "\n";
        $pdf_content .= "STEM G12 Results Portal - Official Document\n";
        
        // Set headers for file download
        header('Content-Type: text/plain');
        header('Content-Disposition: attachment; filename="STEM_Result_' . $seat_number . '.txt"');
        header('Content-Length: ' . strlen($pdf_content));
        
        return $pdf_content;
    }
    
    public function serveHTML() {
        if (file_exists('index.html')) {
            return file_get_contents('index.html');
        } else {
            return '
            <!DOCTYPE html>
            <html>
            <head>
                <title>STEM Results Portal</title>
                <meta charset="utf-8">
                <style>
                    body { 
                        font-family: Arial, sans-serif; 
                        text-align: center; 
                        margin-top: 100px; 
                        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                        color: white;
                        min-height: 100vh;
                    }
                    .container { 
                        max-width: 600px; 
                        margin: 0 auto; 
                        padding: 20px; 
                        background: rgba(255,255,255,0.1);
                        border-radius: 10px;
                        backdrop-filter: blur(10px);
                    }
                    .search-form {
                        margin: 20px 0;
                    }
                    input {
                        padding: 10px;
                        margin: 10px;
                        border: none;
                        border-radius: 5px;
                        font-size: 16px;
                    }
                    button {
                        padding: 10px 20px;
                        background: #4CAF50;
                        color: white;
                        border: none;
                        border-radius: 5px;
                        cursor: pointer;
                        font-size: 16px;
                    }
                    button:hover { background: #45a049; }
                    .result {
                        margin-top: 20px;
                        padding: 20px;
                        background: rgba(255,255,255,0.1);
                        border-radius: 10px;
                    }
                    .error { color: #ff6b6b; }
                    .success { color: #51cf66; }
                </style>
            </head>
            <body>
                <div class="container">
                    <h1>🎓 STEM Results Portal</h1>
                    <p>Enter your seat number to check your results</p>
                    
                    <form method="POST" class="search-form">
                        <input type="text" name="seat_number" placeholder="Enter Seat Number (e.g., A001)" required>
                        <br>
                        <button type="submit" name="search">Search Results</button>
                    </form>
                    
                    <div id="result"></div>
                </div>
            </body>
            </html>';
        }
    }
}

// Initialize the application
$app = new STEMResultsPortal();

// Handle different routes based on request
$request_uri = $_SERVER['REQUEST_URI'] ?? '/';
$request_method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Remove query string from URI
$request_uri = parse_url($request_uri, PHP_URL_PATH);

// Route handling
switch ($request_uri) {
    case '/':
        if ($request_method === 'POST' && isset($_POST['search'])) {
            // Handle search form submission
            $seat_number = $_POST['seat_number'] ?? '';
            $result = $app->searchStudent($seat_number);
            
            if (isset($result['error'])) {
                echo '<div class="result error">❌ ' . htmlspecialchars($result['error']) . '</div>';
            } else {
                echo '<div class="result success">';
                echo '<h3>✅ Student Found!</h3>';
                echo '<p><strong>Seat Number:</strong> ' . htmlspecialchars($result['seatNumber']) . '</p>';
                echo '<p><strong>Name:</strong> ' . htmlspecialchars($result['name']) . '</p>';
                echo '<p><strong>Total Score:</strong> ' . htmlspecialchars($result['totalScore']) . '/' . $result['maxScore'] . '</p>';
                echo '<p><strong>Status:</strong> ' . htmlspecialchars($result['status']) . '</p>';
                echo '<p><strong>Rank:</strong> #' . $result['rank'] . '</p>';
                echo '</div>';
            }
        } else {
            // Serve HTML page
            echo $app->serveHTML();
        }
        break;
        
    case '/debug':
        header('Content-Type: application/json');
        echo json_encode($app->getDebugInfo(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        break;
        
    case '/api/search-student':
        if ($request_method === 'POST') {
            header('Content-Type: application/json');
            $input = json_decode(file_get_contents('php://input'), true);
            $seat_number = $input['seating_no'] ?? '';
            
            $result = $app->searchStudent($seat_number);
            
            if (isset($result['error'])) {
                http_response_code(404);
            }
            
            echo json_encode($result, JSON_UNESCAPED_UNICODE);
        } else {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
        }
        break;
        
    case '/api/download-pdf':
        if ($request_method === 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);
            $student_data = $input['studentData'] ?? [];
            
            if (empty($student_data)) {
                http_response_code(400);
                echo json_encode(['error' => 'Student data required']);
            } else {
                echo $app->generatePDF($student_data);
            }
        } else {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
        }
        break;
        
    default:
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Endpoint not found']);
        break;
}
?>