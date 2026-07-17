<?php
session_start();
require_once 'auth_guard.php';
require_once 'StudentGame_Check.php';
$pageTitle = 'Test your knowledge';
$builderDefaultData = getStudentGameReferenceData();
include 'templates/header.php';
?>

<script>
<?php readfile(__DIR__ . '/excel-utils.js'); ?>
</script>

<style>
.student-frame-panel {
  border: 0 !important;
  border-radius: 0 !important;
  overflow: visible !important;
  background: transparent !important;
}

.student-frame-panel.active {
  display: flex !important;
  flex-direction: column;
}

.student-frame-panel iframe {
  flex: 1 1 auto;
  min-height: 0;
  background: transparent !important;
}

.frame-toolbar-host {
  display: flex;
  align-items: center;
  min-height: 44px;
  margin: 15px 0 25px;
}

.frame-toolbar-host:empty {
  min-height: 0;
  margin: 0;
}

.frame-toolbar-host .knowledge-table-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  width: 100%;
  min-height: 44px;
  margin: 0 !important;
  padding: 0 !important;
  background: transparent !important;
  border: 0 !important;
  border-radius: 0 !important;
  box-shadow: none !important;
  outline: 0 !important;
}

.frame-toolbar-host .toolbar-primary-actions,
.frame-toolbar-host .toolbar-filter-actions {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 10px;
}

.frame-toolbar-host .toolbar-filter-actions {
  justify-content: flex-end;
  margin-left: auto;
}

.frame-toolbar-host .toolbar-note {
  color: #172233;
  font-size: 0.95rem;
  font-weight: 700;
}

.frame-toolbar-host .is-hidden {
  display: none !important;
}

.frame-toolbar-host .sg-btn,
.frame-toolbar-host .challenge-code-trigger {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  height: 44px !important;
  min-height: 44px !important;
  max-height: 44px !important;
  padding: 0 20px !important;
  border: 0;
  border-radius: 14px;
  background: #009682;
  color: #ffffff;
  cursor: pointer;
  font-size: 15px !important;
  font-weight: 600;
  line-height: 1 !important;
  box-shadow: 0 6px 18px rgba(0,0,0,0.12);
  box-sizing: border-box;
  white-space: nowrap;
}

.frame-toolbar-host .sg-btn.outline,
.frame-toolbar-host .challenge-code-trigger,
.frame-toolbar-host .column-visibility-toggle,
.frame-toolbar-host .columns-show-all-button {
  height: 38px !important;
  min-height: 38px !important;
  max-height: 38px !important;
  padding: 0 14px !important;
  border: 1px solid rgba(0,150,130,0.35);
  border-radius: 999px;
  background: #ffffff;
  color: #007969;
  box-shadow: none;
  cursor: pointer;
  font-size: 0.86rem !important;
  font-weight: 850;
  line-height: 1 !important;
  box-sizing: border-box;
  white-space: nowrap;
}

.frame-toolbar-host .sg-btn.outline:hover,
.frame-toolbar-host .challenge-code-trigger:hover,
.frame-toolbar-host .column-visibility-toggle:hover,
.frame-toolbar-host .columns-show-all-button:hover {
  background: rgba(0,150,130,0.08);
}

.frame-toolbar-host .challenge-code-control,
.frame-toolbar-host .column-visibility-control {
  position: relative;
  display: inline-flex;
  align-items: center;
}

.frame-toolbar-host .challenge-code-loader,
.frame-toolbar-host .hidden-columns-panel {
  position: absolute;
  top: calc(100% + 8px);
  left: 0;
  z-index: 1000;
  display: none;
  min-width: 240px;
  padding: 12px;
  border: 1px solid #dfe8ea;
  border-radius: 12px;
  background: #ffffff;
  box-shadow: 0 16px 36px rgba(15,23,42,0.16);
}

.frame-toolbar-host .challenge-code-loader.is-open,
.frame-toolbar-host .hidden-columns-panel.is-open {
  display: block;
}

.frame-toolbar-host .challenge-code-loader label {
  display: block;
  margin-bottom: 8px;
  color: #526373;
  font-size: 0.78rem;
  font-weight: 850;
}

.frame-toolbar-host .challenge-code-row {
  display: flex;
  gap: 8px;
}

.frame-toolbar-host .challenge-code-row input {
  width: 120px;
  height: 36px;
  margin: 0;
  padding: 0 10px;
  border: 1px solid #d5dddf;
  border-radius: 9px;
}

.frame-toolbar-host .challenge-code-row button {
  min-height: 36px;
  padding: 0 14px;
  border: 0;
  border-radius: 9px;
  background: #009682;
  color: #ffffff;
  cursor: pointer;
  font-weight: 800;
}

.frame-toolbar-host #viewFilter {
  display: inline-flex !important;
  align-items: center !important;
  gap: 8px !important;
  padding: 0 !important;
  margin-left: 0 !important;
  white-space: nowrap;
}

.frame-toolbar-host #viewFilter .mode-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  height: 38px !important;
  min-height: 38px;
  max-height: 38px !important;
  padding: 0 18px !important;
  border: 2px solid #009682;
  border-radius: 999px !important;
  background: #ffffff;
  color: #009682;
  cursor: pointer;
  font: inherit;
  font-size: .86rem !important;
  font-weight: 600;
  line-height: 1 !important;
  box-shadow: none;
  box-sizing: border-box;
}

.frame-toolbar-host #viewFilter .mode-btn.is-active {
  background: #009682;
  color: #ffffff;
}

.frame-toolbar-host.assessment-mode #checkBookingsBtn,
.frame-toolbar-host.assessment-mode #showSolutionBtn {
  display: none !important;
}

@media (max-width: 1180px) {
  .frame-toolbar-host .knowledge-table-toolbar {
    align-items: flex-start;
    flex-wrap: wrap;
  }

  .frame-toolbar-host .toolbar-filter-actions {
    justify-content: flex-start;
    margin-left: 0;
  }
}
</style>

<main class="knowledge-page">
  <div class="knowledge-shell">
    <div class="knowledge-head">
      <div>
        <h1>Test your knowledge</h1>
        <p>Use the worked example as a reference, then solve the same accounting logic yourself.</p>
      </div>
      <div class="knowledge-tabs" role="tablist" aria-label="Test your knowledge sections">
        <button type="button" class="knowledge-tab active" data-target="basicFramePanel" aria-selected="true">Basic example</button>
        <button type="button" class="knowledge-tab" data-target="gameFramePanel" aria-selected="false">Student Game</button>
        <button type="button" class="knowledge-tab" data-target="builderPanel" aria-selected="false">Create your challenge</button>
      </div>
    </div>

    <section class="knowledge-frame-panel student-frame-panel active" id="basicFramePanel">
      <div class="frame-toolbar-host" data-frame-toolbar-for="basicFrame"></div>
      <iframe id="basicFrame" title="Basic example" src="studentGame.php?embedded=1&amp;mode=basic"></iframe>
    </section>

    <section class="knowledge-frame-panel student-frame-panel" id="gameFramePanel">
      <div class="frame-toolbar-host" data-frame-toolbar-for="gameFrame"></div>
      <iframe id="gameFrame" title="Student Game" src="studentGame.php?embedded=1"></iframe>
    </section>

    <section class="knowledge-frame-panel knowledge-builder-panel" id="builderPanel">
      <div class="challenge-builder">
        <aside class="builder-sidebar">
          <div class="builder-kicker">Create your sheet</div>
          <h2>Build a challenge</h2>
          <p>Design the solution, then turn it into a playable Student Game.</p>

          <label class="builder-field builder-sheet-name">
            <span>Sheet name</span>
            <input id="builderSheetName" type="text" maxlength="120" placeholder="Monthly practice sheet">
          </label>

          <div class="builder-actions">
            <button type="button" class="builder-btn primary" id="builderPlayBtn">Save & test game</button>
            <?php if (!empty($_SESSION['is_admin'])): ?>
              <button type="button" class="builder-btn assessment" id="builderAssessmentBtn">Create graded challenge</button>
            <?php endif; ?>
            <button type="button" class="builder-btn" id="builderSaveBtn">Save sheet</button>
            <button type="button" class="builder-btn" id="builderAddRowBtn">Add transaction</button>
            <button type="button" class="builder-btn" id="builderDownloadTemplateBtn">Download Excel template</button>
            <button type="button" class="builder-btn" id="builderImportExcelBtn">Import XLSX</button>
            <input type="file" id="builderImportExcelInput" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" hidden>
            <button type="button" class="builder-btn subtle" id="builderLoadExampleBtn">Load basic example</button>
            <button type="button" class="builder-btn subtle danger" id="builderResetBtn">Clear</button>
          </div>

          <div class="builder-status" id="builderStatus" aria-live="polite"></div>
          <div class="builder-share-card" id="builderShareCard" hidden>
            <span class="builder-share-label">Game code</span>
            <button type="button" class="builder-share-code" id="builderShareCode" title="Copy game code"></button>
            <span class="builder-share-mode" id="builderShareMode" hidden>Graded challenge</span>
            <span class="builder-share-hint">Enter this code in Student Game to load the challenge.</span>
          </div>
          <details class="builder-sheet-drawer" id="builderSheetDrawer" open>
            <summary>Show my sheets</summary>
            <div class="builder-sheet-list" id="builderSheetList" aria-label="Saved challenge sheets"></div>
          </details>
          <div class="builder-row-list" id="builderRowList" aria-label="Challenge rows"></div>
        </aside>

        <section class="builder-editor" aria-label="Solution editor">
          <div class="builder-editor-head">
            <div>
              <span class="builder-step-label" id="builderSelectedType">Transaction</span>
              <h3 id="builderSelectedTitle">Select a row</h3>
            </div>
            <button type="button" class="builder-btn danger" id="builderRemoveRowBtn">Remove row</button>
          </div>

          <label class="builder-field">
            <span>Transaction description</span>
            <textarea id="builderDescription" rows="3" placeholder="Describe the business transaction"></textarea>
          </label>

          <label class="builder-field">
            <span>Transaction date (optional)</span>
            <input id="builderTransactionDate" type="date">
          </label>

          <div class="builder-account-grid" id="builderAccountGrid"></div>
        </section>
      </div>
    </section>
  </div>
</main>


<script>
window.testKnowledgeIsAdmin = <?php echo !empty($_SESSION['is_admin']) ? 'true' : 'false'; ?>;

document.addEventListener('DOMContentLoaded', function () {
  const tabs = Array.from(document.querySelectorAll('.knowledge-tab'));
  const panels = Array.from(document.querySelectorAll('.knowledge-frame-panel'));
  const frameToolbarObservers = new WeakMap();

  function cssAttr(value) {
    return String(value).replace(/\\/g, '\\\\').replace(/"/g, '\\"');
  }

  function mirrorFrameState(frame, host) {
    const frameBody = frame.contentDocument && frame.contentDocument.body;
    if (!frameBody) return;

    const sync = () => {
      host.classList.toggle('assessment-mode', frameBody.classList.contains('assessment-mode'));
    };

    sync();

    const existing = frameToolbarObservers.get(frame);
    if (existing) existing.disconnect();

    const observer = new MutationObserver(sync);
    observer.observe(frameBody, { attributes: true, attributeFilter: ['class'] });
    frameToolbarObservers.set(frame, observer);
  }

  function hoistFrameToolbar(frame) {
    const host = document.querySelector(`[data-frame-toolbar-for="${cssAttr(frame.id)}"]`);
    const frameDoc = frame.contentDocument;
    if (!host || !frameDoc) return;

    const toolbar = frameDoc.querySelector('.knowledge-table-toolbar');
    if (!toolbar) return;

    if (!frameDoc.__toolbarHostGetElementById) {
      const originalGetElementById = frameDoc.getElementById.bind(frameDoc);
      frameDoc.getElementById = function(id) {
        return originalGetElementById(id) || host.querySelector(`[id="${cssAttr(id)}"]`);
      };
      frameDoc.__toolbarHostGetElementById = true;
    }

    host.replaceChildren(toolbar);
    toolbar.classList.add('hoisted-student-toolbar');
    toolbar.style.display = '';
    mirrorFrameState(frame, host);
  }

  document.addEventListener('click', event => {
    document.querySelectorAll('.frame-toolbar-host').forEach(host => {
      if (host.contains(event.target)) return;
      host.querySelectorAll('.challenge-code-loader, .hidden-columns-panel').forEach(panel => {
        panel.classList.remove('is-open');
      });
      host.querySelectorAll('[aria-expanded="true"]').forEach(control => {
        control.setAttribute('aria-expanded', 'false');
      });
    });
  });

  document.querySelectorAll('.knowledge-frame-panel iframe').forEach(frame => {
    frame.addEventListener('load', () => hoistFrameToolbar(frame));
    if (frame.contentDocument && frame.contentDocument.readyState === 'complete') {
      hoistFrameToolbar(frame);
    }
  });

  function activatePanel(targetId) {
    tabs.forEach(item => {
      const active = item.dataset.target === targetId;
      item.classList.toggle('active', active);
      item.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    panels.forEach(panel => panel.classList.toggle('active', panel.id === targetId));
  }

  tabs.forEach(tab => {
    tab.addEventListener('click', () => {
      activatePanel(tab.dataset.target);
    });
  });

  const STORAGE_KEY = 'testKnowledge.customChallenge.v1';
  const DEFAULT_REFERENCE_DATA = <?php echo json_encode($builderDefaultData, JSON_UNESCAPED_UNICODE); ?>;
  const headers = [
    { label: 'Cash', full: 'Cash', group: 'Financial Balance Sheet' },
    { label: 'PPE', full: 'Property, Plant and Equipment', group: 'Financial Balance Sheet' },
    { label: 'MAT', full: 'Raw Materials', group: 'Financial Balance Sheet' },
    { label: 'WIP', full: 'Work in Progress', group: 'Financial Balance Sheet' },
    { label: 'FG', full: 'Finished Goods', group: 'Financial Balance Sheet' },
    { label: 'AR', full: 'Accounts Receivable', group: 'Financial Balance Sheet' },
    { label: 'Prepay', full: 'Pre-payments', group: 'Financial Balance Sheet' },
    { label: 'Loans', full: 'Loans', group: 'Financial Balance Sheet' },
    { label: 'Prepay', full: 'Pre-payments', group: 'Financial Balance Sheet' },
    { label: 'AP', full: 'Accounts Payable', group: 'Financial Balance Sheet' },
    { label: 'EQ', full: 'Equity', group: 'Financial Balance Sheet' },
    { label: 'Sales', full: 'Sales', group: 'Financial Profit and Loss' },
    { label: 'Non-op Rev.', full: 'Non-operating revenues', group: 'Financial Profit and Loss' },
    { label: 'CoGS', full: 'Cost of Goods Sold', group: 'Financial Profit and Loss' },
    { label: 'SG&A', full: 'Selling, General and Administrative Expenses', group: 'Financial Profit and Loss' },
    { label: 'Labor', full: 'Labor', group: 'Financial Profit and Loss' },
    { label: 'Depr.', full: 'Depreciation', group: 'Financial Profit and Loss' },
    { label: 'Int.', full: 'Interest', group: 'Financial Profit and Loss' },
    { label: 'PPE', full: 'Property, Plant and Equipment', group: 'CO2 in tons' },
    { label: 'MAT', full: 'Raw Materials', group: 'CO2 in tons' },
    { label: 'WIP', full: 'Work in Progress', group: 'CO2 in tons' },
    { label: 'FG', full: 'Finished Goods', group: 'CO2 in tons' },
    { label: 'ETI', full: 'Emissions Transferred In', group: 'CO2 in tons' },
    { label: 'DE', full: 'Direct Emissions', group: 'CO2 in tons' },
    { label: 'DR', full: 'Direct Removals', group: 'CO2 in tons' },
    { label: 'EQ', full: 'Equity', group: 'CO2 in tons' },
    { label: 'DR', full: 'Direct Removals', group: 'CE Profit and Loss' },
    { label: 'Ext. Off.', full: 'External Offsets', group: 'CE Profit and Loss' },
    { label: 'CEGS', full: 'Carbon-Equivalent Goods Sold', group: 'CE Profit and Loss' },
    { label: 'SG&A', full: 'Selling, General and Administrative Expenses', group: 'CE Profit and Loss' },
    { label: 'Depr.', full: 'Depreciation', group: 'CE Profit and Loss' }
  ];

  let editableRows = [];
  let selectedRow = 1;
  let currentSheetId = null;
  let currentShareCode = '';
  let currentIsAssessment = false;
  let availableSheets = [];

  const rowList = document.getElementById('builderRowList');
  const sheetList = document.getElementById('builderSheetList');
  const sheetNameInput = document.getElementById('builderSheetName');
  const description = document.getElementById('builderDescription');
  const transactionDate = document.getElementById('builderTransactionDate');
  const accountGrid = document.getElementById('builderAccountGrid');
  const status = document.getElementById('builderStatus');
  const selectedTitle = document.getElementById('builderSelectedTitle');
  const selectedType = document.getElementById('builderSelectedType');
  const removeBtn = document.getElementById('builderRemoveRowBtn');
  const importExcelInput = document.getElementById('builderImportExcelInput');
  const gameFrame = document.getElementById('gameFrame');
  const shareCard = document.getElementById('builderShareCard');
  const shareCodeButton = document.getElementById('builderShareCode');
  const assessmentBtn = document.getElementById('builderAssessmentBtn');
  const shareMode = document.getElementById('builderShareMode');

  function emptyRow(text = '') {
    return [text, ...Array(headers.length).fill('')];
  }

  function splitChallengeDescriptionDate(value) {
    const raw = String(value || '');
    const match = raw.match(/^\[(\d{4}-\d{2}-\d{2})\]\s*(.*)$/);
    if (!match) return { date: '', description: raw };
    return { date: match[1], description: match[2] };
  }

  function formatChallengeDescriptionWithDate(text, date) {
    const cleanText = String(text || '').trim();
    const cleanDate = String(date || '').trim();
    return cleanDate ? `[${cleanDate}] ${cleanText}` : cleanText;
  }

  function normalizeChallengeDate(value) {
    if (value == null || value === '') return '';
    if (typeof value === 'number' && Number.isFinite(value)) {
      const date = new Date(Date.UTC(1899, 11, 30 + Math.floor(value)));
      return date.toISOString().slice(0, 10);
    }
    const raw = String(value).trim();
    if (!raw) return '';
    const iso = raw.match(/^(\d{4})-(\d{2})-(\d{2})$/);
    if (iso) return raw;
    const german = raw.match(/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/);
    if (german) {
      return `${german[3]}-${german[2].padStart(2, '0')}-${german[1].padStart(2, '0')}`;
    }
    const slash = raw.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/);
    if (slash) {
      return `${slash[3]}-${slash[1].padStart(2, '0')}-${slash[2].padStart(2, '0')}`;
    }
    const numeric = Number(raw);
    if (Number.isFinite(numeric) && numeric > 20000 && numeric < 90000) {
      return normalizeChallengeDate(numeric);
    }
    return '';
  }

  function padRow(row) {
    const result = Array.isArray(row) ? row.slice(0, headers.length + 1) : emptyRow();
    while (result.length < headers.length + 1) result.push('');
    return result.map(value => value == null ? '' : String(value));
  }

  function parseAmount(value) {
    let s = String(value || '').trim().replace(/\s/g, '').replace(/€/g, '');
    if (!s || s === '-') return NaN;
    if (s.includes(',') && s.includes('.')) s = s.replace(/\./g, '').replace(',', '.');
    else if (s.includes(',')) s = s.replace(',', '.');
    else if (/^-?\d{1,3}(\.\d{3})+$/.test(s)) s = s.replace(/\./g, '');
    const number = Number(s);
    return Number.isFinite(number) ? number : NaN;
  }

  function formatAmount(value) {
    if (!Number.isFinite(value)) return '';
    return value.toLocaleString('de-DE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function rowHasValue(row, col) {
    return String(row[col + 1] || '').trim() !== '';
  }

  function calculateSummaries(rows) {
    const closing = emptyRow('Closing Balance');
    const sum = emptyRow('Sum');
    const profit = emptyRow('Profit');
    const touched = Array(headers.length).fill(false);
    const totals = Array(headers.length).fill(0);

    rows.forEach(row => {
      headers.forEach((_, col) => {
        const raw = row[col + 1];
        const parsed = parseAmount(raw);
        if (!Number.isNaN(parsed)) {
          totals[col] += parsed;
          touched[col] = true;
        }
      });
    });

    totals.forEach((value, col) => {
      closing[col + 1] = touched[col] ? formatAmount(value) : '';
    });

    const groupTotal = (start, end) => {
      let hasValue = false;
      let total = 0;
      for (let col = start; col <= end; col++) {
        if (touched[col]) hasValue = true;
        total += totals[col];
      }
      return hasValue ? total : null;
    };

    [
      [0, 6, 5, 6],
      [7, 10, 9, 10],
      [11, 12, 11, 12],
      [13, 17, 16, 17],
      [18, 21, 20, 21],
      [22, 25, 24, 25],
      [26, 27, 26, 27],
      [28, 30, 29, 30]
    ].forEach(([start, end, labelCol, valueCol]) => {
      const total = groupTotal(start, end);
      if (total !== null) {
        sum[labelCol + 1] = 'Sum';
        sum[valueCol + 1] = formatAmount(total);
      }
    });

    const openingEquity = parseAmount(rows[0]?.[11]);
    if (touched[10]) profit[11] = formatAmount(totals[10] - (Number.isNaN(openingEquity) ? 0 : openingEquity));

    const financialProfit = (groupTotal(11, 12) ?? 0) - (groupTotal(13, 17) ?? 0);
    if (financialProfit !== 0) {
      profit[17] = 'Profit';
      profit[18] = formatAmount(financialProfit);
    }

    const ceProfit = (groupTotal(26, 27) ?? 0) - (groupTotal(28, 30) ?? 0);
    if (ceProfit !== 0) {
      profit[30] = 'Profit';
      profit[31] = formatAmount(ceProfit);
    }

    return [closing, sum, profit];
  }

  function buildReferenceRows() {
    const rows = editableRows.map(padRow);
    return [...rows, ...calculateSummaries(rows)];
  }

  function setStatus(message, type = '') {
    status.textContent = message;
    status.className = `builder-status ${type}`.trim();
  }

  async function copyShareCode(code) {
    if (!code) return;
    try {
      await navigator.clipboard.writeText(code);
      setStatus(`Game code ${code} copied.`, 'ok');
    } catch (error) {
      setStatus(`Game code: ${code}`, 'ok');
    }
  }

  function renderShareCode() {
    const code = String(currentShareCode || '').trim();
    if (!shareCard || !shareCodeButton) return;
    shareCard.hidden = !code;
    shareCodeButton.textContent = code;
    shareCodeButton.dataset.code = code;
    if (shareMode) shareMode.hidden = !currentIsAssessment;
    if (assessmentBtn) {
      assessmentBtn.classList.toggle('is-active', currentIsAssessment);
      assessmentBtn.textContent = currentIsAssessment ? 'Graded challenge active' : 'Create graded challenge';
      assessmentBtn.title = currentIsAssessment
        ? 'This game code opens the challenge in assessment mode.'
        : 'Save this sheet and publish the code as a graded challenge.';
    }
  }

  async function challengeApi(command, data = {}) {
    const endpoint = new URL('db.php', window.location.href);
    const response = await fetch(endpoint.href, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ command, ...data })
    });
    const raw = await response.text();
    let result;
    try {
      result = JSON.parse(raw);
    } catch (error) {
      const plain = raw
        .replace(/<style[\s\S]*?<\/style>/gi, ' ')
        .replace(/<script[\s\S]*?<\/script>/gi, ' ')
        .replace(/<[^>]+>/g, ' ')
        .replace(/\s+/g, ' ')
        .trim()
        .slice(0, 220);
      throw new Error(plain || `Server returned ${response.status}`);
    }
    if (!response.ok || result.status === 'error') {
      const apiError = new Error(result.message || result.error || 'Request failed');
      apiError.result = result;
      throw apiError;
    }
    return result;
  }

  function defaultSheetName() {
    const firstTransaction = editableRows.slice(1).find(row => row[0].trim());
    return firstTransaction ? splitChallengeDescriptionDate(firstTransaction[0]).description.trim().slice(0, 60) : 'Untitled challenge';
  }

  function activePayload() {
    const rows = buildReferenceRows();
    return { version: 1, updatedAt: new Date().toISOString(), rows };
  }

  function sanitizeFileName(value) {
    return String(value || 'challenge-template')
      .trim()
      .replace(/[\\/:*?"<>|]+/g, '-')
      .replace(/\s+/g, '-')
      .slice(0, 80) || 'challenge-template';
  }

  function requireXlsx() {
    if (window.ExcelTableTools) return true;
    setStatus('Excel tools are not available. Please reload the page.', 'error');
    return false;
  }

  function buildTemplateSheetRows() {
    const visibleColumnCount = headers.length + 3;
    const cell = (value, style) => ({ v: value ?? '', s: style });
    const legendRows = [
      Array.from({ length: visibleColumnCount }, (_, index) => index === 0 ? cell('Create Your Challenge Template', 12) : ''),
      Array.from({ length: visibleColumnCount }, (_, index) => {
        const labels = [
          'Edit this file',
          'Write one transaction per row',
          'Optional: enter a date as YYYY-MM-DD',
          'Enter the solution values in the matching accounts',
          'Leave unused account cells empty',
          'Do not rename the header row',
          'Save as .xlsx and import it'
        ];
        if (!labels[index]) return '';
        return cell(labels[index], index === 0 ? 13 : 13);
      }),
      Array.from({ length: visibleColumnCount }, () => '')
    ];

    const groupRow = [cell('', 1), cell('', 1), cell('', 1)];
    const subgroupRow = [cell('', 2), cell('', 2), cell('', 2)];
    const headerRow = [cell('#', 3), cell('Date', 3), cell('Transaction Description', 3), ...headers.map(header => cell(header.label, 3))];
    const rows = [groupRow, subgroupRow, headerRow];

    const subgroups = [
      ['Assets', 0, 6],
      ['Liabilities', 7, 10],
      ['Revenues', 11, 12],
      ['Expenses', 13, 17],
      ['CE in Assets', 18, 21],
      ['CE in liabilities and Equity', 22, 25],
      ['Offsets', 26, 27],
      ['CE Expenses', 28, 30]
    ];

    headers.forEach((header, index) => {
      groupRow[index + 3] = cell(header.group, 1);
      const subgroup = subgroups.find(([, start, end]) => index >= start && index <= end);
      subgroupRow[index + 3] = cell(subgroup ? subgroup[0] : '', 2);
    });

    const dataRows = editableRows.map((row, index) => {
      const label = splitChallengeDescriptionDate(row[0] || '');
      return [
        cell(index === 0 ? 'OB' : index, 11),
        cell(index === 0 ? '' : label.date, 5),
        cell(label.description || '', index === 0 ? 4 : 5),
        ...headers.map((_, col) => cell(row[col + 1] || '', row[col + 1] ? 6 : 0))
      ];
    });

    for (let i = 0; i < 8; i++) {
      dataRows.push([
        cell(editableRows.length + i, 11),
        cell('', 5),
        cell('', 5),
        ...headers.map(() => cell('', 0))
      ]);
    }

    return [...legendRows, ...rows, ...dataRows];
  }

  function buildTemplateMerges() {
    const templateOffset = 3;
    const merges = [{ s: { r: 0, c: 0 }, e: { r: 0, c: headers.length + 2 } }];
    let groupStart = 0;
    headers.forEach((header, index) => {
      const next = headers[index + 1];
      if (!next || next.group !== header.group) {
        merges.push({ s: { r: templateOffset, c: groupStart + 3 }, e: { r: templateOffset, c: index + 3 } });
        groupStart = index + 1;
      }
    });

    [
      [0, 6],
      [7, 10],
      [11, 12],
      [13, 17],
      [18, 21],
      [22, 25],
      [26, 27],
      [28, 30]
    ].forEach(([start, end]) => {
      merges.push({ s: { r: templateOffset + 1, c: start + 3 }, e: { r: templateOffset + 1, c: end + 3 } });
    });

    return merges;
  }

  function buildTemplateRowHeights() {
    return [
      30,
      42,
      10,
      28,
      32,
      32,
      ...Array.from({ length: editableRows.length + 8 }, (_, index) => {
        const row = editableRows[index];
        if (!row) return 34;
        const description = splitChallengeDescriptionDate(row[0] || '').description || '';
        return Math.max(34, Math.min(62, 24 + Math.ceil(description.length / 70) * 14));
      })
    ];
  }

  function downloadExcelTemplate() {
    if (!requireXlsx()) return;

    ExcelTableTools.downloadWorkbook({
      filename: `${sanitizeFileName(sheetNameInput.value)}.xlsx`,
      sheets: [{
        name: 'Challenge Template',
        rows: buildTemplateSheetRows(),
        merges: buildTemplateMerges(),
        rowHeights: buildTemplateRowHeights(),
        freeze: { xSplit: 3, ySplit: 6, topLeftCell: 'D7' },
        cols: [
          { wch: 5 },
          { wch: 14 },
          { wch: 64 },
          ...headers.map(() => ({ wch: 11 }))
        ]
      }]
    });
  }

  function isSummaryRow(text) {
    return ['closing balance', 'sum', 'profit'].includes(String(text || '').trim().toLowerCase());
  }

  function rowsFromWorkbookAoA(aoa) {
    const headerRowIndex = aoa.findIndex(row => {
      return row.some(cell => String(cell || '').trim().toLowerCase() === 'transaction description');
    });

    if (headerRowIndex === -1) {
      throw new Error('No Transaction Description column found.');
    }

    const headerRow = aoa[headerRowIndex].map(cell => String(cell || '').trim().toLowerCase());
    const descIndex = headerRow.findIndex(cell => cell === 'transaction description');
    const dateIndex = headerRow.findIndex(cell => cell === 'date' || cell === 'transaction date');
    const firstValueIndex = Math.max(descIndex, dateIndex) + 1;
    const importedRows = [];

    aoa.slice(headerRowIndex + 1).forEach(row => {
      const descriptionText = String(row[descIndex] || '').trim();
      if (!descriptionText || isSummaryRow(descriptionText)) return;
      const dateText = dateIndex === -1 ? '' : normalizeChallengeDate(row[dateIndex]);
      const nextRow = emptyRow(formatChallengeDescriptionWithDate(descriptionText, dateText));
      headers.forEach((_, col) => {
        nextRow[col + 1] = row[firstValueIndex + col] == null ? '' : String(row[firstValueIndex + col]).trim();
      });
      importedRows.push(nextRow);
    });

    if (!importedRows.length) {
      throw new Error('No usable transaction rows found.');
    }

    if (!importedRows[0][0].trim().toLowerCase().includes('opening balance')) {
      importedRows.unshift(padRow(DEFAULT_REFERENCE_DATA[0]));
    }

    return importedRows;
  }

  async function importExcelFile(file) {
    if (!file) return;

    try {
      const formData = new FormData();
      formData.append('file', file);
      const response = await fetch('challenge_excel_import.php', {
        method: 'POST',
        body: formData
      });
      const result = await response.json();
      if (!response.ok || result.status === 'error') {
        throw new Error(result.message || 'Could not import this Excel file.');
      }

      const aoa = result.rows || [];
      editableRows = rowsFromWorkbookAoA(aoa).map(padRow);
      selectedRow = editableRows.length > 1 ? 1 : 0;
      currentSheetId = null;
      currentShareCode = '';
      currentIsAssessment = false;
      renderShareCode();
      sheetNameInput.value = file.name.replace(/\.(xlsx|xls)$/i, '') || 'Imported challenge';
      localStorage.setItem(STORAGE_KEY, JSON.stringify(activePayload()));
      renderBuilder();
      renderSheetList();
      setStatus(`Imported ${editableRows.length} rows from Excel. Save the sheet to keep it on your account.`, 'ok');
    } catch (error) {
      setStatus(error.message || 'Could not import this Excel file.', 'error');
    } finally {
      importExcelInput.value = '';
    }
  }

  function applyPayload(payload, sheet = null) {
    if (!payload || !Array.isArray(payload.rows) || payload.rows.length < 4) {
      editableRows = [padRow(DEFAULT_REFERENCE_DATA[0]), emptyRow('New transaction')];
    } else {
      editableRows = payload.rows.slice(0, -3).map(padRow);
    }
    selectedRow = Math.min(Math.max(1, selectedRow), Math.max(1, editableRows.length - 1));
    currentSheetId = sheet ? Number(sheet.id) : null;
    currentShareCode = sheet ? (sheet.share_code || '') : '';
    currentIsAssessment = sheet ? Boolean(Number(sheet.is_assessment || 0)) : false;
    sheetNameInput.value = sheet ? (sheet.name || '') : (sheetNameInput.value || 'Untitled challenge');
    localStorage.setItem(STORAGE_KEY, JSON.stringify(activePayload()));
    renderShareCode();
    renderBuilder();
    renderSheetList();
  }

  function loadSavedRows() {
    try {
      const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || 'null');
      if (saved && Array.isArray(saved.rows) && saved.rows.length >= 4) {
        editableRows = saved.rows.slice(0, -3).map(padRow);
        selectedRow = Math.min(Math.max(0, selectedRow), editableRows.length - 1);
        currentShareCode = '';
        currentIsAssessment = false;
        sheetNameInput.value = 'Unsaved browser challenge';
        renderShareCode();
        setStatus('Custom challenge loaded.', 'ok');
        return;
      }
    } catch (error) {
      localStorage.removeItem(STORAGE_KEY);
    }
    editableRows = [
      padRow(DEFAULT_REFERENCE_DATA[0]),
      emptyRow('New transaction')
    ];
    selectedRow = 1;
    currentShareCode = '';
    currentIsAssessment = false;
    renderShareCode();
    sheetNameInput.value = 'Untitled challenge';
    setStatus('Ready for a new challenge.');
  }

  async function loadSheetList() {
    try {
      const result = await challengeApi('getChallengeSheets');
      availableSheets = Array.isArray(result.sheets) ? result.sheets : [];
    } catch (error) {
      availableSheets = [];
      setStatus(`Could not load your saved sheets: ${error.message}`, 'error');
    }
    renderSheetList();
  }

  function renderSheetList() {
    if (!sheetList) return;
    sheetList.innerHTML = '';
    if (!availableSheets.length) {
      const empty = document.createElement('div');
      empty.className = 'builder-sheet-empty';
      empty.textContent = 'No saved sheets yet.';
      sheetList.appendChild(empty);
      return;
    }

    availableSheets.forEach(sheet => {
      const card = document.createElement('div');
      card.className = `builder-sheet-card${Number(sheet.id) === Number(currentSheetId) ? ' active' : ''}`;

      const main = document.createElement('button');
      main.type = 'button';
      main.className = 'builder-sheet-main';
      main.dataset.sheetId = sheet.id;

      const title = document.createElement('span');
      title.className = 'builder-sheet-title';
      title.textContent = sheet.name || 'Untitled challenge';

      const meta = document.createElement('span');
      meta.className = 'builder-sheet-meta';
      meta.textContent = (sheet.updated_at ? `Updated ${sheet.updated_at}` : 'Saved sheet') + (Number(sheet.is_assessment) ? ' · Graded' : '');

      main.append(title, meta);

      const code = document.createElement('button');
      code.type = 'button';
      code.className = 'builder-sheet-code';
      code.dataset.code = sheet.share_code || '';
      code.title = sheet.share_code ? 'Copy game code' : 'Save once to create code';
      code.textContent = sheet.share_code || 'No code';
      code.disabled = !sheet.share_code;

      const del = document.createElement('button');
      del.type = 'button';
      del.className = 'builder-sheet-delete';
      del.dataset.sheetId = sheet.id;
      del.title = 'Delete sheet';
      del.textContent = '×';

      card.append(main, code, del);
      sheetList.appendChild(card);
    });
  }

  async function loadSheet(sheetId) {
    try {
      const result = await challengeApi('getChallengeSheet', { sheetId });
      const sheet = result.sheet;
      selectedRow = 1;
      applyPayload(sheet.payload, sheet);
      setStatus(`Loaded "${sheet.name}".`, 'ok');
    } catch (error) {
      setStatus('Could not load this sheet.', 'error');
    }
  }

  async function deleteSheet(sheetId) {
    const sheet = availableSheets.find(item => Number(item.id) === Number(sheetId));
    const label = sheet ? `"${sheet.name}"` : 'this sheet';
    if (!confirm(`Delete ${label}?`)) return;

    try {
      await challengeApi('deleteChallengeSheet', { sheetId });
      if (Number(currentSheetId) === Number(sheetId)) {
        currentSheetId = null;
        currentShareCode = '';
        currentIsAssessment = false;
        renderShareCode();
        sheetNameInput.value = 'Untitled challenge';
      }
      await loadSheetList();
      setStatus('Sheet deleted.', 'ok');
    } catch (error) {
      setStatus('Could not delete this sheet.', 'error');
    }
  }

  async function saveChallenge(options = {}) {
    const hasTransaction = editableRows.slice(1).some(row => row[0].trim() !== '');
    if (!hasTransaction) {
      setStatus('Add at least one transaction description.', 'error');
      return null;
    }
    const payload = activePayload();
    const sheetName = sheetNameInput.value.trim() || defaultSheetName();
    sheetNameInput.value = sheetName;
    localStorage.setItem(STORAGE_KEY, JSON.stringify(payload));

    try {
      const result = await challengeApi('saveChallengeSheet', {
        sheetId: currentSheetId,
        name: sheetName,
        payload
      });
      const savedSheet = result.sheet || {};
      currentSheetId = savedSheet.id ? Number(savedSheet.id) : currentSheetId;
      currentShareCode = savedSheet.share_code || savedSheet.payload?.shareCode || '';
      currentIsAssessment = Boolean(Number(savedSheet.is_assessment ?? (currentIsAssessment ? 1 : 0)));
      renderShareCode();
      await loadSheetList();
      setStatus(options.play ? 'Saved to your account. Loading test game.' : 'Saved to your account.', 'ok');
    } catch (error) {
      currentSheetId = null;
      currentShareCode = '';
      currentIsAssessment = false;
      renderShareCode();
      setStatus(options.play ? 'Saved in this browser. Loading test game.' : `Saved in this browser. Account save failed: ${error.message}`, options.play ? 'ok' : 'error');
    }

    return payload;
  }

  async function publishAssessment() {
    if (!assessmentBtn || !window.testKnowledgeIsAdmin) return;
    assessmentBtn.disabled = true;
    try {
      const saved = await saveChallenge();
      if (!saved || !currentSheetId) return;
      const result = await challengeApi('setChallengeAssessment', {
        sheetId: currentSheetId,
        enabled: true
      });
      const sheet = result.sheet || {};
      currentIsAssessment = true;
      currentShareCode = sheet.share_code || currentShareCode;
      renderShareCode();
      await loadSheetList();
      setStatus(`Graded challenge ready. Share code ${currentShareCode}.`, 'ok');
    } catch (error) {
      setStatus(`Could not publish graded challenge: ${error.message}`, 'error');
    } finally {
      assessmentBtn.disabled = false;
    }
  }

  function renderRows() {
    rowList.innerHTML = '';
    editableRows.forEach((row, index) => {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = `builder-row-card${index === selectedRow ? ' active' : ''}`;
      button.dataset.index = index;
      const label = splitChallengeDescriptionDate(row[0]);
      const name = label.description.trim() || (index === 0 ? 'Opening Balance' : 'Untitled transaction');
      const filledValues = headers.reduce((count, _, col) => count + (rowHasValue(row, col) ? 1 : 0), 0);
      button.innerHTML = `
        <span class="builder-row-number">${index === 0 ? 'OB' : index}</span>
        <span class="builder-row-text">
          <span class="builder-row-name"></span>
          <span class="builder-row-meta"></span>
        </span>`;
      const nameNode = button.querySelector('.builder-row-name');
      const metaNode = button.querySelector('.builder-row-meta');
      nameNode.textContent = name;
      nameNode.title = name;
      metaNode.textContent = `${label.date ? `${label.date} · ` : ''}${filledValues} values`;
      rowList.appendChild(button);
    });
  }

  function renderAccountGrid() {
    accountGrid.innerHTML = '';
    const row = editableRows[selectedRow] || emptyRow();
    const groups = [...new Set(headers.map(header => header.group))];

    groups.forEach(group => {
      const section = document.createElement('section');
      section.className = 'builder-account-section';
      const title = document.createElement('h4');
      title.textContent = group;
      const fields = document.createElement('div');
      fields.className = 'builder-account-fields';

      headers.forEach((header, col) => {
        if (header.group !== group) return;
        const wrapper = document.createElement('div');
        wrapper.className = 'builder-account-input';
        const id = `builderAccount${col}`;
        const label = document.createElement('label');
        label.htmlFor = id;
        label.textContent = header.label;
        label.title = header.full;
        const input = document.createElement('input');
        input.id = id;
        input.dataset.col = col;
        input.inputMode = 'decimal';
        input.placeholder = '0';
        input.value = row[col + 1] || '';
        input.title = header.full;
        wrapper.append(label, input);
        fields.appendChild(wrapper);
      });

      section.append(title, fields);
      accountGrid.appendChild(section);
    });
  }

  function renderEditor() {
    const row = editableRows[selectedRow] || emptyRow();
    const label = splitChallengeDescriptionDate(row[0]);
    selectedType.textContent = selectedRow === 0 ? 'Opening Balance' : `Transaction ${selectedRow}`;
    selectedTitle.textContent = selectedRow === 0 ? 'Opening Balance' : (label.description.trim() || 'Untitled transaction');
    description.value = label.description || '';
    description.disabled = selectedRow === 0;
    if (transactionDate) {
      transactionDate.value = selectedRow === 0 ? '' : label.date;
      transactionDate.disabled = selectedRow === 0;
    }
    removeBtn.style.visibility = selectedRow === 0 ? 'hidden' : 'visible';
    renderAccountGrid();
  }

  function renderBuilder() {
    renderRows();
    renderEditor();
    renderShareCode();
  }

  rowList.addEventListener('click', event => {
    const card = event.target.closest('.builder-row-card');
    if (!card) return;
    selectedRow = Number(card.dataset.index);
    renderBuilder();
  });

  sheetList.addEventListener('click', event => {
    const codeButton = event.target.closest('.builder-sheet-code');
    if (codeButton) {
      copyShareCode(codeButton.dataset.code);
      return;
    }

    const deleteButton = event.target.closest('.builder-sheet-delete');
    if (deleteButton) {
      deleteSheet(deleteButton.dataset.sheetId);
      return;
    }

    const main = event.target.closest('.builder-sheet-main');
    if (main) {
      loadSheet(main.dataset.sheetId);
    }
  });

  description.addEventListener('input', () => {
    if (selectedRow === 0) return;
    editableRows[selectedRow][0] = formatChallengeDescriptionWithDate(description.value, transactionDate ? transactionDate.value : '');
    renderRows();
    selectedTitle.textContent = description.value.trim() || 'Untitled transaction';
  });

  if (transactionDate) {
    transactionDate.addEventListener('input', () => {
      if (selectedRow === 0) return;
      editableRows[selectedRow][0] = formatChallengeDescriptionWithDate(description.value, transactionDate.value);
      renderRows();
    });
  }

  accountGrid.addEventListener('input', event => {
    const input = event.target.closest('input[data-col]');
    if (!input) return;
    const col = Number(input.dataset.col);
    editableRows[selectedRow][col + 1] = input.value;
    renderRows();
  });

  document.getElementById('builderAddRowBtn').addEventListener('click', () => {
    editableRows.push(emptyRow('New transaction'));
    selectedRow = editableRows.length - 1;
    renderBuilder();
    setStatus('Transaction added.');
  });

  document.getElementById('builderDownloadTemplateBtn').addEventListener('click', downloadExcelTemplate);

  document.getElementById('builderImportExcelBtn').addEventListener('click', () => {
    importExcelInput.click();
  });

  importExcelInput.addEventListener('change', event => {
    importExcelFile(event.target.files[0]);
  });

  removeBtn.addEventListener('click', () => {
    if (selectedRow === 0) return;
    editableRows.splice(selectedRow, 1);
    if (editableRows.length < 2) editableRows.push(emptyRow('New transaction'));
    selectedRow = Math.min(selectedRow, editableRows.length - 1);
    renderBuilder();
    setStatus('Transaction removed.');
  });

  document.getElementById('builderLoadExampleBtn').addEventListener('click', () => {
    editableRows = DEFAULT_REFERENCE_DATA.slice(0, -3).map(padRow);
    currentSheetId = null;
    currentShareCode = '';
    currentIsAssessment = false;
    sheetNameInput.value = 'Example challenge';
    selectedRow = 1;
    renderBuilder();
    renderSheetList();
    setStatus('Example loaded. You can edit it now.', 'ok');
  });

  document.getElementById('builderResetBtn').addEventListener('click', () => {
    editableRows = [padRow(DEFAULT_REFERENCE_DATA[0]), emptyRow('New transaction')];
    currentSheetId = null;
    currentShareCode = '';
    currentIsAssessment = false;
    renderShareCode();
    sheetNameInput.value = 'Untitled challenge';
    selectedRow = 1;
    localStorage.removeItem(STORAGE_KEY);
    renderBuilder();
    renderSheetList();
    setStatus('New unsaved sheet ready.');
  });

  document.getElementById('builderSaveBtn').addEventListener('click', async () => {
    await saveChallenge();
  });

  if (assessmentBtn) {
    assessmentBtn.addEventListener('click', publishAssessment);
  }

  document.getElementById('builderPlayBtn').addEventListener('click', async () => {
    const saved = await saveChallenge({ play: true });
    if (!saved) return;
    const codeParam = currentShareCode ? `&challengeCode=${encodeURIComponent(currentShareCode)}` : '';
    gameFrame.src = `studentGame.php?embedded=1&custom=1${codeParam}&v=${Date.now()}`;
    activatePanel('gameFramePanel');
  });

  shareCodeButton.addEventListener('click', () => {
    copyShareCode(shareCodeButton.dataset.code);
  });

  loadSavedRows();
  renderBuilder();
  loadSheetList();
});
</script>
