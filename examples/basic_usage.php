<?php

require_once __DIR__ . '/../vendor/autoload.php';

use SkyDiablo\SqlQueryBuilder\QueryBuilder;

echo "=== SkyDiablo SQL Query Builder - Basic Usage Example ===\n\n";

// Example 1: Basic usage
echo "1. Basic Query:\n";
$query = "SELECT * FROM users WHERE name = :name AND age > :age";
$parameters = [
    'name' => 'John Doe',
    'age' => 25
];

$result = QueryBuilder::build($query, $parameters);
echo "Original Query: " . $query . "\n";
echo "Processed Query: " . $result->getQuery() . "\n";
echo "Parameters: " . json_encode($result->getParameters()) . "\n";
echo "Parameter Count: " . $result->getParameterCount() . "\n\n";

// Example 2: Duplicate parameters
echo "2. Query with Duplicate Parameters:\n";
$query2 = "SELECT * FROM users WHERE (name = :name OR username = :name) AND age > :age";
$parameters2 = [
    'name' => 'John Doe',
    'age' => 25
];

$result2 = QueryBuilder::build($query2, $parameters2);
echo "Original Query: " . $query2 . "\n";
echo "Processed Query: " . $result2->getQuery() . "\n";
echo "Parameters: " . json_encode($result2->getParameters()) . "\n";
echo "Parameter Count: " . $result2->getParameterCount() . "\n\n";

// Example 3: Complex query
echo "3. Complex Query:\n";
$query3 = "
    SELECT u.*, p.title 
    FROM users u 
    LEFT JOIN profiles p ON u.id = p.user_id 
    WHERE u.name LIKE :name 
    AND u.age BETWEEN :min_age AND :max_age 
    AND u.status = :status
    ORDER BY u.created_at DESC 
    LIMIT :limit
";

$parameters3 = [
    'name' => '%John%',
    'min_age' => 18,
    'max_age' => 65,
    'status' => 'active',
    'limit' => 10
];

$result3 = QueryBuilder::build($query3, $parameters3);
echo "Original Query: " . $query3 . "\n";
echo "Processed Query: " . $result3->getQuery() . "\n";
echo "Parameters: " . json_encode($result3->getParameters()) . "\n";
echo "Parameter Count: " . $result3->getParameterCount() . "\n\n";

// Example 4: Parameter validation
echo "4. Parameter Validation:\n";
$query4 = "SELECT * FROM users WHERE name = :name AND age > :age";
$parameters4 = ['name' => 'John Doe']; // Missing 'age'

echo "Query: " . $query4 . "\n";
echo "Parameters: " . json_encode($parameters4) . "\n";
echo "All parameters provided: " . (QueryBuilder::validateParameters($query4, $parameters4) ? 'Yes' : 'No') . "\n";

try {
    $result4 = QueryBuilder::build($query4, $parameters4);
} catch (\InvalidArgumentException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

echo "\n";

// Example 5: Extract parameter names
echo "5. Extract Parameter Names:\n";
$query5 = "SELECT * FROM users WHERE name = :name AND age > :age AND city = :city";
$paramNames = QueryBuilder::getParameterNames($query5);
echo "Query: " . $query5 . "\n";
echo "Parameter Names: " . json_encode($paramNames) . "\n\n";

echo "=== Example completed ===\n"; 