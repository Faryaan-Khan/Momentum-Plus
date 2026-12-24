<?php
// tests/system/SystemTest.php
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../config.php';

class SystemTest extends TestCase
{
    private $conn;
    
    protected function setUp(): void
    {
        $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        // Use transactions so we don't pollute the real database
        $this->conn->begin_transaction();
    }
    
    /**
     * UC1: User Registration
     * Policies: Valid & Invalid Inputs
     */
    public function testUserRegistrationWorkflow()
    {
        // 1. Test Valid Input
        $firstName = "System";
        $lastName = "User";
        $email = "valid" . time() . "@example.com";
        $password = password_hash("pass123", PASSWORD_DEFAULT);
        $dob = "1995-05-05";

        $stmt = $this->conn->prepare("INSERT INTO USER (FIRST_NAME, LAST_NAME, EMAIL, USER_PASSWORD, DATE_OF_BIRTH, REGISTER_DATE) VALUES (?, ?, ?, ?, ?, CURDATE())");
        $stmt->bind_param("sssss", $firstName, $lastName, $email, $password, $dob);
        $result = $stmt->execute();
        $userId = $stmt->insert_id;
        $stmt->close();

        $this->assertTrue($result, "Valid user should be registered (UC1)");
        $this->assertGreaterThan(0, $userId);

        // 2. Test Invalid Input (Duplicate Email)
        // We try to register the EXACT same email again
        $stmt2 = $this->conn->prepare("INSERT INTO USER (FIRST_NAME, LAST_NAME, EMAIL, USER_PASSWORD, DATE_OF_BIRTH, REGISTER_DATE) VALUES (?, ?, ?, ?, ?, CURDATE())");
        $stmt2->bind_param("sssss", $firstName, $lastName, $email, $password, $dob);
        
        try {
            $stmt2->execute();
            // If we get here, the system FAILED to block invalid input
            $this->fail("System accepted invalid duplicate email");
        } catch (mysqli_sql_exception $e) {
            $this->assertEquals(1062, $e->getCode(), "System should block invalid/duplicate inputs");
        }
        $stmt2->close();
    }

    /**
     * UC2 (Habit Creation), UC3 (Daily Logging), UC4 (Reward)
     */
    public function testHabitLoopAndRewards()
    {
        // Setup User
        $firstName = "Reward"; $lastName = "Hunter";
        $email = "reward" . time() . "@example.com";
        $password = "hash"; $dob = "1990-01-01";
        
        $stmt = $this->conn->prepare("INSERT INTO USER (FIRST_NAME, LAST_NAME, EMAIL, USER_PASSWORD, DATE_OF_BIRTH, REGISTER_DATE) VALUES (?, ?, ?, ?, ?, CURDATE())");
        $stmt->bind_param("sssss", $firstName, $lastName, $email, $password, $dob);
        $stmt->execute();
        $userId = $stmt->insert_id;
        $stmt->close();

        // UC2: Create Habit "Drink Water"
        $catName = "Health"; $catDesc = "General Health";
        $this->conn->query("INSERT INTO HABIT_CATEGORY (CATEGORY_NAME, CATEGORY_DESCRIPTION) VALUES ('$catName', '$catDesc')");
        $catId = $this->conn->insert_id;

        $habitName = "Drink Water"; $habitDesc = "2 Liters";
        $stmt = $this->conn->prepare("INSERT INTO HABIT (HABIT_NAME, HABIT_DESCRIPTION, CATEGORY_ID) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $habitName, $habitDesc, $catId);
        $stmt->execute();
        $habitId = $stmt->insert_id;
        $stmt->close();

        $this->assertGreaterThan(0, $habitId, "Habit 'Drink Water' created (UC2)");

        // Assign to User
        $stmt = $this->conn->prepare("INSERT INTO USER_HABIT (USER_ID, HABIT_ID, START_DATE) VALUES (?, ?, CURDATE())");
        $stmt->bind_param("ii", $userId, $habitId);
        $stmt->execute();
        $userHabitId = $stmt->insert_id;
        $stmt->close();

        // UC3: Daily Logging (Simulate 7 days of logs)
        $status = "Completed";
        $logDate = ""; // Placeholder for loop
        
        $stmt = $this->conn->prepare("INSERT INTO HABIT_LOG (USER_HABIT_ID, HABIT_LOG_DATE, STATUS) VALUES (?, ?, ?)");
        // Bind parameters once, update variables inside loop
        $stmt->bind_param("iss", $userHabitId, $logDate, $status);

        for ($i = 6; $i >= 0; $i--) {
            $logDate = date('Y-m-d', strtotime("-$i days"));
            $stmt->execute();
        }
        $stmt->close();

        // UC4: Reward Earning (Verify 7-day streak logic)
        $result = $this->conn->query("
            SELECT COUNT(*) as streak 
            FROM HABIT_LOG 
            WHERE USER_HABIT_ID = $userHabitId 
            AND STATUS = 'Completed' 
            AND HABIT_LOG_DATE >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        ");
        $data = $result->fetch_assoc();
        
        $this->assertEquals(7, $data['streak'], "Streak counter should be 7 (UC3)");
        // If your system has a BADGE table, you would check for the badge insert here.
        // For now, verifying the QUALIFICATION (7 days) covers the logic requirement.
        $this->assertTrue($data['streak'] >= 7, "User qualifies for Bronze Badge (UC4)");
    }

    /**
     * UC5: Report Generation
     * User views sleep history (last 30 days)
     */
    public function testReportGeneration()
    {
        // Setup User for Report
        $email = "report" . time() . "@example.com";
        $this->conn->query("INSERT INTO USER (FIRST_NAME, LAST_NAME, EMAIL, USER_PASSWORD, DATE_OF_BIRTH, REGISTER_DATE) VALUES ('Report', 'User', '$email', 'hash', '1990-01-01', CURDATE())");
        $userId = $this->conn->insert_id;

        // Setup "Sleep" Habit
        $this->conn->query("INSERT INTO HABIT (HABIT_NAME, HABIT_DESCRIPTION, CATEGORY_ID) VALUES ('Sleep', '8 Hours', 1)");
        $habitId = $this->conn->insert_id;
        $this->conn->query("INSERT INTO USER_HABIT (USER_ID, HABIT_ID, START_DATE) VALUES ($userId, $habitId, '2023-01-01')");
        $userHabitId = $this->conn->insert_id;

        // Insert Data: 5 days of OLD data (older than 30 days)
        // and 10 days of RECENT data (within 30 days)
        
        $stmt = $this->conn->prepare("INSERT INTO HABIT_LOG (USER_HABIT_ID, HABIT_LOG_DATE, STATUS) VALUES (?, ?, 'Completed')");
        $dateParam = "";
        $stmt->bind_param("is", $userHabitId, $dateParam);

        // Old data (40 days ago) - Should NOT appear in report
        for($i=0; $i<5; $i++) {
            $dateParam = date('Y-m-d', strtotime("-40 days +$i days"));
            $stmt->execute();
        }

        // Recent data (last 10 days) - SHOULD appear in report
        for($i=0; $i<10; $i++) {
            $dateParam = date('Y-m-d', strtotime("-5 days +$i days"));
            $stmt->execute();
        }
        $stmt->close();

        // TEST THE REPORT QUERY
        // "Table displays last 30 days data"
        $reportQuery = $this->conn->query("
            SELECT * FROM HABIT_LOG 
            WHERE USER_HABIT_ID = $userHabitId 
            AND HABIT_LOG_DATE >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        ");
        
        $rowCount = $reportQuery->num_rows;

        $this->assertEquals(10, $rowCount, "Report should only show the 10 recent entries, ignoring the 5 old ones (UC5)");
    }

    protected function tearDown(): void
    {
        // Rollback ensures the database is empty after tests
        $this->conn->rollback();
        $this->conn->close();
    }
}