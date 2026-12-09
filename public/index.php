
<?php
$pageTitle = 'Home';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="home-page">

    <section class="hero hero-home">

        <div class="hero-content">
            <p class="eyebrow">AI-POWERED FREELANCING MARKETPLACE</p>

            <h1>
                Where <span>Clients</span>,<br>
                <span>Freelancers</span> and <span>AI</span><br>
                Come Together.
            </h1>

            <p class="hero-description">
                Post AI projects, find expert talent, and turn ideas
                into real-world solutions.
            </p>

            <div class="hero-actions">
                <a href="/register.php" class="button button-primary">
                    Get Started →
                </a>

                <a href="/browse-projects.php" class="button button-secondary">
                    Browse Projects
                </a>
            </div>
        </div>
   <div class="hero-visual" aria-label="Animated TRIVEX AI technology visual">

    <div class="ai-scene">

        <!-- Rotating energy rings -->
        <div class="energy-ring ring-one"></div>
        <div class="energy-ring ring-two"></div>
        <div class="energy-ring ring-three"></div>

        <!-- Floating technology icons -->
        <div class="tech-card code-card">&lt;/&gt;</div>
        <div class="tech-card data-card">▥</div>
        <div class="tech-card chip-card">▦</div>
        <div class="tech-card network-card">⌘</div>

        <!-- Animated neural brain -->
        <svg class="brain-visual" viewBox="0 0 500 400"
             xmlns="http://www.w3.org/2000/svg" role="img"
             aria-label="Glowing neural network brain">

            <defs>
                <linearGradient id="brainGradient" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#00B8FF"/>
                    <stop offset="55%" stop-color="#49CFFF"/>
                    <stop offset="100%" stop-color="#FF7A00"/>
                </linearGradient>

                <filter id="brainGlow">
                    <feGaussianBlur stdDeviation="5" result="blur"/>
                    <feMerge>
                        <feMergeNode in="blur"/>
                        <feMergeNode in="SourceGraphic"/>
                    </feMerge>
                </filter>
            </defs>

            <!-- Brain outline -->
            <path class="brain-outline"
                d="M250 65
                C210 25 145 45 130 95
                C85 90 55 130 70 175
                C35 205 55 260 95 275
                C95 325 150 345 190 320
                C215 355 250 340 250 315
                C250 340 285 355 310 320
                C350 345 405 325 405 275
                C445 260 465 205 430 175
                C445 130 415 90 370 95
                C355 45 290 25 250 65 Z"
                fill="rgba(0,184,255,0.07)"
                stroke="url(#brainGradient)"
                stroke-width="4"
                filter="url(#brainGlow)"/>

            <!-- Neural connections -->
            <g class="brain-lines" stroke="url(#brainGradient)"
               stroke-width="2" fill="none">
                <path d="M250 65 L190 115 L130 95"/>
                <path d="M250 65 L310 115 L370 95"/>
                <path d="M190 115 L150 175 L95 150"/>
                <path d="M310 115 L350 175 L405 150"/>
                <path d="M150 175 L190 225 L105 260"/>
                <path d="M350 175 L310 225 L395 260"/>
                <path d="M190 225 L250 190 L310 225"/>
                <path d="M190 225 L190 300"/>
                <path d="M310 225 L310 300"/>
                <path d="M190 300 L250 315 L310 300"/>
                <path d="M250 65 L250 190 L250 315"/>
                <path d="M130 95 L150 175"/>
                <path d="M370 95 L350 175"/>
            </g>

            <!-- Neural nodes -->
            <g class="brain-nodes" filter="url(#brainGlow)">
                <circle cx="250" cy="65" r="6"/>
                <circle cx="190" cy="115" r="6"/>
                <circle cx="310" cy="115" r="6"/>
                <circle cx="130" cy="95" r="5"/>
                <circle cx="370" cy="95" r="5"/>
                <circle cx="150" cy="175" r="6"/>
                <circle cx="350" cy="175" r="6"/>
                <circle cx="95" cy="150" r="5"/>
                <circle cx="405" cy="150" r="5"/>
                <circle cx="190" cy="225" r="6"/>
                <circle cx="310" cy="225" r="6"/>
                <circle cx="250" cy="190" r="7"/>
                <circle cx="105" cy="260" r="5"/>
                <circle cx="395" cy="260" r="5"/>
                <circle cx="190" cy="300" r="5"/>
                <circle cx="310" cy="300" r="5"/>
                <circle cx="250" cy="315" r="6"/>
            </g>
        </svg>

        <!-- Holographic laptop platform -->
        <div class="hologram-base">
            <div class="base-light"></div>
        </div>

        <!-- Moving energy particles -->
        <span class="energy-particle particle-one"></span>
        <span class="energy-particle particle-two"></span>
        <span class="energy-particle particle-three"></span>
        <span class="energy-particle particle-four"></span>

    </div>
</div>


        <section class="home-stats">

            <div class="stat-item">
                <div class="stat-icon">♙</div>
                <div>
                    <h2>5,000+</h2>
                    <p>Freelancers</p>
                </div>
            </div>

            <div class="stat-item">
                <div class="stat-icon">▣</div>
                <div>
                    <h2>1,200+</h2>
                    <p>Clients / Organizations</p>
                </div>
            </div>

            <div class="stat-item">
                <div class="stat-icon">✧</div>
                <div>
                    <h2>3,500+</h2>
                    <p>AI Projects</p>
                </div>
            </div>

            <div class="stat-item">
                <div class="stat-icon">☆</div>
                <div>
                    <h2>4.8/5</h2>
                    <p>Average Rating</p>
                </div>
            </div>

        </section>

    </section>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
