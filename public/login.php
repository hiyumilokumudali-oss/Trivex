
<?php
$pageTitle = 'Login';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$errors = [];
$email = '';

// Login success message after registration
$registeredMessage = isset($_GET['registered']) && $_GET['registered'] === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if ($password === '') {
        $errors[] = 'Please enter your password.';
    }

    if (empty($errors)) {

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
                    u.EmailVerifiedAt,
                    r.RoleName
                FROM Users u
                INNER JOIN Roles r
                    ON u.RoleID = r.RoleID
                WHERE u.Email = :email
            ";

            $statement = $pdo->prepare($sql);

            $statement->execute([
                ':email' => $email
            ]);

            $user = $statement->fetch(PDO::FETCH_ASSOC);

            // Generic error to avoid revealing whether an email exists
            if (!$user || !password_verify($password, $user['PasswordHash'])) {

                $errors[] = 'Invalid email address or password.';

            } elseif (strcasecmp($user['AccountStatus'], 'Active') !== 0) {

                $errors[] = 'Your account is not active. Please contact support.';

            } else {

                $role = $user['RoleName'];

                // Public login is only for Client and Freelancer accounts
                if (!in_array($role, ['Client', 'Freelancer'], true)) {

                    $errors[] = 'Please use the staff login portal for this account.';

                } else {

                    // Regenerate session ID after successful authentication
                    session_regenerate_id(true);

                    // Store authenticated user information
                    $_SESSION['user_id'] = (int) $user['UserID'];
                    $_SESSION['first_name'] = $user['FirstName'];
                    $_SESSION['last_name'] = $user['LastName'];
                    $_SESSION['email'] = $user['Email'];
                    $_SESSION['role_name'] = $role;

                    // Update last login time
                    $updateSql = "
                        UPDATE Users
                        SET LastLoginAt = SYSUTCDATETIME()
                        WHERE UserID = :userId
                    ";

                    $updateStatement = $pdo->prepare($updateSql);

                    $updateStatement->execute([
                        ':userId' => $user['UserID']
                    ]);

                    // Redirect based on user role
                    redirectToDashboard($role);
                }
            }

        } catch (Throwable $e) {

            error_log('Login error: ' . $e->getMessage());

            $errors[] = 'Something went wrong. Please try again.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="client-register-page login-page">

    <div class="auth-background">
        <div class="auth-grid"></div>
        <div class="auth-glow"></div>
    </div>

    <section class="registration-container login-container">

        <!-- LEFT: AI BRANDING PANEL -->
        <div class="registration-info-panel login-info-panel">

            <div class="registration-brand login-brand">
                <span>TRIVEX</span>
            </div>

            <!-- Animated Laptop -->
            <div class="login-laptop-visual" aria-hidden="true">

                <div class="laptop-aura"></div>

                <div class="laptop-orbit laptop-orbit-one"></div>
                <div class="laptop-orbit laptop-orbit-two"></div>

                <div class="laptop-device">

                    <div class="laptop-screen">

                        <div class="laptop-screen-top">
                            <span></span>
                            <span></span>
                            <span></span>
                            <div>TRIVEX AI</div>
                        </div>

                        <div class="laptop-dashboard">

                            <div class="laptop-side-panel">
                                <i></i><i></i><i></i><i></i>
                            </div>

                            <div class="laptop-main-panel">
                                <div class="laptop-ai-label">
                                    AI INTELLIGENCE
                                </div>

                                <div class="laptop-chart">
                                    <span></span><span></span><span></span>
                                    <span></span><span></span><span></span>
                                </div>

                                <div class="laptop-data-lines">
                                    <i></i><i></i><i></i>
                                </div>
                            </div>

                        </div>

                        <div class="laptop-screen-glow"></div>

                    </div>

                    <div class="laptop-base">
                        <div class="laptop-trackpad"></div>
                    </div>

                </div>

                <span class="laptop-particle laptop-particle-one"></span>
                <span class="laptop-particle laptop-particle-two"></span>
                <span class="laptop-particle laptop-particle-three"></span>

            </div>

            <!-- Branding Content -->
            <div class="registration-info-content">

                <span class="register-card-label">WELCOME BACK</span>

                <h1>
                    Your Next Opportunity
                    <span>Starts Here.</span>
                </h1>

                <p>
                    Connect with talented people, discover exciting AI
                    projects, and bring innovative ideas to life.
                </p>

                <ul class="registration-benefits">
                    <li>Discover new opportunities</li>
                    <li>Connect with the right people</li>
                    <li>Manage your projects with ease</li>
                </ul>

            </div>

        </div>

        <!-- RIGHT: LOGIN FORM -->
        <div class="registration-form-panel login-form-panel">

            <div class="registration-form-heading">

                <span class="register-eyebrow">
                    YOUR TRIVEX ACCOUNT
                </span>

                <h2>Welcome Back!</h2>

                <p>Sign in to continue your journey with us.</p>

            </div>

            <?php if ($registeredMessage): ?>
                <div class="registration-success-message" role="status">
                    Your account has been created successfully.
                    Please log in to continue.
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="registration-error-message" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">

                <div class="registration-field">

                    <label for="email">
                        Email Address <span>*</span>
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your email address"
                        autocomplete="email"
                        value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >

                </div>

                <div class="registration-field">

                    <label for="password">
                        Password <span>*</span>
                    </label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >

                </div>

                <div class="login-form-options">
                    <a href="/forgot-password.php">
                        Forgot Password?
                    </a>
                </div>

                <button
                    type="submit"
                    class="registration-submit-button"
                >
                    Sign In <span>→</span>
                </button>

            </form>

            <p class="register-login-link">
                Don't have an account?
                <a href="/register.php">Create an account</a>
            </p>

            <div class="login-extra-text">
                <h3>Be Part of Something Innovative.</h3>
                <p>
                    Whether you're looking to bring an idea to life or showcase
                    your AI expertise, TRIVEX is where possibilities become reality.
                </p>
                <span>CONNECT. CREATE. INNOVATE.</span>
            </div>

        </div>

    </section>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
