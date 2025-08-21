<?php
/**
 * Simple REST API for Security Event Data
 * 
 * Endpoints:
 * GET /api/ - Get paginated event data
 * 
 * Parameters:
 * - page: Page number (default: 1)
 * - size: Page size (default: 20, max: 1000)
 */

// Set headers for JSON API and CORS
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
	http_response_code(200);
	exit;
}

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
	http_response_code(405);
	echo json_encode(['error' => 'Method not allowed']);
	exit;
}

// Include the CSV parser
require_once __DIR__ . '/../src/CsvParser.php';

try {
	// Initialize CSV parser with the data file
	$csvFile = __DIR__ . '/../dev challenge event output.csv';
	$parser = new CsvParser($csvFile);
	
	// Get pagination parameters
	$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
	$size = isset($_GET['size']) ? intval($_GET['size']) : 20;
	
	// Get sorting parameters
	$sortField = isset($_GET['sort']) ? $_GET['sort'] : 'Date/Time';
	$sortDirection = isset($_GET['direction']) ? $_GET['direction'] : 'desc';
	
	// Get search parameters
	$searchKeyword = isset($_GET['search']) ? trim($_GET['search']) : '';
	$caseInsensitive = isset($_GET['case_insensitive']) ? ($_GET['case_insensitive'] === '1') : true;
	$searchColumn = isset($_GET['search_column']) ? $_GET['search_column'] : 'all';
	
	// Get paginated, sorted, and filtered data
	$result = $parser->getPaginatedSortedAndFiltered($page, $size, $sortField, $sortDirection, $searchKeyword, $caseInsensitive, $searchColumn);
	
	// Add API metadata
	$response = [
		'success' => true,
		'timestamp' => date('c'),
		'data' => $result
	];
	
	echo json_encode($response, JSON_PRETTY_PRINT);
	
} catch (Exception $e) {
	http_response_code(500);
	echo json_encode([
		'success' => false,
		'error' => $e->getMessage(),
		'timestamp' => date('c')
	]);
}
?>
