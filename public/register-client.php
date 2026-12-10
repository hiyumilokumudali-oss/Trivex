
<?php
$pageTitle = 'Client Registration';

require_once __DIR__ . '/../config/database.php';

$errors = [];

$fullName = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fullName = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validation
    if ($fullName === '') {
        $errors[] = 'Please enter your full name.';
    } elseif (strlen($fullName) > 200) {
        $errors[] = 'Your name is too long.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password must contain at least 8 characters.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {

        $pdo = null;

        try {
            $pdo = getDatabaseConnection();

            // Split full name
            $nameParts = preg_split('/\s+/', $fullName, 2);

            $firstName = $nameParts[0];
            $lastName = $nameParts[1] ?? '';

            // Secure password hashing
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            // Start transaction
            $pdo->beginTransaction();

            // Insert user account
            $userSql = "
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
                    2,
                    :firstName,
                    :lastName,
                    :email,
                    :passwordHash,
                    'Active',
                    SYSUTCDATETIME()
                )
            ";

            $userStatement = $pdo->prepare($userSql);

            $userStatement->execute([
                ':firstName' => $firstName,
                ':lastName' => $lastName,
                ':email' => $email,
                ':passwordHash' => $passwordHash
            ]);

            $userId = $userStatement->fetchColumn();

            if (!$userId) {
                throw new RuntimeException(
                    'Unable to create the user account.'
                );
            }

            // Create client profile
            $profileSql = "
                INSERT INTO ClientProfiles (UserID)
                VALUES (:userId)
            ";

            $profileStatement = $pdo->prepare($profileSql);

            $profileStatement->execute([
                ':userId' => $userId
            ]);

            // Save both records
            $pdo->commit();

            // Redirect to login after successful registration
            header('Location: /login.php?registered=1');
            exit;

        } catch (PDOException $e) {

            if ($pdo instanceof PDO && $pdo->inTransaction()) {
                $pdo->rollBack();
            }

            // Handle duplicate email
            if ($e->getCode() === '23000') {
                $errors[] = 'This email address is already registered.';
            } else {
                error_log('Client registration error: ' . $e->getMessage());
                $errors[] = 'Something went wrong. Please try again.';
            }

        } catch (Throwable $e) {

            if ($pdo instanceof PDO && $pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Client registration error: ' . $e->getMessage());
            $errors[] = 'Something went wrong. Please try again.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="auth-page client-register-page">

    <div class="auth-background">
        <div class="auth-glow auth-glow-one"></div>
        <div class="auth-glow auth-glow-two"></div>
        <div class="auth-grid"></div>
    </div>

    <section class="registration-container">

        <aside class="registration-info-panel">

            <div class="registration-brand">
                <span class="registration-brand-icon">T</span>
                <span>TRIVEX</span>
            </div>

            <div class="registration-info-content">

                <div class="registration-illustration">
                    <span class="building-icon">▥</span>
                    <span class="illustration-orbit orbit-one"></span>
                    <span class="illustration-orbit orbit-two"></span>
                </div>

                <h2>Join as a Client</h2>

                <p>
                    Post AI projects, find expert talent, and bring
                    your ideas to life with TRIVEX.
                </p>

                <div class="registration-benefits">
                    <span>✓ Post AI projects</span>
                    <span>✓ Connect with experts</span>
                    <span>✓ Manage your projects</span>
                </div>

            </div>

            <div class="registration-panel-footer">
                THREE FORCES. ONE PLATFORM.
            </div>

        </aside>

        <section class="registration-form-panel">

            <div class="registration-form-heading">
                <span class="form-step-label">CLIENT ACCOUNT</span>
                <h1>Create Your Account</h1>
                <p>Enter your details to get started with TRIVEX.</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="registration-error-message" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form class="registration-form" method="POST" action="">

                <div class="registration-field">
                    <label for="client-name">Full Name <span>*</span></label>
                    <input
                        type="text"
                        id="client-name"
                        name="full_name"
                        placeholder="Enter your full name"
                        autocomplete="name"
                        value="<?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="200"
                        required
                    >
                </div>

                <div class="registration-field">
                    <label for="client-email">Email Address <span>*</span></label>
                    <input
                        type="email"
                        id="client-email"
                        name="email"
                        placeholder="Enter your email address"
                        autocomplete="email"
                        value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >
                </div>

                <div class="registration-field">
                    <label for="client-password">Password <span>*</span></label>
                    <input
                        type="password"
                        id="client-password"
                        name="password"
                        placeholder="Create a password"
                        autocomplete="new-password"
                        minlength="8"
                        required
                    >
                </div>

                <div class="registration-field">
                    <label for="client-confirm-password">
                        Confirm Password <span>*</span>
                    </label>
                    <input
                        type="password"
                        id="client-confirm-password"
                        name="confirm_password"
                        placeholder="Re-enter your password"
                        autocomplete="new-password"
                        minlength="8"
                        required
                    >
                </div>

                <button type="submit" class="registration-submit-button">
                    Create Account <span>→</span>
                </button>

            </form>

            <p class="registration-login-link">
                Already have an account?
                <a href="/login.php">Log in</a>
            </p>

        </section>

    </section>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
