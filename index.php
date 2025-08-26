<?php
// PHP Configuration & Database Setup
// This is a single-file application for simplicity.
// In a real-world scenario, you would separate logic into multiple files.

// 1. Database Connection and Configuration
// IMPORTANT: Replace the following values with your database credentials.
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "makerfest";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// 2. Start PHP Session to manage user state
session_start();

// 3. Handle User Authentication (Login, Register, Logout)
function registerUser($conn, $email, $password) {
    // Check if email already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        return "Email already registered.";
    }

    // Hash the password for security
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // Insert new user into the database
    $stmt = $conn->prepare("INSERT INTO users (email, password) VALUES (?, ?)");
    $stmt->bind_param("ss", $email, $hashed_password);

    if ($stmt->execute()) {
        return "Registration successful. You can now log in.";
    } else {
        return "Error: " . $stmt->error;
    }
}

function loginUser($conn, $email, $password) {
    // Find the user by email
    $stmt = $conn->prepare("SELECT id, password FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        // Verify the hashed password
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            // Create or retrieve the project record for the user
            $project_stmt = $conn->prepare("SELECT id, stage FROM projects WHERE user_id = ?");
            $project_stmt->bind_param("i", $user['id']);
            $project_stmt->execute();
            $project_result = $project_stmt->get_result();

            if ($project_result->num_rows == 0) {
                // First-time user, create a new project record
                $conn->query("INSERT INTO projects (user_id) VALUES ({$user['id']})");
            }
            return true;
        }
    }
    return false;
}

function logoutUser() {
    session_destroy();
    header("Location: " . $_SERVER['PHP_SELF']); // Redirect to clear the page
    exit();
}

// 4. Handle Form Submission and Data Saving
function saveFormData($conn, $user_id, $stage) {
    // Initialize an associative array to hold the data
    $data = [];

    // Map form fields to database columns for each stage
    if ($stage == 1) {
        $data['proposal_type'] = isset($_POST['proposal_type']) ? implode(",", $_POST['proposal_type']) : null;
        $data['maker_category'] = $_POST['maker_category'];
        $data['project_name'] = $_POST['project_name'];
        $data['hands_on_activity'] = $_POST['hands_on_activity'];
        $data['project_description'] = $_POST['project_description'];
    } elseif ($stage == 2) {
        $data['project_status'] = $_POST['project_status'];
        $data['video_link'] = $_POST['video_link'];
        $data['website_url'] = $_POST['website_url'];
        $data['other_info'] = $_POST['other_info'];
        $data['num_team_members'] = $_POST['num_team_members'];
    } elseif ($stage == 3) {
        $data['leader_first_name'] = $_POST['leader_first_name'];
        $data['leader_last_name'] = $_POST['leader_last_name'];
        $data['leader_mobile'] = $_POST['leader_mobile'];
        $data['leader_email'] = $_POST['leader_email'];
        $data['leader_dob'] = $_POST['leader_dob'];
    } elseif ($stage == 4) {
        $data['member2_first_name'] = $_POST['member2_first_name'];
        $data['member2_last_name'] = $_POST['member2_last_name'];
        $data['member2_mobile'] = $_POST['member2_mobile'];
        $data['member2_email'] = $_POST['member2_email'];
        $data['member2_dob'] = $_POST['member2_dob'];
        $data['member3_first_name'] = $_POST['member3_first_name'];
        $data['member3_last_name'] = $_POST['member3_last_name'];
        $data['member3_mobile'] = $_POST['member3_mobile'];
        $data['member3_email'] = $_POST['member3_email'];
        $data['member3_dob'] = $_POST['member3_dob'];
        $data['member4_first_name'] = $_POST['member4_first_name'];
        $data['member4_last_name'] = $_POST['member4_last_name'];
        $data['member4_mobile'] = $_POST['member4_mobile'];
        $data['member4_email'] = $_POST['member4_email'];
        $data['member4_dob'] = $_POST['member4_dob'];
    } elseif ($stage == 5) {
        $data['current_background'] = $_POST['current_background'];
        $data['school_name'] = $_POST['school_name'];
        $data['school_standard'] = $_POST['school_standard'];
        $data['college_name'] = $_POST['college_name'];
        $data['college_university'] = $_POST['college_university'];
        $data['college_year_course'] = $_POST['college_year_course'];
        $data['org_name'] = $_POST['org_name'];
        $data['designation'] = $_POST['designation'];
    } elseif ($stage == 6) {
        // File Uploads - Requires a separate handler
        $project_photo_path = handleFileUpload('project_photo', 'uploads/project_photos/');
        $team_photo_path = handleFileUpload('team_photo', 'uploads/team_photos/');
        
        $data['address'] = $_POST['address'];
        $data['city'] = $_POST['city'];
        $data['state'] = $_POST['state'];
        $data['country'] = $_POST['country'];
        $data['pin_code'] = $_POST['pin_code'];
        $data['project_photo'] = $project_photo_path;
        $data['team_photo'] = $team_photo_path;
    } elseif ($stage == 7) {
        $data['previous_event'] = $_POST['previous_event'];
        $data['heard_from'] = isset($_POST['heard_from']) ? implode(",", $_POST['heard_from']) : null;
        $data['queries'] = $_POST['queries'];
        $data['agreed_terms'] = isset($_POST['agreed_terms']) ? 1 : 0;
    }

    // Build the SQL UPDATE statement dynamically
    $set_clause = "";
    $types = "";
    $params = [];
    foreach ($data as $key => $value) {
        $set_clause .= "`{$key}` = ?, ";
        $params[] = $value;
        $types .= 's'; // Assume all are strings for simplicity
    }
    // Add the next stage to the update query
    $next_stage = $stage + 1;
    $set_clause .= "`stage` = ?";
    $params[] = $next_stage;
    $types .= 'i';

    // Add user_id to the parameters for the WHERE clause
    $params[] = $user_id;
    $types .= 'i';
    
    $sql = "UPDATE projects SET {$set_clause} WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);

    if ($stmt->execute()) {
        return true;
    } else {
        echo "Error saving data: " . $conn->error;
        return false;
    }
}

function handleFileUpload($file_input_name, $destination_dir) {
    if (!isset($_FILES[$file_input_name]) || $_FILES[$file_input_name]['error'] != UPLOAD_ERR_OK) {
        return null; // No file uploaded or an error occurred
    }

    $file_tmp_name = $_FILES[$file_input_name]['tmp_name'];
    $file_name = uniqid() . '-' . basename($_FILES[$file_input_name]['name']);
    $destination_path = $destination_dir . $file_name;

    // Check if the destination directory exists and is writable
    if (!is_dir($destination_dir)) {
        mkdir($destination_dir, 0777, true);
    }
    
    if (move_uploaded_file($file_tmp_name, $destination_path)) {
        return $destination_path; // Return the path to be saved in the DB
    } else {
        return null; // File move failed
    }
}

// Check for POST requests to handle form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'register') {
        $message = registerUser($conn, $_POST['email'], $_POST['password']);
    } elseif ($action == 'login') {
        if (loginUser($conn, $_POST['email'], $_POST['password'])) {
            // Redirect to the form page with the correct stage
            $user_id = $_SESSION['user_id'];
            $project_stmt = $conn->prepare("SELECT stage FROM projects WHERE user_id = ?");
            $project_stmt->bind_param("i", $user_id);
            $project_stmt->execute();
            $result = $project_stmt->get_result()->fetch_assoc();
            $current_stage = $result['stage'] ?? 1;
            header("Location: ?page=form&stage=" . $current_stage);
            exit();
        } else {
            $message = "Invalid email or password.";
        }
    } elseif ($action == 'save') {
        if (isset($_SESSION['user_id'])) {
            $user_id = $_SESSION['user_id'];
            $stage = $_POST['stage'];
            if (saveFormData($conn, $user_id, $stage)) {
                $next_stage = $stage + 1;
                // If it's the final stage, redirect to a success page
                if ($next_stage > 7) {
                    header("Location: ?page=success");
                    exit();
                } else {
                    header("Location: ?page=form&stage=" . $next_stage);
                    exit();
                }
            }
        }
    }
}

// Handle logout
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    logoutUser();
}

// Determine which page to display
$page = $_GET['page'] ?? 'home';
if (isset($_SESSION['user_id'])) {
    $page = $_GET['page'] ?? 'form'; // If logged in, default to form page
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maker Fest Vadodara 2026 Registration</title>
    <style>
        body {
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
            background: #f6f7fb url('https://www.transparenttextures.com/patterns/symphony.png');
            min-height: 100vh;
            margin: 0;
            color: #222;
            overflow-x: hidden;
        }
        /* Remove SVG background for simplicity */
        .background-svg { display: none; }
        .container {
            background: rgba(255,255,255,0.98);
            padding: 2.5rem 2rem;
            border-radius: 18px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.12);
            width: 100%;
            max-width: 600px;
            margin: 40px auto 32px auto;
            box-sizing: border-box;
            position: relative;
            z-index: 1;
        }
        .header {
            text-align: center;
            margin-bottom: 2.5rem;
        }
        .header h1 {
            color: #7b2ff2;
            font-size: 2.2rem;
            margin-bottom: 0.3rem;
            letter-spacing: 1px;
        }
        .header p {
            color: #555;
            font-size: 1.1rem;
        }
        .form-group {
            margin-bottom: 1.2rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.4rem;
            font-weight: 600;
            letter-spacing: 0.2px;
        }
        .required-star {
            color: #e53935;
            margin-left: 2px;
            font-size: 1.1em;
        }
        .form-group input[type="text"],
        .form-group input[type="email"],
        .form-group input[type="password"],
        .form-group input[type="tel"],
        .form-group input[type="date"],
        .form-group input[type="url"],
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 0.7rem 1rem;
            border: 1.5px solid #b2dfdb;
            border-radius: 8px;
            box-sizing: border-box;
            font-size: 1rem;
            background: #f9f9f9;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .form-group input[type="text"]:focus,
        .form-group input[type="email"]:focus,
        .form-group input[type="password"]:focus,
        .form-group input[type="tel"]:focus,
        .form-group input[type="date"]:focus,
        .form-group input[type="url"]:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            border-color: #7b2ff2;
            outline: none;
            background: #e0f2f1;
            box-shadow: 0 0 0 2px #b2dfdb55;
        }
        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }
        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
            margin-top: 2.2rem;
        }
        .form-actions button {
            background: linear-gradient(90deg, #7b2ff2 60%, #f357a8 100%);
            color: #fff;
            padding: 0.7rem 2.2rem;
            border: none;
            border-radius: 8px;
            font-size: 1.08rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s, box-shadow 0.2s;
            box-shadow: 0 2px 8px rgba(0,0,0,0.07);
        }
        .form-actions button:hover {
            background: linear-gradient(90deg, #f357a8 60%, #7b2ff2 100%);
        }
        .form-actions .back-btn {
            background: #fff;
            color: #7b2ff2;
            border: 1.5px solid #b2dfdb;
            box-shadow: none;
        }
        .form-actions .back-btn:hover {
            background: #e0f2f1;
            color: #f357a8;
        }
        .radio-group, .checkbox-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .radio-group label, .checkbox-group label {
            display: flex;
            align-items: center;
            font-weight: 500;
            font-size: 1rem;
        }
        .radio-group input, .checkbox-group input {
            margin-right: 10px;
        }
        .nav-links {
            text-align: center;
            margin-top: 1.5rem;
        }
        .nav-links a {
            color: #7b2ff2;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.2s;
        }
        .nav-links a:hover {
            color: #f357a8;
            text-decoration: underline;
        }
        .alert {
            background: #ffebee;
            color: #c62828;
            padding: 1.1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            text-align: center;
            border: 1.5px solid #ffcdd2;
        }
        .success {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 1.1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            text-align: center;
            border: 1.5px solid #a5d6a7;
        }
        .stage-indicator {
            text-align: center;
            font-size: 1.18rem;
            color: #7b2ff2;
            margin-bottom: 1.5rem;
            font-weight: 700;
        }
        h2, h3 {
            color: #7b2ff2;
            margin-bottom: 0.7rem;
        }
        h2 {
            font-size: 1.3rem;
        }
        h3 {
            font-size: 1.08rem;
        }
        input[type="file"] {
            background: #f9f9f9;
            border: none;
            padding: 0.5rem 0;
        }
        .teammate-section {
            border: 1.5px solid #e0c3fc;
            border-radius: 10px;
            padding: 1.2rem 1rem 0.5rem 1rem;
            margin-bottom: 1.2rem;
            background: #faf7ff;
            box-shadow: 0 2px 8px rgba(123,47,242,0.04);
        }
        .teammate-section h3 {
            margin-top: 0;
            margin-bottom: 0.7rem;
            color: #f357a8;
        }
        /* Mobile-first approach */
        @media (max-width: 600px) {
            .container {
                padding: 1rem 0.5rem;
                margin: 10px 0;
            }
            .header h1 {
                font-size: 1.5rem;
            }
            .form-actions {
                flex-direction: column-reverse;
                gap: 0.7rem;
            }
            .form-actions button {
                width: 100%;
            }
        }
    </style>
<div class="background-svg">
    <svg width="100%" height="100%" viewBox="0 0 1440 900" fill="none" xmlns="http://www.w3.org/2000/svg">
        <ellipse cx="1200" cy="100" rx="400" ry="120" fill="#f357a8" fill-opacity="0.12"/>
        <ellipse cx="300" cy="800" rx="500" ry="180" fill="#7b2ff2" fill-opacity="0.10"/>
        <ellipse cx="900" cy="600" rx="300" ry="100" fill="#8ec5fc" fill-opacity="0.13"/>
    </svg>
</div>
</head>
<body>

<?php
$current_page = isset($_GET['page']) ? $_GET['page'] : 'home';
$current_stage = isset($_GET['stage']) ? intval($_GET['stage']) : 1;

// If a user is logged in, fetch their existing project data
$project_data = [];
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT * FROM projects WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $project_data = $result->fetch_assoc();
        // Check if the user is on the correct stage
        if (isset($project_data['stage']) && $current_stage < $project_data['stage']) {
            $current_stage = $project_data['stage'];
        }
    }
}

// Display the correct page based on user state and URL parameters
if (isset($message)) {
    echo "<div class='container'><div class='alert'>{$message}</div></div>";
}

if ($current_page == 'home') {
?>
    <div class="container">
        <div class="header">
            <h1>Maker Fest Vadodara 2026</h1>
            <p>Registration Portal</p>
        </div>
        <div class="login-form">
            <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST">
                <h2>Login to Continue</h2>
                <div class="form-group">
                    <label for="login-email">Email Address <span class="required-star">*</span></label>
                    <input type="email" id="login-email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="login-password">Password <span class="required-star">*</span></label>
                    <input type="password" id="login-password" name="password" required>
                </div>
                <input type="hidden" name="action" value="login">
                <div class="form-actions">
                    <button type="submit">Login</button>
                </div>
            </form>
            <div class="nav-links">
                <p>Don't have an account? <a href="?page=register">Register here</a></p>
            </div>
        </div>
    </div>
<?php
} elseif ($current_page == 'register') {
?>
    <div class="container">
        <div class="header">
            <h1>Maker Fest Vadodara 2026</h1>
            <p>Create an Account</p>
        </div>
        <div class="register-form">
            <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST">
                <h2>New User Registration</h2>
                <div class="form-group">
                    <label for="register-email">Email Address <span class="required-star">*</span></label>
                    <input type="email" id="register-email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="register-password">Password <span class="required-star">*</span></label>
                    <input type="password" id="register-password" name="password" required>
                </div>
                <input type="hidden" name="action" value="register">
                <div class="form-actions">
                    <button type="submit">Register</button>
                </div>
            </form>
            <div class="nav-links">
                <p>Already have an account? <a href="?page=home">Login here</a></p>
            </div>
        </div>
    </div>
<?php
} elseif ($current_page == 'form') {
    // Main multi-stage form
?>
    <div class="container">
        <div class="header">
            <h1>Project Registration Form</h1>
            <p>Stage <?php echo $current_stage; ?> of 7</p>
        </div>
        <div class="stage-indicator">
            <p>You are on stage <?php echo $current_stage; ?> of 7.</p>
        </div>
        <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="stage" value="<?php echo $current_stage; ?>">

            <?php if ($current_stage == 1) { ?>
                <!-- Stage 1: Project Details (Part 1) -->
                <h2>Project Details (Part 1)</h2>
                <div class="form-group">
                    <label for="proposal_type">Proposal Type <span class="required-star">*</span></label>
                    <div class="checkbox-group">
                        <label><input type="checkbox" name="proposal_type[]" value="Maker projects and exhibits" <?php echo str_contains($project_data['proposal_type'] ?? '', 'Maker projects and exhibits') ? 'checked' : ''; ?>> Maker projects and exhibits</label>
                        <label><input type="checkbox" name="proposal_type[]" value="Workshop" <?php echo str_contains($project_data['proposal_type'] ?? '', 'Workshop') ? 'checked' : ''; ?>> Workshop</label>
                        <label><input type="checkbox" name="proposal_type[]" value="Performance" <?php echo str_contains($project_data['proposal_type'] ?? '', 'Performance') ? 'checked' : ''; ?>> Performance</label>
                    </div>
                </div>
                <div class="form-group">
                    <label for="maker_category">Maker Category <span class="required-star">*</span></label>
                    <select id="maker_category" name="maker_category" required>
                        <option value="">Select one...</option>
                        <option value="Technology (Electronics, Robotics, Automobile, Drones, Rocket and RC toys, Unusual tools and Mechanics)" <?php echo ($project_data['maker_category'] ?? '') == 'Technology (Electronics, Robotics, Automobile, Drones, Rocket and RC toys, Unusual tools and Mechanics)' ? 'selected' : ''; ?>>Technology (Electronics, Robotics, Automobile, Drones, Rocket and RC toys, Unusual tools and Mechanics)</option>
                        <option value="Technology (Software)" <?php echo ($project_data['maker_category'] ?? '') == 'Technology (Software)' ? 'selected' : ''; ?>>Technology (Software)</option>
                        <option value="Environment (Sustainability & Green Tech, Renewable energy, Energy Saving, Plastic - Reuse, Recycle options)" <?php echo ($project_data['maker_category'] ?? '') == 'Environment (Sustainability & Green Tech, Renewable energy, Energy Saving, Plastic - Reuse, Recycle options)' ? 'selected' : ''; ?>>Environment (Sustainability & Green Tech, Renewable energy, Energy Saving, Plastic - Reuse, Recycle options)</option>
                        <option value="Education" <?php echo ($project_data['maker_category'] ?? '') == 'Education' ? 'selected' : ''; ?>>Education</option>
                        <option value="Agriculture (Including Agritech, Urban farming, Hydroponics)" <?php echo ($project_data['maker_category'] ?? '') == 'Agriculture (Including Agritech, Urban farming, Hydroponics)' ? 'selected' : ''; ?>>Agriculture (Including Agritech, Urban farming, Hydroponics)</option>
                        <option value="Pharmacy" <?php echo ($project_data['maker_category'] ?? '') == 'Pharmacy' ? 'selected' : ''; ?>>Pharmacy</option>
                        <option value="Ayurveda" <?php echo ($project_data['maker_category'] ?? '') == 'Ayurveda' ? 'selected' : ''; ?>>Ayurveda</option>
                        <option value="Physiotherapy" <?php echo ($project_data['maker_category'] ?? '') == 'Physiotherapy' ? 'selected' : ''; ?>>Physiotherapy</option>
                        <option value="Applied Sciences (Physics, Biology, Chemistry)" <?php echo ($project_data['maker_category'] ?? '') == 'Applied Sciences (Physics, Biology, Chemistry)' ? 'selected' : ''; ?>>Applied Sciences (Physics, Biology, Chemistry)</option>
                        <option value="Artisans (Pottery, Handicrafts, Rural artisans, Carpentry, etc)" <?php echo ($project_data['maker_category'] ?? '') == 'Artisans (Pottery, Handicrafts, Rural artisans, Carpentry, etc)' ? 'selected' : ''; ?>>Artisans (Pottery, Handicrafts, Rural artisans, Carpentry, etc)</option>
                        <option value="Arts (Painting, Sculpting, etc)" <?php echo ($project_data['maker_category'] ?? '') == 'Arts (Painting, Sculpting, etc)' ? 'selected' : ''; ?>>Arts (Painting, Sculpting, etc)</option>
                        <option value="Performing Arts" <?php echo ($project_data['maker_category'] ?? '') == 'Performing Arts' ? 'selected' : ''; ?>>Performing Arts</option>
                        <option value="Other" <?php echo ($project_data['maker_category'] ?? '') == 'Other' ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="project_name">Project Name <span class="required-star">*</span></label>
                    <input type="text" id="project_name" name="project_name" value="<?php echo htmlspecialchars($project_data['project_name'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Does your exhibit include a hands-on activity? <span class="required-star">*</span></label>
                    <div class="radio-group">
                        <label><input type="radio" name="hands_on_activity" value="Yes" <?php echo ($project_data['hands_on_activity'] ?? '') == 'Yes' ? 'checked' : ''; ?>> Yes</label>
                        <label><input type="radio" name="hands_on_activity" value="No" <?php echo ($project_data['hands_on_activity'] ?? '') == 'No' ? 'checked' : ''; ?>> No</label>
                    </div>
                </div>
                <div class="form-group">
                    <label for="project_description">Project Description <span class="required-star">*</span></label>
                    <textarea id="project_description" name="project_description" required><?php echo htmlspecialchars($project_data['project_description'] ?? ''); ?></textarea>
                </div>
            <?php } elseif ($current_stage == 2) { ?>
                <!-- Stage 2: Project Details (Part 2) -->
                <h2>Project Details (Part 2)</h2>
                <div class="form-group">
                    <label>Current Status of Project <span class="required-star">*</span></label>
                    <div class="radio-group">
                        <label><input type="radio" name="project_status" value="Under Progress" <?php echo ($project_data['project_status'] ?? '') == 'Under Progress' ? 'checked' : ''; ?>> Under Progress</label>
                        <label><input type="radio" name="project_status" value="Completed" <?php echo ($project_data['project_status'] ?? '') == 'Completed' ? 'checked' : ''; ?>> Completed</label>
                    </div>
                </div>
                <div class="form-group">
                    <label for="video_link">Link to a video with your project in action <span class="required-star">*</span></label>
                    <input type="url" id="video_link" name="video_link" value="<?php echo htmlspecialchars($project_data['video_link'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label for="website_url">Project Website Address (URL)</label>
                    <input type="url" id="website_url" name="website_url" value="<?php echo htmlspecialchars($project_data['website_url'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="other_info">Anything else we should know about your project?</label>
                    <textarea id="other_info" name="other_info"><?php echo htmlspecialchars($project_data['other_info'] ?? ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label for="num_team_members">Total number of Team Members <span class="required-star">*</span></label>
                    <select id="num_team_members" name="num_team_members" required>
                        <option value="">Select...</option>
                        <option value="1" <?php echo ($project_data['num_team_members'] ?? '') == '1' ? 'selected' : ''; ?>>1 (Individual)</option>
                        <option value="2" <?php echo ($project_data['num_team_members'] ?? '') == '2' ? 'selected' : ''; ?>>2 (Team of 2)</option>
                        <option value="3" <?php echo ($project_data['num_team_members'] ?? '') == '3' ? 'selected' : ''; ?>>3 (Team of 3)</option>
                        <option value="4" <?php echo ($project_data['num_team_members'] ?? '') == '4' ? 'selected' : ''; ?>>4 (Team of 4 maximum allowed)</option>
                    </select>
                </div>
            <?php } elseif ($current_stage == 3) { ?>
                <!-- Stage 3: Team Leader Details -->
                <h2>Team Leader Details</h2>
                <div class="form-group">
                    <label for="leader_first_name">Leader First Name <span class="required-star">*</span></label>
                    <input type="text" id="leader_first_name" name="leader_first_name" value="<?php echo htmlspecialchars($project_data['leader_first_name'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label for="leader_last_name">Leader Last Name <span class="required-star">*</span></label>
                    <input type="text" id="leader_last_name" name="leader_last_name" value="<?php echo htmlspecialchars($project_data['leader_last_name'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label for="leader_mobile">Leader Mobile Number <span class="required-star">*</span></label>
                    <input type="tel" id="leader_mobile" name="leader_mobile" value="<?php echo htmlspecialchars($project_data['leader_mobile'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label for="leader_email">Leader Email Address <span class="required-star">*</span></label>
                    <input type="email" id="leader_email" name="leader_email" value="<?php echo htmlspecialchars($project_data['leader_email'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label for="leader_dob">Leader Date Of Birth <span class="required-star">*</span></label>
                    <input type="date" id="leader_dob" name="leader_dob" value="<?php echo htmlspecialchars($project_data['leader_dob'] ?? ''); ?>" required>
                </div>
            <?php } elseif ($current_stage == 4) { ?>
                <!-- Stage 4: Other Team Members (Dynamic) -->
                <h2>Other Team Members Details</h2>
                <div id="teammates-form">
                    <div id="teammate2" class="teammate-section" style="display:none;">
                        <h3>Second Member</h3>
                        <div class="form-group">
                            <label for="member2_first_name">Second Member First Name <span class="required-star">*</span></label>
                            <input type="text" id="member2_first_name" name="member2_first_name" value="<?php echo htmlspecialchars($project_data['member2_first_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="member2_last_name">Second Member Last Name <span class="required-star">*</span></label>
                            <input type="text" id="member2_last_name" name="member2_last_name" value="<?php echo htmlspecialchars($project_data['member2_last_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="member2_mobile">Second Member Mobile Number <span class="required-star">*</span></label>
                            <input type="tel" id="member2_mobile" name="member2_mobile" value="<?php echo htmlspecialchars($project_data['member2_mobile'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="member2_email">Second Member Email Address <span class="required-star">*</span></label>
                            <input type="email" id="member2_email" name="member2_email" value="<?php echo htmlspecialchars($project_data['member2_email'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="member2_dob">Second Member Date Of Birth <span class="required-star">*</span></label>
                            <input type="date" id="member2_dob" name="member2_dob" value="<?php echo htmlspecialchars($project_data['member2_dob'] ?? ''); ?>">
                        </div>
                    </div>
                    <div id="teammate3" class="teammate-section" style="display:none;">
                        <h3>Third Member</h3>
                        <div class="form-group">
                            <label for="member3_first_name">Third Member First Name <span class="required-star">*</span></label>
                            <input type="text" id="member3_first_name" name="member3_first_name" value="<?php echo htmlspecialchars($project_data['member3_first_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="member3_last_name">Third Member Last Name <span class="required-star">*</span></label>
                            <input type="text" id="member3_last_name" name="member3_last_name" value="<?php echo htmlspecialchars($project_data['member3_last_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="member3_mobile">Third Member Mobile Number <span class="required-star">*</span></label>
                            <input type="tel" id="member3_mobile" name="member3_mobile" value="<?php echo htmlspecialchars($project_data['member3_mobile'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="member3_email">Third Member Email Address <span class="required-star">*</span></label>
                            <input type="email" id="member3_email" name="member3_email" value="<?php echo htmlspecialchars($project_data['member3_email'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="member3_dob">Third Member Date Of Birth <span class="required-star">*</span></label>
                            <input type="date" id="member3_dob" name="member3_dob" value="<?php echo htmlspecialchars($project_data['member3_dob'] ?? ''); ?>">
                        </div>
                    </div>
                    <div id="teammate4" class="teammate-section" style="display:none;">
                        <h3>Fourth Member</h3>
                        <div class="form-group">
                            <label for="member4_first_name">Fourth Member First Name <span class="required-star">*</span></label>
                            <input type="text" id="member4_first_name" name="member4_first_name" value="<?php echo htmlspecialchars($project_data['member4_first_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="member4_last_name">Fourth Member Last Name <span class="required-star">*</span></label>
                            <input type="text" id="member4_last_name" name="member4_last_name" value="<?php echo htmlspecialchars($project_data['member4_last_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="member4_mobile">Fourth Member Mobile Number <span class="required-star">*</span></label>
                            <input type="tel" id="member4_mobile" name="member4_mobile" value="<?php echo htmlspecialchars($project_data['member4_mobile'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="member4_email">Fourth Member Email Address <span class="required-star">*</span></label>
                            <input type="email" id="member4_email" name="member4_email" value="<?php echo htmlspecialchars($project_data['member4_email'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="member4_dob">Fourth Member Date Of Birth <span class="required-star">*</span></label>
                            <input type="date" id="member4_dob" name="member4_dob" value="<?php echo htmlspecialchars($project_data['member4_dob'] ?? ''); ?>">
                        </div>
                    </div>
                </div>
                <script>
                // Dynamically show/hide teammate fields based on number of team members
                document.addEventListener('DOMContentLoaded', function() {
                    var num = parseInt('<?php echo isset($project_data['num_team_members']) ? (int)$project_data['num_team_members'] : 1; ?>', 10);
                    if (isNaN(num) || num < 1) num = 1; // Default to 1 if missing or invalid
                    function showTeammates(n) {
                        var sections = [
                            document.getElementById('teammate2'),
                            document.getElementById('teammate3'),
                            document.getElementById('teammate4')
                        ];
                        var fields = [
                            ['member2_first_name','member2_last_name','member2_mobile','member2_email','member2_dob'],
                            ['member3_first_name','member3_last_name','member3_mobile','member3_email','member3_dob'],
                            ['member4_first_name','member4_last_name','member4_mobile','member4_email','member4_dob']
                        ];
                        for (let i=0; i<sections.length; i++) {
                            if (n >= i+2) {
                                sections[i].style.display = '';
                                for (let f of fields[i]) {
                                    var el = document.getElementById(f);
                                    if (el) el.required = true;
                                }
                            } else {
                                sections[i].style.display = 'none';
                                for (let f of fields[i]) {
                                    var el = document.getElementById(f);
                                    if (el) {
                                        el.required = false;
                                        el.value = '';
                                    }
                                }
                            }
                        }
                    }
                    showTeammates(num);
                });
                </script>
            <?php } elseif ($current_stage == 5) { ?>
                <!-- Stage 5: Background Details -->
                <h2>Your Background</h2>
                <div class="form-group">
                    <label for="current_background">Select your category <span class="required-star">*</span></label>
                    <select id="current_background" name="current_background" required>
                        <option value="">Select...</option>
                        <option value="School Student" <?php echo ($project_data['current_background'] ?? '') == 'School Student' ? 'selected' : ''; ?>>School Student</option>
                        <option value="College/University Student" <?php echo ($project_data['current_background'] ?? '') == 'College/University Student' ? 'selected' : ''; ?>>College/University Student</option>
                        <option value="Working Professional" <?php echo ($project_data['current_background'] ?? '') == 'Working Professional' ? 'selected' : ''; ?>>Working Professional</option>
                        <option value="Startup Founder / Entrepreneur" <?php echo ($project_data['current_background'] ?? '') == 'Startup Founder / Entrepreneur' ? 'selected' : ''; ?>>Startup Founder / Entrepreneur</option>
                        <option value="Hobbyist / Independent Maker" <?php echo ($project_data['current_background'] ?? '') == 'Hobbyist / Independent Maker' ? 'selected' : ''; ?>>Hobbyist / Independent Maker</option>
                        <option value="Educator / Faculty" <?php echo ($project_data['current_background'] ?? '') == 'Educator / Faculty' ? 'selected' : ''; ?>>Educator / Faculty</option>
                    </select>
                </div>
                <h3>For School Students</h3>
                <div class="form-group">
                    <label for="school_name">Name of School (with area/locality)</label>
                    <input type="text" id="school_name" name="school_name" value="<?php echo htmlspecialchars($project_data['school_name'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="school_standard">Standard/Class</label>
                    <input type="text" id="school_standard" name="school_standard" value="<?php echo htmlspecialchars($project_data['school_standard'] ?? ''); ?>">
                </div>
                <h3>For College Students</h3>
                <div class="form-group">
                    <label for="college_name">Name of College</label>
                    <input type="text" id="college_name" name="college_name" value="<?php echo htmlspecialchars($project_data['college_name'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="college_university">Name of University</label>
                    <input type="text" id="college_university" name="college_university" value="<?php echo htmlspecialchars($project_data['college_university'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="college_year_course">Year & Course</label>
                    <input type="text" id="college_year_course" name="college_year_course" value="<?php echo htmlspecialchars($project_data['college_year_course'] ?? ''); ?>">
                </div>
                <h3>For Others</h3>
                <div class="form-group">
                    <label for="org_name">Organization/Company/Startup, etc. Name (if any)</label>
                    <input type="text" id="org_name" name="org_name" value="<?php echo htmlspecialchars($project_data['org_name'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="designation">Designation/Role</label>
                    <input type="text" id="designation" name="designation" value="<?php echo htmlspecialchars($project_data['designation'] ?? ''); ?>">
                </div>
            <?php } elseif ($current_stage == 6) { ?>
                <!-- Stage 6: Address and File Uploads -->
                <h2>Address and Uploads</h2>
                <div class="form-group">
                    <label for="address">Full Address <span class="required-star">*</span></label>
                    <input type="text" id="address" name="address" value="<?php echo htmlspecialchars($project_data['address'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label for="city">City <span class="required-star">*</span></label>
                    <input type="text" id="city" name="city" value="<?php echo htmlspecialchars($project_data['city'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label for="state">State <span class="required-star">*</span></label>
                    <input type="text" id="state" name="state" value="<?php echo htmlspecialchars($project_data['state'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label for="country">Country <span class="required-star">*</span></label>
                    <input type="text" id="country" name="country" value="<?php echo htmlspecialchars($project_data['country'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label for="pin_code">Pin Code <span class="required-star">*</span></label>
                    <input type="text" id="pin_code" name="pin_code" value="<?php echo htmlspecialchars($project_data['pin_code'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label for="project_photo">Project Photo <span class="required-star">*</span></label>
                    <input type="file" id="project_photo" name="project_photo" accept="image/*" required>
                    <?php if (isset($project_data['project_photo']) && $project_data['project_photo']) { ?>
                        <p>Currently uploaded: <a href="<?php echo htmlspecialchars($project_data['project_photo']); ?>" target="_blank">View Photo</a></p>
                    <?php } ?>
                </div>
                <div class="form-group">
                    <label for="team_photo">Individual Maker or Team Photo <span class="required-star">*</span></label>
                    <input type="file" id="team_photo" name="team_photo" accept="image/*" required>
                    <?php if (isset($project_data['team_photo']) && $project_data['team_photo']) { ?>
                        <p>Currently uploaded: <a href="<?php echo htmlspecialchars($project_data['team_photo']); ?>" target="_blank">View Photo</a></p>
                    <?php } ?>
                </div>
            <?php } elseif ($current_stage == 7) { ?>
                <!-- Stage 7: Final Step -->
                <h2>Final Step</h2>
                <div class="form-group">
                    <label for="previous_event">Have you been part of a similar event before?</label>
                    <textarea id="previous_event" name="previous_event"><?php echo htmlspecialchars($project_data['previous_event'] ?? ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label>How did you hear about this event?</label>
                    <div class="checkbox-group">
                        <label><input type="checkbox" name="heard_from[]" value="Whatsapp" <?php echo str_contains($project_data['heard_from'] ?? '', 'Whatsapp') ? 'checked' : ''; ?>> Whatsapp</label>
                        <label><input type="checkbox" name="heard_from[]" value="Facebook" <?php echo str_contains($project_data['heard_from'] ?? '', 'Facebook') ? 'checked' : ''; ?>> Facebook</label>
                        <label><input type="checkbox" name="heard_from[]" value="X (Twitter)" <?php echo str_contains($project_data['heard_from'] ?? '', 'X (Twitter)') ? 'checked' : ''; ?>> X (Twitter)</label>
                        <label><input type="checkbox" name="heard_from[]" value="Email" <?php echo str_contains($project_data['heard_from'] ?? '', 'Email') ? 'checked' : ''; ?>> Email</label>
                        <label><input type="checkbox" name="heard_from[]" value="Friends" <?php echo str_contains($project_data['heard_from'] ?? '', 'Friends') ? 'checked' : ''; ?>> Friends</label>
                        <label><input type="checkbox" name="heard_from[]" value="College" <?php echo str_contains($project_data['heard_from'] ?? '', 'College') ? 'checked' : ''; ?>> College</label>
                        <label><input type="checkbox" name="heard_from[]" value="Incubation Center" <?php echo str_contains($project_data['heard_from'] ?? '', 'Incubation Center') ? 'checked' : ''; ?>> Incubation Center</label>
                        <label><input type="checkbox" name="heard_from[]" value="NGO" <?php echo str_contains($project_data['heard_from'] ?? '', 'NGO') ? 'checked' : ''; ?>> NGO</label>
                        <label><input type="checkbox" name="heard_from[]" value="Company" <?php echo str_contains($project_data['heard_from'] ?? '', 'Company') ? 'checked' : ''; ?>> Company</label>
                        <label><input type="checkbox" name="heard_from[]" value="Other" <?php echo str_contains($project_data['heard_from'] ?? '', 'Other') ? 'checked' : ''; ?>> Other</label>
                    </div>
                </div>
                <div class="form-group">
                    <label for="queries">Any Queries?</label>
                    <textarea id="queries" name="queries"><?php echo htmlspecialchars($project_data['queries'] ?? ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="agreed_terms" value="1" <?php echo ($project_data['agreed_terms'] ?? 0) ? 'checked' : ''; ?> required>
                        <span class="required-star">*</span> I hereby confirm that I have read and agree to the terms and conditions mentioned above, and that the information provided is accurate to the best of my knowledge.
                    </label>
                </div>
            <?php } ?>
            
            <div class="form-actions">
                <?php if ($current_stage > 1) { ?>
                    <button type="button" class="back-btn" onclick="goBackStage();">Back</button>
                <?php } ?>
                <button type="submit">
                    <?php echo ($current_stage == 7) ? 'Submit Application' : 'Next'; ?>
                </button>
            </div>
            <script>
            function goBackStage() {
                var form = document.querySelector('form');
                var stageInput = form.querySelector('input[name="stage"]');
                if (stageInput) {
                    stageInput.value = <?php echo $current_stage - 1; ?>;
                }
                form.submit();
            }
            </script>
        </form>
        <div class="nav-links">
            <p><a href="?action=logout">Logout</a></p>
        </div>
    </div>
<?php
} elseif ($current_page == 'success') {
?>
    <div class="container">
        <div class="success">
            <h2>🎉 Application Submitted! 🎉</h2>
            <p>Thank you for submitting your application to Maker Fest Vadodara 2026. We will review your submission and get back to you soon.</p>
        </div>
        <div class="nav-links">
            <p><a href="?action=logout">Logout</a></p>
        </div>
    </div>
<?php
}
?>
</body>
</html>
<?php $conn->close(); ?>

