<?php
/**
 * Name: Log File Analyzer
 * Description: A PHP script that analyzes a log file using regular expressions to extract and summarize information.
 */

/**
 * Parse the log file and extract date, time, log level, source, and message using regular expressions
 * @param string $filePath The file path name of log file to read.
 * @return array An array of parsed log entries.
 */
function parse_log_file($log_content) {
  $entries = [];
  // The regular expression to match log entries.
  $pattern = '/^\[(\d{4}-\d{2}-\d{2}) (\d{2}:\d{2}:\d{2})\] \[(INFO|WARN|ERROR|DEBUG)\] \[(\w+)\] (.*)$/m';
   
  // preg_match_all() finds all matches and populates the $matches array.
  if (preg_match_all($pattern, $log_content, $matches, PREG_SET_ORDER)) {
    foreach ($matches as $match) {
      $entries[] = [
        'date'     => $matches[1],
        'time'     => $matches[2],
        'logLevel' => $matches[3],
        'source'   => $matches[4],
        'message'  => $matches[5],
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
