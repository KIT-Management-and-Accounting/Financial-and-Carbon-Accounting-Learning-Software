<?php
require_once 'auth_guard.php';
require_once __DIR__ . '/config.php';

$pageIsPublic = false;
$pageIsEmbedded = false;

$isAdmin = !empty($_SESSION['is_admin']);
$faqSuccess = '';
$faqError = '';
$customFaqs = [];

function ensureCustomFaqTable(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS custom_faqs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            category VARCHAR(120) NOT NULL,
            question VARCHAR(255) NOT NULL,
            answer TEXT NOT NULL,
            created_by_user_id INT NOT NULL,
            created_at DATETIME NOT NULL,
            INDEX idx_custom_faqs_category (category),
            INDEX idx_custom_faqs_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

function faqStringLength(string $value): int {
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function renderCustomFaqDetails(array $faq, bool $isAdmin = false): void {
    $faqId = (int)($faq['id'] ?? 0);
    $question = htmlspecialchars((string)($faq['question'] ?? ''), ENT_QUOTES, 'UTF-8');
    $answer = htmlspecialchars((string)($faq['answer'] ?? ''), ENT_QUOTES, 'UTF-8');
    $paragraphs = preg_split('/\R{2,}/', trim($answer));
    $csrfToken = htmlspecialchars((string)($_SESSION['faq_csrf'] ?? ''), ENT_QUOTES, 'UTF-8');
    ?>
    <details class="faq-details custom-faq-details<?= $isAdmin ? ' admin-custom-faq-details' : '' ?>">
        <summary class="faq-summary">
            <?= $question ?>
            <i class="material-icons faq-icon">expand_more</i>
        </summary>
        <div class="faq-content">
            <?php foreach ($paragraphs as $paragraph): ?>
                <?php if (trim($paragraph) !== ''): ?>
                    <p><?= nl2br($paragraph, false) ?></p>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if ($isAdmin && $faqId > 0): ?>
                <form method="post" class="custom-faq-actions faq-delete-form">
                    <input type="hidden" name="action" value="delete_custom_faq">
                    <input type="hidden" name="faq_id" value="<?= $faqId ?>">
                    <input type="hidden" name="faq_csrf" value="<?= $csrfToken ?>">
                    <button type="submit" class="faq-delete-btn">
                        <i class="material-icons" aria-hidden="true">delete</i>
                        Delete FAQ
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </details>
    <?php
}

if (empty($_SESSION['faq_csrf'])) {
    $_SESSION['faq_csrf'] = bin2hex(random_bytes(16));
}

try {
    $pdo = createPdo();
    ensureCustomFaqTable($pdo);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = (string)($_POST['action'] ?? '');
        $hasValidToken = hash_equals($_SESSION['faq_csrf'], (string)($_POST['faq_csrf'] ?? ''));

        if (!$isAdmin && in_array($action, ['create_custom_faq', 'delete_custom_faq'], true)) {
            $faqError = 'Only admins can manage FAQs.';
        } elseif (($action === 'create_custom_faq' || $action === 'delete_custom_faq') && !$hasValidToken) {
            $faqError = 'The form expired. Please try again.';
        } elseif ($action === 'create_custom_faq') {
            $category = trim((string)($_POST['faq_category'] ?? ''));
            $question = trim((string)($_POST['faq_question'] ?? ''));
            $answer = trim((string)($_POST['faq_answer'] ?? ''));

            if ($category === '' || $question === '' || $answer === '') {
                $faqError = 'Please fill in category, question and answer.';
            } elseif (faqStringLength($category) > 120 || faqStringLength($question) > 255) {
                $faqError = 'Category or question is too long.';
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO custom_faqs (category, question, answer, created_by_user_id, created_at)
                    VALUES (:category, :question, :answer, :user_id, NOW())
                ");
                $stmt->execute([
                    ':category' => $category,
                    ':question' => $question,
                    ':answer' => $answer,
                    ':user_id' => (int)$_SESSION['user_id']
                ]);
                $faqSuccess = 'FAQ created.';
                $_SESSION['faq_csrf'] = bin2hex(random_bytes(16));
            }
        } elseif ($action === 'delete_custom_faq') {
            $faqId = (int)($_POST['faq_id'] ?? 0);

            if ($faqId <= 0) {
                $faqError = 'FAQ not found.';
            } else {
                $stmt = $pdo->prepare("DELETE FROM custom_faqs WHERE id = :id");
                $stmt->execute([':id' => $faqId]);

                if ($stmt->rowCount() > 0) {
                    $faqSuccess = 'FAQ deleted.';
                    $_SESSION['faq_csrf'] = bin2hex(random_bytes(16));
                } else {
                    $faqError = 'FAQ not found.';
                }
            }
        }
    }

    $stmt = $pdo->query("SELECT id, category, question, answer, created_at FROM custom_faqs ORDER BY category ASC, created_at DESC, id DESC");
    $customFaqs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    if ($isAdmin) {
        $faqError = 'Custom FAQs are currently unavailable.';
    }
}

$customFaqsByCategory = [];
foreach ($customFaqs as $faq) {
    $category = trim((string)($faq['category'] ?? 'Custom FAQs'));
    $customFaqsByCategory[$category !== '' ? $category : 'Custom FAQs'][] = $faq;
}

$staticFaqCategories = ['General', 'Test your knowledge', 'Build your world'];
$extraCustomFaqsByCategory = $customFaqsByCategory;
foreach ($staticFaqCategories as $categoryName) {
    unset($extraCustomFaqsByCategory[$categoryName]);
}

$currentPage = 'faq.php';
require_once 'templates/header.php';
?>

<style>
.faq-container {
  max-width: 900px;
  margin: 40px auto 80px;
  padding: 0 24px;
}

.faq-header {
  text-align: left;
  margin-bottom: 40px;
  border-bottom: 1px solid rgba(0, 150, 130, 0.15);
  padding-bottom: 24px;
}

.faq-header h2 {
  font-size: 2.8rem;
  color: #009682;
  font-weight: 850;
  margin: 0 0 12px 0;
}

.faq-header p {
  color: #5f6f7d;
  font-size: 1.1rem;
  margin: 0;
}

.faq-category-title {
  font-size: 1.6rem;
  font-weight: 850;
  color: #009682;
  margin: 40px 0 20px;
  padding-bottom: 8px;
  border-bottom: 2px solid rgba(0, 150, 130, 0.1);
  letter-spacing: -0.01em;
}

.faq-category-title:first-of-type {
  margin-top: 20px;
}

.faq-list {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.faq-details {
  border: 1px solid rgba(0, 150, 130, 0.12);
  border-radius: 16px;
  background: #ffffff;
  box-shadow: 0 10px 30px rgba(15, 23, 42, 0.04);
  transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
  overflow: hidden;
}

.faq-details:hover {
  border-color: rgba(0, 150, 130, 0.28);
  box-shadow: 0 15px 35px rgba(0, 150, 130, 0.08);
  transform: translateY(-2px);
}

.faq-details[open] {
  border-color: rgba(0, 150, 130, 0.35);
  box-shadow: 0 20px 45px rgba(0, 150, 130, 0.1);
}

.faq-summary {
  padding: 20px 24px;
  font-size: 1.15rem;
  font-weight: 500;
  color: #172233;
  cursor: pointer;
  list-style: none;
  display: flex;
  justify-content: space-between;
  align-items: center;
  user-select: none;
  transition: color 0.2s ease;
}

.faq-summary::-webkit-details-marker {
  display: none;
}

.faq-details[open] .faq-summary {
  color: #009682;
  border-bottom: 1px solid rgba(0, 150, 130, 0.08);
}

.faq-summary:hover {
  color: #009682;
}

.faq-icon {
  font-size: 24px;
  color: #009682;
  transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.faq-details[open] .faq-icon {
  transform: rotate(180deg);
}

.faq-content {
  padding: 22px 24px;
  color: #425466;
  line-height: 1.7;
  font-size: 0.98rem;
  background: #fafcfc;
}

.faq-content p {
  margin: 0 0 12px 0;
}

.faq-content p:last-child {
  margin-bottom: 0;
}

.faq-content ul, .faq-content ol {
  margin: 8px 0 0 20px;
  padding: 0;
}

.faq-content li {
  margin-bottom: 6px;
}

.faq-content li strong {
  color: #172233;
}

.faq-admin-panel {
  border: 1px solid rgba(0, 150, 130, 0.16);
  border-radius: 8px;
  background: #ffffff;
  box-shadow: 0 12px 32px rgba(15, 23, 42, 0.05);
  margin: 0 0 32px;
  overflow: hidden;
}

.faq-admin-toggle {
  width: 100%;
  border: 0;
  background: #009682;
  color: #ffffff;
  font-weight: 800;
  font-size: 0.95rem;
  padding: 14px 18px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  cursor: pointer;
}

.faq-admin-toggle .material-icons {
  font-size: 22px;
  transition: transform 0.2s ease;
}

.faq-admin-panel.is-open .faq-admin-toggle .material-icons {
  transform: rotate(180deg);
}

.faq-admin-form {
  display: none;
  padding: 22px;
}

.faq-admin-panel.is-open .faq-admin-form {
  display: block;
}

.faq-admin-grid {
  display: grid;
  gap: 16px;
}

.faq-admin-field label {
  display: block;
  color: #425466;
  font-weight: 750;
  margin-bottom: 8px;
}

.faq-admin-field input,
.faq-admin-field textarea {
  width: 100%;
  box-sizing: border-box;
  border: 1px solid #dbe5ea;
  border-radius: 8px;
  padding: 12px 14px;
  color: #172233;
  background: #ffffff;
  font: inherit;
}

.faq-admin-field textarea {
  min-height: 140px;
  resize: vertical;
}

.faq-admin-actions {
  margin-top: 18px;
  display: flex;
  justify-content: flex-end;
}

.faq-create-btn {
  border: 0;
  border-radius: 8px;
  background: #009682;
  color: #ffffff;
  font-weight: 800;
  padding: 12px 18px;
  cursor: pointer;
}

.faq-message {
  border-radius: 8px;
  padding: 12px 14px;
  margin: 0 0 18px;
  font-weight: 700;
}

.faq-message.success {
  background: #e7f7f4;
  color: #007969;
}

.faq-message.error {
  background: #fff1f1;
  color: #c0392b;
}

.admin-custom-faq-details .faq-summary::before {
  content: "Custom";
  color: #007969;
  background: #e7f7f4;
  border-radius: 999px;
  padding: 4px 10px;
  font-size: 0.72rem;
  font-weight: 850;
  margin-right: 12px;
}

.custom-faq-actions {
  margin-top: 18px;
  padding-top: 16px;
  border-top: 1px solid rgba(211, 47, 47, 0.12);
  display: flex;
  justify-content: flex-end;
}

.faq-delete-btn {
  border: 1px solid #ffcdd2;
  border-radius: 8px;
  background: #fff5f5;
  color: #c62828;
  font-weight: 800;
  padding: 10px 14px;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
  box-shadow: 0 8px 20px rgba(198, 40, 40, 0.08);
}

.faq-delete-btn:hover {
  background: #ffebee;
  border-color: #ef9a9a;
}

.faq-delete-btn .material-icons {
  font-size: 18px;
}
</style>

<div class="faq-container">
    <div class="faq-header">
        <h2>Frequently Asked Questions (FAQ)</h2>
        <p>Find answers to common questions about the platform, modes, and features.</p>
    </div>

    <?php if ($faqSuccess): ?>
        <div class="faq-message success"><?= htmlspecialchars($faqSuccess, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if ($faqError): ?>
        <div class="faq-message error"><?= htmlspecialchars($faqError, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if ($isAdmin): ?>
        <section class="faq-admin-panel" id="faqAdminPanel">
            <button type="button" class="faq-admin-toggle" id="faqAdminToggle" aria-expanded="false">
                <span>Create new FAQ</span>
                <i class="material-icons" aria-hidden="true">expand_more</i>
            </button>
            <form method="post" class="faq-admin-form">
                <input type="hidden" name="action" value="create_custom_faq">
                <input type="hidden" name="faq_csrf" value="<?= htmlspecialchars($_SESSION['faq_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                <div class="faq-admin-grid">
                    <div class="faq-admin-field">
                        <label for="faq_category">Category</label>
                        <input id="faq_category" name="faq_category" type="text" maxlength="120" list="faqCategoryOptions" placeholder="e.g. General" required>
                        <datalist id="faqCategoryOptions">
                            <option value="General"></option>
                            <option value="Test your knowledge"></option>
                            <option value="Build your world"></option>
                        </datalist>
                    </div>
                    <div class="faq-admin-field">
                        <label for="faq_question">Question</label>
                        <input id="faq_question" name="faq_question" type="text" maxlength="255" placeholder="Enter the FAQ question" required>
                    </div>
                    <div class="faq-admin-field">
                        <label for="faq_answer">Answer</label>
                        <textarea id="faq_answer" name="faq_answer" placeholder="Enter the answer" required></textarea>
                    </div>
                </div>
                <div class="faq-admin-actions">
                    <button type="submit" class="faq-create-btn">Create FAQ</button>
                </div>
            </form>
        </section>
    <?php endif; ?>
    
    <!-- CATEGORY 1: GENERAL -->
    <h3 class="faq-category-title">General</h3>
    <div class="faq-list">
        <details class="faq-details">
            <summary class="faq-summary">
                What is the difference between 'Test your knowledge' and 'Build your world'?
                <i class="material-icons faq-icon">expand_more</i>
            </summary>
            <div class="faq-content">
                <p>These two modules represent different learning pathways on the platform:</p>
                <ul>
                    <li><strong>Test your knowledge:</strong> A guided learning environment where you complete pre-configured accounting challenges (such as the Basic Example or the Student Game). You enter bookkeeping entries for predefined transactions and receive immediate feedback on whether your answers match the correct accounting logic.</li>
                    <li><strong>Build your world:</strong> A creative sandbox workspace. Here, you can define your own accounting scenarios by creating custom companies, setting up custom accounts, entering arbitrary transactions, and saving your scenarios to the database. It can be run in Singleplayer or Multiplayer mode.</li>
                </ul>
            </div>
        </details>

        <details class="faq-details">
            <summary class="faq-summary">
                What should I do if I forgot my password?
                <i class="material-icons faq-icon">expand_more</i>
            </summary>
            <div class="faq-content">
                <p>If you forgot your password, follow these steps to reset it:</p>
                <ol>
                    <li>Go to the login page and click the <strong>Forgot password?</strong> link.</li>
                    <li>Enter the email address associated with your account and click submit.</li>
                    <li>You will receive an email containing a secure password reset link (if a mail server is configured).</li>
                    <li>Click the link, enter your new password, and confirm it to regain access to your account.</li>
                </ol>
            </div>
        </details>
        <?php foreach ($customFaqsByCategory['General'] ?? [] as $faq): ?>
            <?php renderCustomFaqDetails($faq, $isAdmin); ?>
        <?php endforeach; ?>
    </div>

    <!-- CATEGORY 2: TEST YOUR KNOWLEDGE -->
    <h3 class="faq-category-title">Test your knowledge</h3>
    <div class="faq-list">
        <details class="faq-details">
            <summary class="faq-summary">
                How do I get feedback on my answers in 'Test your knowledge'?
                <i class="material-icons faq-icon">expand_more</i>
            </summary>
            <div class="faq-content">
                <p>When working on the Basic Example or the Student Game, the table cells will automatically validate your entries in real-time:</p>
                <ul>
                    <li><strong>Correct entries:</strong> Cells are highlighted in light green and display a checkmark (✓).</li>
                    <li><strong>Incorrect entries:</strong> Cells are highlighted in orange (wrong values).</li>
                    <li><strong>Missing entries:</strong> If a required transaction booking is missing, the cell is highlighted in light teal with a plus (+) symbol.</li>
                </ul>
            </div>
        </details>

        <details class="faq-details">
            <summary class="faq-summary">
                Can I create and share my own challenges?
                <i class="material-icons faq-icon">expand_more</i>
            </summary>
            <div class="faq-content">
                <p>Yes, you can design your own challenges in the <strong>Create your challenge</strong> tab:</p>
                <ol>
                    <li>Add transaction descriptions, dates, and define the correct solution values for each account.</li>
                    <li>Optionally, you can download the Excel template, fill it in offline, and import it back using the <strong>Import XLSX</strong> button.</li>
                    <li>Click <strong>Save & test game</strong>. The system will save your challenge and generate a unique <strong>Game Code</strong>.</li>
                    <li>Share this code with others. They can enter it in the "Student Game" tab to load and play your challenge.</li>
                </ol>
            </div>
        </details>
        <?php foreach ($customFaqsByCategory['Test your knowledge'] ?? [] as $faq): ?>
            <?php renderCustomFaqDetails($faq, $isAdmin); ?>
        <?php endforeach; ?>
    </div>

    <!-- CATEGORY 3: BUILD YOUR WORLD -->
    <h3 class="faq-category-title">Build your world</h3>
    <div class="faq-list">
        <details class="faq-details">
            <summary class="faq-summary">
                How do I create a company and enter data in 'Build your world'?
                <i class="material-icons faq-icon">expand_more</i>
            </summary>
            <div class="faq-content">
                <p>To set up a company workspace and start entering accounting data:</p>
                <ol>
                    <li>First, create or join a <strong>World</strong> from the dropdown controls at the top of the page.</li>
                    <li>Under the "Data Entry" tab, click the <strong>New Company</strong> button, enter a name, and submit.</li>
                    <li>The company's dynamic balance sheet and profit & loss table will render.</li>
                    <li>Use <strong>NEW BUSINESS TRANSACTION</strong> to book standard financial and carbon transactions, and <strong>NEW ACCOUNT</strong> to create custom columns.</li>
                    <li>Always click <strong>Save to Database</strong> to persist your progress!</li>
                </ol>
            </div>
        </details>

        <details class="faq-details">
            <summary class="faq-summary">
                What is the Structured Guide in 'Build your world' and how do I use it?
                <i class="material-icons faq-icon">expand_more</i>
            </summary>
            <div class="faq-content">
                <p>The <strong>Structured Guide</strong> is an interactive checklist assistant to help you set up your scenario. It is located in the bottom-right corner of the screen.</p>
                <p>To use it:</p>
                <ul>
                    <li>Click the floating question mark (<strong>?</strong>) button to expand the guide.</li>
                    <li>It displays your current step (e.g. creating a world, company, custom accounts, booking transactions, and saving progress) based on your active workspace status.</li>
                    <li>Click on the action buttons inside the guide to immediately open the corresponding creation menu for that step.</li>
                </ul>
            </div>
        </details>

        <details class="faq-details">
            <summary class="faq-summary">
                How does Multiplayer mode work in 'Build your world'?
                <i class="material-icons faq-icon">expand_more</i>
            </summary>
            <div class="faq-content">
                <p>When creating a new world, you can select the <strong>Multiplayer</strong> option. This creates a shared environment:</p>
                <ul>
                    <li>The owner of the world is shown a unique <strong>Invite Code</strong> (invite token).</li>
                    <li>Other users can enter this code in the "Join" box to join the world.</li>
                    <li>In multiplayer mode, each participant creates and manages exactly one company. You can view other players' companies in read-only mode to compare strategies, but you can only book transactions and edit accounts for your own company.</li>
                </ul>
            </div>
        </details>

        <details class="faq-details">
            <summary class="faq-summary">
                What details does the Dashboard show and what do the charts represent?
                <i class="material-icons faq-icon">expand_more</i>
            </summary>
            <div class="faq-content">
                <p>The <strong>Dashboard</strong> aggregates and visualizes the financial and carbon accounting data recorded for your companies. It is divided into three main analytic sections:</p>
                <ul>
                    <li><strong>Financial Performance:</strong> Displays charts tracking revenues, expenses, and net profits/losses for your selected company.</li>
                    <li><strong>Carbon Footprint & Emissions:</strong> Breaks down greenhouse gas emissions into Scope 1 (direct emissions), Scope 2 (indirect energy emissions), and Scope 3 (supply chain emissions) measured in CO2 metric tons.</li>
                    <li><strong>CE Profit & Loss (Carbon Neutrality):</strong> Tracks your net carbon balance by offsetting emissions with direct carbon removals and external offset certificates.</li>
                </ul>
                <p>You can filter the dashboard charts by worlds, specific companies, and date ranges to compare performance.</p>
            </div>
        </details>
        <?php foreach ($customFaqsByCategory['Build your world'] ?? [] as $faq): ?>
            <?php renderCustomFaqDetails($faq, $isAdmin); ?>
        <?php endforeach; ?>
    </div>

    <?php foreach ($extraCustomFaqsByCategory as $category => $faqs): ?>
        <h3 class="faq-category-title"><?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?></h3>
        <div class="faq-list">
            <?php foreach ($faqs as $faq): ?>
                <?php renderCustomFaqDetails($faq, $isAdmin); ?>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</div>

<script>
document.addEventListener("DOMContentLoaded", () => {
  const faqDetails = document.querySelectorAll(".faq-details");
  faqDetails.forEach(detail => {
    detail.addEventListener("toggle", function() {
      if (this.open) {
        faqDetails.forEach(other => {
          if (other !== this && other.open) {
            other.open = false;
          }
        });
      }
    });
  });

  const adminPanel = document.getElementById("faqAdminPanel");
  const adminToggle = document.getElementById("faqAdminToggle");
  if (adminPanel && adminToggle) {
    adminToggle.addEventListener("click", () => {
      const isOpen = adminPanel.classList.toggle("is-open");
      adminToggle.setAttribute("aria-expanded", isOpen ? "true" : "false");
    });
  }

  document.querySelectorAll(".faq-delete-form").forEach(form => {
    form.addEventListener("submit", event => {
      const shouldDelete = window.confirm("Do you really want to delete this FAQ? This cannot be undone.");
      if (!shouldDelete) {
        event.preventDefault();
      }
    });
  });
});
</script>

<?php include 'templates/footer.php'; ?>
