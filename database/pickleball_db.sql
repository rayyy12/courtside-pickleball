-- =============================================================
-- CourtSide Pickleball - Database Script (Microsoft SQL Server)
-- Database: PICKLEBALL_DB
-- Creates all tables, keys and constraints, then loads demo data.
-- =============================================================

IF DB_ID('PICKLEBALL_DB') IS NULL
    CREATE DATABASE PICKLEBALL_DB;
GO
USE PICKLEBALL_DB;
GO

-- ---------- USERS : login accounts (Player or Manager) ----------
CREATE TABLE USERS (
    User_ID       INT IDENTITY(1,1) PRIMARY KEY,
    Email         VARCHAR(100) NOT NULL UNIQUE,
    Password      VARCHAR(100) NOT NULL,
    Role          VARCHAR(20)  NOT NULL,             -- 'Player' | 'Manager'
    Date_Created  DATETIME     NULL DEFAULT GETDATE()
);
GO

-- ---------- USER_PROFILES : 1-to-1 personal details ----------
CREATE TABLE USER_PROFILES (
    Profile_ID        INT IDENTITY(1,1) PRIMARY KEY,
    User_ID           INT          NOT NULL UNIQUE FOREIGN KEY REFERENCES USERS(User_ID),
    Full_Name         VARCHAR(100) NOT NULL,
    Mobile_Number     VARCHAR(20)  NULL,
    City              VARCHAR(50)  NULL,
    Preferred_Sports  VARCHAR(50)  NULL DEFAULT 'Pickleball (Doubles)',
    Skill_Level       VARCHAR(30)  NULL DEFAULT 'All Levels',
    Avatar_Path       VARCHAR(255) NULL DEFAULT 'images/avatar.svg',
    Bio               VARCHAR(280) NULL
);
GO

-- ---------- VENUES : facility owned by a Manager ----------
CREATE TABLE VENUES (
    Venue_ID      INT IDENTITY(1,1) PRIMARY KEY,
    Manager_ID    INT          NOT NULL FOREIGN KEY REFERENCES USERS(User_ID),
    Venue_Name    VARCHAR(100) NOT NULL,
    Location      VARCHAR(150) NOT NULL,
    Description   VARCHAR(300) NULL,
    Opening_Hour  INT          NOT NULL DEFAULT 6,    -- 24h clock
    Closing_Hour  INT          NOT NULL DEFAULT 22,
    Venue_Photo   VARCHAR(255) NULL DEFAULT 'images/venue_1.jpg'
);
GO

-- ---------- COURTS : rentable courts inside a venue ----------
CREATE TABLE COURTS (
    Court_ID     INT IDENTITY(1,1) PRIMARY KEY,
    Venue_ID     INT           NOT NULL FOREIGN KEY REFERENCES VENUES(Venue_ID),
    Court_Name   VARCHAR(100)  NOT NULL,
    Court_Type   VARCHAR(50)   NOT NULL,              -- e.g. Indoor / Outdoor
    Hourly_Rate  DECIMAL(10,2) NOT NULL,
    Status       VARCHAR(20)   NOT NULL DEFAULT 'Active'
);
GO

-- ---------- COURT_BLOCKS : hours a manager marks unavailable ----------
CREATE TABLE COURT_BLOCKS (
    Block_ID    INT IDENTITY(1,1) PRIMARY KEY,
    Court_ID    INT          NOT NULL FOREIGN KEY REFERENCES COURTS(Court_ID),
    Block_Date  DATE         NOT NULL,
    Start_Time  TIME         NOT NULL,
    End_Time    TIME         NOT NULL,
    Reason      VARCHAR(150) NOT NULL
);
GO

-- ---------- COURT_BOOKINGS : player court rentals ----------
CREATE TABLE COURT_BOOKINGS (
    Booking_ID      INT IDENTITY(1,1) PRIMARY KEY,
    Court_ID        INT           NOT NULL FOREIGN KEY REFERENCES COURTS(Court_ID),
    Player_ID       INT           NOT NULL FOREIGN KEY REFERENCES USERS(User_ID),
    Booking_Date    DATE          NOT NULL,
    Start_Time      TIME          NOT NULL,
    End_Time        TIME          NOT NULL,
    Total_Amount    DECIMAL(10,2) NOT NULL,
    Booking_Status  VARCHAR(20)   NOT NULL DEFAULT 'Confirmed',  -- 'Confirmed' | 'Cancelled'
    Reference_No    VARCHAR(30)   NOT NULL,
    Notes           VARCHAR(200)  NULL,
    Date_Booked     DATETIME      NULL DEFAULT GETDATE()
);
GO

-- ---------- OPEN_PLAY_SESSIONS : group play events hosted by a venue ----------
CREATE TABLE OPEN_PLAY_SESSIONS (
    Session_ID      INT IDENTITY(1,1) PRIMARY KEY,
    Venue_ID        INT           NOT NULL FOREIGN KEY REFERENCES VENUES(Venue_ID),
    Court_ID        INT           NOT NULL FOREIGN KEY REFERENCES COURTS(Court_ID),
    Session_Title   VARCHAR(100)  NOT NULL,
    Session_Date    DATE          NOT NULL,
    Start_Time      TIME          NOT NULL,
    End_Time        TIME          NOT NULL,
    Skill_Level     VARCHAR(50)   NOT NULL,
    Price_Per_Slot  DECIMAL(10,2) NOT NULL,
    Max_Slots       INT           NOT NULL,
    Session_Photo   VARCHAR(255)  NULL DEFAULT 'images/openplay.jpg',
    Status          VARCHAR(20)   NOT NULL DEFAULT 'Open'
);
GO

-- ---------- OPEN_PLAY_REGISTRATIONS : players joining a session ----------
CREATE TABLE OPEN_PLAY_REGISTRATIONS (
    Registration_ID  INT IDENTITY(1,1) PRIMARY KEY,
    Session_ID       INT           NOT NULL FOREIGN KEY REFERENCES OPEN_PLAY_SESSIONS(Session_ID),
    Player_ID        INT           NOT NULL FOREIGN KEY REFERENCES USERS(User_ID),
    Slots_Reserved   INT           NOT NULL DEFAULT 1,
    Total_Fee        DECIMAL(10,2) NOT NULL,
    Reg_Status       VARCHAR(20)   NOT NULL DEFAULT 'Joined',    -- 'Joined' | 'Cancelled'
    Reference_No     VARCHAR(30)   NOT NULL,
    Date_Joined      DATETIME      NULL DEFAULT GETDATE()
);
GO

-- =============================================================
-- DEMO DATA  (demo logins: player123 / manager123)
-- =============================================================
SET IDENTITY_INSERT USERS ON;
INSERT INTO USERS (User_ID, Email, Password, Role, Date_Created) VALUES
(1, 'mirai@courtside.com', 'player123', 'Player', '2026-12-02 21:32:35.377'),
(2, 'claire@courtside.com', 'player123', 'Player', '2026-12-02 21:32:35.377'),
(3, 'rafael@courtside.com', 'player123', 'Player', '2026-12-02 21:32:35.377'),
(4, 'manager@courtside.com', 'manager123', 'Manager', '2026-12-02 21:32:35.377'),
(5, 'southwoods@courtside.com', 'manager123', 'Manager', '2026-12-02 21:32:35.377'),
(6, 'asano@courtside.com', 'player123', 'Player', '2026-12-02 22:43:45.140');
SET IDENTITY_INSERT USERS OFF;
GO

SET IDENTITY_INSERT USER_PROFILES ON;
INSERT INTO USER_PROFILES (Profile_ID, User_ID, Full_Name, Mobile_Number, City, Preferred_Sports, Skill_Level, Avatar_Path, Bio) VALUES
(1, 1, 'Mirai', '0917 321 4401', 'Dasmarinas, Cavite', 'Pickleball (Doubles)', 'Intermediate (3.5)', 'images/avatar.svg', 'Weekend doubles player working on kitchen consistency.'),
(2, 2, 'Claire Bautista', '0918 450 2219', 'Binan, Laguna', 'Pickleball (Mixed Doubles)', 'Beginner (2.5)', 'images/avatar.svg', 'New to pickleball and enjoying local open plays.'),
(3, 3, 'Rafael Lim', '0919 811 9032', 'Alabang, Muntinlupa', 'Pickleball (Singles & Doubles)', 'Advanced (4.0+)', 'images/avatar.svg', 'Competitive player looking for fast rallies.'),
(4, 4, 'Ramon Dela Cruz', '0917 900 1122', 'Dasmarinas, Cavite', 'Pickleball', 'Venue Manager', 'images/avatar.svg', 'Club manager at Greenfield Pickleball Club.'),
(5, 5, 'Elena Torres', '0917 900 3344', 'Binan, Laguna', 'Pickleball', 'Venue Manager', 'images/avatar.svg', 'Facility owner at Southwoods Pickleball Center.'),
(6, 6, 'Mirai Asano', '0927 000 0000', 'GENERAL TRIAS', 'Pickleball (Singles)', 'Beginner (2.0 - 2.5)', 'uploads/ball.jpg', 'I''m a beginner.');
SET IDENTITY_INSERT USER_PROFILES OFF;
GO

SET IDENTITY_INSERT VENUES ON;
INSERT INTO VENUES (Venue_ID, Manager_ID, Venue_Name, Location, Description, Opening_Hour, Closing_Hour, Venue_Photo) VALUES
(1, 4, 'Greenfield Pickleball Club', 'Governor''s Drive, Dasmarinas, Cavite', 'Covered acrylic pickleball courts with LED lighting, benches, and paddle rentals.', 6, 22, 'images/venue_1.jpg'),
(2, 5, 'Southwoods Dink Center', 'Southwoods, Binan, Laguna', 'Indoor cushioned pickleball courts for private group bookings and daily open play.', 6, 21, 'images/venue_2.jpg');
SET IDENTITY_INSERT VENUES OFF;
GO

SET IDENTITY_INSERT COURTS ON;
INSERT INTO COURTS (Court_ID, Venue_ID, Court_Name, Court_Type, Hourly_Rate, Status) VALUES
(1, 1, 'Greenfield Court 1', 'Covered Acrylic', '350.00', 'Active'),
(2, 1, 'Greenfield Court 2', 'Covered Acrylic', '350.00', 'Active'),
(3, 1, 'Greenfield Pro Court 3', 'Indoor Cushion', '420.00', 'Active'),
(4, 2, 'Southwoods Court A', 'Indoor Acrylic', '380.00', 'Active'),
(5, 2, 'Southwoods Court B', 'Indoor Acrylic', '380.00', 'Active');
SET IDENTITY_INSERT COURTS OFF;
GO

SET IDENTITY_INSERT COURT_BLOCKS ON;
INSERT INTO COURT_BLOCKS (Block_ID, Court_ID, Block_Date, Start_Time, End_Time, Reason) VALUES
(1, 1, '2026-12-02', '12:00:00.0000000', '13:00:00.0000000', 'Midday Court Cleaning'),
(2, 1, '2026-12-04', '14:00:00.0000000', '16:00:00.0000000', 'Net Post Maintenance');
SET IDENTITY_INSERT COURT_BLOCKS OFF;
GO

SET IDENTITY_INSERT COURT_BOOKINGS ON;
INSERT INTO COURT_BOOKINGS (Booking_ID, Court_ID, Player_ID, Booking_Date, Start_Time, End_Time, Total_Amount, Booking_Status, Reference_No, Notes, Date_Booked) VALUES
(1, 1, 1, '2026-12-03', '08:00:00.0000000', '10:00:00.0000000', '700.00', 'Cancelled', 'CS-RNT-101', 'Morning doubles practice', '2026-12-02 21:32:35.380'),
(2, 4, 2, '2026-12-04', '17:00:00.0000000', '18:00:00.0000000', '380.00', 'Confirmed', 'CS-RNT-102', 'Renting 2 paddles', '2026-12-02 21:32:35.380'),
(3, 2, 1, '2026-11-26', '09:00:00.0000000', '11:00:00.0000000', '700.00', 'Completed', 'CS-RNT-094', 'Weekend match', '2026-12-02 21:32:35.380');
SET IDENTITY_INSERT COURT_BOOKINGS OFF;
GO

SET IDENTITY_INSERT OPEN_PLAY_SESSIONS ON;
INSERT INTO OPEN_PLAY_SESSIONS (Session_ID, Venue_ID, Court_ID, Session_Title, Session_Date, Start_Time, End_Time, Skill_Level, Price_Per_Slot, Max_Slots, Session_Photo, Status) VALUES
(1, 1, 3, 'Morning Club Open Play', '2026-12-03', '07:00:00.0000000', '10:00:00.0000000', 'All Levels', '200.00', 16, 'images/openplay.jpg', 'Open'),
(2, 2, 4, 'Southwoods Beginner Social', '2026-12-04', '08:00:00.0000000', '11:00:00.0000000', 'Beginner (2.0 - 2.5)', '180.00', 12, 'images/hero_court.jpg', 'Open'),
(3, 1, 2, 'Evening Intermediate Rally', '2026-12-05', '18:00:00.0000000', '21:00:00.0000000', 'Intermediate (3.0 - 3.5)', '220.00', 16, 'images/venue_1.jpg', 'Open'),
(4, 1, 3, 'Last Week Community Dinks', '2026-11-27', '07:00:00.0000000', '10:00:00.0000000', 'All Levels', '200.00', 16, 'images/openplay.jpg', 'Closed');
SET IDENTITY_INSERT OPEN_PLAY_SESSIONS OFF;
GO

SET IDENTITY_INSERT OPEN_PLAY_REGISTRATIONS ON;
INSERT INTO OPEN_PLAY_REGISTRATIONS (Registration_ID, Session_ID, Player_ID, Slots_Reserved, Total_Fee, Reg_Status, Reference_No, Date_Joined) VALUES
(1, 1, 1, 2, '400.00', 'Joined', 'CS-OP-201', '2026-12-02 21:32:35.380'),
(2, 1, 2, 1, '200.00', 'Joined', 'CS-OP-202', '2026-12-02 21:32:35.380'),
(3, 2, 2, 1, '180.00', 'Joined', 'CS-OP-203', '2026-12-02 21:32:35.380'),
(4, 3, 3, 1, '220.00', 'Joined', 'CS-OP-204', '2026-12-02 21:32:35.380'),
(5, 4, 1, 1, '200.00', 'Joined', 'CS-OP-189', '2026-12-02 21:32:35.380');
SET IDENTITY_INSERT OPEN_PLAY_REGISTRATIONS OFF;
GO

