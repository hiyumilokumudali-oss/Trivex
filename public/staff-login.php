
<?php
session_start();

require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Staff Login';

$errorMessage = '';

/*
|--------------------------------------------------------------------------
| STAFF DASHBOARD PATHS
|--------------------------------------------------------------------------
| Replace these paths when your team confirms the actual dashboard files.
*/
$adminDashboard = '/REPLACE_ADMIN_DASHBOARD_PATH';
$managerDashboard = '/REPLACE_MANAGER_DASHBOARD_PATH';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {

        $errorMessage = 'Please enter your email and password.';

    } else {

        try {

            $pdo = getDatabaseConnection();

            $sql = "
                SELECT
                    u.UserID,
                    u.FirstName,
                    u.LastName,
                    u.Email,
                    u.PasswordHash,
                    u.AccountStatus,
                    r.RoleName
                FROM Users u
                INNER JOIN Roles r
                    ON u.RoleID = r.RoleID
                WHERE u.Email = :email
            ";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ':email' => $email
            ]);

            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (
                $user &&
                password_verify($password, $user['PasswordHash']) &&
                $user['AccountStatus'] === 'Active'
            ) {

                $role = strtolower($user['RoleName']);

                // Only Admin and Manager can access this portal.
                if ($role !== 'admin' && $role !== 'manager') {

                    $errorMessage = 'You are not authorised to access the staff portal.';

                } else {

                    session_regenerate_id(true);

                    $_SESSION['user_id'] = $user['UserID'];
                    $_SESSION['first_name'] = $user['FirstName'];
                    $_SESSION['last_name'] = $user['LastName'];
                    $_SESSION['email'] = $user['Email'];
                    $_SESSION['role_name'] = $user['RoleName'];

                    // Update last login time.
                    $updateStmt = $pdo->prepare("
                        UPDATE Users
                        SET LastLoginAt = SYSDATETIME()
                        WHERE UserID = :user_id
                    ");

                    $updateStmt->execute([
                        ':user_id' => $user['UserID']
                    ]);

                    // Redirect according to database role.
                    if ($role === 'admin') {

                        header("Location: $adminDashboard");
                        exit;

                    } elseif ($role === 'manager') {

                        header("Location: $managerDashboard");
                        exit;
                    }
                }

            } else {

                $errorMessage = 'Invalid email or password.';
            }

        } catch (PDOException $e) {

            error_log('Staff Login Error: ' . $e->getMessage());

            $errorMessage = 'Something went wrong. Please try again.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<main class="client-register-page login-page staff-login-page">

    <div class="auth-background">
        <div class="auth-grid"></div>
        <div class="auth-glow"></div>
    </div>

    <section class="registration-container login-container">

        <!-- LEFT: STAFF BRANDING PANEL -->
        <div class="registration-info-panel login-info-panel">

            <div class="registration-brand login-brand">
                <span>TRIVEX</span>
            </div>

            <div class="login-laptop-visual">

                <div class="laptop-screen">

                    <div class="laptop-top-bar">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>

                    <div class="ai-dashboard">

                        <div class="dashboard-sidebar">
                            <span class="sidebar-logo">T</span>
                            <span class="sidebar-item active"></span>
                            <span class="sidebar-item"></span>
                            <span class="sidebar-item"></span>
                            <span class="sidebar-item"></span>
                        </div>

                        <div class="dashboard-content">

                            <div class="dashboard-heading">
                                <span>AI CONTROL CENTER</span>
                                <span class="dashboard-status"></span>
                            </div>

                            <div class="dashboard-welcome">
                                <span>Welcome Back</span>
                                <strong>Platform Overview</strong>
                            </div>

                            <div class="dashboard-stats">

                                <div class="dashboard-stat">
                                    <span></span>
                                    <strong></strong>
                                </div>

                                <div class="dashboard-stat">
                                    <span></span>
                                    <strong></strong>
                                </div>

                                <div class="dashboard-stat">
                                    <span></span>
                                    <strong></strong>
                                </div>

                            </div>

                            <div class="dashboard-chart">
                                <span class="chart-line"></span>
                                <span class="chart-bar bar-one"></span>
                                <span class="chart-bar bar-two"></span>
                                <span class="chart-bar bar-three"></span>
                                <span class="chart-bar bar-four"></span>
                                <span class="chart-bar bar-five"></span>
                            </div>

                        </div>

                    </div>

                </div>

                <div class="laptop-base"></div>
                <div class="laptop-glow"></div>

                <span class="laptop-floating-dot dot-one"></span>
                <span class="laptop-floating-dot dot-two"></span>
                <span class="laptop-floating-dot dot-three"></span>

            </div>

            <div class="registration-info-content">

                <span class="register-card-label">STAFF PORTAL</span>

                <h1>
                    Manage the
                    <span>TRIVEX Platform.</span>
                </h1>

                <p>
                    A dedicated access portal for authorised TRIVEX
                    administrators and managers.
                </p>

                <ul class="registration-benefits">
                    <li>Manage platform operations</li>
                    <li>Monitor projects and activities</li>
                    <li>Access staff dashboards securely</li>
                </ul>

            </div>

        </div>

        <!-- RIGHT: SINGLE STAFF LOGIN FORM -->
        <div class="registration-form-panel login-form-panel">

            <div class="registration-form-heading">

                <span class="register-eyebrow">
                    AUTHORISED PERSONNEL ONLY
                </span>

                <h2>Staff Sign In</h2>

                <p>Sign in to access your staff dashboard.</p>

            </div>

            <?php if (!empty($errorMessage)): ?>

                <div class="login-error-message" role="alert">
                    <?php echo htmlspecialchars($errorMessage); ?>
                </div>

            <?php endif; ?>

            <form method="POST" action="">

                <div class="registration-field">

                    <label for="staff-email">
                        Email Address <span>*</span>
                    </label>

                    <input
                        type="email"
                        id="staff-email"
                        name="email"
                        placeholder="Enter your staff email"
                        autocomplete="username"
                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                        required
                    >

                </div>

                <div class="registration-field">

                    <label for="staff-password">
                        Password <span>*</span>
                    </label>

                    <input
                        type="password"
                        id="staff-password"
                        name="password"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >

                </div>

                <button
                    type="submit"
                    class="registration-submit-button"
                >
                    Sign In <span>→</span>
                </button>

            </form>

            <p class="register-login-link">
                <a href="/index.php">← Back to Home</a>
            </p>

        </div>

    </section>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
