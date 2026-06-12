<?php

namespace SkyDiablo\SqlQueryBuilder\Tests;

use PHPUnit\Framework\TestCase;
use SkyDiablo\SqlQueryBuilder\QueryBuilder;
use SkyDiablo\SqlQueryBuilder\QueryResult;

class QueryBuilderTest extends TestCase
{
    public function testBasicQueryConversion()
    {
        $query = "SELECT * FROM users WHERE name = :name AND age > :age";
        $parameters = [
            'name' => 'John Doe',
            'age' => 25
        ];

        $result = QueryBuilder::build($query, $parameters);

        $this->assertInstanceOf(QueryResult::class, $result);
        $this->assertEquals("SELECT * FROM users WHERE name = ? AND age > ?", $result->getQuery());
        $this->assertEquals(['John Doe', 25], $result->getParameters());
        $this->assertEquals(2, $result->getParameterCount());
        $this->assertTrue($result->hasParameters());
    }

    public function testDuplicateParameters()
    {
        $query = "SELECT * FROM users WHERE (name = :name OR username = :name) AND age > :age";
        $parameters = [
            'name' => 'John Doe',
            'age' => 25
        ];

        $result = QueryBuilder::build($query, $parameters);

        $this->assertEquals("SELECT * FROM users WHERE (name = ? OR username = ?) AND age > ?", $result->getQuery());
        $this->assertEquals(['John Doe', 'John Doe', 25], $result->getParameters());
        $this->assertEquals(3, $result->getParameterCount());
    }

    public function testNoParameters()
    {
        $query = "SELECT * FROM users";
        $parameters = [];

        $result = QueryBuilder::build($query, $parameters);

        $this->assertEquals("SELECT * FROM users", $result->getQuery());
        $this->assertEquals([], $result->getParameters());
        $this->assertEquals(0, $result->getParameterCount());
        $this->assertFalse($result->hasParameters());
    }

    public function testMissingParameterThrowsException()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Missing parameter 'age' in parameters array");

        $query = "SELECT * FROM users WHERE name = :name AND age > :age";
        $parameters = ['name' => 'John Doe'];

        QueryBuilder::build($query, $parameters);
    }

    public function testValidateParameters()
    {
        $query = "SELECT * FROM users WHERE name = :name AND age > :age";
        
        // Valid parameters
        $validParameters = [
            'name' => 'John Doe',
            'age' => 25
        ];
        $this->assertTrue(QueryBuilder::validateParameters($query, $validParameters));

        // Missing parameters
        $invalidParameters = ['name' => 'John Doe'];
        $this->assertFalse(QueryBuilder::validateParameters($query, $invalidParameters));

        // Extra parameters (should still be valid)
        $extraParameters = [
            'name' => 'John Doe',
            'age' => 25,
            'city' => 'Berlin'
        ];
        $this->assertTrue(QueryBuilder::validateParameters($query, $extraParameters));
    }

    public function testGetParameterNames()
    {
        $query = "SELECT * FROM users WHERE name = :name AND age > :age AND city = :city";
        $paramNames = QueryBuilder::getParameterNames($query);

        $this->assertEquals(['name', 'age', 'city'], $paramNames);
    }

    public function testGetParameterNamesWithDuplicates()
    {
        $query = "SELECT * FROM users WHERE name = :name OR username = :name";
        $paramNames = QueryBuilder::getParameterNames($query);

        $this->assertEquals(['name'], $paramNames);
    }

    public function testGetParameterNamesNoParameters()
    {
        $query = "SELECT * FROM users";
        $paramNames = QueryBuilder::getParameterNames($query);

        $this->assertEquals([], $paramNames);
    }

    public function testComplexQuery()
    {
        $query = "
            SELECT u.*, p.title 
            FROM users u 
            LEFT JOIN profiles p ON u.id = p.user_id 
            WHERE u.name LIKE :name 
            AND u.age BETWEEN :min_age AND :max_age 
            AND u.status = :status
            ORDER BY u.created_at DESC 
            LIMIT :limit
        ";

        $parameters = [
            'name' => '%John%',
            'min_age' => 18,
            'max_age' => 65,
            'status' => 'active',
            'limit' => 10
        ];

        $result = QueryBuilder::build($query, $parameters);

        $expectedQuery = "
            SELECT u.*, p.title 
            FROM users u 
            LEFT JOIN profiles p ON u.id = p.user_id 
            WHERE u.name LIKE ? 
            AND u.age BETWEEN ? AND ? 
            AND u.status = ?
            ORDER BY u.created_at DESC 
            LIMIT ?
        ";

        $this->assertEquals($expectedQuery, $result->getQuery());
        $this->assertEquals(['%John%', 18, 65, 'active', 10], $result->getParameters());
        $this->assertEquals(5, $result->getParameterCount());
    }

    public function testQueryResultToString()
    {
        $query = "SELECT * FROM users WHERE name = :name";
        $parameters = ['name' => 'John Doe'];

        $result = QueryBuilder::build($query, $parameters);
        $string = (string) $result;

        $this->assertStringContainsString("Query: SELECT * FROM users WHERE name = ?", $string);
        $this->assertStringContainsString('"John Doe"', $string);
    }

    public function testParameterWithUnderscore()
    {
        $query = "SELECT * FROM users WHERE user_name = :user_name AND age > :age";
        $parameters = [
            'user_name' => 'john_doe',
            'age' => 25
        ];

        $result = QueryBuilder::build($query, $parameters);

        $this->assertEquals("SELECT * FROM users WHERE user_name = ? AND age > ?", $result->getQuery());
        $this->assertEquals(['john_doe', 25], $result->getParameters());
    }

    public function testParameterWithNumbers()
    {
        $query = "SELECT * FROM users WHERE name = :name1 AND age > :age2";
        $parameters = [
            'name1' => 'John',
            'age2' => 25
        ];

        $result = QueryBuilder::build($query, $parameters);

        $this->assertEquals("SELECT * FROM users WHERE name = ? AND age > ?", $result->getQuery());
        $this->assertEquals(['John', 25], $result->getParameters());
    }

    public function testIgnoresPostgresTypeCasts()
    {
        $query = "SELECT * FROM events WHERE created_at > NOW() - '1 minute'::INTERVAL AND user_id = :user_id";

        $this->assertEquals(['user_id'], QueryBuilder::getParameterNames($query));
        $this->assertTrue(QueryBuilder::validateParameters($query, ['user_id' => 42]));

        $result = QueryBuilder::build($query, ['user_id' => 42]);

        $this->assertEquals(
            "SELECT * FROM events WHERE created_at > NOW() - '1 minute'::INTERVAL AND user_id = ?",
            $result->getQuery()
        );
        $this->assertEquals([42], $result->getParameters());
    }
} 