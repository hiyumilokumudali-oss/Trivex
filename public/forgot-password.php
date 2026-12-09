
<?php
$pageTitle = 'Forgot Password';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="client-register-page login-page forgot-password-page">

    <div class="auth-background">
        <div class="auth-grid"></div>
        <div class="auth-glow"></div>
    </div>

    <section class="registration-container login-container">

        <!-- Left Information Panel -->
        <div class="registration-info-panel login-info-panel">

            <div class="registration-brand">
                <span>TRIVEX</span>
            </div>

            <div class="forgot-password-visual">
                <div class="forgot-orbit orbit-one"></div>
                <div class="forgot-orbit orbit-two"></div>

                <div class="forgot-lock">
                    <div class="lock-shackle"></div>
                    <div class="lock-body">
                        <span>✓</span>
                    </div>
                </div>

                <span class="forgot-particle particle-one"></span>
                <span class="forgot-particle particle-two"></span>
                <span class="forgot-particle particle-three"></span>
            </div>

            <div class="registration-info-content">
                <span class="register-card-label">ACCOUNT RECOVERY</span>

                <h1>Let's Get You Back In.</h1>

                <p>
                    Forgot your password? Don't worry.
                    We'll help you regain access to your TRIVEX account.
                </p>

                <ul class="registration-benefits">
                    <li>Secure password recovery</li>
                    <li>Simple email verification</li>
                    <li>Get back to your opportunities</li>
                </ul>
            </div>

        </div>

        <!-- Right Form Panel -->
        <div class="registration-form-panel login-form-panel">

            <div class="registration-form-heading">
                <span class="register-eyebrow">PASSWORD RECOVERY</span>

                <h2>Forgot Password?</h2>

                <p>
                    Enter the email address associated with your account.
                    We'll send you a password reset link.
                </p>
            </div>

            <form method="POST" action="">

                <div class="registration-field">
                    <label for="email">Email Address <span>*</span></label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your registered email"
                        required
                    >
                </div>

                <button type="submit" class="registration-submit-button">
                    Send Reset Link
                    <span>→</span>
                </button>

            </form>

            <p class="register-login-link">
                Remember your password?
                <a href="/login.php">Back to Login</a>
            </p>

        </div>

    </section>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
