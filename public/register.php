<?php
$pageTitle = 'Join TRIVEX';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="register-choice-page">

    <div class="register-choice-background">
        <div class="register-glow register-glow-one"></div>
        <div class="register-glow register-glow-two"></div>
    </div>

    <section class="register-choice-container">

        <div class="register-choice-heading">
            <span class="register-eyebrow">WELCOME TO TRIVEX</span>

            <h1>Choose Your Journey</h1>

            <p>
                Join a community where clients, freelancers and AI
                come together to turn ideas into reality.
            </p>
        </div>

        <div class="register-choice-grid">

            <!-- Client Card -->
            <article class="register-choice-card client-choice">

                <div class="register-choice-icon">
                    <span>♙</span>
                </div>

                <span class="register-card-label">FOR CLIENTS</span>

                <h2>Join as a Client</h2>

                <p>
                    Have an AI project in mind? Find skilled freelancers,
                    share your ideas and bring your projects to life.
                </p>

                <ul>
                    <li>Post AI projects</li>
                    <li>Find expert freelancers</li>
                    <li>Manage projects and proposals</li>
                </ul>

                <a href="/register-client.php" class="register-choice-button">
                    Create Client Account <span>→</span>
                </a>

            </article>

            <!-- Freelancer Card -->
            <article class="register-choice-card freelancer-choice">

                <div class="register-choice-icon">
                    <span>✧</span>
                </div>

                <span class="register-card-label">FOR FREELANCERS</span>

                <h2>Join as a Freelancer</h2>

                <p>
                    Showcase your AI skills, discover exciting projects
                    and build your professional career.
                </p>

                <ul>
                    <li>Explore AI projects</li>
                    <li>Submit project proposals</li>
                    <li>Showcase your expertise</li>
                </ul>

                <a href="/register-freelancer.php" class="register-choice-button">
                    Create Freelancer Account <span>→</span>
                </a>

            </article>

        </div>

        <p class="register-login-link">
            Already have an account?
            <a href="/login.php">Log in</a>
        </p>

    </section>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>