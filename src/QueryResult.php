<?php

namespace SkyDiablo\SqlQueryBuilder;

/**
 * Result object containing the processed query and ordered parameters
 */
class QueryResult
{
    /**
     * @var string The processed SQL query with positional parameters (?)
     */
    private string $query;
    
    /**
     * @var array The ordered array of parameter values
     */
    private array $parameters;
    
    /**
     * Constructor
     * 
     * @param string $query The processed SQL query
     * @param array $parameters The ordered parameter values
     */
    public function __construct(string $query, array $parameters)
    {
        $this->query = $query;
        $this->parameters = $parameters;
    }
    
    /**
     * Get the processed SQL query with positional parameters
     * 
     * @return string The SQL query
     */
    public function getQuery(): string
    {
        return $this->query;
    }
    
    /**
     * Get the ordered array of parameter values
     * 
     * @return array The parameter values in the correct order
     */
    public function getParameters(): array
    {
        return $this->parameters;
    }
    
    /**
     * Get the number of parameters
     * 
     * @return int The number of parameters
     */
    public function getParameterCount(): int
    {
        return count($this->parameters);
    }
    
    /**
     * Check if the query has any parameters
     * 
     * @return bool True if the query has parameters, false otherwise
     */
    public function hasParameters(): bool
    {
        return !empty($this->parameters);
    }
    
    /**
     * Get a string representation of the query result
     * 
     * @return string String representation
     */
    public function __toString(): string
    {
        return sprintf(
            "Query: %s\nParameters: %s",
            $this->query,
            json_encode($this->parameters)
        );
    }
} 