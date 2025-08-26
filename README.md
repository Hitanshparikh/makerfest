# Maker Fest Vadodara 2026 Registration Portal

A single-file PHP web application for project registration and team management for Maker Fest Vadodara 2026. This project is designed to be simple, easy to deploy, and extensible for future improvements.

## Features
- User registration and login
- Multi-stage project registration form
- Dynamic teammate fields based on team size
- File uploads for project and team photos
- Responsive, modern UI with required field indicators
- Session-based user state management
- MySQL database integration

## Folder Structure
```
index.php           # Main application file (all logic/UI)
uploads/            # Directory for uploaded images
  project_photos/   # Project photo uploads
  team_photos/      # Team photo uploads
```

## Setup Instructions
1. **Requirements**
   - PHP 7.4+
   - MySQL database
   - Web server (e.g., Apache, XAMPP)

2. **Database Setup**
   - Create a MySQL database (default: `makerfest`).
   - Create the following tables:

```sql
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(255) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL
);

CREATE TABLE projects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  stage INT DEFAULT 1,
  proposal_type VARCHAR(255),
  maker_category VARCHAR(255),
  project_name VARCHAR(255),
  hands_on_activity VARCHAR(10),
  project_description TEXT,
  project_status VARCHAR(50),
  video_link VARCHAR(255),
  website_url VARCHAR(255),
  other_info TEXT,
  num_team_members INT,
  leader_first_name VARCHAR(255),
  leader_last_name VARCHAR(255),
  leader_mobile VARCHAR(20),
  leader_email VARCHAR(255),
  leader_dob DATE,
  member2_first_name VARCHAR(255),
  member2_last_name VARCHAR(255),
  member2_mobile VARCHAR(20),
  member2_email VARCHAR(255),
  member2_dob DATE,
  member3_first_name VARCHAR(255),
  member3_last_name VARCHAR(255),
  member3_mobile VARCHAR(20),
  member3_email VARCHAR(255),
  member3_dob DATE,
  member4_first_name VARCHAR(255),
  member4_last_name VARCHAR(255),
  member4_mobile VARCHAR(20),
  member4_email VARCHAR(255),
  member4_dob DATE,
  current_background VARCHAR(255),
  school_name VARCHAR(255),
  school_standard VARCHAR(255),
  college_name VARCHAR(255),
  college_university VARCHAR(255),
  college_year_course VARCHAR(255),
  org_name VARCHAR(255),
  designation VARCHAR(255),
  address VARCHAR(255),
  city VARCHAR(255),
  state VARCHAR(255),
  country VARCHAR(255),
  pin_code VARCHAR(20),
  project_photo VARCHAR(255),
  team_photo VARCHAR(255),
  previous_event TEXT,
  heard_from VARCHAR(255),
  queries TEXT,
  agreed_terms TINYINT(1),
  FOREIGN KEY (user_id) REFERENCES users(id)
);
```

3. **Configuration**
   - Update database credentials in `index.php`:
     ```php
     $servername = "localhost";
     $username = "root";
     $password = "";
     $dbname = "makerfest";
     ```
   - Ensure `uploads/project_photos/` and `uploads/team_photos/` directories exist and are writable.

4. **Running the Application**
   - Place `index.php` in your web server's root directory (e.g., `htdocs` for XAMPP).
   - Start your web server and navigate to `http://localhost/make/index.php`.

## Code Structure
- All logic (authentication, form handling, file upload, database operations) is in `index.php` for simplicity.
- The UI is responsive and uses modern CSS for a clean look.
- Form stages are managed via the `stage` variable and session state.
- Teammate fields are shown/hidden dynamically based on the number of team members selected.

## Customization & Extensibility
- To add new fields, update the form HTML and the `saveFormData` function.
- For more advanced features (admin panel, email notifications, etc.), consider splitting logic into multiple files and using a framework.

## Troubleshooting
- If the back button does not work, ensure JavaScript is enabled in your browser.
- If file uploads fail, check directory permissions for `uploads/`.
- For database errors, verify credentials and table structure.

## License
MIT License

## Authors
- Initial version by Maker Fest Vadodara Team
- Contributions welcome!
