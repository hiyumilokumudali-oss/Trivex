
<?php
$pageTitle = 'Freelancer Registration';

require_once __DIR__ . '/../config/database.php';

$errorMessage = '';
$fullName = '';
$email = '';
$portfolioUrl = '';
$experienceLevel = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $portfolioUrl = trim($_POST['portfolio_url'] ?? '');
    $experienceLevel = trim($_POST['experience_level'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validate required fields
    if (
        $fullName === '' ||
        $email === '' ||
        $experienceLevel === '' ||
        $password === '' ||
        $confirmPassword === ''
    ) {
        $errorMessage = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $errorMessage = 'Password must contain at least 8 characters.';
    } elseif ($password !== $confirmPassword) {
        $errorMessage = 'Passwords do not match.';
    } elseif (!in_array($experienceLevel, ['Beginner', 'Intermediate', 'Expert'], true)) {
        $errorMessage = 'Please select a valid experience level.';
    } elseif (
        $portfolioUrl !== '' &&
        !filter_var($portfolioUrl, FILTER_VALIDATE_URL)
    ) {
        $errorMessage = 'Please enter a valid portfolio URL.';
    } else {

        $nameParts = preg_split('/\s+/', $fullName, 2);

        $firstName = $nameParts[0];
        $lastName = $nameParts[1] ?? '';

        try {
            $pdo = getDatabaseConnection();

            $pdo->beginTransaction();

            // Create the freelancer user account
            $sql = "
                INSERT INTO Users (
                    RoleID,
                    FirstName,
                    LastName,
                    Email,
                    PasswordHash,
                    AccountStatus,
                    CreatedAt
                )
                OUTPUT INSERTED.UserID
                VALUES (
                    1,
                    :first_name,
                    :last_name,
                    :email,
                    :password_hash,
                    'Active',
                    SYSUTCDATETIME()
                )
            ";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ':first_name' => $firstName,
                ':last_name' => $lastName,
                ':email' => $email,
                ':password_hash' => password_hash($password, PASSWORD_DEFAULT)
            ]);

            $userId = $stmt->fetchColumn();

            // Create the freelancer profile
            $profileSql = "
                INSERT INTO FreelancerProfiles (
                    UserID,
                    ExperienceLevel,
                    PortfolioURL
                )
                VALUES (
                    :user_id,
                    :experience_level,
                    :portfolio_url
                )
            ";

            $profileStmt = $pdo->prepare($profileSql);

            $profileStmt->execute([
                ':user_id' => $userId,
                ':experience_level' => $experienceLevel,
                ':portfolio_url' => $portfolioUrl !== '' ? $portfolioUrl : null
            ]);

            $pdo->commit();

            // Redirect after successful registration
            header('Location: /login.php?registered=1');
            exit;

        } catch (PDOException $e) {

            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Freelancer registration error: ' . $e->getMessage());

            if ($e->getCode() === '23000') {
                $errorMessage = 'This email address is already registered.';
            } else {
                $errorMessage = 'Registration failed. Please try again later.';
            }

        } catch (Throwable $e) {

            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Freelancer registration error: ' . $e->getMessage());

            $errorMessage = 'Something went wrong. Please try again.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="client-register-page">

    <div class="auth-background">
        <div class="auth-grid"></div>
        <div class="auth-glow"></div>
    </div>

    <section class="registration-container">

        <!-- Left Information Panel -->
        <div class="registration-info-panel">

            <div class="registration-brand">
                <span class="registration-brand-icon">T</span>
                <span>TRIVEX</span>
            </div>

            <div class="registration-illustration">
                <span>✧</span>
            </div>

            <div class="registration-info-content">
                <span class="register-card-label">FOR FREELANCERS</span>

                <h1>Join as a Freelancer</h1>

                <p>
                    Showcase your AI skills, discover exciting projects,
                    and turn your expertise into opportunities with TRIVEX.
                </p>

                <ul class="registration-benefits">
                    <li>Discover AI projects</li>
                    <li>Submit project proposals</li>
                    <li>Showcase your expertise</li>
                    <li>Build your professional portfolio</li>
                </ul>
            </div>

        </div>

        <!-- Right Registration Form -->
        <div class="registration-form-panel">

            <div class="registration-form-heading">
                <span class="register-eyebrow">FREELANCER ACCOUNT</span>

                <h2>Create Your Account</h2>

                <p>Enter your details to get started with TRIVEX.</p>
            </div>

            <?php if ($errorMessage !== ''): ?>
                <div class="registration-error-message">
                    <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">

                <div class="registration-field">
                    <label for="full_name">Full Name <span>*</span></label>
                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        placeholder="Enter your full name"
                        value="<?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >
                </div>

                <div class="registration-field">
                    <label for="email">Email Address <span>*</span></label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your email address"
                        value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >
                </div>

                <div class="registration-field">
                    <label for="portfolio">Portfolio URL</label>
                    <input
                        type="url"
                        id="portfolio"
                        name="portfolio_url"
                        placeholder="https://yourportfolio.com"
                        value="<?= htmlspecialchars($portfolioUrl, ENT_QUOTES, 'UTF-8') ?>"
                    >
                </div>

                <div class="registration-field">
                    <label for="experience">Experience Level <span>*</span></label>
                    <select id="experience" name="experience_level" required>
                        <option value="">Select your experience level</option>
                        <option value="Beginner" <?= $experienceLevel === 'Beginner' ? 'selected' : '' ?>>Beginner</option>
                        <option value="Intermediate" <?= $experienceLevel === 'Intermediate' ? 'selected' : '' ?>>Intermediate</option>
                        <option value="Expert" <?= $experienceLevel === 'Expert' ? 'selected' : '' ?>>Expert</option>
                    </select>
                </div>

                <div class="registration-field">
                    <label for="password">Password <span>*</span></label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Create a password"
                        required
                    >
                </div>

                <div class="registration-field">
                    <label for="confirm_password">Confirm Password <span>*</span></label>
                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        placeholder="Re-enter your password"
                        required
                    >
                </div>

                <button type="submit" class="registration-submit-button">
                    Create Freelancer Account
                    <span>→</span>
                </button>

            </form>

            <p class="register-login-link">
                Already have an account?
                <a href="/login.php">Log in</a>
            </p>

        </div>

    </section>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
