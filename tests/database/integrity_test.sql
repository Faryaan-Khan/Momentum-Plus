-- tests/database/integrity_tests.sql
-- Test 1: Check for orphaned user habits
SELECT 'Test 1: Orphaned User Habits' AS test_name;
SELECT COUNT(*) as orphaned_count 
FROM USER_HABIT uh
LEFT JOIN USER u ON uh.USER_ID = u.USER_ID
WHERE u.USER_ID IS NULL;

-- Test 2: Check for orphaned habit logs
SELECT 'Test 2: Orphaned Habit Logs' AS test_name;
SELECT COUNT(*) as orphaned_count 
FROM HABIT_LOG hl
LEFT JOIN USER_HABIT uh ON hl.USER_HABIT_ID = uh.USER_HABIT_ID
WHERE uh.USER_HABIT_ID IS NULL;

-- Test 3: Check for habits without category
SELECT 'Test 3: Habits without Category' AS test_name;
SELECT COUNT(*) as orphaned_count 
FROM HABIT h
LEFT JOIN HABIT_CATEGORY hc ON h.CATEGORY_ID = hc.CATEGORY_ID
WHERE hc.CATEGORY_ID IS NULL;

-- Test 4: Check for streaks without user habits
SELECT 'Test 4: Streaks without User Habits' AS test_name;
SELECT COUNT(*) as orphaned_count 
FROM STREAK s
LEFT JOIN USER_HABIT uh ON s.USER_HABIT_ID = uh.USER_HABIT_ID
WHERE uh.USER_HABIT_ID IS NULL;

-- Test 5: Check for user rewards without user
SELECT 'Test 5: User Rewards without User' AS test_name;
SELECT COUNT(*) as orphaned_count 
FROM USER_REWARD ur
LEFT JOIN USER u ON ur.USER_ID = u.USER_ID
WHERE u.USER_ID IS NULL;

-- All tests should return 0