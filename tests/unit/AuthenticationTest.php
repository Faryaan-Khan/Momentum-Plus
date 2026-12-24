<?php
// tests/unit/AuthenticationTest.php
use PHPUnit\Framework\TestCase;

// Include your database configuration
require_once __DIR__ . '/../../config.php';

class AuthenticationTest extends TestCase
{
    private $conn;
    
    protected function setUp(): void
    {
        // Create a test database connection
        $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        // Clear test data if exists
        $this->conn->query("DELETE FROM USER WHERE EMAIL LIKE 'test%@example.com'");
        $this->conn->query("DELETE FROM USER WHERE EMAIL = 'duplicate@example.com'");
    }
    
    public function testValidUserRegistration()
    {
        // Test data
        $firstName = "John";
        $lastName = "Doe";
        $email = "test" . time() . "@example.com";
        $password = password_hash("password123", PASSWORD_DEFAULT);
        $dob = "1990-01-01";
        
        // Insert user
        $stmt = $this->conn->prepare("INSERT INTO USER (FIRST_NAME, LAST_NAME, EMAIL, USER_PASSWORD, DATE_OF_BIRTH, REGISTER_DATE) VALUES (?, ?, ?, ?, ?, CURDATE())");
        $stmt->bind_param("sssss", $firstName, $lastName, $email, $password, $dob);
        
        $result = $stmt->execute();
        $userId = $stmt->insert_id;
        $stmt->close();
        
        // Assertions
        $this->assertTrue($result, "User should be registered successfully");
        $this->assertGreaterThan(0, $userId, "User ID should be positive");
        
        // Clean up
        $this->conn->query("DELETE FROM USER WHERE USER_ID = $userId");
    }
    
    public function testDuplicateEmailRegistration()
    {
        // First registration
        $firstName = "John";
        $lastName = "Doe";
        $email = "duplicate@example.com";
        $password = password_hash("password123", PASSWORD_DEFAULT);
        $dob = "1990-01-01";
        
        // Insert first user (Success expected)
        $stmt = $this->conn->prepare("INSERT INTO USER (FIRST_NAME, LAST_NAME, EMAIL, USER_PASSWORD, DATE_OF_BIRTH, REGISTER_DATE) VALUES (?, ?, ?, ?, ?, CURDATE())");
        $stmt->bind_param("sssss", $firstName, $lastName, $email, $password, $dob);
        $stmt->execute();
        $stmt->close();
        
        // Try duplicate (Failure expected)
        $stmt2 = $this->conn->prepare("INSERT INTO USER (FIRST_NAME, LAST_NAME, EMAIL, USER_PASSWORD, DATE_OF_BIRTH, REGISTER_DATE) VALUES (?, ?, ?, ?, ?, CURDATE())");
        $stmt2->bind_param("sssss", $firstName, $lastName, $email, $password, $dob);
        
        // FIX: Use try-catch for PHP 8+ Exception handling
        try {
            $stmt2->execute();
            
            // If the line above works, the test FAILED (because it allowed a duplicate)
            $this->fail("User with duplicate email should not have been created");
            
        } catch (mysqli_sql_exception $e) {
            // We caught the exception! The database blocked the duplicate.
            // Check if it is error code 1062 (Duplicate Entry)
            $this->assertEquals(1062, $e->getCode(), "Should be a duplicate entry error");
        }
        
        $stmt2->close();
        
        // Clean up
        $this->conn->query("DELETE FROM USER WHERE EMAIL = '$email'");
    }
    
    public function testPasswordHashing()
    {
        $password = "password123";
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        
        $this->assertNotEquals($password, $hashed, "Password should be hashed");
        $this->assertTrue(password_verify($password, $hashed), "Hash verification should work");
    }
    
    protected function tearDown(): void
    {
        if ($this->conn) {
            $this->conn->close();
        }
    }
}