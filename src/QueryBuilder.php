<?php

namespace SkyDiablo\SqlQueryBuilder;

/**
 * SQL Query Builder for converting named parameters to positional parameters
 * 
 * This library converts SQL queries with named parameters (e.g., :varname) 
 * to queries with positional parameters (?) and provides the parameter values
 * in the correct order for database drivers.
 */
class QueryBuilder
{
    /**
     * Regex pattern to find named parameters
     */
    private const NAMED_PARAMETER_PATTERN = '/(?<!:):([a-zA-Z_][a-zA-Z0-9_]*)/';
    
    /**
     * Find all named parameters that are not inside quoted strings
     * 
     * @param string $query The SQL query
     * @return array Array of matches with position information
     */
    private static function findNamedParameters(string $query): array
    {
        $matches = [];
        $quotedStrings = [];
        
        // First, find all quoted strings to exclude them
        $stringPattern = '/(["\'])((?:(?!\1).)*)\1/';
        if (preg_match_all($stringPattern, $query, $stringMatches, PREG_OFFSET_CAPTURE)) {
            foreach ($stringMatches[0] as $match) {
                $quotedStrings[] = [
                    'start' => $match[1],
                    'end' => $match[1] + strlen($match[0])
                ];
            }
        }
        
        // Find all potential named parameters
        if (preg_match_all(self::NAMED_PARAMETER_PATTERN, $query, $paramMatches, PREG_OFFSET_CAPTURE)) {
            foreach ($paramMatches[0] as $match) {
                $offset = $match[1];
                
                // Check if this parameter is inside a quoted string
                $isInsideQuotedString = false;
                foreach ($quotedStrings as $string) {
                    if ($offset >= $string['start'] && $offset < $string['end']) {
                        $isInsideQuotedString = true;
                        break;
                    }
                }
                
                if (!$isInsideQuotedString) {
                    $matches[] = $match;
                }
            }
        }
        
        return $matches;
    }
    
    /**
     * Convert a query with named parameters to a query with positional parameters
     * 
     * @param string $query The SQL query with named parameters (e.g., :varname)
     * @param array $parameters Associative array of parameter values
     * @return QueryResult Object containing the processed query and parameter array
     * @throws \InvalidArgumentException If a named parameter is missing from the parameters array
     */
    public static function build(string $query, array $parameters = []): QueryResult
    {
        $processedQuery = $query;
        $orderedParameters = [];
        
        // Find all named parameters in the query (not enclosed in quotes)
        $matches = self::findNamedParameters($query);
        
        if (!empty($matches)) {
            // Sort matches by position in reverse order to avoid offset issues when replacing
            $sortedMatches = $matches;
            usort($sortedMatches, function($a, $b) {
                return $b[1] - $a[1];
            });
            
            // Process each match
            foreach ($sortedMatches as $match) {
                $fullMatch = $match[0]; // e.g., ":varname"
                $paramName = substr($fullMatch, 1); // e.g., "varname"
                $offset = $match[1];
                
                // Check if parameter exists
                if (!array_key_exists($paramName, $parameters)) {
                    throw new \InvalidArgumentException(
                        "Missing parameter '{$paramName}' in parameters array"
                    );
                }
                
                // Add parameter value to ordered array
                $orderedParameters[] = $parameters[$paramName];
                
                // Replace the named parameter with ?
                $processedQuery = substr_replace($processedQuery, '?', $offset, strlen($fullMatch));
            }
            
            // Reverse the parameters array to maintain correct order
            $orderedParameters = array_reverse($orderedParameters);
        }
        
        return new QueryResult($processedQuery, $orderedParameters);
    }
    
    /**
     * Validate that all named parameters in a query have corresponding values
     * 
     * @param string $query The SQL query with named parameters
     * @param array $parameters Associative array of parameter values
     * @return bool True if all parameters are provided, false otherwise
     */
    public static function validateParameters(string $query, array $parameters): bool
    {
        $matches = self::findNamedParameters($query);
        
        if (!empty($matches)) {
            $requiredParams = [];
            foreach ($matches as $match) {
                $paramName = substr($match[0], 1); // Remove the leading ':'
                $requiredParams[] = $paramName;
            }
            $requiredParams = array_unique($requiredParams);
            
            foreach ($requiredParams as $paramName) {
                if (!array_key_exists($paramName, $parameters)) {
                    return false;
                }
            }
        }
        
        return true;
    }
    
    /**
     * Get all named parameters used in a query
     * 
     * @param string $query The SQL query with named parameters
     * @return array Array of parameter names
     */
    public static function getParameterNames(string $query): array
    {
        $matches = self::findNamedParameters($query);
        
        if (!empty($matches)) {
            $paramNames = [];
            foreach ($matches as $match) {
                $paramName = substr($match[0], 1); // Remove the leading ':'
                $paramNames[] = $paramName;
            }
            return array_unique($paramNames);
        }
        
        return [];
    }
} 