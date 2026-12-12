<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

if (current_user()) {
    redirect(role_home(current_user()['role']));
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(APP_NAME) ?> | Home</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="public-page">
    <header class="public-header">
        <a class="public-brand" href="index.php">
            <span class="brand-mark">LP</span>
            <span><strong>Livestock Pedigree</strong><small>Monitoring & Management System</small></span>
        </a>
        <nav aria-label="Main navigation">
            <a href="#about">About</a>
            <a href="#flow">System flow</a>
            <a href="#modules">Modules</a>
            <a href="#roles">Roles</a>
            <a class="btn primary" href="login.php">Sign in</a>
        </nav>
    </header>

    <main>
        <section class="hero">
            <div>
                <span class="eyebrow">Web-based chicken farm management</span>
                <h1>Know every bird’s family line and every farm activity.</h1>
                <p>The system centralizes chicken profiles, pedigree, breeding, chick monitoring, inventory, sales, reports, and secure role-based access in one place.</p>
                <div class="hero-actions">
                    <a class="btn primary" href="login.php">Access the system</a>
                    <a class="btn secondary" href="#flow">See how it works</a>
                </div>
            </div>
            <div class="hero-card">
                <span class="hero-card-label">Complete farm record flow</span>
                <strong>Chicken → Pedigree → Breeding → Hatch → Sales</strong>
                <p>Each activity is linked so authorized users can trace records and make decisions from one dashboard.</p>
            </div>
        </section>

        <section id="about" class="public-section">
            <div class="section-heading">
                <span class="eyebrow">About the system</span>
                <h2>Built for organized and traceable chicken operations</h2>
                <p>Chicken breeding requires reliable records for individual birds, parentage, breeding activities, chick production, supplies, and sales. This system replaces scattered notebooks and spreadsheets with a centralized web record.</p>
            </div>
            <div class="feature-grid">
                <article><span>01</span><h3>Identify every chicken</h3><p>Store the chicken ID, name, breed, bloodline, sex, wingband, legband, birth date, status, and photo path. Duplicate wingband and legband entries are prevented.</p></article>
                <article><span>02</span><h3>Trace family relationships</h3><p>Link a chicken to its sire and dam, view offspring, and review a pedigree tree before pairing closely related birds.</p></article>
                <article><span>03</span><h3>Connect farm activities</h3><p>Breeding pairs, hatch records, chick survival, inventory, customers, and sales are connected to the same farm data.</p></article>
            </div>
        </section>

        <section id="flow" class="public-section flow-section">
            <div class="section-heading">
                <span class="eyebrow">System flow</span>
                <h2>From login to decision-making</h2>
                <p>Users follow a clear process based on their assigned role. The system records each action and keeps the dashboard and reports updated.</p>
            </div>
            <ol class="flow-list">
                <li><span>1</span><div><h3>Sign in securely</h3><p>Users enter a username or email and password. Their role determines which pages and actions are available.</p></div></li>
                <li><span>2</span><div><h3>Review the dashboard</h3><p>The dashboard summarizes roosters, hens, chicks, breeding pairs, available chickens, inventory, sales, and recent activity.</p></div></li>
                <li><span>3</span><div><h3>Create chicken profiles</h3><p>Authorized users add or update rooster, hen, and chick profiles with unique identification and parentage details.</p></div></li>
                <li><span>4</span><div><h3>Record breeding and hatches</h3><p>Select a rooster and hen, save breeding dates and expected hatch dates, then record hatch count and survival status.</p></div></li>
                <li><span>5</span><div><h3>Manage inventory and sales</h3><p>Record farm supplies and stock adjustments. Record customers and sales, and mark sold chickens as unavailable.</p></div></li>
                <li><span>6</span><div><h3>Monitor, report, and protect</h3><p>Use alerts, reports, audit activity, archiving, settings, and backups to review information and protect historical records.</p></div></li>
            </ol>
        </section>

        <section id="modules" class="public-section">
            <div class="section-heading">
                <span class="eyebrow">Core modules</span>
                <h2>Everything needed for pedigree and farm monitoring</h2>
            </div>
            <div class="module-grid">
                <article><h3>Chicken records</h3><p>Profiles, search, duplicate prevention, status, and unique wingband/legband identification.</p></article>
                <article><h3>Pedigree & parentage</h3><p>Sire, dam, offspring, bloodline tracing, and pedigree-tree viewing.</p></article>
                <article><h3>Breeding</h3><p>Breeding pair history, dates, expected hatch, results, and close-parent warnings.</p></article>
                <article><h3>Hatch & chicks</h3><p>Hatch dates, chick counts, survival counts, growth/monitoring status, and notes.</p></article>
                <article><h3>Inventory</h3><p>Farm supplies, quantities, units, reorder levels, stock adjustments, and low-stock alerts.</p></article>
                <article><h3>Sales & customers</h3><p>Customer records, sale dates, prices, payment methods, and linked chicken availability.</p></article>
                <article><h3>Daily care & band maintenance</h3><p>Record routine care, report follow-up issues, and keep wingband and legband maintenance history.</p></article>
                <article><h3>Reports & dashboard</h3><p>Chicken, breeding, chick, inventory, and sales summaries with printable report output.</p></article>
                <article><h3>Security & records</h3><p>Role-based access, activity logs, settings, notifications, archiving, and backup history.</p></article>
            </div>
        </section>

        <section id="roles" class="public-section role-section">
            <div class="section-heading">
                <span class="eyebrow">Role-based access</span>
                <h2>Each user sees only what their role needs</h2>
            </div>
            <div class="role-grid">
                <article><span class="role-number">Administrator</span><h3>Full control</h3><p>Manage users and roles, chicken profiles, pedigree, breeding, chicks, care, health, vaccinations, band maintenance, inventory, customers, sales, reports, settings, notifications, archiving, and backups.</p></article>
                <article><span class="role-number">Employee Manager</span><h3>Employee accounts</h3><p>Create and remove approved non-administrator employee accounts. Cannot create administrators or change system settings.</p></article>
                <article><span class="role-number">Caretaker</span><h3>Daily animal care</h3><p>View chicken records, log care activities, and report issues for follow-up. Cannot edit clinical diagnoses or farm administration.</p></article>
                <article><span class="role-number">Veterinarian</span><h3>Animal health</h3><p>Review chicken profiles and caretaker concerns; record health assessments, treatments, follow-ups, and vaccination schedules.</p></article>
                <article><span class="role-number">Hatchery Technician</span><h3>Hatch and chick monitoring</h3><p>Review breeding pairs and manage hatch records and chick survival monitoring without changing breeding decisions.</p></article>
                <article><span class="role-number">Inventory and Feed Clerk</span><h3>Stock management</h3><p>Manage feed and supply quantities, stock adjustments, and low-stock alerts without access to health or customer records.</p></article>
                <article><span class="role-number">Customer Support</span><h3>Customer assistance</h3><p>Maintain customer records and view chicken availability without access to payments, sales totals, or medical records.</p></article>
                <article><span class="role-number">Wingband Installer / Maintenance</span><h3>Identification maintenance</h3><p>Record wingband and legband installation, replacement, and inspection while other chicken profile fields remain read-only.</p></article>
                <article><span class="role-number">Farm Staff</span><h3>Daily farm operations</h3><p>Update chicken, pedigree, breeding, chick, and inventory records; view the dashboard and notifications. Financial and system administration pages are restricted.</p></article>
                <article><span class="role-number">Guest</span><h3>Read-only summary</h3><p>View dashboard summaries, chicken availability/search results, and pedigree information without editing farm records.</p></article>
            </div>
        </section>

        <section class="public-cta">
            <div>
                <span class="eyebrow">Ready to use the system?</span>
                <h2>Sign in to manage your farm records.</h2>
                <p>Authorized users can enter the system through their assigned role.</p>
            </div>
            <a class="btn primary" href="login.php">Sign in now</a>
        </section>
    </main>

    <footer class="public-footer">
        <span><?= e(APP_NAME) ?></span>
        <span>Centralized chicken pedigree and farm management</span>
    </footer>
</body>
</html>
