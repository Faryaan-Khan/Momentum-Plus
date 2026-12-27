CREATE DATABASE IF NOT EXISTS momentum_v2 CHARACTER SET utf8mb4;
USE momentum_v2;

CREATE TABLE IF NOT EXISTS Users (
    UserID INT AUTO_INCREMENT PRIMARY KEY,
    FirstName VARCHAR(50) NOT NULL,
    LastName VARCHAR(50) NOT NULL DEFAULT '',
    Email VARCHAR(100) NOT NULL UNIQUE,
    -- Empty for people who only use Google login
    Password VARCHAR(255) NOT NULL,
    DOB DATE NULL,
    GoogleID VARCHAR(255) NULL UNIQUE,
    Gender VARCHAR(20) NULL,
    Avatar VARCHAR(10) NOT NULL DEFAULT 'default',
    Photo MEDIUMBLOB NULL,
    FailedLogins INT NOT NULL DEFAULT 0,
    LastFailedLogin DATETIME NULL
);

CREATE TABLE IF NOT EXISTS Habits (
    HabitID INT AUTO_INCREMENT PRIMARY KEY,
    UserID INT NOT NULL,
    Name VARCHAR(100) NOT NULL,
    Category VARCHAR(30) NOT NULL,
    CreatedOn DATE NOT NULL,
    FOREIGN KEY (UserID) REFERENCES Users(UserID) ON DELETE CASCADE
);

-- A day without a row is a missed day
CREATE TABLE IF NOT EXISTS HabitLogs (
    HabitID INT NOT NULL,
    Day DATE NOT NULL,
    Status ENUM('done', 'skipped') NOT NULL,
    PRIMARY KEY (HabitID, Day),
    FOREIGN KEY (HabitID) REFERENCES Habits(HabitID) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS DayLogs (
    UserID INT NOT NULL,
    Day DATE NOT NULL,
    Mood TINYINT NULL,
    SleepHours DECIMAL(3,1) NULL,
    WaterLitres DECIMAL(4,2) NULL,
    Steps INT NULL,
    PRIMARY KEY (UserID, Day),
    FOREIGN KEY (UserID) REFERENCES Users(UserID) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS Activities (
    ActivityID INT AUTO_INCREMENT PRIMARY KEY,
    UserID INT NOT NULL,
    Day DATE NOT NULL,
    Name VARCHAR(50) NOT NULL,
    Minutes SMALLINT NOT NULL,
    FOREIGN KEY (UserID) REFERENCES Users(UserID) ON DELETE CASCADE
);

-- Who is logged in. SessionID is a hash, LastSeen is a Unix time
CREATE TABLE IF NOT EXISTS Sessions (
    SessionID CHAR(64) PRIMARY KEY,
    Data BLOB NOT NULL,
    LastSeen INT NOT NULL,
    INDEX (LastSeen)
);

-- How often one address tried something in the last minutes. Who is a hash, Ends is a Unix time
CREATE TABLE IF NOT EXISTS Tries (
    Who CHAR(64) PRIMARY KEY,
    Count INT NOT NULL,
    Ends INT NOT NULL,
    INDEX (Ends)
);

-- Links that were sent by email: confirming a sign-up, a new email address, or a forgotten password.
-- Token is a hash, so a leaked table cannot be used. Data is JSON. Ends is a Unix time
CREATE TABLE IF NOT EXISTS EmailLinks (
    Token CHAR(64) PRIMARY KEY,
    Purpose ENUM('signup', 'email', 'reset') NOT NULL,
    Email VARCHAR(100) NOT NULL,
    Data TEXT NOT NULL,
    Ends INT NOT NULL,
    INDEX (Email),
    INDEX (Ends)
);
