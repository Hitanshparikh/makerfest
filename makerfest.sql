-- SQL Script for Maker Fest Database

-- Create the database
CREATE DATABASE IF NOT EXISTS makerfest;
USE makerfest;

-- Create the users table
CREATE TABLE IF NOT EXISTS users (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create the projects table to store multi-stage form data
CREATE TABLE IF NOT EXISTS projects (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) UNIQUE,
    stage INT(11) DEFAULT 1,
    proposal_type VARCHAR(255),
    maker_category VARCHAR(255),
    project_name VARCHAR(255),
    hands_on_activity VARCHAR(5),
    project_description TEXT,
    project_status VARCHAR(50),
    video_link VARCHAR(255),
    website_url VARCHAR(255),
    other_info TEXT,
    num_team_members INT(11),
    leader_first_name VARCHAR(255),
    leader_last_name VARCHAR(255),
    leader_mobile VARCHAR(20),
    leader_email VARCHAR(255),
    leader_dob DATE,
    member2_first_name VARCHAR(255) DEFAULT 'NA',
    member2_last_name VARCHAR(255) DEFAULT 'NA',
    member2_mobile VARCHAR(20) DEFAULT 'NA',
    member2_email VARCHAR(255) DEFAULT 'NA',
    member2_dob DATE DEFAULT '1970-01-01',
    member3_first_name VARCHAR(255) DEFAULT 'NA',
    member3_last_name VARCHAR(255) DEFAULT 'NA',
    member3_mobile VARCHAR(20) DEFAULT 'NA',
    member3_email VARCHAR(255) DEFAULT 'NA',
    member3_dob DATE DEFAULT '1970-01-01',
    member4_first_name VARCHAR(255) DEFAULT 'NA',
    member4_last_name VARCHAR(255) DEFAULT 'NA',
    member4_mobile VARCHAR(20) DEFAULT 'NA',
    member4_email VARCHAR(255) DEFAULT 'NA',
    member4_dob DATE DEFAULT '1970-01-01',
    current_background VARCHAR(255),
    school_name VARCHAR(255),
    school_standard VARCHAR(255),
    college_name VARCHAR(255),
    college_university VARCHAR(255),
    college_year_course VARCHAR(255),
    org_name VARCHAR(255),
    designation VARCHAR(255),
    address TEXT,
    city VARCHAR(100),
    state VARCHAR(100),
    country VARCHAR(100),
    pin_code VARCHAR(20),
    project_photo VARCHAR(255),
    team_photo VARCHAR(255),
    previous_event TEXT,
    heard_from VARCHAR(255),
    queries TEXT,
    agreed_terms BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
