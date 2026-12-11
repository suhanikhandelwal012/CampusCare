<?php
/**
 * File: index.php
 * Purpose: CampusCare public homepage — modern educational platform overview
 *          with unified Sign In navigation.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CampusCare — Supporting Every Student. Strengthening Every Journey.</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(base_url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="bg-light">

<!-- Minimal Sticky Navigation Bar -->
<nav class="navbar navbar-expand-lg sticky-top cc-navbar py-3">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2 fs-4" href="<?= e(base_url('index.php')) ?>">
            <span class="brand-icon"><i class="bi bi-mortarboard-fill"></i></span>
            <span>CampusCare</span>
        </a>
        <div class="ms-auto">
            <a href="<?= e(base_url('login.php')) ?>" class="btn btn-signin">
                <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
            </a>
        </div>
    </div>
</nav>

<!-- Animated Hero Section -->
<section class="hero-section py-5">
    <div class="hero-orb hero-orb-1"></div>
    <div class="hero-orb hero-orb-2"></div>
    <div class="container py-lg-5 position-relative">
        <div class="row align-items-center g-5">
            <div class="col-lg-7 fade-up">
                <span class="badge rounded-pill bg-light text-dark px-3 py-2 mb-3 fw-semibold">
                    Integrated Student Support Platform
                </span>
                <h1 class="display-4 fw-bold mb-2">CampusCare</h1>
                <p class="fs-5 text-info fw-semibold mb-3">
                    &ldquo;Supporting Every Student. Strengthening Every Journey.&rdquo;
                </p>
                <p class="lead opacity-90 mb-4">
                    CampusCare is an integrated student-support platform combining academic supervision,
                    academic mentoring, and psychological well-being support in one cohesive campus space.
                </p>
                <div class="row g-2 mb-4 small text-white-50">
                    <div class="col-sm-6 text-white"><i class="bi bi-check2-circle text-info me-2"></i>Monitor academic progress</div>
                    <div class="col-sm-6 text-white"><i class="bi bi-check2-circle text-info me-2"></i>Track attendance &amp; assessment performance</div>
                    <div class="col-sm-6 text-white"><i class="bi bi-check2-circle text-info me-2"></i>Receive academic guidance</div>
                    <div class="col-sm-6 text-white"><i class="bi bi-check2-circle text-info me-2"></i>Access psychological counseling</div>
                    <div class="col-sm-6 text-white"><i class="bi bi-check2-circle text-info me-2"></i>Explore well-being resources</div>
                    <div class="col-sm-6 text-white"><i class="bi bi-check2-circle text-info me-2"></i>Stay connected with respective counselors</div>
                </div>
                <a href="<?= e(base_url('login.php')) ?>" class="btn hero-cta-btn btn-lg">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                </a>
            </div>

            <!-- Educational Illustration -->
            <div class="col-lg-5 fade-up text-center">
                <div class="p-4 rounded-4 bg-white bg-opacity-10 border border-white border-opacity-25 shadow-lg">
                    <svg viewBox="0 0 420 310" class="w-100 h-auto" role="img" aria-label="Educational supervision and student support illustration">
                        <defs>
                            <linearGradient id="cardGrad" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0%" stop-color="#ffffff" stop-opacity="0.98"/>
                                <stop offset="100%" stop-color="#f0fdfa" stop-opacity="0.96"/>
                            </linearGradient>
                        </defs>
                        <!-- Main Dashboard Card -->
                        <rect x="28" y="24" width="364" height="250" rx="18" fill="url(#cardGrad)" />
                        <rect x="28" y="24" width="364" height="44" rx="18" fill="#0f2544" />
                        <rect x="28" y="50" width="364" height="18" fill="#0f2544" />
                        <circle cx="54" cy="46" r="6" fill="#14b8a6" />
                        <circle cx="74" cy="46" r="6" fill="#38bdf8" />
                        <circle cx="94" cy="46" r="6" fill="#e2e8f0" />
                        <!-- Academic Chart Card -->
                        <rect x="48" y="86" width="164" height="106" rx="12" fill="#f8fafc" stroke="#cbd5e1" stroke-width="1.5" />
                        <text x="62" y="108" font-family="Segoe UI, sans-serif" font-size="11" font-weight="700" fill="#0f2544">Academic Progress</text>
                        <rect x="66" y="152" width="18" height="28" rx="4" fill="#1a3a68" />
                        <rect x="94" y="138" width="18" height="42" rx="4" fill="#0d9488" />
                        <rect x="122" y="124" width="18" height="56" rx="4" fill="#1a3a68" />
                        <rect x="150" y="116" width="18" height="64" rx="4" fill="#14b8a6" />
                        <rect x="178" y="130" width="18" height="50" rx="4" fill="#38bdf8" />
                        <!-- Well-being & Guidance Card -->
                        <rect x="226" y="86" width="146" height="106" rx="12" fill="#f0fdfa" stroke="#99f6e4" stroke-width="1.5" />
                        <text x="240" y="108" font-family="Segoe UI, sans-serif" font-size="11" font-weight="700" fill="#0f766e">Student Well-being</text>
                        <path d="M244 156 Q270 128 296 144 T352 126" fill="none" stroke="#0d9488" stroke-width="3.5" stroke-linecap="round" />
                        <circle cx="244" cy="156" r="4" fill="#0f766e" />
                        <circle cx="296" cy="144" r="4" fill="#0f766e" />
                        <circle cx="352" cy="126" r="4" fill="#0f766e" />
                        <rect x="240" y="168" width="118" height="10" rx="5" fill="#ccfbf1" />
                        <!-- Bottom Support Strip -->
                        <rect x="48" y="206" width="324" height="50" rx="12" fill="#eef2f7" />
                        <circle cx="76" cy="231" r="14" fill="#0d9488" />
                        <path d="M70 231 L74 235 L83 226" fill="none" stroke="#ffffff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                        <rect x="102" y="220" width="160" height="8" rx="4" fill="#0f2544" opacity="0.85" />
                        <rect x="102" y="236" width="215" height="7" rx="3.5" fill="#64748b" opacity="0.55" />
                    </svg>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- About CampusCare -->
<section class="py-5 bg-white border-bottom">
    <div class="container py-3">
        <div class="row justify-content-center text-center">
            <div class="col-lg-8">
                <span class="badge bg-teal-soft text-teal px-3 py-2 mb-2 fw-semibold">About the Platform</span>
                <h2 class="section-heading mb-3">About CampusCare</h2>
                <p class="text-muted fs-6 mb-0">
                    CampusCare is designed to provide students with a centralized platform for academic monitoring
                    and psychological well-being support. It brings together academic supervision, personalized
                    improvement plans, counselor guidance, voluntary well-being check-ins, and confidential
                    counseling services—helping institutions care for the whole student responsibly.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- Platform Features and Services -->
<section class="py-5">
    <div class="container py-2">
        <div class="text-center mb-5">
            <h2 class="section-heading">Platform Features &amp; Services</h2>
            <p class="text-muted">Dedicated capabilities designed for students, counselors, and campus administrators.</p>
        </div>

        <div class="row g-4">
            <!-- Academic Supervision -->
            <div class="col-md-6 col-lg-4">
                <div class="feature-card p-4 h-100">
                    <div class="feature-icon bg-navy-soft mb-3"><i class="bi bi-journal-bookmark-fill"></i></div>
                    <h5 class="fw-bold text-navy mb-3">Academic Supervision</h5>
                    <ul class="small text-muted ps-3 mb-0">
                        <li class="mb-1">Student academic profiles</li>
                        <li class="mb-1">Attendance tracking</li>
                        <li class="mb-1">Subject-wise marks and assessment records</li>
                        <li class="mb-1">Early identification of declining academic performance</li>
                        <li class="mb-1">Personalized academic improvement plans</li>
                        <li>Academic counselor assignments</li>
                    </ul>
                </div>
            </div>

            <!-- Psychological Well-being -->
            <div class="col-md-6 col-lg-4">
                <div class="feature-card p-4 h-100">
                    <div class="feature-icon bg-teal-soft text-teal mb-3"><i class="bi bi-heart-pulse-fill"></i></div>
                    <h5 class="fw-bold text-navy mb-3">Psychological Well-being</h5>
                    <ul class="small text-muted ps-3 mb-0">
                        <li class="mb-1">Voluntary mood and stress check-ins</li>
                        <li class="mb-1">Confidential psychological counseling requests</li>
                        <li class="mb-1">Counselor appointment booking</li>
                        <li class="mb-1">Well-being awareness resources</li>
                        <li class="mb-1">Counseling session tracking</li>
                        <li>Student-controlled consent preferences</li>
                    </ul>
                </div>
            </div>

            <!-- Personalized Student Support -->
            <div class="col-md-6 col-lg-4">
                <div class="feature-card p-4 h-100">
                    <div class="feature-icon bg-navy-soft mb-3"><i class="bi bi-person-badge-fill"></i></div>
                    <h5 class="fw-bold text-navy mb-3">Personalized Student Support</h5>
                    <ul class="small text-muted ps-3 mb-0">
                        <li class="mb-1">Dedicated student dashboard</li>
                        <li class="mb-1">Academic progress monitoring</li>
                        <li class="mb-1">Counseling appointment status</li>
                        <li class="mb-1">Notifications and announcements</li>
                        <li>Access to relevant student services</li>
                    </ul>
                </div>
            </div>

            <!-- Counselor Support -->
            <div class="col-md-6 col-lg-6">
                <div class="feature-card p-4 h-100">
                    <div class="feature-icon bg-teal-soft text-teal mb-3"><i class="bi bi-people-fill"></i></div>
                    <h5 class="fw-bold text-navy mb-3">Counselor Support</h5>
                    <ul class="small text-muted ps-3 mb-0">
                        <li class="mb-1">Separate academic and psychological counselor dashboards</li>
                        <li class="mb-1">Assigned student management</li>
                        <li class="mb-1">Academic monitoring and guidance</li>
                        <li class="mb-1">Counseling appointment management</li>
                        <li>Confidential session management</li>
                    </ul>
                </div>
            </div>

            <!-- Administrative Management -->
            <div class="col-md-12 col-lg-6">
                <div class="feature-card p-4 h-100">
                    <div class="feature-icon bg-navy-soft mb-3"><i class="bi bi-gear-wide-connected"></i></div>
                    <h5 class="fw-bold text-navy mb-3">Administrative Management</h5>
                    <ul class="small text-muted ps-3 mb-0">
                        <li class="mb-1">User management</li>
                        <li class="mb-1">Department and subject management</li>
                        <li class="mb-1">Counselor assignments</li>
                        <li class="mb-1">Announcements</li>
                        <li>Reports and system monitoring</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- How CampusCare Works -->
<section class="py-5 bg-white border-top border-bottom">
    <div class="container py-2">
        <div class="text-center mb-5">
            <h2 class="section-heading">How CampusCare Works</h2>
            <p class="text-muted">Simple, guided access from sign-in to continuous student support.</p>
        </div>
        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="feature-card p-4 text-center h-100">
                    <div class="step-badge mx-auto mb-3">1</div>
                    <h6 class="fw-bold text-navy">Sign In</h6>
                    <p class="small text-muted mb-0">Users access CampusCare securely through their registered institutional accounts.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="feature-card p-4 text-center h-100">
                    <div class="step-badge mx-auto mb-3" style="background: var(--cc-teal);">2</div>
                    <h6 class="fw-bold text-navy">Personalized Dashboard</h6>
                    <p class="small text-muted mb-0">The system identifies the user&rsquo;s role and opens their dedicated dashboard automatically.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="feature-card p-4 text-center h-100">
                    <div class="step-badge mx-auto mb-3">3</div>
                    <h6 class="fw-bold text-navy">Access Services</h6>
                    <p class="small text-muted mb-0">Users work exclusively with the modules and records permitted for their role.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="feature-card p-4 text-center h-100">
                    <div class="step-badge mx-auto mb-3" style="background: var(--cc-teal);">4</div>
                    <h6 class="fw-bold text-navy">Continuous Support</h6>
                    <p class="small text-muted mb-0">Students receive ongoing academic guidance and can reach psychological support whenever needed.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Separate Academic and Psychological Support -->
<section class="py-5">
    <div class="container py-2">
        <div class="text-center mb-4">
            <h2 class="section-heading">Two Distinct Support Pillars</h2>
            <p class="text-muted">Clear boundaries protect student privacy while ensuring targeted guidance.</p>
        </div>
        <div class="row g-4">
            <div class="col-md-6">
                <div class="card h-100 border-0 shadow-sm p-4" style="border-top: 4px solid var(--cc-navy) !important;">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="feature-icon bg-navy-soft"><i class="bi bi-mortarboard-fill"></i></span>
                        <h5 class="fw-bold text-navy mb-0">Academic Supervision and Guidance</h5>
                    </div>
                    <p class="small text-muted mb-0">
                        Academic counselors monitor academic performance, attendance percentages, assessment marks,
                        and structured improvement plans. Their workspace is dedicated solely to academic mentorship
                        and early academic intervention.
                    </p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100 border-0 shadow-sm p-4" style="border-top: 4px solid var(--cc-teal) !important;">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="feature-icon bg-teal-soft text-teal"><i class="bi bi-shield-heart-fill"></i></span>
                        <h5 class="fw-bold text-teal mb-0">Psychological Well-being and Counseling</h5>
                    </div>
                    <p class="small text-muted mb-0">
                        Psychological counselors support voluntary well-being check-ins, confidential counseling
                        requests, appointment scheduling, and private counseling sessions—completely separated in
                        dashboard access and information permissions from academic oversight.
                    </p>
                </div>
            </div>
        </div>

        <!-- Privacy Assurance Statement -->
        <div class="mt-5 p-4 rounded-4 bg-white border text-center shadow-sm">
            <i class="bi bi-shield-check text-teal fs-4 mb-2 d-block"></i>
            <p class="mb-0 fw-semibold text-navy">
                Your information matters. CampusCare safeguards confidential student information.
            </p>
        </div>
    </div>
</section>

<!-- Clean Product Footer -->
<footer class="py-4 text-light" style="background-color: var(--cc-navy-dark);">
    <div class="container">
        <div class="row align-items-center gy-2">
            <div class="col-md-6">
                <div class="fw-bold fs-6">CampusCare</div>
                <div class="small text-white-50">
                    Integrated academic supervision and confidential student well-being support platform.
                </div>
            </div>
            <div class="col-md-6 text-md-end small text-white-50">
                <div>&copy; <?= date('Y') ?> CampusCare. All rights reserved.</div>
            </div>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
