<?php
/**
 * Simple CSV Parser
 * 
 * Converts CSV files to JSON format with headers and rows arrays.
 * No data cleaning or enhancement - just simple conversion.
 */

class CsvParser {
	
	private $csvFile;
	
	/**
	 * Constructor
	 * 
	 * @param string $csvFile Path to CSV file
	 */
	public function __construct($csvFile) {
		$this->csvFile = $csvFile;
	}
	
	/**
	 * Parse CSV and return JSON structure
	 * 
	 * @return array JSON structure with headers and rows
	 * @throws Exception If file cannot be read
	 */
	public function parseToJson() {
		if (!file_exists($this->csvFile) || !is_readable($this->csvFile)) {
			throw new Exception("CSV file not found or not readable: {$this->csvFile}");
		}
		
		$handle = fopen($this->csvFile, 'r');
		if ($handle === false) {
			throw new Exception("Failed to open CSV file: {$this->csvFile}");
		}
		
		// Read headers
		$headers = fgetcsv($handle);
		if ($headers === false) {
			fclose($handle);
			throw new Exception('Failed to read CSV headers');
		}
		
		// Clean up headers (remove empty trailing columns)
		$headers = array_filter($headers, function($header) {
			return trim($header) !== '';
		});
		$headers = array_values($headers); // Re-index
		
		// Read all data rows
		$rows = [];
		$rowIndex = 0;
		
		while (($row = fgetcsv($handle)) !== false) {
			// Skip empty rows
			if (empty(array_filter($row))) {
				continue;
			}
			
			// Ensure row has same number of columns as headers
			$row = array_pad($row, count($headers), '');
			$row = array_slice($row, 0, count($headers));
			
			$rows[] = [
				'id' => $rowIndex++,
				'data' => $row
			];
		}
		
		fclose($handle);
		
		return [
			'headers' => $headers,
			'rows' => $rows,
			'total' => count($rows)
		];
	}
	
	/**
	 * Get paginated results
	 * 
	 * @param int $page Page number (1-based)
	 * @param int $size Page size
	 * @return array Paginated results
	 */
	public function getPaginated($page = 1, $size = 20) {
		return $this->getPaginatedAndSorted($page, $size, 'Date/Time', 'desc');
	}
	
	/**
	 * Get paginated and sorted results
	 * 
	 * @param int $page Page number (1-based)
	 * @param int $size Page size
	 * @param string $sortField Field to sort by
	 * @param string $sortDirection Sort direction (asc or desc)
	 * @return array Paginated and sorted results
	 */
	public function getPaginatedAndSorted($page = 1, $size = 20, $sortField = 'Date/Time', $sortDirection = 'desc') {
		$data = $this->parseToJson();
		
		// Validate parameters
		$page = max(1, intval($page));
		$size = max(1, min(1000, intval($size))); // Max 1000 per page
		$sortDirection = strtolower($sortDirection) === 'asc' ? 'asc' : 'desc';
		
		// Find the column index for sorting
		$sortIndex = array_search($sortField, $data['headers']);
		if ($sortIndex === false) {
			$sortIndex = 0; // Default to first column if field not found
		}
		
		// Sort the rows
		$sortedRows = $data['rows'];
		usort($sortedRows, function($a, $b) use ($sortIndex, $sortDirection) {
			$valueA = $a['data'][$sortIndex] ?? '';
			$valueB = $b['data'][$sortIndex] ?? '';
			
			// Handle date/time sorting specially
			if ($sortIndex === 0) { // Assuming first column is Date/Time
				$timeA = strtotime($valueA);
				$timeB = strtotime($valueB);
				$result = $timeA <=> $timeB;
			} else {
				// String comparison for other fields
				$result = strcasecmp($valueA, $valueB);
			}
			
			return $sortDirection === 'desc' ? -$result : $result;
		});
		
		// Apply pagination to sorted data
		$offset = ($page - 1) * $size;
		$paginatedRows = array_slice($sortedRows, $offset, $size);
		
		$totalPages = ceil(count($sortedRows) / $size);
		
		return [
			'headers' => $data['headers'],
			'rows' => $paginatedRows,
			'pagination' => [
				'page' => $page,
				'size' => $size,
				'total' => count($sortedRows),
				'totalPages' => $totalPages,
				'hasNext' => $page < $totalPages,
				'hasPrev' => $page > 1
			],
			'sorting' => [
				'field' => $sortField,
				'direction' => $sortDirection
			]
		];
	}
	
	/**
	 * Get paginated, sorted, and filtered results
	 * 
	 * @param int $page Page number (1-based)
	 * @param int $size Page size
	 * @param string $sortField Field to sort by
	 * @param string $sortDirection Sort direction (asc or desc)
	 * @param string $searchKeyword Keyword to search for
	 * @param bool $caseInsensitive Whether search should be case insensitive
	 * @param string $searchColumn Column to search in ('all' or column index)
	 * @return array Paginated, sorted, and filtered results
	 */
	public function getPaginatedSortedAndFiltered($page = 1, $size = 20, $sortField = 'Date/Time', $sortDirection = 'desc', $searchKeyword = '', $caseInsensitive = true, $searchColumn = 'all') {
		$data = $this->parseToJson();
		
		// Apply search filter first (before sorting and pagination)
		$filteredRows = $data['rows'];
		if (!empty($searchKeyword)) {
			$filteredRows = array_filter($data['rows'], function($row) use ($searchKeyword, $caseInsensitive, $searchColumn, $data) {
				$needle = $caseInsensitive ? strtolower($searchKeyword) : $searchKeyword;
				
				if ($searchColumn === 'all') {
					// Search through all columns in the row
					foreach ($row['data'] as $cellValue) {
						$haystack = $caseInsensitive ? strtolower($cellValue) : $cellValue;
						
						if (strpos($haystack, $needle) !== false) {
							return true; // Found match in this row
						}
					}
					return false; // No match found in any column
				} else {
					// Search in specific column
					$columnIndex = intval($searchColumn);
					if ($columnIndex >= 0 && $columnIndex < count($row['data'])) {
						$cellValue = $row['data'][$columnIndex];
						$haystack = $caseInsensitive ? strtolower($cellValue) : $cellValue;
						
						return strpos($haystack, $needle) !== false;
					}
					return false; // Invalid column index
				}
			});
			
			// Re-index the filtered array
			$filteredRows = array_values($filteredRows);
		}
		
		// Validate parameters
		$page = max(1, intval($page));
		$size = max(1, min(1000, intval($size))); // Max 1000 per page
		$sortDirection = strtolower($sortDirection) === 'asc' ? 'asc' : 'desc';
		
		// Find the column index for sorting
		$sortIndex = array_search($sortField, $data['headers']);
		if ($sortIndex === false) {
			$sortIndex = 0; // Default to first column if field not found
		}
		
		// Sort the filtered rows
		usort($filteredRows, function($a, $b) use ($sortIndex, $sortDirection) {
			$valueA = $a['data'][$sortIndex] ?? '';
			$valueB = $b['data'][$sortIndex] ?? '';
			
			// Handle date/time sorting specially
			if ($sortIndex === 0) { // Assuming first column is Date/Time
				$timeA = strtotime($valueA);
				$timeB = strtotime($valueB);
				$result = $timeA <=> $timeB;
			} else {
				// String comparison for other fields
				$result = strcasecmp($valueA, $valueB);
			}
			
			return $sortDirection === 'desc' ? -$result : $result;
		});
		
		// Apply pagination to filtered and sorted data
		$offset = ($page - 1) * $size;
		$paginatedRows = array_slice($filteredRows, $offset, $size);
		
		$totalPages = ceil(count($filteredRows) / $size);
		
		return [
			'headers' => $data['headers'],
			'rows' => $paginatedRows,
			'pagination' => [
				'page' => $page,
				'size' => $size,
				'total' => count($filteredRows),
				'totalPages' => $totalPages,
				'hasNext' => $page < $totalPages,
				'hasPrev' => $page > 1
			],
			'sorting' => [
				'field' => $sortField,
				'direction' => $sortDirection
			],
			'search' => [
				'keyword' => $searchKeyword,
				'case_insensitive' => $caseInsensitive,
				'search_column' => $searchColumn,
				'total_before_search' => count($data['rows']),
				'total_after_search' => count($filteredRows)
			]
		];
	}
}
?>
