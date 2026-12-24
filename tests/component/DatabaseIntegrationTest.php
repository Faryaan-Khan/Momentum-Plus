<?php
// tests/component/DatabaseIntegrationTest.php
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../config.php';

class DatabaseIntegrationTest extends TestCase
{
    private $conn;
    
    protected function setUp(): void
    {
        $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        // Start transaction for rollback (keeps DB clean)
        $this->conn->begin_transaction();
    }
    
    public function testUserHabitRelationship()
    {
        // 1. Create test user
        $firstName = "Test";
        $lastName = "User";
        $email = "testuser" . time() . "@example.com";
        $password = password_hash("password123", PASSWORD_DEFAULT);
        $dob = "1990-01-01";

        $stmt = $this->conn->prepare("INSERT INTO USER (FIRST_NAME, LAST_NAME, EMAIL, USER_PASSWORD, DATE_OF_BIRTH, REGISTER_DATE) VALUES (?, ?, ?, ?, ?, CURDATE())");
        
        $stmt->bind_param("sssss", $firstName, $lastName, $email, $password, $dob);
        $stmt->execute();
        $userId = $stmt->insert_id;
        $stmt->close();
        
        // 2. Create habit category
        $this->conn->query("INSERT INTO HABIT_CATEGORY (CATEGORY_NAME, CATEGORY_DESCRIPTION) VALUES ('Test Category', 'Description')");
        $categoryId = $this->conn->insert_id;
        
        // 3. Create habit
        $habitName = "Test Habit";
        $habitDesc = "Test Description";

        $stmt = $this->conn->prepare("INSERT INTO HABIT (HABIT_NAME, HABIT_DESCRIPTION, CATEGORY_ID) VALUES (?, ?, ?)");
      
        $stmt->bind_param("ssi", $habitName, $habitDesc, $categoryId);
        $stmt->execute();
        $habitId = $stmt->insert_id;
        $stmt->close();
        
        // 4. Link user to habit
        $stmt = $this->conn->prepare("INSERT INTO USER_HABIT (USER_ID, HABIT_ID, START_DATE) VALUES (?, ?, CURDATE())");
        $stmt->bind_param("ii", $userId, $habitId);
        $result = $stmt->execute();
        $userHabitId = $stmt->insert_id;
        $stmt->close();
        
        // Assert relationships
        $this->assertTrue($result, "User-Habit relationship should be created");
        $this->assertGreaterThan(0, $userHabitId);
    }
    
    public function testHabitLoggingSystem()
    {
        // This test verifies the complete logging workflow
        $firstName = "Log";
        $lastName = "Test";
        $email = "logtest" . time() . "@example.com";
        $password = password_hash("password123", PASSWORD_DEFAULT);
        $dob = "1990-01-01";
        
        // 1. Create user
        $stmt = $this->conn->prepare("INSERT INTO USER (FIRST_NAME, LAST_NAME, EMAIL, USER_PASSWORD, DATE_OF_BIRTH, REGISTER_DATE) VALUES (?, ?, ?, ?, ?, CURDATE())");
        
        $stmt->bind_param("sssss", $firstName, $lastName, $email, $password, $dob);
        $stmt->execute();
        $userId = $stmt->insert_id;
        $stmt->close();
        
        // 2. Create habit category
        $this->conn->query("INSERT INTO HABIT_CATEGORY (CATEGORY_NAME, CATEGORY_DESCRIPTION) VALUES ('Fitness', 'Exercise')");
        $categoryId = $this->conn->insert_id;
        
        // 3. Create habit
        $habitName = "Morning Run";
        $habitDesc = "Run 30 minutes";

        $stmt = $this->conn->prepare("INSERT INTO HABIT (HABIT_NAME, HABIT_DESCRIPTION, CATEGORY_ID) VALUES (?, ?, ?)");
        
        $stmt->bind_param("ssi", $habitName, $habitDesc, $categoryId);
        $stmt->execute();
        $habitId = $stmt->insert_id;
        $stmt->close();
        
        // 4. Link habit
        $stmt = $this->conn->prepare("INSERT INTO USER_HABIT (USER_ID, HABIT_ID, START_DATE) VALUES (?, ?, CURDATE())");
        $stmt->bind_param("ii", $userId, $habitId);
        $stmt->execute();
        $userHabitId = $stmt->insert_id;
        $stmt->close();
        
        // 5. Log habit completion
        $status = "Completed"; // Variable for bind_param

        $stmt = $this->conn->prepare("INSERT INTO HABIT_LOG (USER_HABIT_ID, HABIT_LOG_DATE, STATUS) VALUES (?, CURDATE(), ?)");
        // FIX: Using variables
        $stmt->bind_param("is", $userHabitId, $status);
        $result = $stmt->execute();
        $logId = $stmt->insert_id;
        $stmt->close();
        
        // 6. Update last completed date
        $this->conn->query("UPDATE USER_HABIT SET LAST_COMPLETED_DATE = CURDATE() WHERE USER_HABIT_ID = $userHabitId");
        
        // Verify
        $result = $this->conn->query("SELECT COUNT(*) as count FROM HABIT_LOG WHERE USER_HABIT_ID = $userHabitId");
        $row = $result->fetch_assoc();
        
        $this->assertEquals(1, $row['count'], "Should have one log entry");
        $this->assertTrue($result !== false, "Log should be created successfully");
    }
    
    protected function tearDown(): void
    {
        // Rollback all test data so your database stays clean
        $this->conn->rollback();
        $this->conn->close();
    }
}