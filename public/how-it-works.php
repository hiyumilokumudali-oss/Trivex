
<?php
$pageTitle = 'How It Works';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="page-container how-it-works-page">

    <!-- Hero Section -->
    <section class="how-hero">
        <p class="eyebrow">SIMPLE. SMART. COLLABORATIVE.</p>

        <h1>How <span>TRIVEX</span> Works</h1>

        <p>
            Bringing clients, freelancers and AI together to transform
            ideas into real-world solutions.
        </p>
    </section>

    <!-- Main Process -->
    <section class="how-process-section">

        <div class="how-section-heading">
            <h2>Three Steps to Get Started</h2>
            <p>Your journey from an idea to a successful AI project.</p>
        </div>

        <div class="how-process-grid">

            <article class="how-process-card">
                <div class="how-step-number">01</div>
                <div class="how-process-icon">✦</div>
                <h3>Explore Opportunities</h3>
                <p>
                    Discover AI projects, explore available services
                    and find opportunities that match your goals.
                </p>
            </article>

            <article class="how-process-card">
                <div class="how-step-number">02</div>
                <div class="how-process-icon">⇄</div>
                <h3>Connect and Collaborate</h3>
                <p>
                    Clients connect with talented freelancers,
                    review proposals and choose the right expertise.
                </p>
            </article>

            <article class="how-process-card">
                <div class="how-step-number">03</div>
                <div class="how-process-icon">✧</div>
                <h3>Bring Ideas to Life</h3>
                <p>
                    Work together, use AI-powered solutions and
                    turn project ideas into meaningful results.
                </p>
            </article>

        </div>

    </section>

    <!-- Client and Freelancer Section -->
    <section class="how-user-section">

        <div class="how-section-heading">
            <h2>How TRIVEX Works for You</h2>
            <p>Whether you need talent or want to showcase your skills, TRIVEX brings you together.</p>
        </div>

        <div class="how-user-grid">

            <!-- Clients -->
            <article class="how-user-card client-how-card">

                <div class="how-user-icon">⌘</div>

                <p class="how-user-label">FOR CLIENTS</p>

                <h3>Turn Your Ideas into Projects</h3>

                <p class="how-user-description">
                    Find the right talent to bring your AI project ideas to life.
                </p>

                <ul>
                    <li><span>01</span> Create your client account.</li>
                    <li><span>02</span> Post your AI project requirements.</li>
                    <li><span>03</span> Review and receive freelancer proposals.</li>
                    <li><span>04</span> Select a freelancer and collaborate.</li>
                    <li><span>05</span> Review the completed project.</li>
                </ul>

                <a href="/register.php" class="button button-primary how-action-button">
                    Get Started as a Client →
                </a>

            </article>

            <!-- Freelancers -->
            <article class="how-user-card freelancer-how-card">

                <div class="how-user-icon">✧</div>

                <p class="how-user-label">FOR FREELANCERS</p>

                <h3>Showcase Your AI Skills</h3>

                <p class="how-user-description">
                    Discover exciting projects and connect with clients.
                </p>

                <ul>
                    <li><span>01</span> Create your freelancer account.</li>
                    <li><span>02</span> Build your professional profile.</li>
                    <li><span>03</span> Explore available AI projects.</li>
                    <li><span>04</span> Submit proposals to clients.</li>
                    <li><span>05</span> Collaborate and complete projects.</li>
                </ul>

                <a href="/register.php" class="button button-primary how-action-button">
                    Get Started as a Freelancer →
                </a>

            </article>

        </div>

    </section>

    <!-- Closing Section -->
    <section class="how-cta-section">

        <p class="eyebrow">READY TO BEGIN?</p>

        <h2>Be Part of the TRIVEX Community</h2>

        <p>
            Connect with opportunities, talent and AI to make great ideas happen.
        </p>

        <a href="/register.php" class="button button-primary">
            Create Your Account →
        </a>

    </section>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
