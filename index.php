<?php
session_start();
$pageTitle = "Home Page";
require_once 'auth_guard.php';
include 'templates/header.php';
?>

<style>
body {
    background: #f6faf9;
}

.home-page {
    width: min(1500px, calc(100% - 48px));
    margin: 24px auto 56px;
    color: #172233;
}

.home-hero {
    min-height: 450px;
    display: flex;
    align-items: center;
    position: relative;
    overflow: hidden;
    border-radius: 10px;
    background-image:
        linear-gradient(90deg, rgba(0,35,38,0.92) 0%, rgba(0,35,38,0.72) 38%, rgba(0,35,38,0.16) 100%),
        url("images/Solarpanels.jpg");
    background-size: cover;
    background-position: center;
    box-shadow: 0 18px 45px rgba(0,0,0,0.10);
}

.home-hero-content {
    max-width: 760px;
    padding: 56px;
}

.home-eyebrow {
    margin-bottom: 18px;
    color: #35e4bd;
    font-size: 0.95rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.08em;
}

.home-hero h1 {
    margin: 0;
    color: #ffffff;
    font-size: 52px;
    line-height: 1.16;
    font-weight: 800;
}

.home-hero h1::after {
    content: "";
    display: block;
    width: 58px;
    height: 4px;
    margin-top: 22px;
    background: #35e4bd;
    border-radius: 999px;
}

.home-hero p {
    margin: 22px 0 0;
    color: rgba(255,255,255,0.92);
    font-size: 18px;
    line-height: 1.55;
    font-weight: 500;
}

.home-actions {
    display: flex;
    gap: 14px;
    flex-wrap: wrap;
    margin-top: 34px;
}

.home-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    min-height: 48px;
    padding: 0 22px;
    border-radius: 8px;
    border: 1px solid rgba(255,255,255,0.72);
    color: #ffffff;
    background: transparent;
    font-weight: 800;
    text-decoration: none;
}

.home-btn.primary {
    border-color: #009682;
    background: #009682;
}

.home-btn:hover {
    filter: brightness(1.04);
}

.home-section {
    margin: 36px auto 0;
}

.section-heading {
    margin-bottom: 24px;
}

.section-heading h2 {
    margin: 0;
    color: #172233;
    font-size: 32px;
    line-height: 1.2;
    font-weight: 800;
}

.section-heading h2::after {
    content: "";
    display: block;
    width: 82px;
    height: 4px;
    margin-top: 8px;
    background: #009682;
    border-radius: 999px;
}

.section-heading p {
    max-width: 780px;
    margin: 12px 0 0;
    color: #263746;
    font-size: 17px;
    line-height: 1.6;
    font-weight: 600;
}

.about-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 22px;
}

.about-card {
    min-height: 300px;
    display: grid;
    grid-template-rows: 62px 74px 1fr auto;
    row-gap: 14px;
    position: relative;
    overflow: hidden;
    padding: 24px;
    border: 1px solid rgba(0,0,0,0.08);
    border-radius: 10px;
    background-color: #ffffff;
    background-size: cover;
    background-position: center;
    box-shadow: 0 12px 32px rgba(0,0,0,0.07);
}

.about-card::after {
    content: "";
    position: absolute;
    inset: 0;
    background:
        linear-gradient(90deg, rgba(255,255,255,0.98) 0%, rgba(255,255,255,0.92) 50%, rgba(255,255,255,0.72) 100%),
        linear-gradient(180deg, rgba(255,255,255,0.12) 0%, rgba(255,255,255,0.92) 100%);
    z-index: 0;
}

.about-card.accounting {
    background-image: url("images/calculator.jpg");
}

.about-card.reporting {
    background-image: url("images/charts.jpg");
}

.about-card.learning {
    background-image: url("images/KIT_Fahnen.jpeg");
}

.about-icon {
    width: 62px;
    height: 62px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 auto;
    border-radius: 50%;
    background: #009682;
    color: #ffffff;
    box-shadow: inset 0 -10px 24px rgba(0,0,0,0.12);
    position: relative;
    z-index: 1;
}

.about-icon .material-icons {
    font-size: 30px;
}

.about-card h3 {
    max-width: 330px;
    margin: 0;
    color: #172233;
    font-size: 21px;
    line-height: 1.25;
    font-weight: 800;
    position: relative;
    z-index: 1;
}

.about-card p {
    position: relative;
    z-index: 1;
    margin: 0;
    color: #344255;
    font-size: 15px;
    line-height: 1.6;
    font-weight: 600;
}

.module-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.module-card {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    min-height: 210px;
    padding: 22px;
    border-radius: 10px;
    border: 1px solid rgba(0,0,0,0.08);
    border-top: 4px solid #009682;
    background: #ffffff;
    color: #172233;
    text-decoration: none;
    box-shadow: 0 10px 28px rgba(0,0,0,0.06);
    transition: transform 0.18s ease, box-shadow 0.18s ease;
}

.module-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 16px 34px rgba(0,0,0,0.10);
}

.module-card h3 {
    margin: 0 0 10px;
    font-size: 21px;
    font-weight: 800;
}

.module-card p {
    margin: 0;
    color: #445366;
    font-size: 15px;
    line-height: 1.55;
    font-weight: 600;
}

.module-link {
    margin-top: 20px;
    color: #009682;
    font-weight: 800;
}

@media (max-width: 1100px) {
    .about-grid,
    .module-grid {
        grid-template-columns: 1fr 1fr;
    }

}

@media (max-width: 700px) {
    .home-page {
        width: min(100% - 28px, 1500px);
        margin-top: 14px;
    }

    .home-hero-content {
        padding: 34px 24px;
    }

    .home-hero h1 {
        font-size: 36px;
    }

    .about-grid,
    .module-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<main class="home-page">
    <section class="home-hero">
        <div class="home-hero-content">
            <div class="home-eyebrow">Learn. Analyze. Act.</div>
            <h1>Financial Accounting &amp; Corporate Carbon</h1>
            <p>
                Explore how financial data and corporate carbon metrics come together to drive sustainable business decisions.
            </p>
            <div class="home-actions">
                <a class="home-btn primary" href="login.php">
                    <i class="material-icons">school</i>
                    Sign in
                </a>
                <a class="home-btn" href="register.php">
                    <i class="material-icons">person_add</i>
                    Create account
                </a>
            </div>
        </div>
    </section>

    <section class="home-section">
        <div class="section-heading">
            <h2>About this Website</h2>
            <p>
                Explore financial accounting, carbon tracking and supply-chain simulations through interactive learning modules
            </p>
        </div>

        <div class="about-grid">
            <article class="about-card accounting">
                <div class="about-icon">
                    <i class="material-icons">bar_chart</i>
                </div>
                <h3>Why Financial &amp; Carbon Accounting matter today</h3>
                <p>
                    Modern companies operate in a world where financial results and sustainability metrics are closely connected.
                    Carbon footprints, climate risks and supply-chain emissions increasingly influence strategic decisions,
                    investment choices and reporting obligations. Understanding how financial flows and carbon flows interact is
                    becoming a core business skill.
                </p>
            </article>

            <article class="about-card reporting">
                <div class="about-icon">
                    <i class="material-icons">eco</i>
                </div>
                <h3>Why this matters for companies</h3>
                <p>
                    New regulations like CSRD and ESRS require detailed, audit-ready sustainability reporting.
                    CO2 is becoming a second currency - it influences pricing, production and long-term planning.
                    Supply chains must report upstream and downstream emissions (Scope 3).
                    Carbon-intensive assets and processes affect profitability and risk assessments.
                    Companies need employees who understand both finance and sustainability data.
                </p>
            </article>

            <article class="about-card learning">
                <div class="about-icon">
                    <i class="material-icons">school</i>
                </div>
                <h3>Why learning this already at university is essential</h3>
                <p>
                    Students gain a huge advantage by mastering tomorrow's skills before entering the job market.
                    You build a clear understanding of how CO2 and money flow through production and supply chains.
                    These skills open doors for internships and careers in finance, supply chain, consulting, sustainability, innovation and product management.
                    You experience how modern ERP logic works (similar to SAP, Oracle, Microsoft Dynamics).
                </p>
            </article>
        </div>
    </section>

    <section class="home-section">
        <div class="section-heading">
            <h2>What this platform offers</h2>
            <p>
                Two worlds guide you from guided practice to building your own accounting scenario.
            </p>
        </div>

        <div class="module-grid">
            <a class="module-card" href="testKnowledge.php">
                <div>
                    <h3>Test your knowledge</h3>
                    <p>
                        Work with a guided Basic example, then switch into Student Game to check your own bookings
                        against the instructor solution.
                    </p>
                </div>
                <span class="module-link">Open world</span>
            </a>

            <a class="module-card" href="buildyourworld.php">
                <div>
                    <h3>Build your world</h3>
                    <p>
                        Create your own worlds and companies without predefined values. Add transactions, accounts,
                        invoices and multiplayer scenarios from scratch.
                    </p>
                </div>
                <span class="module-link">Open world</span>
            </a>
        </div>
    </section>
</main>

<?php
include 'templates/footer.php';
?>
