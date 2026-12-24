// tests/ui/habitManagementTest.js
const { Builder, By, until } = require('selenium-webdriver');
const chrome = require('selenium-webdriver/chrome');
const fs = require('fs');

async function testHabitCRUD() {
    // Configure Chrome options
    let options = new chrome.Options();
    // Uncomment for headless mode (no browser window)
    // options.addArguments('--headless');
    
    // Create driver
    let driver = await new Builder()
        .forBrowser('chrome')
        .setChromeOptions(options)
        .build();
    
    try {
        console.log('🚀 Starting Habit CRUD Test...\n');
        
        // Step 1: Login
        console.log('1. Logging in...');
        await driver.get('http://localhost/momentum-plus/');
        
        // Switch to login tab
        await driver.findElement(By.css('button[onclick*="login"]')).click();
        await driver.sleep(1000);
        
        // Enter credentials (USE YOUR TEST ACCOUNT)
        await driver.findElement(By.id('login_email')).sendKeys('test@example.com');
        await driver.findElement(By.id('login_password')).sendKeys('password123');
        await driver.findElement(By.css('button[name="login"]')).click();
        
        // Wait for dashboard
        await driver.wait(until.elementLocated(By.css('.dashboard')), 10000);
        console.log('✅ Login successful');
        await takeScreenshot(driver, '1-login-success.png');
        
        // Step 2: Navigate to Module 1
        console.log('\n2. Navigating to Module 1...');
        await driver.findElement(By.linkText('User & Habits')).click();
        await driver.wait(until.elementLocated(By.id('habit_name')), 5000);
        console.log('✅ Module 1 loaded');
        await takeScreenshot(driver, '2-module1-loaded.png');
        
        // Step 3: Add new habit
        console.log('\n3. Adding new habit...');
        const habitName = 'Test Habit ' + Date.now();
        
        await driver.findElement(By.id('habit_name')).sendKeys(habitName);
        await driver.findElement(By.id('description')).sendKeys('This is a test habit created by automated testing');
        
        // Select category
        const categorySelect = await driver.findElement(By.id('category_id'));
        await categorySelect.findElement(By.css('option[value="1"]')).click(); // Select first category
        
        await driver.findElement(By.name('add_habit')).click();
        
        // Check for success message
        await driver.wait(until.elementLocated(By.css('.alert-success')), 5000);
        console.log('✅ Habit added successfully');
        await takeScreenshot(driver, '3-habit-added.png');
        
        // Step 4: Verify habit appears in list
        console.log('\n4. Verifying habit in list...');
        const tableText = await driver.findElement(By.css('.data-table')).getText();
        
        if (tableText.includes(habitName)) {
            console.log('✅ Habit appears in list');
        } else {
            throw new Error('Habit not found in table');
        }
        
        // Step 5: Edit habit
        console.log('\n5. Editing habit...');
        const editButtons = await driver.findElements(By.css('.btn-secondary'));
        if (editButtons.length > 0) {
            await editButtons[0].click();
            
            await driver.wait(until.elementLocated(By.id('edit_habit_name')), 3000);
            await driver.findElement(By.id('edit_habit_name')).clear();
            await driver.findElement(By.id('edit_habit_name')).sendKeys('Updated ' + habitName);
            await driver.findElement(By.name('update_habit')).click();
            
            await driver.wait(until.elementLocated(By.css('.alert-success')), 3000);
            console.log('✅ Habit updated successfully');
            await takeScreenshot(driver, '4-habit-updated.png');
        }
        
        // Step 6: Delete habit
        console.log('\n6. Deleting habit...');
        const deleteButtons = await driver.findElements(By.css('.btn-danger'));
        if (deleteButtons.length > 0) {
            await deleteButtons[0].click();
            
            // Wait for and accept confirmation alert
            await driver.wait(until.alertIsPresent(), 3000);
            const alert = await driver.switchTo().alert();
            await alert.accept();
            
            await driver.wait(until.elementLocated(By.css('.alert-success')), 3000);
            console.log('✅ Habit deleted successfully');
            await takeScreenshot(driver, '5-habit-deleted.png');
        }
        
        // Step 7: Test Module 2 - Reports
        console.log('\n7. Testing Reports (Module 2)...');
        await driver.findElement(By.linkText('Daily Logging')).click();
        await driver.wait(until.elementLocated(By.css('.report-content')), 5000);
        
        // Switch to sleep report tab
        const reportTabs = await driver.findElements(By.css('.report-tab'));
        if (reportTabs.length >= 2) {
            await reportTabs[1].click(); // Click Sleep History tab
            await driver.sleep(1000);
            console.log('✅ Reports loaded successfully');
            await takeScreenshot(driver, '6-reports-loaded.png');
        }
        
        console.log('\n🎉 ALL TESTS PASSED!');
        
    } catch (error) {
        console.error('\n❌ Test failed:', error.message);
        await takeScreenshot(driver, 'test-failure.png');
        throw error;
    } finally {
        await driver.quit();
    }
}

async function takeScreenshot(driver, filename) {
    const screenshot = await driver.takeScreenshot();
    const path = `screenshots/${filename}`;
    fs.writeFileSync(path, screenshot, 'base64');
    console.log(`   Screenshot saved: ${path}`);
}

// Run the test
testHabitCRUD().catch(console.error);