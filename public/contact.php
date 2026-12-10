<?php
$pageTitle = 'Contact Us';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="contact-page">

    <!-- Hero Section -->
    <section class="contact-hero">
        <span class="contact-label">CONTACT TRIVEX</span>
        <h1>Let's Talk. We're Here to Help.</h1>
        <p>
            Have a question, an idea, or need assistance?
            We'd love to hear from you.
        </p>
    </section>

    <!-- Contact Content -->
    <section class="contact-content">

        <!-- Contact Information -->
        <div class="contact-info">
            <span class="contact-section-label">GET IN TOUCH</span>
            <h2>We'd Love to Hear From You</h2>
            <p>
                Whether you're a client or freelancer, feel free to reach
                out to us with your questions and feedback.
            </p>

            <div class="contact-info-item">
                <div class="contact-info-icon">✉️</div>
                <div>
                    <h3>Email Support</h3>
                    <p>Contact our team for assistance.</p>
                </div>
            </div>

            <div class="contact-info-item">
                <div class="contact-info-icon">🤝</div>
                <div>
                    <h3>Client Support</h3>
                    <p>We're here to help with your projects.</p>
                </div>
            </div>

            <div class="contact-info-item">
                <div class="contact-info-icon">💡</div>
                <div>
                    <h3>Feedback & Suggestions</h3>
                    <p>Share your ideas to help us improve TRIVEX.</p>
                </div>
            </div>
        </div>

        <!-- Contact Form -->
        <div class="contact-form-container">
            <h2>Send Us a Message</h2>
            <p>Fill out the form below and let us know how we can help.</p>

            <form class="contact-form" action="#" method="POST">

                <div class="contact-form-group">
                    <label for="contact-name">Full Name</label>
                    <input
                        type="text"
                        id="contact-name"
                        name="name"
                        placeholder="Enter your full name"
                        required
                    >
                </div>

                <div class="contact-form-group">
                    <label for="contact-email">Email Address</label>
                    <input
                        type="email"
                        id="contact-email"
                        name="email"
                        placeholder="Enter your email address"
                        required
                    >
                </div>

                <div class="contact-form-group">
                    <label for="contact-subject">Subject</label>
                    <input
                        type="text"
                        id="contact-subject"
                        name="subject"
                        placeholder="What is your message about?"
                        required
                    >
                </div>

                <div class="contact-form-group">
                    <label for="contact-message">Message</label>
                    <textarea
                        id="contact-message"
                        name="message"
                        rows="5"
                        placeholder="Write your message here..."
                        required
                    ></textarea>
                </div>

                <button type="submit" class="contact-submit-button">
                    Send Message →
                </button>

            </form>
        </div>

    </section>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>