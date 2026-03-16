<?php
// views/home.php
?>
<div class="hero-gradient"></div>
<section class="container py-5 text-center">
    <div class="row min-vh-75 align-items-center">
        <div class="col-lg-10 mx-auto mt-5">
            <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary px-3 py-2 mb-4 animate slideIn">
                <i class="bi bi-stars me-1"></i> Discover Amazing Events
            </span>
            <h1 class="hero-title animate slideIn">The Future of <span class="text-gradient">Event Management</span> is Here.</h1>
            <p class="lead text-secondary mb-5 animate slideIn" style="animation-delay: 0.1s">
                Create, manage, and join world-class events with EventFlow. Simple, powerful, and beautiful platform for all your gathering needs.
            </p>
            <div class="d-flex flex-column flex-sm-row justify-content-center gap-3 animate slideIn" style="animation-delay: 0.2s">
                <a href="index.php?view=events" class="btn btn-primary px-5 py-3 rounded-pill fw-bold">
                    Explore Events <i class="bi bi-arrow-right ms-2"></i>
                </a>
                <?php if (!$user): ?>
                    <a href="index.php?view=home&modal=register" class="btn btn-outline-light px-5 py-3 rounded-pill fw-bold">
                        Join for Free
                    </a>
                <?php else: ?>
                    <a href="index.php?view=dashboard" class="btn btn-outline-light px-5 py-3 rounded-pill fw-bold">
                        My Dashboard
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="row pt-5 mt-5 text-white">
        <div class="col-md-4 mb-4 mb-md-0">
            <div class="glass-card p-4">
                <i class="bi bi-lightning-charge text-primary fs-1 mb-3 d-block"></i>
                <h4 class="fw-bold">Fast Create</h4>
                <p class="text-secondary small mb-0">Launch your event in minutes with our intuitive creation interface.</p>
            </div>
        </div>
        <div class="col-md-4 mb-4 mb-md-0">
            <div class="glass-card p-4">
                <i class="bi bi-people text-gradient fs-1 mb-3 d-block"></i>
                <h4 class="fw-bold">Community</h4>
                <p class="text-secondary small mb-0">Connect with like-minded individuals and grow your network.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="glass-card p-4">
                <i class="bi bi-clipboard-pulse text-accent fs-1 mb-3 d-block"></i>
                <h4 class="fw-bold">Analytics</h4>
                <p class="text-secondary small mb-0">Real-time attendance tracking and event insights at your fingertips.</p>
            </div>
        </div>
    </div>
    <!-- About Us Section -->
    <div id="about" class="row pt-5 mt-5 text-start align-items-center">
        <div class="col-lg-6 mb-4 mb-lg-0 animate slideIn">
            <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary px-3 py-2 mb-3">
                <i class="bi bi-info-circle me-1"></i> Our Mission
            </span>
            <h2 class="display-5 fw-bold text-white mb-4">About <span class="text-gradient">EventFlow</span></h2>
            <p class="text-secondary lead">
                At EventFlow, we believe that every gathering is an opportunity for connection and growth. Our mission is to empower event organizers and joiners with a platform that is not only powerful but also a joy to use.
            </p>
            <p class="text-secondary">
                Founded in 2026, we've focused on building a seamless bridge between vision and reality. Whether it's a small workshop or a massive conference, EventFlow provides the tools you need to succeed.
            </p>
            <div class="d-flex gap-4 mt-4">
                <div>
                    <h3 class="fw-bold text-white mb-0">500+</h3>
                    <span class="small text-secondary">Events Hosted</span>
                </div>
                <div>
                    <h3 class="fw-bold text-white mb-0">10k+</h3>
                    <span class="small text-secondary">Active Users</span>
                </div>
                <div>
                    <h3 class="fw-bold text-white mb-0">99%</h3>
                    <span class="small text-secondary">Satisfaction</span>
                </div>
            </div>
        </div>
        <div class="col-lg-6 animate slideIn" style="animation-delay: 0.1s">
            <div class="glass-card p-2 position-relative">
                <div class="position-absolute top-50 start-50 translate-middle h-100 w-100 hero-gradient opacity-25" style="filter: blur(50px);"></div>
                <img src="https://images.unsplash.com/photo-1511795409834-ef04bbd61622?auto=format&fit=crop&w=800&q=80" class="img-fluid rounded-3 position-relative" alt="Events">
            </div>
        </div>
    </div>

    <!-- Contact Us Section -->
    <div id="contact" class="row pt-5 mt-5 pb-5">
        <div class="col-lg-10 mx-auto">
            <div class="glass-card p-4 p-md-5 overflow-hidden position-relative">
                <div class="row align-items-center position-relative">
                    <div class="col-lg-5 mb-5 mb-lg-0 text-start animate slideIn">
                        <h2 class="fw-bold text-white mb-3">Get in <span class="text-gradient">Touch</span></h2>
                        <p class="text-secondary mb-4">Have questions or feedback? We'd love to hear from you. Reach out to our team at any time.</p>
                        
                        <div class="d-flex align-items-center mb-4">
                            <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                <i class="bi bi-envelope text-primary fs-4"></i>
                            </div>
                            <div>
                                <h6 class="text-white mb-0 fw-bold">Email Us</h6>
                                <p class="text-secondary small mb-0">arbutantecristian6@gmail.com</p>
                            </div>
                        </div>

                        <div class="d-flex align-items-center mb-4">
                            <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                <i class="bi bi-geo-alt text-primary fs-4"></i>
                            </div>
                            <div>
                                <h6 class="text-white mb-0 fw-bold">Our Location</h6>
                                <p class="text-secondary small mb-0">Pulang Bukid Alang-Alang Mandaue City</p>
                            </div>
                        </div>

                        <div class="d-flex gap-3 pt-2">
                            <a href="#" class="btn btn-outline-secondary btn-sm rounded-circle"><i class="bi bi-twitter-x"></i></a>
                            <a href="#" class="btn btn-outline-secondary btn-sm rounded-circle"><i class="bi bi-linkedin"></i></a>
                            <a href="#" class="btn btn-outline-secondary btn-sm rounded-circle"><i class="bi bi-instagram"></i></a>
                        </div>
                    </div>
                    <div class="col-lg-7 animate slideIn" style="animation-delay: 0.1s">
                        <form action="backend/contact.php" method="POST" class="text-start">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="text" name="name" class="form-control bg-dark border-secondary border-opacity-25 text-white" id="contactName" placeholder="Name" required>
                                        <label for="contactName" class="text-secondary small">Your Name</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="email" name="email" class="form-control bg-dark border-secondary border-opacity-25 text-white" id="contactEmail" placeholder="Email" required>
                                        <label for="contactEmail" class="text-secondary small">Email Address</label>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-floating">
                                        <textarea name="message" class="form-control bg-dark border-secondary border-opacity-25 text-white" placeholder="Message" id="contactMessage" style="height: 150px" required></textarea>
                                        <label for="contactMessage" class="text-secondary small">Your Message</label>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary w-100 py-3 rounded-pill fw-bold">
                                        Send Message <i class="bi bi-send ms-2"></i>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
