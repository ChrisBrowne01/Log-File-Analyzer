<?php
/**
 * Name: Log File Analyzer
 * Description: A PHP script that analyzes a log file using regular expressions to extract and summarize information.
 */

// Set a target directory for uploaded files.
$upload_dir = 'uploads/';
if (!is_dir($upload_dir)) {
  mkdir($upload_dir);
}

// Function to sanitize user input.
function sanitize_input($data) {
    return htmlspecialchars(stripslashes(trim($data)));
}

/**
 * Parse the log file and extract date, time, log level, source, and message using regular expressions
 * @param string $log_content The file path name of log file to read.
 * @return array An array of parsed log entries.
 */
function parse_log_file($log_content) {
  $entries = [];
  // The regular expression to match log entries.
  $pattern = '/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\] \[(INFO|WARN|ERROR|DEBUG)\] \[(\w+)\] (.*)$/m';
   
  // preg_match_all() finds all matches and populates the $matches array.
  if (preg_match_all($pattern, $log_content, $matches, PREG_SET_ORDER)) {
    foreach ($matches as $match) {
      // 
      $entries[] = [
        'datetime' => $match[1],
        'level'    => $match[2],
        'source'   => $match[3],
        'message'  => $match[4],
      ];
    }
  }
  return $entries;
} 

/**
 * Counts occurrences of each log level.
 * @param array $entries An array of parsed log entries.
 * @return array A key-value array of log levels and their counts.
 */
function count_log_levels($entries) {
  $counts = array_count_values(array_column($entries, 'level'));
  return $counts;
}

$summary = [];
$filtered_entries = [];
$message = '';
$file_path = '';

// Handle form submission for filters
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['log_file_path'])) {
    $file_path = sanitize_input($_POST['log_file_path']);
    if (file_exists($file_path)) {
      $log_content = file_get_contents($file_path);
      $all_entries = parse_log_file($log_content);
      $summary = count_log_levels($all_entries);
      $filtered_entries = $all_entries;
      
      // Apply filters if they exist.
      $filter_source = isset($_POST['source']) ? sanitize_input($_POST['source']) : '';
      $filter_level = isset($_POST['level']) ? sanitize_input($_POST['level']) : '';
      $filter_keyword = isset($_POST['keyword']) ? sanitize_input($_POST['keyword']) : '';

      if (!empty($filter_source)) {
        $filtered_entries = array_filter($filtered_entries, function($entry) use ($filter_source) {
          return $entry['source'] === $filter_source;
        });
      } 

      if (!empty($filter_level)) {
        $filtered_entries = array_filter($filtered_entries, function($entry) use ($filter_level) {
          return $entry['level'] === $filter_level;
        });
      }

      if (!empty($filter_keyword)) {
        $filtered_entries = array_filter($filtered_entries, function($entry) use ($search_keyword) {
          // Use preg_match() to find the keyword within the message.
          $pattern = '/' . preg_quote($search_keyword, '/') . '/i';
          return preg_match($pattern, $entry['message']);
        });
      }
      $message = "Filters applied successfully.";
    } else {
      $message = "Error: Log file not found.";
    }
  // Handle initial file upload and analysis.
  } elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['log_file'])) {
  // Specifies the path of the file to be uploaded
  $file_path = $upload_dir . basename($_FILES['log_file']['name']);

  // Check for vaild file upload.
  if (move_uploaded_file($_FILES['log_file']['tmp_name'], $file_path)) {
    // Upload a log file and read its contents.
    $log_content = file_get_contents($file_path);
    // Parse the log file and extract information.
    $all_entries = parse_log_file($log_content);
    // View a summary of log levels and their counts.
    $summary  = count_log_levels($all_entries);
    // Filter log entries by date range, log level, or source.
    $filtered_entries = $all_entries;

    // Output success message if file upload is successful.
    $message = "Log file analyzed successfully. Displaying results.";
  } else {
    // Output error message if file upload fails.
    $message = "Error uploading file. Please try again.";
  }
}
?>
<!DOCTYPE html>
<html lang="en">
  <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <title>Log File Analyzer</title>
      <script src="https://cdn.tailwindcss.com"></script>
  </head>
  <body class="bg-gray-100 text-gray-900 font-sans">
    <div class="container mx-auto p-4 max-w-7xl">
    <h1 class="text-3xl font-bold mb-6 text-center">Log File Analyzer</h1>
    <div class="bg-white p-6 rounded-lg shadow-md mb-8">
      <h2 class="text-xl font-semibold mb-4">Upload and Analyze Log File</h2>
      <!-- The form also needs attribute: enctype="multipart/form-data". 
       It specifies which content-type to use when submitting the form. -->
      <form action="log_analyzer.php" method="POST" enctype="multipart/form-data" class="space-y-4">
        <div>
          <label for="log_file" class="block text-sm font-medium text-gray-700">Log File</label>
          <input type="file" id="log_file" name="log_file" class="mt-1 block w-full text-sm text-gray-500
            file:mr-4 file:py-2 file:px-4
            file:rounded-full file:border-0
            file:text-sm file:font-semibold
            file:bg-blue-50 file:text-blue-700
            hover:file:bg-blue-100" required>
        </div>
        <div>
          <button type="submit" class="w-full px-4 py-2 bg-blue-600 text-white font-semibold rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
            Analyze Log
          </button>
        </div>
      </form>
      <?php if (!empty($message)): ?>
        <p class="mt-4 text-center text-green-600 font-medium"><?= $message ?></p>
      <?php endif; ?>
    </div>

    <?php if (!empty($summary) && !empty($all_entries)): ?>
    <div class="bg-white p-6 rounded-lg shadow-md mb-8">
      <h2 class="text-xl font-semibold mb-4">Summary of Log Levels</h2>
      <div class="flex flex-wrap gap-4 justify-center">
        <?php foreach ($summary as $level => $count): ?>
          <div class="bg-gray-200 p-4 rounded-lg flex-1 min-w-[150px] text-center">
            <span class="block text-sm font-medium text-gray-600"><?= htmlspecialchars($level); ?></span>
            <span class="block text-2xl font-bold mt-1"><?= htmlspecialchars($count); ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="bg-white p-6 rounded-lg shadow-md mb-8">
      <h2 class="text-xl font-semibold mb-4">Filter and Search</h2>
      <form action="log_analyzer.php" method="POST" class="space-y-4">
        <input type="hidden" name="log_file_path" value="<?= htmlspecialchars($file_path) ?>">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div>
            <label for="level" class="block text-sm font-medium text-gray-700">Filter by Log Level:</label>
            <select name="level" id="level" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">
              <option value="">All Levels</option>
              <option value="INFO">INFO</option>
              <option value="WARN">WARN</option>
              <option value="ERROR">ERROR</option>
              <option value="DEBUG">DEBUG</option>
            </select>
          </div>
          <div>
            <label for="source" class="block text-sm font-medium text-gray-700">Filter by Source:</label>
            <input type="text" name="source" id="source" placeholder="e.g., App, DB" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">
          </div>
          <div>
            <label for="keyword" class="block text-sm font-medium text-gray-700">Searck Keyword:</label>
            <input type="text" name="keyword" id="keyword" placeholder="e.g., failed, user" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">
          </div>
        </div>
        <button type="submit" class="w-full px-4 py-2 bg-green-600 text-white font-semibold rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2">Apply Filters</button>
      </form>
    </div>

    <div class="bg-white p-6 rounded-lg shadow-md overflow-x-auto">
      <h2 class="text-xl font-semibold mb-4">Filtered Log Entries</h2>
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date & Time</th>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Level</th>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Source</th>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Message</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <?php if (empty($filtered_entries)): ?>
            <tr>
              <td colspan="4" class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-500 text-center">No entries found matching your criteria.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($filtered_entries as $entry): ?>
              <tr>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= htmlspecialchars($entry['datetime']) ?></td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                  <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                    <?php 
                      switch($entry['level']) {
                        case 'INFO': echo 'bg-green-100 text-green-800'; break;
                        case 'WARN': echo 'bg-yellow-100 text-yellow-800'; break;
                        case 'ERROR': echo 'bg-red-100 text-red-800'; break;
                        case 'DEBUG': echo 'bg-blue-100 text-blue-800'; break;
                      }
                    ?>">
                    <?= htmlspecialchars($entry['level']) ?>
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($entry['source']) ?></td>
                <td class="px-6 py-4 text-sm text-gray-500 max-w-lg truncate"><?= htmlspecialchars($entry['message']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>     
  </body>
</html>