<?php
$pageTitle = 'AI Services';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="ai-services-page">

    <!-- Hero Section -->
    <section class="ai-services-hero">
        <span class="ai-hero-label">TRIVEX AI SERVICES</span>

        <h1>AI Services That Turn Ideas Into Reality</h1>

        <p>
            Discover powerful AI solutions and connect with skilled freelancers
            to bring your artificial intelligence projects to life.
        </p>

        <a href="/browse-projects.php" class="ai-hero-button">
            Explore Projects
        </a>
    </section>

    <!-- Categories Section -->
    <section class="ai-categories-section">

        <div class="ai-section-heading">
            <span>WHAT WE OFFER</span>
            <h2>Explore Our AI Services</h2>
            <p>
                From intelligent automation to advanced AI systems,
                find the right expertise for your next project.
            </p>
        </div>

        <div class="ai-categories-grid">

            <article class="ai-category-card">
                <div class="ai-category-icon">🧠</div>
                <h3>Machine Learning</h3>
                <p>
                    Build intelligent systems that learn from data
                    and make accurate predictions.
                </p>
                <a href="/browse-projects.php">Explore Projects →</a>
            </article>

            <article class="ai-category-card">
                <div class="ai-category-icon">🔬</div>
                <h3>Deep Learning</h3>
                <p>
                    Develop advanced neural network solutions
                    for complex real-world problems.
                </p>
                <a href="/browse-projects.php">Explore Projects →</a>
            </article>

            <article class="ai-category-card">
                <div class="ai-category-icon">💬</div>
                <h3>Natural Language Processing</h3>
                <p>
                    Create smart language-based applications,
                    chatbots and text analysis systems.
                </p>
                <a href="/browse-projects.php">Explore Projects →</a>
            </article>

            <article class="ai-category-card">
                <div class="ai-category-icon">👁️</div>
                <h3>Computer Vision</h3>
                <p>
                    Build AI solutions that understand and
                    interpret images and videos.
                </p>
                <a href="/browse-projects.php">Explore Projects →</a>
            </article>

            <article class="ai-category-card">
                <div class="ai-category-icon">✨</div>
                <h3>Generative AI</h3>
                <p>
                    Create innovative applications using
                    AI-powered content and generation models.
                </p>
                <a href="/browse-projects.php">Explore Projects →</a>
            </article>

            <article class="ai-category-card">
                <div class="ai-category-icon">📊</div>
                <h3>Data Analytics</h3>
                <p>
                    Transform raw data into meaningful insights
                    through intelligent analysis.
                </p>
                <a href="/browse-projects.php">Explore Projects →</a>
            </article>

        </div>
    </section>

    <!-- CTA Section -->
    <section class="ai-services-cta">
        <h2>Have an AI Idea in Mind?</h2>
        <p>
            Find the right talent and turn your idea into a real-world solution.
        </p>
        <a href="/register.php" class="ai-cta-button">Get Started</a>
    </section>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>