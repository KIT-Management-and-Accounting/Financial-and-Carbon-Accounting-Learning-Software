/*

Parent-Child-Hierarchy-Tree for the tables

div.table-wrapper (this.wrapper)
â”œâ”€ div.addAccountDiv (Popup for new account)
â”‚ â”œâ”€ div.overlay
â”‚ â”œâ”€ input.newAccountName
â”‚ â”œâ”€ button.confirmAccBtn
â”‚ â””â”€ button.cancelAccBtn
â”œâ”€ div.addTransactionDiv (Popup for new transaction)
â”‚ â”œâ”€ input.transactionDesc
â”‚ â”œâ”€ select.accountSelect
â”‚ â”œâ”€ input.transactionAmount
â”‚ â”œâ”€ button.confirmTxBtn
â”‚ â””â”€ button.cancelTxBtn
â””â”€ table
â”œâ”€ caption
â”‚ â””â”€ div (flex container)
â”‚ â”œâ”€ span (company name)
â”‚ â””â”€ button.btn-small (new Business Transaction)
â”‚ â”œâ”€ button.btn-small (new Account)
â”œâ”€ thead
â”‚ â””â”€ tr
â”‚ â”œâ”€ th Transaction Description
â”‚ â”œâ”€ th(scope="col") Header 1 + \u274C
â”‚ â”œâ”€ th(scope="col") Header 2 + \u274C
â”‚ â””â”€ â€¦ more headers
â””â”€ tbody
â”œâ”€ tr (data row 1)
â”‚ â”œâ”€ td row[0] â€“ description
â”‚ â”œâ”€ td row[1] â€“ value for header 1
â”‚ â”œâ”€ td row[2] â€“ value for header 2
â”‚ â””â”€ â€¦ more cells
â””â”€ tr (data row 2)
â”œâ”€ td â€¦
â””â”€ â€¦ 
*/
//Nick

// Helper function to format numbers in German format
function formatGermanNumber(value) {
  const num = Number(value);
  if (isNaN(num)) return String(value);
  return num.toLocaleString('de-DE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

// Aktuell ausgewaehlte Welt (erstmal fest auf deine Testwelt 1)
// spaeter machen wir das dynamisch ueber eine Auswahl im UI
window.currentWorldId = null;

function getStoredWorldId() {
  const v = localStorage.getItem('currentWorldId');
  return v ? Number(v) : null;
}

function setStoredWorldId(id) {
  if (!id) localStorage.removeItem('currentWorldId');
  else localStorage.setItem('currentWorldId', String(id));
}

function setCurrentWorldId(id) {
  const wid = id ? Number(id) : null;
  window.currentWorldId = wid;
  setStoredWorldId(wid);
  console.log("[World] currentWorldId =", wid);
}

// Token fÃ¼r async race conditions
window._currentLoadToken = 0;
window._importedDescriptions = [];
window._nextDescriptionIndex = 0;

function getVisibleAddTransactionPopup() {
  const popups = Array.from(document.querySelectorAll(".addTransactionDiv"));
  return popups.find(p => {
    const cs = getComputedStyle(p);
    return cs.display !== "none" && cs.visibility !== "hidden" && cs.opacity !== "0";
  }) || null;
}


async function parseJsonResponse(response) {
  const raw = await response.text();
  try {
    return JSON.parse(raw);
  } catch (parseError) {
    const message = raw
      .replace(/<style[\s\S]*?<\/style>/gi, ' ')
      .replace(/<script[\s\S]*?<\/script>/gi, ' ')
      .replace(/<[^>]+>/g, ' ')
      .replace(/\s+/g, ' ')
      .trim()
      .slice(0, 240);
    throw new Error(message || `Server returned ${response.status}`);
  }
}

function setWorldApiStatus(message, type = 'info') {
  const box = document.getElementById('worldApiStatus');
  if (!box) return;
  const text = String(message || '').trim();
  box.textContent = text;
  box.classList.toggle('is-error', type === 'error' && text !== '');
  box.classList.toggle('is-info', type !== 'error' && text !== '');
  if (text === '') {
    box.classList.remove('is-error', 'is-info');
  }
}

// World-Auswahl laden und Dropdown befuellen (nur buildyourworld.php)
async function loadWorldSelectorBuildYourWorld(selectWorldId = null) {
  const onBuildYourWorldPage =
    (typeof location !== "undefined" && location.pathname.endsWith("buildyourworld.php")) ||
    !!document.querySelector(".company-view-page");
  if (!onBuildYourWorldPage) return;

  const select = document.getElementById('worldSelect');
  if (!select) return;

  let res;
  try {
    setWorldApiStatus('');
    const response = await fetch('db.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ command: 'getWorlds' })
    });
    res = await parseJsonResponse(response);
  } catch (err) {
    console.error('[WorldSelector] Error:', err);
    select.innerHTML = '<option value="">(could not load worlds)</option>';
    setCurrentWorldId(null);
    updateWorldActionButtons(null);
    setWorldApiStatus('Could not load worlds: ' + (err.message || 'unknown'), 'error');
    const msg = document.getElementById('createWorldMsg');
    if (msg) {
      msg.textContent = 'Could not load worlds: ' + (err.message || 'unknown');
    }
    return;
  }

  if (res.status !== 'success') {
    select.innerHTML = '<option value="">(error)</option>';
    setWorldApiStatus('Could not load worlds: ' + (res.message || 'unknown'), 'error');
    const msg = document.getElementById('createWorldMsg');
    if (msg) {
      msg.textContent = 'Could not load worlds: ' + (res.message || 'unknown');
    }
    return;
  }

  const worlds = res.worlds || [];
  window._worlds = worlds;
  if (worlds.length === 0) {
    select.innerHTML = '<option value="">(no worlds)</option>';
    setCurrentWorldId(null);
    updateWorldActionButtons(null);
    return;
  }

  select.innerHTML = '';
  for (const w of worlds) {
    const opt = document.createElement('option');
    opt.value = w.id;
    opt.dataset.isMulti = Number(w.is_multi_user);
    opt.dataset.role = w.role; // Store role in dataset
    opt.textContent = w.name + (Number(w.is_multi_user) === 1 ? ' (Multi)' : '');
    select.appendChild(opt);
  }

  const current = typeof window.currentWorldId === "number" && !Number.isNaN(window.currentWorldId)
    ? window.currentWorldId
    : null;
  const stored = getStoredWorldId();
  const candidate = selectWorldId ?? current ?? stored;
  const firstId = Number(worlds[0].id);
  const initialId = (candidate && worlds.some(w => Number(w.id) === candidate))
    ? candidate
    : firstId;

  select.value = String(initialId);
  setCurrentWorldId(initialId);
  const initialWorld = worlds.find(w => Number(w.id) === initialId) || null;
  renderInviteBoxForWorld(initialWorld);
  updateWorldActionButtons(initialWorld);

  if (!select._bound) {
    select._bound = true;
    select.addEventListener('change', () => {
      const newId = parseInt(select.value, 10);
      setCurrentWorldId(Number.isNaN(newId) ? null : newId);
      const selectedWorld = (window._worlds || []).find(w => Number(w.id) === newId) || null;
      renderInviteBoxForWorld(selectedWorld);
      updateWorldActionButtons(selectedWorld);

      applyWorldContext(newId);
    });
  }

  await applyWorldContext(initialId);
}

// Update Leave/Delete World buttons based on user's role
function updateWorldActionButtons(world) {
  const leaveBtn = document.getElementById('leaveWorldBtn');
  const deleteBtn = document.getElementById('deleteWorldBtn');

  if (!leaveBtn || !deleteBtn) return;

  if (!world) {
    leaveBtn.style.display = 'none';
    deleteBtn.style.display = 'none';
    return;
  }

  if (world.role === 'owner') {
    leaveBtn.style.display = 'none';
    deleteBtn.style.display = 'inline-block';
  } else {
    leaveBtn.style.display = 'inline-block';
    deleteBtn.style.display = 'none';
  }
}

// Initialize Leave/Delete World buttons
function initWorldActionButtons() {
  const leaveBtn = document.getElementById('leaveWorldBtn');
  const deleteBtn = document.getElementById('deleteWorldBtn');

  if (leaveBtn && !leaveBtn._bound) {
    leaveBtn._bound = true;
    leaveBtn.addEventListener('click', async () => {
      if (!window.currentWorldId) {
        alert('No world selected');
        return;
      }

      if (!confirm('Are you sure you want to leave this world? All your companies in this world will be deleted.')) {
        return;
      }

      try {
        const res = await fetch('db.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            command: 'leaveWorld',
            worldId: window.currentWorldId
          })
        }).then(r => r.json());

        if (res.status === 'success') {
          alert('You have left the world successfully.');
          await loadWorldSelectorBuildYourWorld();
        } else {
          alert('Error leaving world: ' + (res.message || 'unknown error'));
        }
      } catch (err) {
        console.error('[LeaveWorld] Error:', err);
        alert('Error leaving world');
      }
    });
  }

  if (deleteBtn && !deleteBtn._bound) {
    deleteBtn._bound = true;
    deleteBtn.addEventListener('click', async () => {
      if (!window.currentWorldId) {
        alert('No world selected');
        return;
      }

      if (!confirm('Are you sure you want to DELETE this world? This will permanently delete the world and ALL companies, transactions, and data. This action cannot be undone!')) {
        return;
      }

      try {
        const res = await fetch('db.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            command: 'deleteWorld',
            worldId: window.currentWorldId
          })
        }).then(r => r.json());

        if (res.status === 'success') {
          alert('World deleted successfully.');
          await loadWorldSelectorBuildYourWorld();
        } else {
          alert('Error deleting world: ' + (res.message || 'unknown error'));
        }
      } catch (err) {
        console.error('[DeleteWorld] Error:', err);
        alert('Error deleting world');
      }
    });
  }
}

// Create-World UI initialisieren (nur buildyourworld.php)
function initCreateWorldUI() {
  const onBuildYourWorldPage =
    (typeof location !== "undefined" && location.pathname.endsWith("buildyourworld.php")) ||
    !!document.querySelector(".company-view-page");
  if (!onBuildYourWorldPage) return;

  const btn = document.getElementById('createWorldBtn');
  const panel = document.getElementById('createWorldPanel');
  const nameInput = document.getElementById('createWorldName');
  const msg = document.getElementById('createWorldMsg');
  const confirm = document.getElementById('createWorldConfirm');
  const cancel = document.getElementById('createWorldCancel');
  const dismiss = document.getElementById('createWorldDismiss');

  if (!btn || !panel || !nameInput || !msg || !confirm || !cancel || !dismiss) return;

  const closePanel = () => {
    panel.style.display = 'none';
    msg.textContent = '';
    nameInput.value = '';
  };

  const openPanel = () => {
    panel.style.display = 'flex';
    msg.textContent = '';
    requestAnimationFrame(() => nameInput.focus());
  };

  if (!btn._bound) {
    btn._bound = true;
    btn.addEventListener('click', () => {
      const isOpen = panel.style.display !== 'none' && panel.style.display !== '';
      if (isOpen) closePanel();
      else openPanel();
    });
  }

  [cancel, dismiss].forEach(closeBtn => {
    if (!closeBtn._bound) {
      closeBtn._bound = true;
      closeBtn.addEventListener('click', closePanel);
    }
  });

  if (!panel._bound) {
    panel._bound = true;
    panel.addEventListener('click', (event) => {
      if (event.target === panel) closePanel();
    });
    window.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && panel.style.display === 'flex') {
        closePanel();
      }
    });
  }

  if (!confirm._bound) {
    confirm._bound = true;
    confirm.addEventListener('click', async () => {
      const nameRaw = (nameInput.value || '').trim();
      const name = nameRaw || 'New World';
      const radio = document.querySelector('input[name="worldMode"]:checked');
      const isMultiUser = radio ? radio.value : "0";

      msg.textContent = 'Creating world...';

      try {
        const response = await fetch('db.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ command: 'createWorld', name, isMultiUser })
        });
        const res = await parseJsonResponse(response);

        if (!response.ok || res.status !== 'success') {
          msg.textContent = 'Error: ' + (res.message || 'unknown');
          setWorldApiStatus('Error creating world: ' + (res.message || 'unknown'), 'error');
          return;
        }

        const newId = res.world_id;
        msg.textContent = isMultiUser === "1"
          ? `World created. Invite token: ${res.invite_token || ''}`
          : 'World created.';
        setWorldApiStatus('');

        // reload selector and switch to new world
        await loadWorldSelectorBuildYourWorld(newId);

        closePanel();
      } catch (err) {
        console.error('Create world error', err);
        msg.textContent = 'Error creating world: ' + (err.message || 'unknown');
        setWorldApiStatus('Error creating world: ' + (err.message || 'unknown'), 'error');
      }
    });
  }
}

// Invite-Code Anzeige steuern (nur buildyourworld.php)
function renderInviteBoxForWorld(world) {
  const box = document.getElementById('inviteBox');
  const codeEl = document.getElementById('inviteCodeText');
  const copyBtn = document.getElementById('copyInviteBtn');
  if (!box || !codeEl || !copyBtn) return;

  const show =
    world &&
    Number(world.is_multi_user) === 1 &&
    String(world.role || '').toLowerCase() === 'owner' &&
    (world.invite_token || '').trim() !== '';

  if (!show) {
    box.style.display = 'none';
    codeEl.textContent = '-';
    copyBtn.textContent = 'Copy';
    return;
  }

  const code = String(world.invite_token).trim();
  codeEl.textContent = code;
  box.style.display = 'flex';

  if (!copyBtn._bound) {
    copyBtn._bound = true;
    copyBtn.addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(code);
        const old = copyBtn.textContent;
        copyBtn.textContent = 'Copied!';
        setTimeout(() => { copyBtn.textContent = old; }, 1200);
      } catch (e) {
        console.error('Copy failed', e);
      }
    });
  }
}

// Weltwechsel / Kontext anwenden (inkl. Multiplayer-Onboarding)
async function applyWorldContext(worldId) {
  const onBuildYourWorldPage =
    (typeof location !== "undefined" && location.pathname.endsWith("buildyourworld.php")) ||
    !!document.querySelector(".company-view-page");
  if (!onBuildYourWorldPage) return;

  const onboarding = document.getElementById('mpOnboarding');
  const msg = document.getElementById('mpOnboardingMsg');
  const nameInput = document.getElementById('mpCompanyName');

  function hideOnboarding() {
    if (onboarding) onboarding.style.display = 'none';
    if (msg) msg.textContent = '';
  }
  function showOnboarding() {
    if (onboarding) onboarding.style.display = 'block';
  }
  function resetUI() {
    const outputDiv = document.getElementById("outputCompanyName");
    if (outputDiv) outputDiv.innerHTML = "";
    window._companyTables = window._companyTables || [];
    window._companyTables.length = 0;
  }

  if (!worldId) {
    hideOnboarding();
    console.warn("applyWorldContext: no worldId");
    return;
  }

  const world = (window._worlds || []).find(w => Number(w.id) === Number(worldId));
  if (!world) {
    hideOnboarding();
    console.warn("applyWorldContext: world not found", worldId);
    return;
  }

  if (Number(world.is_multi_user) === 1) {
    const myToken = ++window._currentLoadToken;
    try {
      const res = await fetch("db.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ command: "getMyCompanyForWorld", worldId })
      }).then(r => r.json());

      if (myToken !== window._currentLoadToken) {
        console.warn("applyWorldContext: discarding stale result");
        return;
      }

      if (res.status !== "success") {
        resetUI();
        hideOnboarding();
        if (msg) msg.textContent = "Error: " + (res.message || "unknown");
        return;
      }

      const myCompany = res.myCompany || null;
      const createBtn = document.getElementById('mpCreateCompanyBtn');

      if (myCompany) {
        hideOnboarding();
        if (typeof loadAllDataForCurrentWorld === 'function') {
          await loadAllDataForCurrentWorld({ forceSingleCompanyId: myCompany.id, requestToken: myToken });
        }
      } else {
        resetUI();
        if (nameInput) nameInput.value = "";
        if (msg) msg.textContent = "";
        showOnboarding();

        if (createBtn && !createBtn._bound) {
          createBtn._bound = true;
          createBtn.addEventListener('click', async () => {
            const name = (nameInput?.value || '').trim();
            if (!name) {
              if (msg) msg.textContent = "Please enter a company name.";
              return;
            }
            if (!window.currentWorldId) {
              if (msg) msg.textContent = "No world selected.";
              return;
            }

            try {
              const resAdd = await fetch("db.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                  command: "addCompanyBatch",
                  worldId: window.currentWorldId,
                  companies: [{
                    companyName: name,
                    structure: defaultStructure,
                    data: defaultData
                  }]
                })
              }).then(r => r.json());

              if (resAdd.status !== 'success') {
                if (msg) msg.textContent = "Error: " + (resAdd.message || "unknown");
                return;
              }

              if (msg) msg.textContent = "";
              hideOnboarding();
              await applyWorldContext(window.currentWorldId);
            } catch (err) {
              console.error("Create company error", err);
              if (msg) msg.textContent = "Error creating company.";
            }
          });
        }
      }
    } catch (err) {
      resetUI();
      hideOnboarding();
      if (msg) msg.textContent = "Error loading world context.";
      console.error("applyWorldContext error", err);
    }
  } else {
    const myToken = ++window._currentLoadToken;
    hideOnboarding();
    if (typeof loadAllDataForCurrentWorld === 'function') {
      await loadAllDataForCurrentWorld({ requestToken: myToken });
    }
  }

  // Load company overview for all worlds
  if (typeof loadAndDisplayCompanyOverview === 'function') {
    // Note: this should use the SAME token as above if we want to be perfectly safe,
    // but usually it's fine as it's the last call in the chain.
    // However, to be safe, we'll use the token from the current load sequence if possible.
    await loadAndDisplayCompanyOverview(window._currentLoadToken);
  }
}


// =========================================================
// Daten für die Build Your World-Seite laden
// =========================================================
async function loadAllDataForCurrentWorld(opts = {}) {
  const outputDiv = document.getElementById("outputCompanyName");
  if (!outputDiv) {
    console.error("Fehlendes Div mit ID 'outputCompanyName'.");
    return;
  }

  outputDiv.innerHTML = "";


  // Sammel-Array fï¿½r alle Firmen im Frontend
  window._companyTables = window._companyTables || [];
  window._companyTables.length = 0;
  window._trackedCompanies = [];
  const worldId = window.currentWorldId;
  if (!worldId) {
    outputDiv.innerHTML = "<div style=\"padding:10px;color:#555;\">No world selected.</div>";
    return;
  }

  // isMulti aus dem aktuell gewÃ¤hlten Option-Element ableiten
  let isMulti = false;
  const sel = document.getElementById("worldSelect");
  if (sel && sel.selectedOptions && sel.selectedOptions[0]) {
    const opt = sel.selectedOptions[0];
    isMulti = Number(opt.dataset.isMulti) === 1;
  }

  if (isMulti) {
    // Multiplayer: prÃ¼fen, ob es eine Company gibt
    const resMy = await fetch("db.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ command: "getMyCompanyForWorld", worldId })
    }).then(r => r.json());

    if (resMy.status !== "success") {
      outputDiv.innerHTML = "<div style=\"padding:10px;color:#c00;\">Error loading company.</div>";
      return;
    }

    const myCompany = resMy.myCompany || null;
    if (!myCompany) {
      outputDiv.innerHTML = "";
      return;
    }
  }

  const myToken = opts.requestToken ?? ++window._currentLoadToken;

  fetch("db.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({
      command: "getAllData",
      worldId: worldId          // NEU: nur Daten dieser Welt laden
    })
  })
    .then(res => res.json())
    .then(data => {
      if (myToken !== window._currentLoadToken) {
        console.warn("loadAllDataForCurrentWorld: discarding stale result");
        return;
      }

      if (data.status !== "success") {
        console.error("API-Fehler:", data.message);
        return;
      }

      let { companies, subgroups, accounts, transactions, entries } = data;

      // Store user's company ID for read-only detection
      let myCompanyId = null;
      if (opts && opts.forceSingleCompanyId) {
        myCompanyId = Number(opts.forceSingleCompanyId);
        // In Multiplayer: Load ALL companies but mark ownership
        // (Don't filter - we want to see all companies for read-only view)
      }

    if (!companies || !companies.length) {
        outputDiv.innerHTML = "";
        return;
      }

      // 1. fixed structure of groups and subgroups - must match defaultStructure
      const fixedStructure = [
        {
          group: "Financial Balance Sheet",
          subgroups: [
            { subgroup: "Assets", accounts: [] },
            { subgroup: "Liabilities", accounts: [] }
          ]
        },
        {
          group: "Finanical Profit and Loss Account",
          subgroups: [
            { subgroup: "Revenues", accounts: [] },
            { subgroup: "Expenses", accounts: [] }
          ]
        },
        {
          group: "CO2 in tons",
          subgroups: [
            { subgroup: "CE in Assets", accounts: [] },
            { subgroup: "CE in liabilities and equity", accounts: [] }
          ]
        },
        {
          group: "CE Profit and Loss Account",
          subgroups: [
            { subgroup: "Offsets", accounts: [] },
            { subgroup: "CE Expenses", accounts: [] }
          ]
        }
      ];

      // 2. Firm search
      companies.forEach(company => {
        const root = document.createElement("div");
        root.style.marginBottom = "30px";
        outputDiv.appendChild(root);

        // 3. Fill structure with accounts from DB (match by subgroup.name)
        const structure = JSON.parse(JSON.stringify(fixedStructure)); // Deep Copy
        structure.forEach(group => {
          group.subgroups.forEach(sub => {
            // Compare subgroup names with DB
            const subId = subgroups.find(
              sg => sg.name === sub.subgroup && sg.company_id == company.id
            )?.id;

            const accs = accounts
              .filter(
                acc => acc.company_id == company.id && acc.subgroup_id == subId
              )
              .map(acc => acc.account_name);

            sub.accounts = accs;
          });
        });

        // 4. Transactions & bookings of the company
        let txs = transactions.filter(tx => tx.company_id == company.id);
        
        // --- SORT TRANSACTIONS BY DATE ---
        txs.sort((a, b) => {
          const aDesc = String(a.description || "");
          const bDesc = String(b.description || "");
          
          const aIsOpening = aDesc.toLowerCase().includes("opening balance");
          const bIsOpening = bDesc.toLowerCase().includes("opening balance");
          
          if (aIsOpening && !bIsOpening) return -1;
          if (!aIsOpening && bIsOpening) return 1;

          const aMatch = aDesc.match(/^\[(\d{4}-\d{2}-\d{2})\]/);
          const bMatch = bDesc.match(/^\[(\d{4}-\d{2}-\d{2})\]/);
          const aDate = aMatch ? aMatch[1] : "";
          const bDate = bMatch ? bMatch[1] : "";

          if (aDate < bDate) return -1;
          if (aDate > bDate) return 1;
          return 0;
        });
        // ---------------------------------

        const relevantEntries = entries.filter(e => e.company_id == company.id);

        // 5. Build Headers
        const headers = structure.flatMap(group =>
          group.subgroups.flatMap(sub => sub.accounts)
        );

        // 6. Data rows per transaction
        const rows = txs.map(tx => {
          const txEntries = relevantEntries.filter(e => e.transaction_id == tx.id);
          const row = [tx.description];

          headers.forEach(accName => {
            const e = txEntries.find(ent => ent.account_name === accName);
            row.push(e ? parseFloat(e.amount) : "");
          });

          return row;
        });

        // 7. Show Table – CompanyTable erzeugen und DB-ID setzen
        const table = new CompanyTable(
          root,
          company.name,
          structure,
          rows,
          company.id,
          {
            ownerAvatarId: company.owner_avatar_id,
            ownerDisplayName: company.owner_display_name,
            showOwnerAvatar: isMulti
          }
        );

        // 7b. Reconstruct transactionScopes from database entries
        console.log('🔧 Reconstructing transactionScopes for company:', company.name);
        table.transactionScopes = txs.map(tx => {
          const txEntries = relevantEntries.filter(e => e.transaction_id == tx.id);
          const scopeInfo = {};

          // Map each entry to its data column index
          txEntries.forEach(entry => {
            // Find header index for this account
            const headerIndex = headers.findIndex(h => h === entry.account_name);
            if (headerIndex >= 0 && entry.scope) {
              // Store with data column index (headerIndex+1 because column 0 is description)
              const dataColIndex = headerIndex + 1;
              scopeInfo[dataColIndex] = parseInt(entry.scope);
            }
          });

          console.log(`  Transaction ${tx.id} (${tx.description}):`, scopeInfo);
          return scopeInfo;
        });

        console.log('✅ Reconstructed transactionScopes:', table.transactionScopes);

        // 8. Check if this is NOT the user's company (read-only mode)
        const isOwnCompany = !myCompanyId || Number(company.id) === myCompanyId;
        if (!isOwnCompany) {
          // This is someone else's company - enable read-only mode
          table.isReadOnly = true;
          setTimeout(() => {
            if (typeof showCompanyReadOnlyNotice === 'function') {
              showCompanyReadOnlyNotice(table);
            }
          }, 100);
        }

      });
    })
    .catch(err => {
      console.error("Error loading:", err);
    });
}
document.addEventListener('DOMContentLoaded', async () => {
  const hasWorldSelect = document.getElementById('worldSelect');
  if (hasWorldSelect) {
    initCreateWorldUI();
    initWorldActionButtons();
    await loadWorldSelectorBuildYourWorld();

    // CSV Import Logic (Automation of descriptions)
    const importBtn = document.getElementById('import-tx-csv-btn');
    const importInput = document.getElementById('tx-csv-input');
    if (importBtn && importInput) {
      importBtn.onclick = () => importInput.click();
      importInput.onchange = (e) => {
        const file = e.target.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (event) => {
          const text = event.target.result;
          window._importedDescriptions = text.split(/\r?\n/)
            .map(line => line.trim())
            .filter(line => line.length > 0 && !line.startsWith('#'));
          window._nextDescriptionIndex = 0;
          alert(`Successfully loaded ${window._importedDescriptions.length} transaction descriptions.`);
          e.target.value = '';
        };
        reader.readAsText(file);
      };
    }
  } else if (typeof loadAllData === 'function') {
    // andere Seiten ohne World-Select behalten ihr eigenes Load-Handling
    loadAllData();
  }
});


/* === POPUP FUNCTIONS === */
// Show a popup by id and overlay

//Defining the array where created companies will be stored
window._companyTables = window._companyTables || [];

//Defining categories for balance calculation, all columns of the balance are sorted into one of these categories
const categories = [
  "Cash",
  "Noncash Assets",
  "Liabilities",
  "Owners' Equity",
  "Carbon Assets",
  "Carbon Liabilities",
  "Carbon Offsets",
  "Carbon Equity",
  "Carbon Expense"
];

//Defining category map financial- important for error checking of balance
const accountCategory = {
  //Assets 
  "Cash": "Cash",
  "PPE": "Noncash Assets",
  "MAT": "Noncash Assets",
  "WIP": "Noncash Assets",
  "FG": "Noncash Assets",
  "Accounts Receivable": "Noncash Assets",
  "Pre-payments (Asset)": "Noncash Assets",

  //Liabilities
  "Loans": "Liabilities",
  "Accounts Payable": "Liabilities",
  "Equity": "Owners' Equity",
  "Pre-payments (Liab)": "Liabilities",
  "check": "Owners' Equity", // unsure have to see if check gets kept

};

//Defining category map carbon
const carbonAccountCategory = {
  //Assets (CE in physical goods)
  "PPE (CO2)": "Carbon Assets",
  "MAT (CO2)": "Carbon Assets",
  "WIP (CO2)": "Carbon Assets",
  "FG (CO2)": "Carbon Assets",

  //Liabilities & Equity (for Carbon)
  "ETI (CO2)": "Carbon Liabilities",
  "DE (CO2)": "Carbon Liabilities",
  "DR (CO2)": "Carbon Liabilities",
  "EQ (CO2)": "Carbon Equity",

  //Offsets
  "Direct Removals (CO2)": "Carbon Offsets",
  "External Offsets (CO2)": "Carbon Offsets",

  //Expenses
  "CEGS (CO2)": "Carbon Expense",
  "SG&A (CO2)": "Carbon Expense",
  "Depreciation (CO2)": "Carbon Expense"
};

const accountTooltipLabels = {
  "PPE": "Property, Plant and Equipment",
  "MAT": "Raw Materials",
  "WIP": "Work in Progress",
  "FG": "Finished Goods",
  "CoGS": "Cost of Goods Sold",
  "SG&A": "Selling, General and Administrative Expenses",
  "PPE (CO2)": "Property, Plant and Equipment (CO2)",
  "MAT (CO2)": "Raw Materials (CO2)",
  "WIP (CO2)": "Work in Progress (CO2)",
  "FG (CO2)": "Finished Goods (CO2)",
  "ETI (CO2)": "Emissions Transferred In (CO2)",
  "DE (CO2)": "Direct Emissions (CO2)",
  "DR (CO2)": "Direct Removals (CO2)",
  "EQ (CO2)": "Equity (CO2)",
  "Direct Removals (CO2)": "Direct Removals (CO2)",
  "External Offsets (CO2)": "External Offsets (CO2)",
  "CEGS (CO2)": "Carbon-Equivalent Goods Sold (CO2)",
  "SG&A (CO2)": "Selling, General and Administrative Expenses (CO2)",
  "SG&A (CE)": "Selling, General and Administrative Expenses (CO2)",
  "Depreciation (CO2)": "Depreciation (CO2)",
  "Depreciation (CE)": "Depreciation (CO2)"
};

function getAccountTooltipLabel(accountName) {
  const label = String(accountName || "").trim();
  return accountTooltipLabels[label] || label;
}

//net change map financial - for balance calculation error checking
const changes = {
  "Cash": 0,
  "Noncash Assets": 0,
  "Owners' Equity": 0,
  "Liabilities": 0,
};
//net change map carbon - for balance calculation error checking
const carbonChanges = {
  "Carbon Assets": 0,
  "Carbon Liabilities": 0,
  "Carbon Offsets": 0,
  "Carbon Expense": 0
};

//allowed patterns of the transactions
const allowedPatternsFinancial = [ //allowExtraCategories for profit and loss calculation
  { Cash: "-", "Owners' Equity": "-", _allowExtraCategories: true }, //1. Expense with cash outflow
  { Cash: "-", "Noncash Assets": "+", _allowExtraCategories: true }, //2a. Buy asset
  { "Noncash Assets": "-", "Owners' Equity": "-", _allowExtraCategories: true }, //2b. Depreciate asset
  { "Owners' Equity": "-", "Liabilities": "+", _allowExtraCategories: true }, //3a. Expense now, pay later
  { Cash: "-", "Liabilities": "-", _allowExtraCategories: true }, //3b. pay later
  { Cash: "+", "Owners' Equity": "+", _allowExtraCategories: true },//4. Revenue with cash
  { "Noncash Assets": "+", "Owners' Equity": "+", _allowExtraCategories: true }, //5a. Revenue before cash
  { Cash: "+", "Noncash Assets": "-", _allowExtraCategories: true }, //5b cash follows
  { Cash: "+", "Liabilities": "+", _allowExtraCategories: true }, //6a. Cash before revenue
  { "Liabilities": "-", "Owners' Equity": "+", _allowExtraCategories: true }, //6b. Revenue follows
  { Cash: "+", "Noncash Assets": "-", _allowExtraCategories: true },
  { Cash: "+", "Liabilities": "-", _allowExtraCategories: true },
  { "Liabilities": "-", "Owners' Equity": "+", _allowExtraCategories: true },
  { "Noncash Assets": "+", "Liabilities": "+", _allowExtraCategories: true },
  { "Noncash Assets": "-", "Liabilities": "-", _allowExtraCategories: true },
  { "Noncash Assets": "Â±", "Noncash Assets": "Â±", _allowExtraCategories: true },
  { Cash: "-", _allowExtraCategories: true },
  { "Liabilities": "Â±", "Liabilities": "Â±", _allowExtraCategories: true }

];

//Allowed transaction patters for carbon
const allowedPatternsCarbon = [
  { "Carbon Assets": "+", "Carbon Liabilities": "+" }, //1. Acquisition of Material input with embedded carbon
  { "Carbon Assets": "Â±", "Carbon Assets": "Â±" }, //2. Internal transfer of carbon from one asset type to another (internal shift: net zero)
  { "Carbon Assets": "-", "Carbon Expense": "+" }, //3. Depreciation of carobn-intensive capital goods
  { "Carbon Assets": "-", "Carbon Equity": "-" }, //4. Direct emissions from production (ex. CO2 to atmosphere)
  { "Carbon Offsets": "+", "Carbon Equity": "+" }, //5 Use of carbon offsets
  { "Carbon Assets": "-", "Carbon Expense": "+" }, //6. completion of production --> finished goods//7a carbon expense at point of sale
  { "Carbon Expense": "-", "Carbon Equity": "-" }, //7. carbon expense at point of sale (transfering expense into equity)
  { "Carbon Liabilities": "+", "Carbon Equity": "-" }, //8. Emissions obligation recognised on balance sheet
  { "Carbon Liabilities": "-", "Carbon Offsets": "-" }, //9. Decrease in liability via offset/retirement
  { "Carbon Assets": "+", "Carbon Equity": "-" }, //10. Purchase of carbon-intensive import (consumption-based)
  { "Carbon Offsets": "-", "Carbon Equity": "-" }, //11. Retirement of offsets without matching emissions
  { "Carbon Assets": "-", "Carbon Expense": "-" },  //12. Emissions to atmosphere
  { "Carbon Liabilities": "-", "Carbon Expense": "+" }, //13. Goverment mandated emissions payment (carbon tax)


];

function getProfitLossRole(accountName, structure) {
  for (const group of structure || []) {
    if (!String(group.group || "").toLowerCase().includes("profit and loss")) continue;

    for (const subgroup of group.subgroups || []) {
      if (!Array.isArray(subgroup.accounts) || !subgroup.accounts.includes(accountName)) continue;

      const subgroupName = String(subgroup.subgroup || "").toLowerCase();
      if (subgroupName.includes("revenue")) return "Revenue";
      if (subgroupName.includes("expense")) return "Expense";
    }
  }

  return null;
}

function addFinancialChange(financialChanges, accountName, amount, structure) {
  const category = accountCategory[accountName];

  if (category) {
    financialChanges[category] = (financialChanges[category] || 0) + amount;
    return true;
  }

  const profitLossRole = getProfitLossRole(accountName, structure);
  if (profitLossRole === "Revenue") {
    financialChanges["Owners' Equity"] = (financialChanges["Owners' Equity"] || 0) + amount;
    return true;
  }

  if (profitLossRole === "Expense") {
    financialChanges["Owners' Equity"] = (financialChanges["Owners' Equity"] || 0) - amount;
    return true;
  }

  return false;
}

function addCarbonChange(carbonChanges, accountName, amount) {
  const category = carbonAccountCategory[accountName];

  if (!category) return false;

  if (accountName === "DR (CO2)") {
    carbonChanges["Carbon Liabilities"] = (carbonChanges["Carbon Liabilities"] || 0) - amount;
    return true;
  }

  if (category === "Carbon Expense") {
    carbonChanges["Carbon Equity"] = (carbonChanges["Carbon Equity"] || 0) - amount;
    return true;
  }

  if (category === "Carbon Offsets") {
    carbonChanges["Carbon Equity"] = (carbonChanges["Carbon Equity"] || 0) + amount;
    return true;
  }

  carbonChanges[category] = (carbonChanges[category] || 0) + amount;
  return true;
}

function sign(n) {
  return n > 0 ? "+" : n < 0 ? "-" : "0";
}


//Function to get sign of amounts of transaction per account category, calculates net total and validates transaction balances
function getSignMap(transaction, categoryMap, structure) {
  const map = {};
  const netTotals = {};

  for (let [key, amount] of Object.entries(transaction)) {

    const baseKey = key.replace(/.*::/, "").split("__")[0];  // still ok
    const account = baseKey; // account names like "Equity", "Cash", "Loans"
    const cat = categoryMap?.[account] || account;
    console.log(`ðŸ§© Parsing key: ${key} â†’ baseKey: ${baseKey}`);

    if (!cat) {
      console.warn(`Unknown category for account: ${baseKey}`);
      continue;
    }
    if (!cat) continue;

    const parsedAmount = parseFloat(amount);
    if (isNaN(parsedAmount) || parsedAmount === 0) continue;

    netTotals[cat] = (netTotals[cat] || 0) + parsedAmount;


    const signSymbol = sign(parsedAmount);
    if (signSymbol === "0") continue;
    if (!map[cat]) {
      map[cat] = signSymbol;
    } else if (map[cat] !== signSymbol) {
      map[cat] = "Â±";
    }

  }

  //Code to make sure the Financial balance & carbon balance sum up correctly
  let deltaAssetsFin = 0;
  let deltaLiabilitiesFin = 0;
  let deltaEquityFin = 0;

  let deltaAssetsCarbon = 0;
  let deltaLiabilitiesCarbon = 0;
  let deltaEquityCarbon = 0;


  const financialCats = structure[0].subgroups.flatMap(sg => sg.accounts);
  const carbonCats = structure[2].subgroups.flatMap(sg => sg.accounts);

  console.log("ðŸ—‚ Allowed Financial Accounts (Group 0):", financialCats);

  for (let [key, amount] of Object.entries(transaction)) {
    const baseKey = key.replace(/.*::/, "").split("__")[0];
    const category = categoryMap?.[baseKey] || baseKey;

    if (!category) {
      console.warn(`âš ï¸ Unknown category for baseKey: ${baseKey}`);
      continue;
    }

    const isBalanceSheetCategory = ["Cash", "Noncash Assets", "Liabilities", "Owners' Equity"].includes(category);
    if (!isBalanceSheetCategory) continue;


    const value = parseFloat(amount);
    if (isNaN(value)) continue;



    console.log("ðŸ§¾ Using baseKey:", baseKey);
    console.log("ðŸŽ¯ categoryMap[baseKey] =", categoryMap?.[baseKey]);
    console.log("ðŸŽ¯ category =", category);

    console.log(`ðŸ” baseKey=${baseKey} â†’ category=${category} â†’ value=${value}`);


    if (category === "Cash" || category === "Noncash Assets") {
      console.log("â†’ Adding to Î”AssetsFin:", value);
      deltaAssetsFin = deltaAssetsFin + value;

    } else if (category === "Liabilities") {
      console.log("â†’ Adding to Î”LiabilitiesFin:", value);
      deltaLiabilitiesFin = deltaLiabilitiesFin + value;

    } else if (category === "Owners' Equity") {
      console.log("â†’ Adding to Î”EquityFin:", value);
      deltaEquityFin = deltaEquityFin + value;
    }

    console.log(`ðŸ§® baseKey: ${baseKey}, category: ${category}, value: ${value}`);
    console.log("â†’ Category check:", {
      isAsset: category === "Cash" || category === "Noncash Assets",
      isLiab: category === "Liabilities",
      isOE: category === "Owners' Equity"
    });

  }



  for (let [key, amount] of Object.entries(transaction)) {
    const baseKey = key.replace(/.*::/, "").split("__")[0];
    const category = categoryMap?.[baseKey] || baseKey;
    if (!category) {
      console.warn(`âš ï¸ Unknown category for baseKey: ${baseKey}`);
      continue;
    }

    const value = parseFloat(amount);
    if (isNaN(value)) continue;

    if (category === "Carbon Assets") {
      deltaAssetsCarbon = deltaAssetsCarbon + value;
    } else if (category === "Carbon Liabilities") {
      deltaLiabilitiesCarbon = deltaLiabilitiesCarbon + value;
    } else if (category === "Carbon Equity") {
      deltaEquityCarbon = deltaEquityCarbon + value;
    }

  }



  const balanceFin = deltaAssetsFin - deltaLiabilitiesFin - deltaEquityFin;
  const isFinBalanced = Math.abs(balanceFin) < 1e-6;

  const balanceCarbon = deltaAssetsCarbon - deltaLiabilitiesCarbon - deltaEquityCarbon;
  const isCarbonBalanced = Math.abs(balanceCarbon) < 1e-6;




  console.log("ðŸ“¦ Net totals:", netTotals);

  console.log("ðŸ§® Financial balance check:");
  console.log("  Î”Assets =", deltaAssetsFin);
  console.log("  Î”Liabilities =", deltaLiabilitiesFin);
  console.log("  Î”Owners' Equity =", deltaEquityFin);
  console.log("  Î”A âˆ’ Î”L âˆ’ Î”OE =", deltaAssetsFin - deltaLiabilitiesFin - deltaEquityFin);
  console.log("  isBalanced.financial =", isFinBalanced);

  console.log("🌿 Carbon balance check:");
  console.log("  Î”Carbon Assets =", deltaAssetsCarbon);
  console.log("  Î”Carbon Liabilities =", deltaLiabilitiesCarbon);
  console.log("  Î”Carbon Equity =", deltaEquityCarbon);
  console.log("  Î”A âˆ’ Î”L âˆ’ Î”E =", deltaAssetsCarbon - deltaLiabilitiesCarbon - deltaEquityCarbon);
  console.log("  isBalanced.carbon =", isCarbonBalanced);


  //return map;
  return {
    map,
    netTotals,
    isBalanced: {
      financial: isFinBalanced,
      carbon: isCarbonBalanced,
    }
  };
}


//checks if certain transaction pattern is valid
function patternMatches(pattern, allowedPatterns, rawTotals = {}) {
  return allowedPatterns.some(allowed => {
    const keys = Object.keys(allowed).filter(k => !k.startsWith("_"));

    const allowExtras = allowed._allowExtraCategories === true; // for adding into profit and loss account


    const patternMatches =
      keys.every(k =>
        allowed[k] === pattern[k] ||
        allowed[k] === "Â±" && ["+", "-"].includes(pattern[k]) ||
        pattern[k] === "Â±" && ["+", "-"].includes(allowed[k])
      ) &&
      (allowExtras || keys.length === Object.keys(pattern).length);

    if (!patternMatches) return false;

    if (allowed._netZero) {
      const zeroOk = allowed._netZero.every(cat =>
        Math.abs(rawTotals[cat] || 0) < 1e-6
      );
      if (!zeroOk) {
        console.log(`\u274C Pattern failed _netZero for:`, allowed._netZero);
        return false;
      }
    }
    return true;
  });
}



//function to make any pop-up visible
function showPopup(popupId) {
  document.getElementById("overlay").style.display = "block";
  document.getElementById(popupId).style.display = "block";
}

// Hide all popups and clear company name input
function hideAllPopups() {
  document.getElementById("overlay").style.display = "none";
  document.getElementById("addCompanyPopup").style.display = "none";
  const tx = document.querySelector('.addTransactionDiv');
  if (tx) tx.style.display = "none";
  const acc = document.querySelector('.addAccountDiv');
  if (acc) acc.style.display = "none";
}

// Show the add company popup and focus input
function showAddCompany() {
  // Check if it's a multiplayer world and the user already has a company
  const currentWorld = window.allWorlds?.find(w => w.id == window.currentWorldId);
  if (currentWorld && Number(currentWorld.is_multi_user) === 1) {
    const userCompanies = (window._companyTables || []).filter(t => !t.isReadOnly);
    if (userCompanies.length >= 1) {
      alert("In a Multiplayer World, you can only create ONE company.");
      return;
    }
  }

  showPopup("addCompanyPopup");
  const input = document.getElementById("companyNameInput");
  input.value = "";
  input.focus();
}

// Hide the add company popup
function hideAddCompany() {
  hideAllPopups();
}

function formatTransactionDescriptionWithDate(description, date) {
  const cleanDescription = String(description || "").trim();
  const cleanDate = String(date || "").trim();
  return cleanDate ? `[${cleanDate}] ${cleanDescription}` : cleanDescription;
}

function splitTransactionDescriptionDate(value) {
  const raw = String(value || "");
  const match = raw.match(/^\[(\d{4}-\d{2}-\d{2})\]\s*(.*)$/);
  if (!match) return { date: "", description: raw };
  return { date: match[1], description: match[2] };
}

// Handle form submit for creating a new company
function handleSubmitCompany(event) {
  event.preventDefault();
  const companyNameInput = document.getElementById("companyNameInput");
  const nameRaw = companyNameInput.value;
  if (!nameRaw.trim()) {
    alert("Please enter a company name.");
    companyNameInput.focus();
    return;
  }
  const name = nameRaw.trim();

  // Check if company name already exists (case-insensitive)
  const output = document.getElementById("outputCompanyName");
  // Only check direct children that are company containers (divs with .table-wrapper inside)
  const existingNames = Array.from(output.children)
    .map(div => {
      const h5 = div.querySelector('h5');
      return h5 ? h5.textContent.trim().toLowerCase() : null;
    })
    .filter(Boolean);

  if (existingNames.includes(name.toLowerCase())) {
    alert("A company with this name already exists. Please choose a different name.");
    companyNameInput.focus();
    return;
  }

  // Create a new company table
  const root = document.createElement("div");
  root.style.marginBottom = "50px";
  document.getElementById("outputCompanyName").appendChild(root);
  new CompanyTable(root, name, defaultStructure, defaultData);
  if (typeof loadAndDisplayCompanyOverview === "function") {
    loadAndDisplayCompanyOverview();
  }
  hideAddCompany();
  companyNameInput.value = "";
}

//=== STRUCTURE + DATA === for the default balance table, can be edited through edit button
const defaultStructure = [
  {
    group: "Financial Balance Sheet",
    subgroups: [
      { subgroup: "Assets", accounts: ["Cash", "PPE", "MAT", "WIP", "FG", "Accounts Receivable", "Pre-payments (Asset)"] },
      { subgroup: "Liabilities", accounts: ["Loans", "Pre-payments (Liab)", "Accounts Payable", "Equity"] }
    ]
  },
  {
    group: "Finanical Profit and Loss Account",
    subgroups: [
      { subgroup: "Revenues", accounts: ["Sales", "Non-operating revenues"] },
      { subgroup: "Expenses", accounts: ["CoGS", "SG&A", "Labor", "Depreciation", "Interest"] }
    ]
  },
  {
    group: "CO2 in tons",
    subgroups: [
      { subgroup: "CE in Assets", accounts: ["PPE (CO2)", "MAT (CO2)", "WIP (CO2)", "FG (CO2)"] },
      { subgroup: "CE in liabilities and equity", accounts: ["ETI (CO2)", "DE (CO2)", "DR (CO2)", "EQ (CO2)"] }
    ]
  },
  {
    group: "CE Profit and Loss Account",
    subgroups: [
      { subgroup: "Offsets", accounts: ["Direct Removals (CO2)", "External Offsets (CO2)"] },
      { subgroup: "CE Expenses", accounts: ["CEGS (CO2)", "SG&A (CO2)", "Depreciation (CO2)"] }
    ]
  }
];

// Opening-Balance row for new companies
const defaultData = [
  ["Opening Balance", ...Array(defaultStructure.flatMap(g => g.subgroups.flatMap(sg => sg.accounts)).length).fill("")]
];

// Closing-Balance row will be added dynamically
function addClosingBalance(tbody) {
  const rows = Array.from(tbody.querySelectorAll("tr"));
  if (rows.length === 0) return;

  // Find the parent table to access the subgroupBorderColumns
  const table = tbody.closest('table');
  const companyTable = window._companyTables.find(ct => ct.wrapper.contains(table));
  const subgroupBorderColumns = companyTable ? companyTable.subgroupBorderColumns : [];

  // Remove existing rows if they exist
  const existingClosing = tbody.querySelector("tr.closing-balance-row");
  if (existingClosing) existingClosing.remove();

  const existingSum = tbody.querySelector("tr.sum-groups-row");
  if (existingSum) existingSum.remove();

  const existingProfit = tbody.querySelector("tr.profit-row");
  if (existingProfit) existingProfit.remove();

  const colCount = rows[0].children.length;
  const closingRow = document.createElement("tr");
  closingRow.classList.add("closing-balance-row");

  for (let col = 0; col < colCount; col++) {
    const cell = document.createElement("td");

    // Add thick top border to all cells in the closing balance row
    cell.style.borderTop = '3px solid #333';

    if (col === 0) {
      cell.textContent = rows.length + 1; // Zeilennummer
    } else if (col === 1) {
      cell.classList.add('tx-desc');
      cell.textContent = "Closing Balance";
    } else {
      const sum = window.BalanceCalculator ? window.BalanceCalculator.calculateColumnSum(rows, col, false) : 0;
      cell.textContent = window.BalanceCalculator ? window.BalanceCalculator.formatNumber(sum) : formatGermanNumber(sum);

      // Add borders at subgroup boundaries
      // Check if this column index corresponds to a subgroup border
      // subgroupBorderColumns contains data column indices (starting after # and Description)
      if (subgroupBorderColumns && subgroupBorderColumns.includes(col)) {
        cell.style.borderRight = '1px solid #dbe5ea';
      }
    }

    closingRow.appendChild(cell);
  }

  tbody.appendChild(closingRow);

  // Only add Sum and Profit rows in buildyourworld.php
  if (location.pathname.includes("buildyourworld.php") || location.pathname.includes("dashboard.php")) {
    const sumRow = document.createElement("tr");
    sumRow.classList.add("sum-groups-row");

    // Get the actual table headers to determine subgroup positions
    const table = tbody.closest('table');
    const headerRows = table.querySelectorAll('thead tr');

    // Second row contains subgroup headers
    const subgroupRow = headerRows[1];
    const accountRow = headerRows[2];

    console.log(`=== DYNAMIC SUM CALCULATION ===`);

    // Build dynamic subgroup positions by analyzing the table headers
    const dynamicSubgroupPositions = [];
    let currentCol = 2; // Start after # and Description columns

    // Analyze subgroup headers (row 1 in thead)
    const subgroupHeaders = Array.from(subgroupRow.children).slice(1); // Skip row-number header; description header spans down from row 1
    const accountHeaders = Array.from(accountRow.children).slice(2); // Skip # and Description

    console.log(`Subgroup headers:`, subgroupHeaders.map(h => h.textContent));
    console.log(`Account headers:`, accountHeaders.map(h => h.textContent));

    let accountIndex = 0;
    for (const subgroupHeader of subgroupHeaders) {
      const subgroupName = subgroupHeader.textContent.trim();
      const colspan = parseInt(subgroupHeader.colSpan) || 1;

      dynamicSubgroupPositions.push({
        subgroupName: subgroupName,
        startCol: currentCol,
        endCol: currentCol + colspan - 1,
        accountCount: colspan
      });

      console.log(`Subgroup "${subgroupName}": columns ${currentCol}-${currentCol + colspan - 1} (${colspan} accounts)`);
      currentCol += colspan;
      accountIndex += colspan;
    }

    console.log(`Dynamic subgroup positions:`, dynamicSubgroupPositions);

    for (let col = 0; col < colCount; col++) {
      const cell = document.createElement("td");

      if (col === 0) {
        cell.textContent = rows.length + 2; // Row number
      } else if (col === 1) {
        cell.classList.add('tx-desc');
        cell.textContent = "Total per Subgroup";
      } else {
        // Check if this column should show "Sum" label or calculated value
        const subgroupInfo = dynamicSubgroupPositions.find(sp =>
          col >= sp.startCol && col <= sp.endCol
        );

        if (subgroupInfo) {
          if (subgroupInfo.accountCount >= 2) {
            // For subgroups with 2+ accounts: second-to-last column shows "Sum", last column shows value
            if (col === subgroupInfo.endCol - 1) {
              // Second-to-last column: show "Sum"
              cell.textContent = "Sum";
            } else if (col === subgroupInfo.endCol) {
              // Last column: show calculated sum
              const closingBalanceRow = tbody.querySelector("tr.closing-balance-row");
              if (closingBalanceRow) {
                let subgroupSum = 0;
                for (let i = subgroupInfo.startCol; i <= subgroupInfo.endCol; i++) {
                  const cellText = closingBalanceRow.children[i]?.textContent || "0";
                  const value = window.BalanceCalculator ? window.BalanceCalculator.parseNumber(cellText) : 0;
                  if (!isNaN(value)) {
                    subgroupSum += value;
                  }
                }
                cell.textContent = formatGermanNumber(subgroupSum);
                console.log(`Sum for "${subgroupInfo.subgroupName}": ${subgroupSum.toFixed(2)}`);
              }
            }
            // Other columns in this subgroup remain empty
          } else if (subgroupInfo.accountCount === 1) {
            // For single-account subgroups: show the value directly
            if (col === subgroupInfo.startCol) {
              const closingBalanceRow = tbody.querySelector("tr.closing-balance-row");
              if (closingBalanceRow) {
                const cellText = closingBalanceRow.children[col]?.textContent || "0";
                const value = window.BalanceCalculator ? window.BalanceCalculator.parseNumber(cellText) : 0;
                if (!isNaN(value)) {
                  cell.textContent = window.BalanceCalculator ? window.BalanceCalculator.formatNumber(value) : formatGermanNumber(value);
                  console.log(`Single account "${subgroupInfo.subgroupName}": ${value.toFixed(2)}`);
                }
              }
            }
          }
        }
        // Columns not in any subgroup remain empty
      }

      // Apply styling to match StudentGame
      cell.style.backgroundColor = "#f5f5f5";
      cell.style.borderTop = "2px solid #666";

      // Add borders at subgroup boundaries for Sum row
      if (subgroupBorderColumns && subgroupBorderColumns.includes(col)) {
        cell.style.borderRight = '1px solid #dbe5ea';
      }

      sumRow.appendChild(cell);
    }

    tbody.appendChild(sumRow);

    // Create Profit row
    const profitRow = document.createElement("tr");
    profitRow.classList.add("profit-row");

    // Use the same dynamic subgroup positions for profit calculations
    console.log(`=== DYNAMIC PROFIT CALCULATION ===`);
    console.log(`Using dynamic subgroup positions:`, dynamicSubgroupPositions);

    for (let col = 0; col < colCount; col++) {
      const cell = document.createElement("td");

      if (col === 0) {
        cell.textContent = rows.length + 3; // row index
      } else if (col === 1) {
        cell.classList.add('tx-desc');
        cell.textContent = "Profit";
      } else {

        // Calculate Revenues - Expenses profit in the last two columns of Expenses subgroup
        const expensesSubgroup = dynamicSubgroupPositions.find(sp => sp.subgroupName === "Expenses");

        if (expensesSubgroup && col >= expensesSubgroup.endCol - 1 && col <= expensesSubgroup.endCol) {
          const revenuesSubgroup = dynamicSubgroupPositions.find(sp => sp.subgroupName === "Revenues");
          const closingBalanceRow = tbody.querySelector("tr.closing-balance-row");

          if (revenuesSubgroup && closingBalanceRow) {
            // Clean number helper function
            const cleanNumber = (text) => {
              const val = window.BalanceCalculator ? window.BalanceCalculator.parseNumber(text) : 0;
              return isNaN(val) ? 0 : val;
            };

            // Calculate total revenues
            let totalRevenues = 0;
            for (let i = revenuesSubgroup.startCol; i <= revenuesSubgroup.endCol; i++) {
              const cellText = closingBalanceRow.children[i]?.textContent || "0";
              const value = cleanNumber(cellText);
              totalRevenues += value;
            }

            // Calculate total expenses
            let totalExpenses = 0;
            for (let i = expensesSubgroup.startCol; i <= expensesSubgroup.endCol; i++) {
              const cellText = closingBalanceRow.children[i]?.textContent || "0";
              const value = cleanNumber(cellText);
              totalExpenses += value;
            }

            const profit = totalRevenues - totalExpenses;

            if (col === expensesSubgroup.endCol - 1) {
              // Second-to-last column: show "Profit"
              cell.textContent = "Profit";
            } else if (col === expensesSubgroup.endCol) {
              // Last column: show calculated profit
              cell.textContent = formatGermanNumber(profit);
              cell.style.color = profit >= 0 ? "#009682" : "#d32f2f"; // Green for positive, red for negative
              console.log(`Revenues (${totalRevenues}) - Expenses (${totalExpenses}) = Profit (${profit})`);
            }
          }
        }

        // Calculate Offsets - CE Expenses profit in the last two columns of CE Expenses subgroup
        const ceExpensesSubgroup = dynamicSubgroupPositions.find(sp => sp.subgroupName === "CE Expenses");

        if (ceExpensesSubgroup && col >= ceExpensesSubgroup.endCol - 1 && col <= ceExpensesSubgroup.endCol) {
          const offsetsSubgroup = dynamicSubgroupPositions.find(sp => sp.subgroupName === "Offsets");
          const closingBalanceRow = tbody.querySelector("tr.closing-balance-row");

          if (offsetsSubgroup && closingBalanceRow) {
            // Clean number helper function
            const cleanNumber = (text) => {
              const val = window.BalanceCalculator ? window.BalanceCalculator.parseNumber(text) : 0;
              return isNaN(val) ? 0 : val;
            };

            // Calculate total offsets
            let totalOffsets = 0;
            for (let i = offsetsSubgroup.startCol; i <= offsetsSubgroup.endCol; i++) {
              const cellText = closingBalanceRow.children[i]?.textContent || "0";
              const value = cleanNumber(cellText);
              totalOffsets += value;
            }

            // Calculate total CE expenses
            let totalCeExpenses = 0;
            for (let i = ceExpensesSubgroup.startCol; i <= ceExpensesSubgroup.endCol; i++) {
              const cellText = closingBalanceRow.children[i]?.textContent || "0";
              const value = cleanNumber(cellText);
              totalCeExpenses += value;
            }

            const ceProfit = totalOffsets - totalCeExpenses;

            if (col === ceExpensesSubgroup.endCol - 1) {
              // Second-to-last column: show "Profit"
              cell.textContent = "Profit";
            } else if (col === ceExpensesSubgroup.endCol) {
              // Last column: show calculated profit
              cell.textContent = formatGermanNumber(ceProfit);
              cell.style.color = ceProfit >= 0 ? "#009682" : "#d32f2f"; // Green for positive, red for negative
              console.log(`Offsets (${totalOffsets}) - CE Expenses (${totalCeExpenses}) = CE Profit (${ceProfit})`);
            }
          }
        }

        // Calculate Equity difference (Closing Balance - Opening Balance) for Equity column in Liabilities subgroup
        const liabilitiesSubgroup = dynamicSubgroupPositions.find(sp => sp.subgroupName === "Liabilities");

        if (liabilitiesSubgroup) {
          // Find the Equity column by looking at the account header row in thead
          const table = tbody.closest('table');
          const accountHeaderRow = table.querySelector('thead tr:nth-child(3)'); // Third row in thead has account names
          let equityColumnIndex = -1;

          if (accountHeaderRow) {
            for (let i = liabilitiesSubgroup.startCol; i <= liabilitiesSubgroup.endCol; i++) {
              const cellText = accountHeaderRow.children[i]?.textContent || "";
              if (cellText.toLowerCase().includes("equity")) {
                equityColumnIndex = i;
                break;
              }
            }

            console.log(`Found Equity column at index: ${equityColumnIndex}`);

            // If this is the Equity column, calculate the difference
            if (col === equityColumnIndex) {
              const openingBalanceRow = tbody.querySelector("tr:first-child"); // Opening Balance row
              const closingBalanceRow = tbody.querySelector("tr.closing-balance-row");

              if (openingBalanceRow && closingBalanceRow) {
                // Clean number helper function - handle German format
                const cleanNumber = (text) => {
                  if (!text || !text.trim()) return 0;
                  const cleaned = text.replace(/[^\d,.\-]/g, '');
                  if (cleaned.includes(',') && cleaned.includes('.')) {
                    return parseFloat(cleaned.replace(/\./g, '').replace(',', '.')) || 0;
                  } else if (cleaned.includes(',')) {
                    return parseFloat(cleaned.replace(',', '.')) || 0;
                  } else {
                    return parseFloat(cleaned) || 0;
                  }
                };

                const openingBalance = cleanNumber(openingBalanceRow.children[equityColumnIndex]?.textContent || "0");
                const closingBalance = cleanNumber(closingBalanceRow.children[equityColumnIndex]?.textContent || "0");
                const equityDifference = closingBalance - openingBalance;

                cell.textContent = formatGermanNumber(equityDifference);
                cell.style.color = equityDifference >= 0 ? "#009682" : "#d32f2f"; // Green for positive, red for negative
                console.log(`Equity: Closing Balance (${closingBalance}) - Opening Balance (${openingBalance}) = Difference (${equityDifference})`);
              } else {
                // Default to 0 if no data is present
                cell.textContent = "0.00";
                cell.style.color = "#009682"; // Green for 0
                console.log("Equity: No data present, showing 0.00");
              }
            }
          }
        }
      }
      // No data in other cells - no functionality as requested

      // Apply styling to match StudentGame
      cell.style.backgroundColor = "rgba(0,150,130,0.10)";
      cell.style.borderTop = "1px solid #666";

      // Add borders at subgroup boundaries for Profit row
      // Check if this column index corresponds to a subgroup border
      if (subgroupBorderColumns && subgroupBorderColumns.includes(col)) {
        cell.style.borderRight = '1px solid #dbe5ea';
      }

      profitRow.appendChild(cell);
    }

    tbody.appendChild(profitRow);
  }
}

function normalizeProfileAvatarId(avatarId) {
  const parsed = parseInt(avatarId, 10);
  if (Number.isNaN(parsed)) return 1;
  return Math.min(25, Math.max(1, parsed));
}

function companyOwnerAvatarSrc(avatarId) {
  const safeId = normalizeProfileAvatarId(avatarId);
  return `./images/avatars/avatar-${String(safeId).padStart(2, '0')}.png?v=5`;
}

/* === CLASS: CompanyTable === */
class CompanyTable {
  constructor(
    container,
    companyName,
    structure = null,
    data = [],
    dbCompanyId = null,     // optional: DB-ID, falls mitgegeben
    companyMeta = {}
  ) {
    this.container = container;
    this.companyName = companyName;
    this.ownerAvatarId = normalizeProfileAvatarId(companyMeta?.ownerAvatarId ?? companyMeta?.owner_avatar_id ?? 1);
    this.ownerDisplayName = String(companyMeta?.ownerDisplayName ?? companyMeta?.owner_display_name ?? "Company owner").trim() || "Company owner";
    this.showOwnerAvatar = Boolean(companyMeta?.showOwnerAvatar);

    // DB-ID der Firma (falls bekannt, sonst null)
    const cid = parseInt(dbCompanyId, 10);
    this.companyId = Number.isNaN(cid) ? null : cid;

    // Deep copy of structure to avoid reference issues
    this.structure = JSON.parse(JSON.stringify(structure || defaultStructure));
    this.headers = this._flattenStructure();

    // Deep copy of data
    this.data = Array.isArray(data)
      ? data.map(row => (Array.isArray(row) ? [...row] : []))
      : [];

    // Initialize transactionScopes array (one entry per transaction)
    this.transactionScopes = [];
    for (let i = 0; i < this.data.length; i++) {
      this.transactionScopes.push({});
    }

    // --- SORT TRANSACTIONS BY DATE ON LOAD ---
    const combined = this.data.map((row, index) => ({
      row: row,
      scope: this.transactionScopes[index] || {}
    }));

    combined.sort((a, b) => {
      const aDesc = String(a.row[0] || "");
      const bDesc = String(b.row[0] || "");
      
      const aIsOpening = aDesc.toLowerCase().includes("opening balance");
      const bIsOpening = bDesc.toLowerCase().includes("opening balance");
      
      if (aIsOpening && !bIsOpening) return -1;
      if (!aIsOpening && bIsOpening) return 1;

      const aMatch = aDesc.match(/^\[(\d{4}-\d{2}-\d{2})\]/);
      const bMatch = bDesc.match(/^\[(\d{4}-\d{2}-\d{2})\]/);
      const aDate = aMatch ? aMatch[1] : "";
      const bDate = bMatch ? bMatch[1] : "";

      if (aDate < bDate) return -1;
      if (aDate > bDate) return 1;
      return 0;
    });

    this.data = combined.map(item => item.row);
    this.transactionScopes = combined.map(item => item.scope);
    // -----------------------------------------

    // interne Frontend-ID (nur fÃ¼r JS)
    this.id = crypto.randomUUID();

    // prÃ¼fen, ob Name doppelt ist
    const nameExists = window._companyTables.some(
      c => c.companyName.toLowerCase() === this.companyName.toLowerCase()
    );
    if (nameExists) {
      alert(`A company named "${this.companyName}" already exists.`);
      throw new Error(`Duplicate company: "${this.companyName}"`);
    }

    // in globale Liste eintragen
    window._companyTables.push(this);

    // Wrapper fÃ¼r Tabelle
    this.captionDiv = null;
    this.wrapper = document.createElement("div");
    this.wrapper.classList.add("table-scroll-wrapper");
    this.container.appendChild(this.wrapper);

    // AddAccount Popup
    const tpl = document.getElementById("addAccountTemplate");
    const fragAcc = tpl.content.cloneNode(true);
    const clone = fragAcc.querySelector(".addAccountDiv");
    document.body.appendChild(clone);

    this.popupDiv = clone;
    this.overlay = this.popupDiv.querySelector(".overlay");
    this.inputField = this.popupDiv.querySelector(".newAccountName");

    // Dropdown fÃ¼r Subgroup bei neuem Account
    this.groupSelect = document.createElement("select");
    this.groupSelect.className = "groupSelect";
    this.inputField.parentNode.insertBefore(
      this.groupSelect,
      this.inputField.nextSibling
    );

    this.confirmAccBtn = this.popupDiv.querySelector(".confirmAccBtn");
    this.cancelAccBtn = this.popupDiv.querySelector(".cancelAccBtn");


    // Transaction Popup
    const txTpl = document.getElementById('addTransactionTemplate');
    const frag = txTpl.content.cloneNode(true);
    const txClone = frag.querySelector(".addTransactionDiv");
    if (txClone) {
      txClone.dataset.companyId = String(this.companyId);
      txClone.id = `addTransactionDiv_${this.companyId}`;
      document.body.appendChild(txClone);
      this.txPopup = txClone;
    }
    this.linkedCompaniesContainer = this.txPopup.querySelector('.linkedCompaniesContainer');
    this.addLinkedCompanyBtn = this.txPopup.querySelector('.addLinkedCompanyBtn');
    this.linkedFields = this.txPopup.querySelector('.linkedFields');


    this.txDescInput = this.txPopup.querySelector('.transactionDesc');
    console.log("txDescInput at init:", this.txDescInput);
    this.txDateInput = this.txPopup.querySelector('.transactionDate');
    this.confirmTxBtn = this.txPopup.querySelector('.confirmTxBtn');
    this.cancelTxBtn = this.txPopup.querySelector('.cancelTxBtn');


    //new elements for unlinked and linked
    this.newTxAmount = this.txPopup.querySelector('.newTxAmount');
    this.newTxAccount = this.txPopup.querySelector('.newTxAccount');
    this.addTxEntryBtn =
      this.txPopup.querySelector('.AddTxEntryBtn') ||
      this.txPopup.querySelector('#addTxEntryBtn') ||
      this.txPopup.querySelector('.addTxEntryBtn');
    this.txEntryList = this.txPopup.querySelector('.accountValueInputs');
    this.txAccountSelect = this.txPopup.querySelector(".newTxAccount");
    this.addCarbon = this.txPopup.querySelector(".addCarbon");
    this.carbonFieldsContainer = this.txPopup.querySelector('.carbonFieldsContainer');
    // make sure that carbonFieldsContainer is initially hidden (using display:none from HTML)  



    this.txTypeRadios = this.txPopup.querySelectorAll('.txTypeRadio');
    this.unlinkedFields = this.txPopup.querySelector('.unlinkedFields');
    this.linkedFields = this.txPopup.querySelector('.linkedFields');

    this.linkedCompanySelect = this.txPopup.querySelector('.linkedCompanySelect');
    console.log("txPopup:", this.txPopup);
    console.log("linkedCompaniesContainer:", this.linkedCompaniesContainer);
    this.linkedAccountSelect = this.txPopup.querySelector('.linkedAccountSelect');
    this.linkedAmountInput = this.txPopup.querySelector('.linkedAmountInput');


    // Radio-Buttons for carbon unlinked
    this.carbonRadios = this.txPopup.querySelectorAll('.carbonToggleRadio');
    this.accountValueInputs = this.txPopup.querySelector('.accountValueInputs');

    //radio-buttons for carbon linked
    this.carbonRadiosLinked = this.txPopup.querySelectorAll('.carbonToggleRadioLinked');
    this.carbonFieldsContainerLinked = this.txPopup.querySelector('.carbonFieldsContainerLinked');


    //for dropdown of what category(after choosing where new account is placed)
    this.categorySelect = document.createElement('select');
    this.categorySelect.className = 'categorySelect';
    this.groupSelect.insertAdjacentElement('afterend', this.categorySelect);
    console.log("Category select inserted into popup?", this.categorySelect.parentElement);




    // Listener for carbon radio unlinked
    this.carbonRadios.forEach(radio =>
      radio.addEventListener('change', () => this._onCarbonToggle())
    );

    // listener for carbon radio linked
    this.carbonRadiosLinked.forEach(radio =>
      radio.addEventListener('change', this._onLinkedCarbonToggle.bind(this))
    );

    //listener for account input validation
    this.addTxEntryBtn.addEventListener('click', ()=>{
      validateFinancialAccountInput(this.newTxAccount);
    });

    console.log("Before render, form exists:", document.getElementById("companyForm"));

    this._render();

    console.log("After render, form exists:", document.getElementById("companyForm"));

    this._bindButtons();

    console.log("Created company:", companyName);
    console.log("All tracked companies now:", window._companyTables.map(c => c.companyName));
  }

  // Flatten the structure to get a list of all account headers
  _flattenStructure() {
    return this.structure.flatMap(g => g.subgroups.flatMap(sg => sg.accounts));
  }

  // Get the location of an account in the structure by index
  _getAccountLocation(index) {
    let count = 0;
    for (let gi = 0; gi < this.structure.length; gi++) {
      for (let si = 0; si < this.structure[gi].subgroups.length; si++) {
        for (let ai = 0; ai < this.structure[gi].subgroups[si].accounts.length; ai++) {
          if (count === index) return { g: gi, sg: si, acc: ai };
          count++;
        }
      }
    }
    return null;
  }

  // Render the company table and controls
  _render() {
    this.wrapper.innerHTML = '';

    // Clear previous captionDiv if it exists
    if (this.captionDiv) {
      this.captionDiv.remove();
    }

    // Array to track column positions where subgroup borders should be added
    this.subgroupBorderColumns = [];

    // Caption with buttons
    const captionDiv = document.createElement("div");
    this.captionDiv = captionDiv;
    captionDiv.className = "company-table-toolbar";

    const titleWrap = document.createElement("div");
    titleWrap.className = "company-table-title-wrap";

    // Company name/title
    const title = document.createElement('h5');
    title.textContent = this.companyName;
    title.className = "company-table-title";

    const renameCompanyBtn = document.createElement("button");
    renameCompanyBtn.type = "button";
    renameCompanyBtn.className = "company-rename-btn";
    renameCompanyBtn.innerHTML = '<span class="material-icons" aria-hidden="true">edit</span>';
    renameCompanyBtn.title = "Rename company";
    renameCompanyBtn.setAttribute("aria-label", `Rename ${this.companyName}`);
    renameCompanyBtn.onclick = () => this.renameCompany();

    if (this.showOwnerAvatar) {
      const ownerAvatar = document.createElement("img");
      ownerAvatar.className = "company-owner-avatar";
      ownerAvatar.src = companyOwnerAvatarSrc(this.ownerAvatarId);
      ownerAvatar.alt = "";
      ownerAvatar.title = `Owner: ${this.ownerDisplayName}`;
      ownerAvatar.setAttribute("aria-hidden", "true");
      titleWrap.appendChild(ownerAvatar);
    }

    titleWrap.appendChild(title);
    titleWrap.appendChild(renameCompanyBtn);


    // Button to add a new business transaction
    const btnTransaction = document.createElement("button");
    btnTransaction.textContent = "NEW BUSINESS TRANSACTION";
    btnTransaction.className = "company-table-action";
    btnTransaction.onclick = () => this.showTransactionPopup();

    // Button to add a new account
    const btnAccount = document.createElement("button");
    btnAccount.textContent = "NEW ACCOUNT";
    btnAccount.className = "company-table-action";
    btnAccount.onclick = () => this.showAddAccountPopup();

    captionDiv.appendChild(titleWrap);
    captionDiv.appendChild(btnTransaction);
    captionDiv.appendChild(btnAccount);

    // Removed local column controls to use global controls

    // Table rendering
    const table = document.createElement('table');
    table.classList.add('balance-table');

    // Create colgroup for column visibility
    const colgroup = document.createElement('colgroup');
    const colIdx = document.createElement('col');
    colIdx.className = 'student-col-index';
    colgroup.appendChild(colIdx);
    const colDesc = document.createElement('col');
    colDesc.className = 'student-col-desc';
    colgroup.appendChild(colDesc);
    this.headers.forEach(() => {
      const colAcc = document.createElement('col');
      colAcc.className = 'student-col-account';
      colgroup.appendChild(colAcc);
    });
    table.appendChild(colgroup);

    const thead = document.createElement('thead');
    const r1 = document.createElement('tr');
    const r2 = document.createElement('tr');
    const r3 = document.createElement('tr');

    // First header row (empty for description column)
    const r1th1 = document.createElement('th');
    r1th1.classList.add('sticky-index-head');
    r1.appendChild(r1th1);
    
    const r1th2 = document.createElement('th');
    r1th2.classList.add('tx-desc', 'sticky-desc-head', 'company-toolbar-head');
    r1th2.colSpan = 1;
    r1th2.rowSpan = 2;
    r1th2.appendChild(captionDiv);
    r1.appendChild(r1th2);

    const r2th1 = document.createElement('th');
    r2th1.classList.add('sticky-index-head');
    r2.appendChild(r2th1);

    //Adding line number column
    const lineNumHeader = document.createElement('th');
    lineNumHeader.textContent = "#";
    lineNumHeader.classList.add('sticky-index-head');
    r3.appendChild(lineNumHeader);

    //create transaction description element in table
    const thDesc = document.createElement('th');
    thDesc.classList.add('tx-desc');
    thDesc.innerHTML = `
        <div class="tx-desc-head-content">
          <span class="tx-desc-label">Transaction Description</span>
          <button type="button" class="tx-desc-column-toggle" aria-label="Hide transaction description column" aria-expanded="true" title="Hide transaction description column">Hide</button>
        </div>
    `;
    r3.appendChild(thDesc);

    // add column counter col to assist with the delBtn check
    let col = 0;

    // Render group and subgroup headers and account headers
    this.structure.forEach((g, gIndex) => {
      const gth = document.createElement('th');
      const groupAccountCount = g.subgroups.reduce((sum, sg) => sum + sg.accounts.length, 0);
      gth.colSpan = groupAccountCount;
      gth.textContent = g.group;
      
      if (g.group === 'Financial Balance Sheet') gth.classList.add('sheet-head', 'sheet-financial');
      else if (g.group === 'Finanical Profit and Loss Account') gth.classList.add('sheet-head', 'sheet-profit');
      else if (g.group === 'CO2 in tons') gth.classList.add('sheet-head', 'sheet-carbon');
      else if (g.group === 'CE Profit and Loss Account') gth.classList.add('sheet-head', 'sheet-ce-profit');
      else gth.classList.add('sheet-head');
      
      r1.appendChild(gth);

      g.subgroups.forEach((sg, sgIndex) => {
        const sth = document.createElement('th');
        sth.colSpan = sg.accounts.length;
        sth.textContent = sg.subgroup;
        
        if (sg.subgroup === 'Assets') sth.classList.add('sub-head', 'sub-assets');
        else if (sg.subgroup === 'Liabilities') sth.classList.add('sub-head', 'sub-liabilities');
        else if (sg.subgroup === 'Revenues') sth.classList.add('sub-head', 'sub-revenues');
        else if (sg.subgroup === 'Expenses') sth.classList.add('sub-head', 'sub-expenses');
        else if (sg.subgroup === 'CE in Assets') sth.classList.add('sub-head', 'sub-ce-assets');
        else if (sg.subgroup === 'CE in liabilities and equity') sth.classList.add('sub-head', 'sub-ce-liabilities');
        else if (sg.subgroup === 'Offsets') sth.classList.add('sub-head', 'sub-offsets');
        else if (sg.subgroup === 'CE Expenses') sth.classList.add('sub-head', 'sub-ce-expenses');
        else sth.classList.add('sub-head');
        
        r2.appendChild(sth);

        sg.accounts.forEach((account, accIndex) => {
          const th = document.createElement('th');
          th.classList.add('account-head');
          const wrapper = document.createElement('div');
          wrapper.className = 'account-head-content';

          const span = document.createElement('span');
          span.className = 'account-head-label';
          span.textContent = account;
          wrapper.appendChild(span);

          th.dataset.shortLabel = account;
          th.dataset.tooltip = getAccountTooltipLabel(account);

          // Add thick right border after the last account in each subgroup (except the very last)
          const isLastAccountInSubgroup = (accIndex === sg.accounts.length - 1);
          const isLastSubgroupOfLastGroup = (gIndex === this.structure.length - 1) &&
            (sgIndex === g.subgroups.length - 1);

          if (isLastAccountInSubgroup && !isLastSubgroupOfLastGroup && sg.subgroup !== "Pre-payments (Asset)") {
            th.style.borderRight = '1px solid #dbe5ea'; // +2 because col is 0-based and we have # and Description columns
            this.subgroupBorderColumns.push(col + 2);
          }

          const currentCol = col;

          const actions = document.createElement('div');
          actions.className = 'account-head-actions';

          const hideBtn = document.createElement('button');
          hideBtn.type = 'button';
          hideBtn.className = 'account-column-hide';
          hideBtn.dataset.accountIndex = String(col);
          hideBtn.setAttribute('aria-label', `Hide ${account} column`);
          hideBtn.title = `Hide ${account} column`;
          hideBtn.innerHTML = '<span class="material-icons" aria-hidden="true">visibility_off</span>';
          actions.appendChild(hideBtn);

          // check if column is empty before adding the delBtn
          const notEmpty = this.data.some(row =>
            row[col + 1] !== "" && row[col + 1] !== 0
          );
          if (!notEmpty) {
            const delBtn = document.createElement('button');
            delBtn.type = 'button';
            delBtn.className = "account-delete-btn";
            delBtn.title = "Delete account";
            delBtn.setAttribute('aria-label', `Delete ${account} account`);
            delBtn.innerHTML = '<span class="material-icons" aria-hidden="true">delete_outline</span>';
            delBtn.onclick = () => this.deleteAccount(currentCol);
            actions.appendChild(delBtn);
          }

          wrapper.appendChild(actions);
          th.appendChild(wrapper);
          th.dataset.columnControlsReady = '1';
          th.dataset.accountIndex = String(col);

          r3.appendChild(th);

          col++;
        });
      });
    });
    //add rows to table
    thead.appendChild(r1);
    thead.appendChild(r2);
    thead.appendChild(r3);

    //add header to table
    table.appendChild(thead);

    console.log(`Subgroup border columns for ${this.companyName}:`, this.subgroupBorderColumns);

    // Render table body with data rows
    const tbody = document.createElement('tbody');
    this.data.forEach((row, rowIndex) => {
      const tr = document.createElement('tr');
      //line number cell
      const lineTd = document.createElement('td');
      lineTd.textContent = (rowIndex + 1).toString();



      tr.appendChild(lineTd);

      //decription cell
      const descTd = document.createElement('td');
      descTd.classList.add('tx-desc');
      const txLabel = splitTransactionDescriptionDate(row[0]);
      const rowContent = document.createElement('div');
      rowContent.className = 'tx-row-content';

      const description = document.createElement('span');
      description.className = 'tx-row-description';
      description.textContent = txLabel.description || "";
      description.title = txLabel.description || "";
      rowContent.appendChild(description);

      if (txLabel.date) {
        const datePill = document.createElement("span");
        datePill.className = "tx-date-pill";
        datePill.textContent = txLabel.date;
        rowContent.appendChild(datePill);
      }


      // Add Opening Balance controls for buildyourworld.php.
      if (row[0] === "Opening Balance" && location.pathname.includes("buildyourworld.php")) {
        const plusBtn = document.createElement("button");
        plusBtn.type = "button";
        plusBtn.textContent = "\u2795";
        plusBtn.className = "opening-balance-plus btn-small";
        plusBtn.title = "Edit Opening Balance";
        plusBtn.setAttribute("aria-label", "Edit Opening Balance");
        plusBtn.style.marginLeft = "8px";
        plusBtn.style.padding = "2px 8px";
        plusBtn.style.border = "none";
        plusBtn.style.borderRadius = "5px";
        plusBtn.style.backgroundColor = "#d0f0d0";
        plusBtn.style.color = "#009682";
        plusBtn.style.cursor = "pointer";
        plusBtn.style.fontSize = "1em";
        plusBtn.onclick = () => showOpeningBalancePopup(this.headers, this);
        rowContent.appendChild(plusBtn);
      }

      if (row.some((v, cellIndex) => cellIndex > 0 && v !== "") && row[0] !== "Opening Balance") { //red cross only appears if one transaction was added, but not for Opening Balance
        const delBtn = document.createElement("button");
        delBtn.type = "button";
        delBtn.textContent = "\u00D7";
        delBtn.className = "transaction-delete-btn";
        delBtn.title = "Delete transaction";
        delBtn.setAttribute("aria-label", `Delete transaction ${txLabel.description || rowIndex + 1}`);
        delBtn.onclick = () => {
          const confirmDelete = confirm(`Are you sure you want to delete transaction: "${txLabel.description || rowIndex + 1}" ?`);
          if (!confirmDelete) return;

          const transactionIndex = this.data.indexOf(row);
          if (transactionIndex === -1) return;
          this.data.splice(transactionIndex, 1);
          if (Array.isArray(this.transactionScopes)) {
            this.transactionScopes.splice(transactionIndex, 1);
          }
          this._render();
        };
        rowContent.appendChild(delBtn);
      }
      descTd.appendChild(rowContent);
      tr.appendChild(descTd);

      // Track column position and add borders at subgroup boundaries
      for (let i = 0; i < this.headers.length; i++) {
        const td = document.createElement('td');
        const cellValue = row[i + 1];

        // Handle numeric values and string values appropriately
        if (cellValue !== undefined && cellValue !== null && cellValue !== "") {
          console.log("ðŸ” _render - Cell value:", cellValue, "Type:", typeof cellValue, "Row:", row[0]);
          if (typeof cellValue === 'number') {
            // Already a number, format it directly
            const formatted = formatGermanNumber(cellValue);
            console.log("ðŸ” _render - Number formatted:", cellValue, "â†’", formatted);
            td.textContent = formatted;
          } else {
            // String value, parse and format it
            const num = parseGermanNumber(cellValue);
            if (!isNaN(num)) {
              const formatted = formatGermanNumber(num);
              console.log("ðŸ”  _render - String parsed and formatted:", cellValue, "â†’", num, "â†’", formatted);
              td.textContent = formatted;
            } else {
              console.log("ðŸ”  _render - Non-numeric string:", cellValue);
              td.textContent = cellValue;
            }
          }
        } else {
          td.textContent = "";
        }

        // Add thick right border for cells that are the last in their subgroup
        // subgroupBorderColumns contains absolute column indices including # and Description
        // i + 2 because i is the data column index (0-based) + 2 for # and Description columns
        if (this.subgroupBorderColumns && this.subgroupBorderColumns.includes(i + 2)) {
          td.style.borderRight = '1px solid #dbe5ea';
        }


        tr.appendChild(td);
      }
      tbody.appendChild(tr);
    });

    table.appendChild(tbody);
    addClosingBalance(tbody);
    this.wrapper.appendChild(table);

    // Initialize Column Visibility
    // Global initBalanceTableVisibility handles this now.

  }

  async renameCompany() {
    if (this.isReadOnly) {
      alert("You cannot rename a read-only company.");
      return;
    }

    const oldName = this.companyName;
    const newName = prompt("New company name:", oldName);
    if (newName === null) return;

    const cleanName = newName.trim();
    if (!cleanName) {
      alert("Company name cannot be empty.");
      return;
    }

    if (cleanName.toLowerCase() === oldName.toLowerCase()) return;

    const duplicate = (window._companyTables || []).some(table =>
      table !== this && table.companyName.toLowerCase() === cleanName.toLowerCase()
    );
    if (duplicate) {
      alert(`A company named "${cleanName}" already exists.`);
      return;
    }

    if (this.companyId) {
      try {
        const res = await fetch("db.php", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            command: "renameCompany",
            companyId: this.companyId,
            companyName: cleanName,
            worldId: window.currentWorldId || null
          })
        });

        const result = await res.json();
        if (result.status !== "success") {
          alert(result.message || "Company could not be renamed.");
          return;
        }
      } catch (err) {
        console.error("[RenameCompany] Error:", err);
        alert("Company could not be renamed.");
        return;
      }
    }

    this.companyName = cleanName;
    this._render();

    if (typeof loadAndDisplayCompanyOverview === "function") {
      loadAndDisplayCompanyOverview();
    }
  }

  // Bind popup buttons for account and transaction popups
  _bindButtons() {

    this.confirmAccBtn.addEventListener('click', () => this.addAccount());
    this.cancelAccBtn.addEventListener('click', () => this.hideAddAccountPopup());
    this.overlay.addEventListener('click', () => this.hideAddAccountPopup());

    this.confirmTxBtn.addEventListener('click', () => {
      const selected = Array.from(this.txTypeRadios).find(r => r.checked)?.value;
      if (selected === "linked") {
        this.comitLinkedTransaction();
      } else {
        this.comitMultiEntryTransaction();
      }
    });

    if (this.addLinkedCompanyBtn) {
      this.addLinkedCompanyBtn.style.display = "inline-block";
      this.addLinkedCompanyBtn.addEventListener("click", async () => {
        await this._fetchWorldReceivers();
        this.addOtherCompanyEntry();
      });
    }
    this.cancelTxBtn.addEventListener('click', () => this.hideTransactionPopup());
    this.txPopup.querySelector('.overlay').addEventListener('click', () => this.hideTransactionPopup());

    const addBtnBind =
      this.txPopup.querySelector('.AddTxEntryBtn') ||
      this.txPopup.querySelector('#addTxEntryBtn') ||
      this.txPopup.querySelector('.addTxEntryBtn');
    if (addBtnBind) {
      const addBtnCloned = addBtnBind.cloneNode(true);
      addBtnBind.replaceWith(addBtnCloned);
      addBtnCloned.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        const amountInput = this.txPopup.querySelector('.newTxAmount');
        const accountSelect = this.txPopup.querySelector('.newTxAccount');
        console.log("Account Select:", accountSelect);
        const originalValue = amountInput ? amountInput.value : "";
        const accVal = accountSelect ? accountSelect.value : "";
        console.log("accVal", accVal);
        if (!originalValue || !accVal) {
          return;
        }
        this.addTxEntryToList(
          parseGermanNumber(originalValue),         // amount
          accVal,                                   // idx
          '',                                       // prefix (für Financial leer)
          null,                                     // realName
          originalValue                             // originalInput
        );
        amountInput.value = "";
        accountSelect.selectedIndex = 0;
        amountInput.focus();
      });
      this.addTxEntryBtn = addBtnCloned;
    }
    this.txTypeRadios = this.txPopup.querySelectorAll(".txTypeRadio");

    this.txTypeRadios.forEach(radio => {
      // sicherstellen, dass sie nicht deaktiviert sind
      radio.disabled = false;

      // bei Klick / Ã„nderung Modus umschalten
      radio.addEventListener("change", () => {
        this.toggleTransactionMode();
      });
    });

    // Standard: Unlinked aktiv
    const defaultRadio =
      Array.from(this.txTypeRadios).find(r => r.value === "unlinked")
      || this.txTypeRadios[0];

    if (defaultRadio) {
      defaultRadio.checked = true;
      this.toggleTransactionMode();
    }
  }


  //method for using radio button between linked and unlinked
  toggleTransactionMode() {
    const selected = Array.from(this.txTypeRadios).find(r => r.checked)?.value;
    const linked = this.txPopup.querySelector(".linkedFields");
    const unlinked = this.txPopup.querySelector(".unlinkedFields");
    const radios = this.txPopup.querySelectorAll(".txTypeRadio");



    if (selected === "linked") {
      linked.style.display = "block";
      unlinked.style.display = "none";
      this._renderLinkedReceivers();
    } else {
      unlinked.style.display = "block";
      linked.style.display = "none";
      this.populateNewTxAccountDropdown();
    }

  }

  //Method that changes what happens depending on whether carbon is toggled or not
  _onCarbonToggle() {
    const choice = this.txPopup.querySelector(
      'input[name="carbonToggle"]:checked'
    ).value;

    const scopeSelection = this.txPopup.querySelector('.scopeSelection');

    if (choice === 'carbon') {
      // build the carbon fields once
      if (this.carbonFieldsContainer && this.carbonFieldsContainer.children.length === 0) {
        this._buildCarbonFields();
      }
      if (this.carbonFieldsContainer) {
        // Remove hidden class first (has !important in CSS)
        this.carbonFieldsContainer.classList.remove('hidden');
        this.carbonFieldsContainer.style.display = 'flex';
      }
      // Show scope selection
      if (scopeSelection) {
        scopeSelection.style.display = 'block';
      }
    } else {
      if (this.carbonFieldsContainer) {
        this.carbonFieldsContainer.classList.add('hidden');
        this.carbonFieldsContainer.style.display = 'none';
      }
      // Hide scope selection
      if (scopeSelection) {
        scopeSelection.style.display = 'none';
      }
    }
  }

  //Method so that if carbon chosen, div tag for carbon shown, otherwise hidden
  _onLinkedCarbonToggle(evt) {
    const choice = evt.target.value; // "noCarbon" or "carbon"

    const scopeSelectionLinked = this.txPopup.querySelector('.scopeSelectionLinked');

    // main popup container
    if (choice === 'carbon') {
      // build the carbon fields once for main company
      if (this.carbonFieldsContainerLinked && this.carbonFieldsContainerLinked.children.length === 0) {
        this._buildCarbonFieldsLinked();
      }
      // Remove hidden class first (has !important in CSS)
      this.carbonFieldsContainerLinked.classList.remove('hidden');
      this.carbonFieldsContainerLinked.style.display = 'flex';
      // Show scope selection for linked
      if (scopeSelectionLinked) {
        scopeSelectionLinked.style.display = 'block';
      }
    } else {
      this.carbonFieldsContainerLinked.classList.add('hidden');
      this.carbonFieldsContainerLinked.style.display = 'none';
      // Hide scope selection for linked
      if (scopeSelectionLinked) {
        scopeSelectionLinked.style.display = 'none';
      }
    }

    // for every company-block
    this.linkedCompaniesContainer
      .querySelectorAll('.company-entry-block')
      .forEach(block => {
        if (choice === 'carbon') {
          // fill the container if still empty
          if (block._carbonContainer.children.length === 0) {
            this._buildCarbonFieldsForBlock(block);
          }
          // Remove hidden class first (has !important in CSS)
          block._carbonContainer.classList.remove('hidden');
          block._carbonContainer.style.display = 'flex';
        } else {
          block._carbonContainer.classList.add('hidden');
          block._carbonContainer.style.display = 'none';
        }
      });
  }


  // builds the carbon fields for the (main) company of the unlinked transaction
  // gets appended to the carbonFieldsContainer 
  _buildCarbonFields() {
    // Amount
    const amountInput = document.createElement('input');
    amountInput.type = 'text';
    amountInput.id = 'carbonAmount';
    amountInput.placeholder = 'Carbon Amount';
    amountInput.classList.add('transactionInput');
    this.carbonFieldsContainer.append(amountInput);

    // Select
    const select = document.createElement('input');
    select.id = 'carbonColumnSelect';
    select.placeholder = 'Carbon Account Name';
    select.setAttribute('list', 'carbonAccountList');
    select.classList.add('transactionInput', 'browser-default');
    this.carbonFieldsContainer.append(select);

    // Add-Button
    const btn = document.createElement('button');
    btn.textContent = '➕ add';
    btn.className = 'btn';

    btn.onclick = () => {
      const originalValue = amountInput.value; // Preserve original input
      const val = parseGermanNumber(originalValue);
      const idx =select.value;

      amountInput.value = null;
      if (!validateCarbonAccountInput(select)) {
        select.value = null;
        return;

      }
      select.value = null;

      if (isNaN(val) || val === 0) return;
      
      const rawName = idx;
      const carbonName = rawName.endsWith(" (CO2)") ? rawName : `${rawName} (CO2)`;
      console.log("Carbon Name:", carbonName + " Raw Name:" + rawName);
      this.addTxEntryToList(val, idx, '🌿', carbonName, originalValue);

      const last = this.txEntryList.lastElementChild;
      if (last) {
        last.dataset.name = carbonName;
        last.dataset.type = 'co2';
        // Capture scope value
        const scopeRadio = this.txPopup.querySelector('input[name="carbonScope"]:checked');
        if (scopeRadio) {
          last.dataset.scope = scopeRadio.value;
        }
        last.firstChild.textContent = `🌿 ${carbonName}: ${originalValue}`;
      }
    }
    this.carbonFieldsContainer.append(btn);


    this.populateCarbonDropdown(
      select,
      this.id  // DOM element of the company table
    );
  }

  // builds the carbon fields for the main company in linked transaction
  _buildCarbonFieldsLinked() {
    // Amount
    const amountInput = document.createElement('input');
    amountInput.type = 'text';
    amountInput.id = 'carbonAmountLinked';
    amountInput.placeholder = 'Carbon Amount';
    amountInput.classList.add('transactionInput');
    this.carbonFieldsContainerLinked.append(amountInput);

    // Select
    const select = document.createElement('input');
    select.id = 'carbonColumnSelectLinked';
    select.placeholder = 'Carbon Account Name';
    select.setAttribute('list', 'carbonAccountList');
    select.classList.add('transactionInput', 'browser-default');
     this.carbonFieldsContainerLinked.append(select);

    // Add-Button
    const btn = document.createElement('button');
    btn.textContent = '➕ add';
    btn.className = 'btn';

    btn.onclick = () => {
      const originalValue = amountInput.value;
      const val = parseGermanNumber(originalValue);
      const idx = select.value;

      amountInput.value = null;
      if (!validateCarbonAccountInput(select)) {
        select.value = null;
        return;
      }
      select.value = null;

      if (isNaN(val) || val === 0) return;
      const rawName = idx;
      const carbonName = rawName.endsWith(" (CO2)") ? rawName : `${rawName} (CO2)`;
      this.addTxEntryToList(val, idx, '\u{1F33F} ', carbonName, originalValue);

      const last = this.txEntryList.lastElementChild;
      if (last) {
        last.dataset.name = carbonName;
        last.dataset.type = 'co2';
        // Capture scope value for linked
        const scopeRadioLinked = this.txPopup.querySelector('input[name="carbonScopeLinked"]:checked');
        console.log('🔍 DEBUG: Capturing scope for SENDER carbon entry');
        console.log('  - scopeRadioLinked found:', !!scopeRadioLinked);
        console.log('  - scope value:', scopeRadioLinked ? scopeRadioLinked.value : 'N/A');
        if (scopeRadioLinked) {
          last.dataset.scope = scopeRadioLinked.value;
          console.log('  - Set dataset.scope =', last.dataset.scope);
        }
        last.firstChild.textContent = `\u{1F33F} ${carbonName}: ${originalValue}`;
      }
      amountInput.value = '';
      select.selectedIndex = 0;
    }
    this.carbonFieldsContainerLinked.append(btn);

    this.populateCarbonDropdown(
      select,
      this.id  // DOM element of the company table
    );
  }

  // builds the carbon fields for the companies of the linked transaction
  _buildCarbonFieldsForBlock(block) {
    const container = block._carbonContainer;

    // Amount
    const amountInput = document.createElement('input');
    amountInput.type = 'text';
    amountInput.placeholder = 'Carbon Amount';
    amountInput.classList.add('transactionInput');
    container.appendChild(amountInput);

    // Select
    const select = document.createElement('select');
    select.classList.add('transactionSelect', 'browser-default');
    container.appendChild(select);

    // Add-Button
    const btn = document.createElement('button');
    btn.textContent = '➕ add';
    btn.className = 'btn-small';
    btn.onclick = () => {
      const originalValue = amountInput.value;
      const val = parseGermanNumber(originalValue);
      const idx = parseInt(select.value, 10);
      if (isNaN(val) || idx < 0) return;

      //Add carbon to list
      let rawName = block._company.headers[idx];
      let carbonName = rawName.endsWith(" (CO2)") ? rawName : `${rawName} (CO2)`; //Make sure list element is added as a carbon element (to differentiate in case column names are the same in financial and carbon tables)
      const entry = document.createElement('div');
      entry.dataset.amount = val;
      entry.dataset.originalInput = originalValue;
      entry.dataset.idx = idx;
      entry.dataset.type = 'co2';
      // Capture scope value for linked
      const scopeRadioLinked = this.txPopup.querySelector('input[name="carbonScopeLinked"]:checked');
      console.log('🔍 DEBUG: Capturing scope for OTHER COMPANY carbon entry');
      console.log('  - Company:', block._company.name);
      console.log('  - scopeRadioLinked found:', !!scopeRadioLinked);
      console.log('  - scope value:', scopeRadioLinked ? scopeRadioLinked.value : 'N/A');
      if (scopeRadioLinked) {
        entry.dataset.scope = scopeRadioLinked.value;
        console.log('  - Set dataset.scope =', entry.dataset.scope);
      }
      entry.textContent = `\u{1F33F} ${block._company.headers[idx]}: ${originalValue}`;
      entry.dataset.name = carbonName;

      const del = document.createElement('button');
      del.textContent = '\u274C';
      del.className = 'btn-small';
      del.onclick = () => entry.remove();

      entry.appendChild(del);
      block._entryList.appendChild(entry);
      amountInput.value = ''; //set inputs back to zero when closing popup
      select.selectedIndex = 0;
    };
    container.appendChild(btn);

    // populate the dropdown (for given company)
    this.populateCarbonDropdown(select, block._company);
  }


  // function now recieves the values for the amount and idx through the call
  addTxEntryToList(amount, idx, prefix = '', realName = null, originalInput = null) {
    console.log("addTxEntryToList called with:", { amount, idx, prefix, realName, originalInput });

    // Resolve idx if it's not a number (i.e., it's an account name), just for financial accounts at the moment (surly will be improved later :)
    if (isNaN(parseInt(idx, 10))) {
      
      const preserveIdx = idx; // preserve original idx value (account name, hopefully)
      const financialAcc = this.structure
      .slice(0, 4)              //get first 2 groups (financial tables)  
      .flatMap(g => g.subgroups.flatMap(sg => sg.accounts)); //there go through each subgroup

    // get the index of the first carbon-column by taking the length of the financial array
      const financialCount = this.structure
      .slice(0, 2)
      .flatMap(g => g.subgroups.flatMap(sg => sg.accounts))
      .length;

      idx=this.headers.findIndex(
        (h) => h === preserveIdx //&& i < financialCount
      );
      console.log("Resolved idx for account name", preserveIdx, "to", idx);
    }

    if (isNaN(amount) || amount === 0 || isNaN(idx)||idx === -1) {
      alert("Please enter valid values");
      return;
    }

    this.newTxAccount.value = null;

    const rawName = this.headers[idx];
    const name = realName || rawName;
    const displayValue = originalInput || formatGermanNumber(amount);
    const entry = document.createElement("div");
    entry.textContent = `${prefix}${name}: ${displayValue}`;

    // fill the dataset once from the parameters
    entry.dataset.idx = idx;
    entry.dataset.amount = amount;
    entry.dataset.originalInput = originalInput || ''; // Store original input format

    entry.dataset.name = name;

    const removeBtn = document.createElement("button");
    removeBtn.textContent = "\u274C";
    removeBtn.className = "btn-small";
    removeBtn.onclick = () => entry.remove();
    entry.appendChild(removeBtn);

    this.txEntryList.appendChild(entry);
  }

  //For unlinked transactions: Method for entering multiple values into table
  comitMultiEntryTransaction() {
    //1. validate user input
    const desc = this.txDescInput?.value?.trim();
    if (!desc || /^\d+(\.\d+)?$/.test(desc)) {
      alert("please enter a transaction description (only numbers are not allowed)");
      return;
    }

    const txDate = this.txDateInput?.value?.trim();
    if (!txDate) {
      alert("Please enter a date for this transaction.");
      this.txDateInput?.focus();
      return;
    }

    //2. error checking in case a carbon toggle is not selected
    const carbonChoice = Array.from(this.carbonRadios).find(r => r.checked)?.value;
    if (!carbonChoice) {
      alert("Please choose whether Carbon is involved or not before confirming.");
      return;
    }

    //3. handle option carbon entry
    const cAmtEl = this.txPopup.querySelector('#carbonAmount');
    const cSelEl = this.txPopup.querySelector('#carbonColumnSelect');
    if (cAmtEl && cSelEl) {
      const originalCarbonValue = cAmtEl.value;
      const cAmt = parseGermanNumber(originalCarbonValue);
      const cIdx = cSelEl.value;

      //if carbon entry is present, add to entry list
      if (!isNaN(cAmt) && cAmt !== 0) {
        // make an entry like the function addCarbonEntryToList():
        const rawName = cIdx;
        const carbonName = rawName.endsWith(" (CO2)") ? rawName : `${rawName} (CO2)`;

        this.addTxEntryToList(cAmt, cIdx, '🌿 ', carbonName, originalCarbonValue);

        const last = this.txEntryList.lastElementChild;
        if (last) {
          last.dataset.name = carbonName;
          last.dataset.type = 'co2';
          // Capture scope value
          const scopeRadio = this.txPopup.querySelector('input[name="carbonScope"]:checked');
          if (scopeRadio) {
            last.dataset.scope = scopeRadio.value;
          }
        }

        // Reset carbon fields
        cAmtEl.value = '';
        cSelEl.selectedIndex = 0;
      }
    }

    //4. Handle pending financial entry (non-carbon)
    const originalFinancialValue = this.newTxAmount.value;
    const pendingAmount = parseGermanNumber(originalFinancialValue);
    const pendingIdxString = this.newTxAccount.value;
    const pendingIdx = isNaN(parseInt(pendingIdxString, 10)) 
        ? this.headers.findIndex(h => h === pendingIdxString) 
        : parseInt(pendingIdxString, 10);

    if (!isNaN(pendingAmount) && pendingAmount !== 0 && !isNaN(pendingIdx)) {
      const accName = this.headers[pendingIdx];
      const entry = document.createElement("div");
      entry.dataset.idx = pendingIdx;
      entry.dataset.amount = pendingAmount;
      entry.dataset.originalInput = originalFinancialValue;
      entry.textContent = `${accName}: ${formatGermanNumber(pendingAmount)}`;

      const removeBtn = document.createElement("button");
      removeBtn.textContent = "\u274C";
      removeBtn.className = "btn-small";
      removeBtn.onclick = () => entry.remove();
      entry.appendChild(removeBtn);

      this.txEntryList.appendChild(entry);

      //reset of input fields
      this.newTxAmount.value = "";
      this.newTxAccount.selectedIndex = 0;
    }

    //5. Validate that at least one entry exists
    const entries = Array.from(this.txEntryList.children);
    if (entries.length < 1) {
      alert("please add at least one account entry.");
      return;
    }

    //6. Build the row of the transaction to be added to the table
    const newRow = Array(this.headers.length + 1).fill("");
    newRow[0] = formatTransactionDescriptionWithDate(desc, txDate);



    //8. Categorising entries into financial or carbon
    //Build a map of account names to accounts (for error checking of balance)
    const transaction = {};


    entries.forEach(e => {
      const idx = parseInt(e.dataset.idx, 10);
      const amount = parseFloat(e.dataset.amount);
      let accName;
      if (e.dataset.name) {
        accName = e.dataset.name;
      } else {
        accName = this.headers[idx];
      }
      const key = `${accName}_${idx}`;
      console.log(`ðŸ” Building transaction: idx=${idx}, accName=${accName}, amount=${amount}`);
      if (!isNaN(idx) && !isNaN(amount)) {
        // Store the raw numeric value, let _render() handle formatting
        newRow[idx + 1] = amount;
        transaction[key] = amount; //key to prevent overwriting when 2 columns are 
      } else {
        console.warn(`âš ï¸ Skipped entry due to invalid idx or accName. idx=${idx}, accName=${accName}`);
      }
    });
    console.log("ðŸ§¾ All collected entries:");
    entries.forEach(e => {
      console.log("â€¢ idx:", e.dataset.idx, "amount:", e.dataset.amount);
    });

    console.log("âœ… Built transaction object:", transaction);

    //Group by Category
    const financialChanges = {};
    const carbonChanges = {};

    //grouping data to match with financial rules
    for (let [acc, amount] of Object.entries(transaction)) {

      const cleanAcc = acc.replace(/_\d+$/, "");
      const catC = carbonAccountCategory[cleanAcc];

      console.log("ðŸ” Account:", acc, "â†’ Category F:", accountCategory[cleanAcc], "| Category C:", catC);
      console.log(`ðŸ” Processing account: '${acc}'`);

      if (isNaN(amount)) {
        console.warn(`âš ï¸ Amount for ${cleanAcc} is NaN, skipping`);
        return;
      }

      if (addCarbonChange(carbonChanges, cleanAcc, amount)) {
        console.log(`âœ… Updated carbonChanges:`, carbonChanges);

      } else if (addFinancialChange(financialChanges, cleanAcc, amount, this.structure)) {
        console.log(`âœ… Updated financialChanges:`, financialChanges);
      } else {
        console.warn(`âš ï¸ No category found for account: ${cleanAcc}`);
      }
    };
    console.log("ðŸ“Š Grouped Financial Changes:", financialChanges);

    //9. Validate financial pattern and balance
    const {
      map: financialPattern,
      netTotals: financialTotals,
      isBalanced: { financial: isFinBalanced }
    } = getSignMap(financialChanges, accountCategory, this.structure);

    console.log("ðŸ§ª Actual financialPattern:", financialPattern);
    console.log("âœ… Allowed Patterns:", allowedPatternsFinancial);

    const isValidFinancial = patternMatches(financialPattern, allowedPatternsFinancial, financialTotals);

    console.log("ðŸ§ª patternMatches returned:", isValidFinancial);
    console.log("âœ… isBalanced.financial:", isFinBalanced);
    if (!isValidFinancial || !isFinBalanced) {
      alert("Financial transaction is not balanced. For an interest payment, enter for example: Interest 100 and Cash -100. Do not add Equity manually.");
      return
    }


    console.log("ðŸ§ª Financial Pattern:", JSON.stringify(financialPattern));
    console.log("âœ… Allowed Financial:", JSON.stringify(allowedPatternsFinancial));
    console.log("âœ… Allowed Carbon:", JSON.stringify(allowedPatternsCarbon));


    //10. Validate carbon pattern (if applicable)
    let isValidCarbon = true; //default is to accept if carbon is not selected
    const carbonSelected = Array.from(this.carbonRadios).find(r => r.checked)?.value; //check what radio button is selected
    if (!isValidFinancial) {
      alert("Transaction does not match a valid financial pattern. please check your entries");
      return;
    }


    if (carbonSelected === "carbon") {
      const {
        map: carbonPattern,
        netTotals: carbonTotals,
        isBalanced: { carbon: isCarbonBalanced }
      } = getSignMap(carbonChanges, carbonAccountCategory, this.structure);
      const isValidCarbon = patternMatches(carbonPattern, allowedPatternsCarbon, carbonTotals);
      const hasCarbonEntries = Object.keys(carbonPattern).length > 0;
      const isInternalCarbonTransfer = Object.keys(carbonChanges).length > 0
        && Object.values(carbonChanges).every(value => Math.abs(value || 0) < 1e-6);

      console.log("ðŸ§ª Carbon Pattern:", JSON.stringify(carbonPattern));
      console.log("ðŸ“¦ Carbon Changes:", JSON.stringify(carbonChanges));
      console.log("âœ… Allowed Carbon:", JSON.stringify(allowedPatternsCarbon));

      if ((!hasCarbonEntries && !isInternalCarbonTransfer) || (!isValidCarbon && !isInternalCarbonTransfer) || !isCarbonBalanced) {
        alert("Carbon transaction is not balanced. Asset carbon must equal carbon liabilities and carbon equity. Example: MAT (CO2) 100 and ETI (CO2) 100, or FG (CO2) -100 and CEGS (CO2) 100.");
        return;
      }

    }


    //11. Comit new transaction
    this.data.push(newRow);

    // Store scope information for CO2 entries
    if (!this.transactionScopes) {
      this.transactionScopes = [];
    }

    // VERSION CHECK - 2026-01-11-v2
    console.log("🚨 SCOPE DEBUG VERSION 2 LOADED 🚨");

    const scopeInfo = {};
    console.log("🔍 DEBUG: Checking entries for scope data...");
    entries.forEach(e => {
      console.log("  Entry:", e.textContent, "| idx:", e.dataset.idx, "| scope:", e.dataset.scope, "| type:", e.dataset.type);
      if (e.dataset.scope) {
        const idx = parseInt(e.dataset.idx, 10);
        // Store scope with data column index (idx+1 because column 0 is description)
        const dataColIndex = idx + 1;
        scopeInfo[dataColIndex] = parseInt(e.dataset.scope);
        console.log("    ✅ Added to scopeInfo: header idx", idx, "-> data column", dataColIndex, "= scope", parseInt(e.dataset.scope));
      }
    });
    console.log("🎯 Final scopeInfo:", scopeInfo);

    this.transactionScopes.push(scopeInfo);

    // --- SORT TRANSACTIONS BY DATE ---
    // Combine data and scopes to sort them together
    const combined = this.data.map((row, index) => ({
      row: row,
      scope: this.transactionScopes[index] || {}
    }));

    combined.sort((a, b) => {
      const aDesc = String(a.row[0] || "");
      const bDesc = String(b.row[0] || "");
      
      const aIsOpening = aDesc.toLowerCase().includes("opening balance");
      const bIsOpening = bDesc.toLowerCase().includes("opening balance");
      
      // Opening Balance always first
      if (aIsOpening && !bIsOpening) return -1;
      if (!aIsOpening && bIsOpening) return 1;

      // Extract date: looking for [YYYY-MM-DD]
      const aMatch = aDesc.match(/^\[(\d{4}-\d{2}-\d{2})\]/);
      const bMatch = bDesc.match(/^\[(\d{4}-\d{2}-\d{2})\]/);
      const aDate = aMatch ? aMatch[1] : "";
      const bDate = bMatch ? bMatch[1] : "";

      if (aDate < bDate) return -1;
      if (aDate > bDate) return 1;
      return 0;
    });

    // Unpack back into the class properties
    this.data = combined.map(item => item.row);
    this.transactionScopes = combined.map(item => item.scope);
    // ---------------------------------

    this._render();
    this.hideTransactionPopup();
  }

  // Populate the group select dropdown for new accounts
  _populateGroupSelect() {
    if (!this.groupSelect) return;
    this.groupSelect.innerHTML = '';
    this.structure.forEach((g, gi) => {
      g.subgroups.forEach((sg, si) => {
        const opt = document.createElement('option');
        opt.value = `${gi}-${si}`;
        opt.textContent = `${g.group} / ${sg.subgroup}`;
        this.groupSelect.appendChild(opt);
      });
    });
  }

  // populate dropdown of 8 categories (for error checking of balance)
  _populateCategorySelect() {
    if (!this.categorySelect) return;
    this.categorySelect.innerHTML = '';

    const placeholder = document.createElement('option');
    placeholder.disabled = true;
    placeholder.selected = true;
    placeholder.textContent = '-- choose category (for balance calculation)--';
    placeholder.value = "";
    this.categorySelect.appendChild(placeholder);

    categories.forEach(cat => {
      const opt = document.createElement('option');
      opt.value = cat;
      opt.textContent = cat;
      this.categorySelect.appendChild(opt);
    });
  }

  // Show popup for adding a new account
  showAddAccountPopup() {
    this.popupDiv.style.display = "block";
    this.inputField.value = "";
    this.inputField.focus();
    this._populateGroupSelect();
    this._populateCategorySelect();
    if (!this.popupDiv.querySelector('.categorySelect')) {
      this.categorySelect = document.createElement('select');
      this.categorySelect.className = 'categorySelect';
      this.inputField.parentNode.insertBefore(this.categorySelect, this.groupSelect.nextSibling);
    }

    // Always show the dropdown
    if (this.groupSelect) this.groupSelect.style.display = "inline-block";
    if (this.categorySelect) this.categorySelect.style.display = "inline-block";

  }

  // Hide popup for adding a new account
  hideAddAccountPopup() {
    this.popupDiv.style.display = "none";
    this.inputField.value = "";
    if (this.groupSelect) this.groupSelect.style.display = "none";
  }

  // Add a new account to the selected group/subgroup
  addAccount() {
    //get trimmed account name input
    const name = this.inputField.value.trim();

    //get selected group and category
    const selection = this.groupSelect?.value;
    const category = this.categorySelect?.value; //for balance

    console.log("Selected category value:", category);

    //make sure internal category map is initialised
    this.accountCategory = this.accountCategory || {};

    //temporarily assign category by name (will be finalised later)
    this.accountCategory[name] = category;

    //error checking - presence check (all fields need to have something written in them)
    if (!name || !selection || !category) {
      alert("Please make sure you have account name, selected a group and a category");
      this.inputField.focus();
      return;
    }

    //store inputted category in correct global map
    let finalName = name;
    const isCarbon = category.startsWith("Carbon"); //append "CO2" if its a carbon category and it doesn't exist yet
    if (isCarbon && !name.endsWith(" (CO2)")) {
      finalName = `${name} (CO2)`;
    }

    //store account under correct global category map
    if (isCarbon) {
      carbonAccountCategory[finalName] = category;
    } else {
      accountCategory[finalName] = category;
    }

    //Structural integration 
    const [gi, si] = selection.split("-").map(Number); //extract group/subgroup indices

    //Add account to selected group structure
    this.structure[gi].subgroups[si].accounts.push(finalName);

    //handling for special non-categorised groups
    const groupNumber = parseInt(selection.split("-")[0], 10);
    if (groupNumber === 1 || groupNumber === 3) {
      delete accountCategory[finalName];
      delete carbonAccountCategory[finalName];
    }

    //Updating the table
    this.headers = this._flattenStructure(); //rebuild header list
    const newIndex = this.headers.indexOf(finalName);  //get the index of the new column in the array 

    //insert an empty tring in every row of at new index
    this.data.forEach(row => {
      row.splice(newIndex + 1, 0, "");            // add a new empty("") field at the index without deleting anything (0)     
    });

    //update UI
    this.wrapper.dataset.hasCustomAccount = "true";
    this._render(); //re-render table
    this.hideAddAccountPopup();  //Hide "add account" pop-up
  }

  // Show popup for adding a new business transaction
  async showTransactionPopup() { //resets the pop up when button is clicked again
    console.log("[popup]", this.txPopup?.id, this.txPopup?.dataset);
    const linkedContainer = this.txPopup ? this.txPopup.querySelector(".linkedCompaniesContainer") : null;
    this.linkedCompaniesContainer = linkedContainer;
    if (!linkedContainer) {
      console.error("[linkedReceiver] .linkedCompaniesContainer not found in txPopup", this.txPopup);
      return;
    }
    await this._fetchWorldReceivers();

    // reset the carbon fields of the linked transactions
    this.carbonRadiosLinked.forEach(r => {
      r.checked = false;
    });
    this.carbonFieldsContainerLinked.classList.add('hidden');
    this.carbonFieldsContainerLinked.innerHTML = '';

    // reset the carbon fields for the unlinked transaction
    this.carbonRadios.forEach(r => r.checked = false);
    this.carbonFieldsContainer.classList.add('hidden');
    this.carbonFieldsContainer.innerHTML = '';

    this.txPopup.style.display = 'block';
    // Automation Logic: Use next imported description if available
    if (window._importedDescriptions && window._importedDescriptions.length > 0) {
      if (window._nextDescriptionIndex < window._importedDescriptions.length) {
        this.txDescInput.value = window._importedDescriptions[window._nextDescriptionIndex];
        window._nextDescriptionIndex++;
      } else {
        this.txDescInput.value = "";
      }
    } else {
      this.txDescInput.value = "";
    }
    if (this.txDateInput) this.txDateInput.value = "";
    this.newTxAmount.value = "";
    this.txAccountSelect.selectedIndex = 0;
    //this.txAccountValueInputs.innerHTML = ""; 
    this.txEntryList.innerHTML = "";

    //this.txTypeRadios.forEach(r => r.checked = false); 
    const unlinkedRadio = this.txPopup.querySelector('input.txTypeRadio[value="unlinked"]');
    if (unlinkedRadio) unlinkedRadio.checked = true;
    this.unlinkedFields.style.display = "block";
    this.linkedFields.style.display = "none";
    this.txTypeRadios.forEach(r => r.parentElement.style.display = "inline-block");

    this.unlinkedFields.style.display = "none";
    this.linkedFields.style.display = "none";

    await this.loadInvoiceReceiversForCurrentWorld();
    this.txDescInput.focus();

    this.txTypeRadios.forEach(radio => {
      radio.addEventListener('change', () => this.toggleTransactionMode());
    })

    console.log("[txPopup] base amount input:", !!this.txPopup.querySelector('input[type="number"], input.txAmount, .newTxAmount'));
    console.log("[txPopup] account select:", !!this.txPopup.querySelector('select'));
    console.log("[txPopup] add entry btn:", !!this.txPopup.querySelector('.AddTxEntryBtn, #addTxEntryBtn'));

    this.toggleTransactionMode();

  }

  // Empfaenger-Liste fuer Linked Invoices aus der aktuellen Welt laden
  async loadInvoiceReceiversForCurrentWorld() {
    await this._fetchWorldReceivers();
    const popup = this.txPopup;
    if (!popup) return;

    const container =
      popup.querySelector(".linkedCompaniesContainer") ||
      popup.querySelector(".linked-companies-container") ||
      popup.querySelector(".linkedCompanies") ||
      popup.querySelector(".linkedFields");
    if (!container) {
      console.warn("[linkedReceiver] container missing");
      return;
    }

    let select = container.querySelector("#linkedReceiverSelect");
    if (!select) {
      select = document.createElement("select");
      select.id = "linkedReceiverSelect";
      select.className = "browser-default";
      container.appendChild(select);
    }

    select.innerHTML = "";
    const placeholder = document.createElement("option");
    placeholder.value = "";
    placeholder.disabled = true;
    placeholder.selected = true;
    placeholder.textContent = "Select a company";
    select.appendChild(placeholder);

    const receivers = this._cachedReceivers || [];
    if (!receivers.length) {
      select.disabled = true;
      return;
    }

    receivers.forEach(c => {
      const opt = document.createElement("option");
      opt.value = c.id;
      opt.textContent = c.name;
      select.appendChild(opt);
    });

    select.disabled = false;
    console.log('[receivers]', receivers.length, receivers.map(c => ({ id: c.id, name: c.name })));
  }

  async _fetchWorldReceivers() {
    const worldId = Number(window.currentWorldId || 0);
    if (!worldId) {
      this._cachedReceivers = [];
      return [];
    }
    const ownId =
      this.companyId ??
      (this.txPopup && this.txPopup.dataset ? parseInt(this.txPopup.dataset.companyId || "0", 10) : null);
    try {
      const res = await fetch('db.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          command: 'getCompaniesForWorldId',
          worldId
        })
      }).then(r => r.json());

      if (res.status !== 'success') {
        this._cachedReceivers = [];
        return [];
      }

      const companies = (res.companies || []).filter(c => Number(c.id) !== Number(ownId));
      this._cachedReceivers = companies;
      return companies;
    } catch (e) {
      console.error('[linkedReceiver] error', e);
      this._cachedReceivers = [];
      return [];
    }
  }

  _fillReceiverSelect(selectEl, receivers) {
    if (!selectEl) return;
    selectEl.innerHTML = "";
    const placeholder = document.createElement("option");
    placeholder.value = "";
    placeholder.disabled = true;
    placeholder.selected = true;
    placeholder.textContent = "Select a company";
    selectEl.appendChild(placeholder);

    if (!Array.isArray(receivers) || receivers.length === 0) {
      selectEl.disabled = true;
      return;
    }
    selectEl.disabled = false;
    receivers.forEach(c => {
      const opt = document.createElement("option");
      opt.value = c.id;
      opt.textContent = c.name;
      selectEl.appendChild(opt);
    });
    selectEl.disabled = false;
  }

  ensureLinkedReceiverRow(rowEl) {
    if (!rowEl) return null;
    const popup = this.txPopup;
    if (!popup) return null;
    let select = popup.querySelector("#linkedReceiverSelect");
    if (!select) {
      const label = document.createElement("label");
      label.textContent = "Receiver company";
      select = document.createElement("select");
      select.id = "linkedReceiverSelect";
      select.className = "browser-default linkedReceiverSelect";
      select.style.minWidth = "220px";
      rowEl.appendChild(label);
      rowEl.appendChild(select);
    } else if (select.parentElement !== rowEl) {
      rowEl.appendChild(select);
    }
    this._fillReceiverSelect(select, this._cachedReceivers || []);
    return select;
  }

  async _renderLinkedReceivers() {
    const popup = this.txPopup;
    if (!popup) return;
    const container = popup.querySelector(".linkedCompaniesContainer") ||
      popup.querySelector(".linked-companies-container") ||
      popup.querySelector(".linkedCompanies") ||
      popup.querySelector(".linkedFields");
    if (!container) {
      console.warn("[linkedReceiver] container missing for render");
      return;
    }
    const existingSelect = container.querySelector("#linkedReceiverSelect");
    container.innerHTML = "";
    if (existingSelect) container.appendChild(existingSelect);
    this.linkedCompaniesContainer = container;
    this.ensureLinkedReceiverUI();
    await this.loadInvoiceReceiversForCurrentWorld();
  }

  ensureLinkedReceiverUI() {
    const popup = this.txPopup;
    if (!popup) return;
    const container =
      popup.querySelector(".linkedCompaniesContainer") ||
      popup.querySelector(".linked-companies-container") ||
      popup.querySelector(".linkedCompanies") ||
      popup.querySelector(".linkedFields");
    if (!container) {
      console.error("[linkedReceiver] container missing in popup");
      return;
    }
    let select = container.querySelector("#linkedReceiverSelect");
    if (!select) {
      const label = document.createElement("label");
      label.textContent = "Receiver company";
      select = document.createElement("select");
      select.id = "linkedReceiverSelect";
      select.className = "browser-default linkedReceiverSelect";
      select.style.minWidth = "220px";
      container.appendChild(label);
      container.appendChild(select);
    }
    this._fillReceiverSelect(select, this._cachedReceivers || []);
  }


  renderCompanyEntry(company, container) {
    //Block container setup
    const block = document.createElement("div");
    block.className = "company-entry-block";
    block.style.display = "flex";
    block.style.flexDirection = "column";
    block.style.gap = "0.5rem";

    // Receiver select for this block
    const receiverRow = document.createElement("div");
    receiverRow.className = "linked-receiver-row";
    block.appendChild(receiverRow);
    this.ensureLinkedReceiverRow(receiverRow);


    //Entry list for added items
    const entryList = document.createElement("div");
    entryList.className = "entry-list";
    entryList.style.display = "flex";
    entryList.style.flexDirection = "column";
    entryList.style.gap = "0.3rem";
    entryList.style.marginTop = "0.5rem";

    //Title (Company Name)
    const title = document.createElement("h6");
    title.textContent = company.companyName;

    //Input row: Amount + Dropdown + Add Button
    const inputRow = document.createElement("div");
    inputRow.style.display = "flex";
    inputRow.style.gap = ".5rem";

    //Amount Input
    const amount = document.createElement("input");
    amount.type = "text";
    amount.placeholder = "Amount";
    amount.style.flex = "1";

    //Dropdown for financial accounts
    const accountDropdown = document.createElement("select");
    accountDropdown.className = "browser-default";
    accountDropdown.style.flex = "2";

    //add Placeholder for financial dropdown
    const placeholder = document.createElement("option");
    placeholder.disabled = true;
    placeholder.selected = true;
    placeholder.value = "";
    placeholder.textContent = "-- choose financial account --";
    accountDropdown.appendChild(placeholder);

    //get financial headers
    const financialCount = company.structure
      .slice(0, 2) //only financial groups
      .flatMap(g => g.subgroups.flatMap(sg => sg.accounts)).length;

    //populate dropdown with company's financial account headers
    company.headers.forEach((acc, idx) => {
      if (idx < financialCount) {
        const opt = document.createElement("option");
        opt.value = idx;
        opt.textContent = acc;
        accountDropdown.appendChild(opt);
      }
    });


    console.log("Company passed to renderCompanyEntry:", company);
    console.log("Company headers:", company.headers);


    //Add entry button  
    const addBtn = document.createElement("button");
    addBtn.textContent = "➕ Add";
    addBtn.className = "btn-small";
    addBtn._entryList = entryList;

    //Add entry logic
    addBtn.onclick = () => {
      const originalValue = amount.value;
      const val = parseGermanNumber(originalValue);
      const idx = parseInt(accountDropdown.value, 10);

      const accName = company.headers[idx];
      console.log("➕ Added", accName, val, "to", company.companyName);
      if (!isNaN(val) && val !== 0) {
        //create entry block
        const entry = document.createElement("div");
        entry.dataset.amount = val;
        entry.dataset.originalInput = originalValue;
        entry.dataset.idx = idx;
        entry.textContent = `${accName}: ${originalValue}`;

        //Delete button
        const delBtn = document.createElement("button");
        delBtn.textContent = "\u274C";
        delBtn.className = "btn-small";
        delBtn.onclick = () => entry.remove();

        entry.appendChild(delBtn);


        addBtn._entryList.appendChild(entry);

        //Reset input fields
        amount.value = "";
        accountDropdown.selectedIndex = 0;
        amount.focus();
      }
    };
    console.log("Dropdown select appended:", accountDropdown);

    //Assemble input row
    inputRow.appendChild(amount);
    inputRow.appendChild(accountDropdown);
    inputRow.appendChild(addBtn);

    //Append elements to main block
    block.appendChild(inputRow);
    block.appendChild(entryList);


    // create an empty and hidden container for the carbon fields
    const carbonContainer = document.createElement('div');
    carbonContainer.classList.add('carbonContainerLinked', 'hidden');
    carbonContainer.style.display = 'flex';
    carbonContainer.style.gap = '.5rem';
    carbonContainer.style.alignItems = 'center';
    block.appendChild(carbonContainer);
    // create a reference for later calls (input or toggle)
    block._carbonContainer = carbonContainer;

    //Link for future use
    container.appendChild(block);

    //save references for later access
    block._entryList = entryList;
    block._company = company;

    // check if carbon involved is selected
    const carbonActive = Array.from(this.carbonRadiosLinked)
      .find(r => r.checked)?.value === 'carbon';

    if (carbonActive) {
      // fill the carbon container with the carbon fields (only once)
      if (block._carbonContainer.children.length === 0) {
        this._buildCarbonFieldsForBlock(block);
      }
      // make the carbon container visible
      block._carbonContainer.classList.remove('hidden');
    }

    return block;

  }

  // Hide popup for adding a new business transaction
  hideTransactionPopup() {
    this.txPopup.style.display = 'none';

  }


  addOtherCompanyEntry() {
    const container = this.linkedCompaniesContainer || (this.txPopup ? this.txPopup.querySelector(".linkedCompaniesContainer") : null);
    if (!container) return;

    //Create company selection dropdown (choose which company-block to add)
    const select = document.createElement("select");
    select.style.marginBottom = "1rem";
    select.style.width = "100%";
    select.style.display = "block";

    //Add placeholder option
    const placeholder = document.createElement("option");
    placeholder.disabled = true;
    placeholder.selected = true;
    placeholder.textContent = "Select a company";
    select.appendChild(placeholder);

    //Populate dropdown with other companies
    const others = window._companyTables.filter(c => c !== this);
    console.log("Company list:", window._companyTables);

    others.forEach(comp => {
      const opt = document.createElement("option");
      opt.value = comp.id;
      opt.textContent = comp.companyName;
      select.appendChild(opt);
    });

    //Create wrapper and insert select
    const wrapper = document.createElement("div");
    wrapper.appendChild(select);
    container.appendChild(wrapper);

    //Handle the company selection
    select.onchange = () => {
      const selectedCompany = window._companyTables.find(c => c.id === select.value);
      if (selectedCompany) {

        //checking if company has already been added
        const alreadyAdded = this.linkedCompaniesContainer.querySelector(`[data-company-id="${selectedCompany.id}"]`);
        if (alreadyAdded) return;

        const block = this.renderCompanyEntry(selectedCompany, wrapper);
        block.dataset.companyId = selectedCompany.id;
        select.disabled = true;
      }
    };
  }

  // For Linked transactions:
  // - Sender-Company (this) wird validiert und direkt gebucht
  // - Alle anderen Companies bekommen nur eine Invoice in ihre Inbox
  comitLinkedTransaction() {
    // 1) Carbon-Choice (einmal für die gesamte Linked-Transaktion)
    const carbonChoice = Array.from(this.carbonRadiosLinked).find(r => r.checked)?.value;
    if (!carbonChoice) {
      alert("Please choose whether Carbon is involved or not before confirming.");
      return;
    }

    // 2) gemeinsame Beschreibung prüfen
    const desc = this.txDescInput?.value?.trim();
    if (!desc || /^\d+(\.\d+)?$/.test(desc)) {
      alert("please enter a valid transaction description (only numbers are not allowed)");
      return;
    }

    const txDate = this.txDateInput?.value?.trim();
    if (!txDate) {
      alert("Please enter a date for this transaction.");
      this.txDateInput?.focus();
      return;
    }
    const txLabel = formatTransactionDescriptionWithDate(desc, txDate);

    // 3) Für Linked Transactions: Verwende die MULTI-ENTRY Liste (wie bei unlinked)
    //    Der Sender ist IMMER "this" (die aktuelle CompanyTable-Instanz)
    const senderCompany = this;

    // Prüfen ob Entries vorhanden sind
    const entries = Array.from(this.txEntryList.children);
    if (entries.length === 0) {
      alert("Please add at least one transaction entry before confirming.");
      return;
    }

    let masterFinancialEntries = [];
    let masterCarbonEntries = [];

    /* =========================================================
     * PASS 1 – Sender-Company validieren und buchen
     * ========================================================= */
    {
      const company = senderCompany;
      const newRow = Array(company.headers.length + 1).fill("");

      // Beschreibung
      newRow[0] = txLabel;

      const transaction = {};
      const companyName = company.companyName;
      const financialChanges = {};
      const carbonChanges = {};

      // Transaction-Objekt + Row aufbauen
      entries.forEach(e => {
        const idx = parseInt(e.dataset.idx, 10);
        const amount = parseFloat(e.dataset.amount);
        if (isNaN(idx) || isNaN(amount)) return;

        let acc;
        if (e.dataset.name) {
          acc = e.dataset.name; // CO2
        } else {
          acc = company.headers[idx];
        }

        const scopedKey = `${companyName}::${acc}__${idx}`;
        transaction[scopedKey] = (transaction[scopedKey] || 0) + amount;

        // in die Tabellenzeile schreiben
        newRow[idx + 1] = amount;
      });

      // Kategorien Financial/Carbon fÃ¼r Sender
      for (let [key, amount] of Object.entries(transaction)) {
        if (!key.startsWith(`${companyName}::`)) continue;

        const accKey = key.split("::")[1];
        const acc = accKey.split("__")[0];

        if (addCarbonChange(carbonChanges, acc, amount)) {
          // Carbon statement account handled.
        } else if (addFinancialChange(financialChanges, acc, amount, company.structure)) {
          // Financial statement account handled.
        }
      }

      // Finanzvalidierung (nur fÃ¼r Sender)
      const {
        map: financialPattern,
        netTotals: financialTotals,
        isBalanced: { financial: isFinBalanced }
      } = getSignMap(financialChanges, accountCategory, company.structure);

      console.log(`ðŸ§ª [${companyName}] Financial Pattern:`, financialPattern);
      console.log("âœ… Allowed Patterns:", allowedPatternsFinancial);
      console.log("ðŸ“¦ Net totals:", financialTotals);
      console.log("ðŸ§® isBalanced.financial =", isFinBalanced);

      const isValidFinancial = patternMatches(financialPattern, allowedPatternsFinancial, financialTotals);
      if (!isValidFinancial || !isFinBalanced) {
        alert(`Transaction for "${companyName}" is invalid or numerically unbalanced. For an expense paid in cash, use the expense as positive and Cash as negative.`);
        return;
      }

      // Carbonvalidierung (nur Sender)
      let isValidCarbon = true;
      let isCarbonBalanced = true;

      if (carbonChoice === "carbon") {
        const {
          map: carbonPattern,
          netTotals: carbonTotals,
          isBalanced
        } = getSignMap(carbonChanges, carbonAccountCategory, company.structure);

        isCarbonBalanced = isBalanced.carbon;
        const isInternalCarbonTransfer = Object.keys(carbonChanges).length > 0
          && Object.values(carbonChanges).every(value => Math.abs(value || 0) < 1e-6);
        isValidCarbon = patternMatches(carbonPattern, allowedPatternsCarbon, carbonTotals) || isInternalCarbonTransfer;

        console.log("ðŸ§ª Carbon Pattern:", JSON.stringify(carbonPattern));
        console.log("âœ… Allowed Carbon:", JSON.stringify(allowedPatternsCarbon));
      }

      if (!isValidCarbon || !isCarbonBalanced) {
        alert(`Transaction for "${companyName}" is invalid or unbalanced. Please check your carbon entries.`);
        return;
      }

      // Sender bekommt sofort eine neue Zeile
      company.data.push(newRow);

      // Store scope information for CO2 entries (LINKED TRANSACTION)
      console.log('🔍 DEBUG: Capturing scope for linked transaction');
      console.log('  - entries array length:', entries.length);

      if (!company.transactionScopes) {
        company.transactionScopes = [];
      }

      const scopeInfo = {};
      entries.forEach((e, i) => {
        console.log(`  - Entry ${i}:`, {
          hasDatasetScope: !!e.dataset.scope,
          scope: e.dataset.scope,
          idx: e.dataset.idx,
          type: e.dataset.type,
          amount: e.dataset.amount
        });

        if (e.dataset.scope) {
          const idx = parseInt(e.dataset.idx, 10);
          // Store scope with data column index (idx+1 because column 0 is description)
          const dataColIndex = idx + 1;
          scopeInfo[dataColIndex] = parseInt(e.dataset.scope);
          console.log(`    ✅ Added scope ${e.dataset.scope} for header idx ${idx} -> data column ${dataColIndex}`);
        }
      });

      console.log('  - Final scopeInfo:', scopeInfo);
      console.log('  - company.transactionScopes BEFORE push:', JSON.stringify(company.transactionScopes));
      company.transactionScopes.push(scopeInfo);
      console.log('  - company.transactionScopes AFTER push:', JSON.stringify(company.transactionScopes));
      console.log('  - transactionScopes length:', company.transactionScopes.length);
      console.log('  - Last item in transactionScopes:', JSON.stringify(company.transactionScopes[company.transactionScopes.length - 1]));

      console.log('🔍 DEBUG BEFORE _RENDER():');
      console.log('  - company.transactionScopes length:', company.transactionScopes.length);
      console.log('  - company.data length:', company.data.length);

      company._render();

      console.log('🔍 DEBUG AFTER _RENDER():');
      console.log('  - company.transactionScopes length:', company.transactionScopes.length);
      console.log('  - Last transactionScope:', JSON.stringify(company.transactionScopes[company.transactionScopes.length - 1]));

      // Master-Payload fÃ¼r alle Rechnungen (basiert auf Sender-Buchungen)
      const financialEntries = [];
      const carbonEntries = [];

      entries.forEach(e => {
        const idx = parseInt(e.dataset.idx, 10);
        const amount = parseFloat(e.dataset.amount);
        if (isNaN(idx) || isNaN(amount)) return;

        const isCarbon = e.dataset.type === 'co2';
        const acc = e.dataset.name || company.headers[idx];

        const entryObj = {
          account: acc,
          amount: amount
        };

        // Add scope for carbon entries
        if (isCarbon && e.dataset.scope) {
          entryObj.scope = parseInt(e.dataset.scope, 10);
        }

        if (isCarbon) {
          carbonEntries.push(entryObj);
        } else {
          financialEntries.push(entryObj);
        }
      });

      masterFinancialEntries = financialEntries;
      masterCarbonEntries = carbonEntries;
    }

    /* =========================================================
     * PASS 2 – Empfänger-Company: nur Inbox-Eintrag bauen,
     *          KEINE Validierung, KEINE Buchung
     * ========================================================= */
    const invoicesToSend = [];

    // Empfänger aus Dropdown holen
    const receiverSelect = this.txPopup.querySelector("#linkedReceiverSelect");
    if (receiverSelect && receiverSelect.value) {
      invoicesToSend.push({
        isSenderBlock: false,
        receiverCompanyId: parseInt(receiverSelect.value, 10),
        description: txLabel,
        financialEntries: masterFinancialEntries,
        carbonEntries: masterCarbonEntries
      });
    }

    // Popup schließen
    this.hideTransactionPopup();

    // Rechnungen an Backend schicken
    const baseDesc = txLabel;
    this._sendLinkedInvoicesIfPossible(invoicesToSend, baseDesc);
  }


  // Hilfsfunktion: Linked-Invoices an die Inbox-API schicken
  _sendLinkedInvoicesIfPossible(invoicesToSend, baseDesc) {
    try {
      // 0. Nichts zu tun?
      if (!Array.isArray(invoicesToSend) || invoicesToSend.length === 0) {
        console.log("[Inbox] No invoices to send.");
        return;
      }

      // 1. Aktuelle Welt
      const worldId = window.currentWorldId || null;
      if (!worldId) {
        console.warn("[Inbox] Kein worldId gesetzt – sende keine linked invoices.");
        return;
      }

      // 2. Sender-Company ID
      const cid = parseInt(this.companyId, 10);
      const senderCompanyId = Number.isNaN(cid) ? null : cid;
      if (!senderCompanyId) {
        console.warn(
          "[Inbox] Sender-Company hat keine numerische companyId. " +
          "Vermutlich noch nicht gespeichert. Bitte erst 'Save to Database' " +
          "und Seite neu laden."
        );
        return;
      }

      console.log("[Inbox] Sender-Company:", this.companyName, "ID:", senderCompanyId);

      // 3. Invoices versenden
      invoicesToSend.forEach((entry) => {
        const receiverCompanyId = entry.receiverCompanyId;
        if (!receiverCompanyId) {
          console.warn("[Inbox] Kein Receiver-ID");
          return;
        }

        if (receiverCompanyId === senderCompanyId) {
          console.warn("[Inbox] Cannot send to yourself");
          return;
        }

        if (!entry.financialEntries || entry.financialEntries.length === 0) {
          console.warn("[Inbox] Keine finanziellen Einträge – keine Rechnung gesendet.");
          return;
        }

        const payload = {
          command: "sendLinkedInvoice",
          worldId: worldId,
          senderCompanyId: senderCompanyId,
          receiverCompanyId: receiverCompanyId,
          senderTransactionId: 0,
          description: entry.description || baseDesc || "",
          financialPayload: entry.financialEntries,
          carbonPayload:
            entry.carbonEntries && entry.carbonEntries.length
              ? entry.carbonEntries
              : null
        };

        console.log("[Inbox] Sending linked invoice payload:", payload);

        fetch("db.php", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify(payload)
        })
          .then(r => r.json())
          .then(res => {
            console.log("[Inbox] Inbox-API Antwort:", res);
          })
          .catch(e => {
            console.error("[Inbox] Fehler beim Senden der linked invoice: ", e);
          });
      });
    } catch (e) {
      console.error("[Inbox] Unexpected error in _sendLinkedInvoicesIfPossible:", e);
    }
  }

  //Dropdown only with financial accounts
  populateNewTxAccountDropdown() {

    if (!this.newTxAccount) return;

    console.log("Try populating new transaction financial account dropdown");

    this.newTxAccount.innerHTML = '';

    const financialAcc = this.structure
      .slice(0, 2)              //get first 2 groups (financial tables)  
      .flatMap(g => g.subgroups.flatMap(sg => sg.accounts)); //there go through each subgroup

    // get the index of the first carbon-column by taking the length of the financial array
    const financialCount = this.structure
      .slice(0, 2)
      .flatMap(g => g.subgroups.flatMap(sg => sg.accounts))
      .length;

    const datalist=document.getElementById('FinancialAccountsList');
    datalist.replaceChildren(); //clear previous entries

    // fill the dropdown with the values starting at the first carbon-column
    financialAcc.forEach((accName)=>{
      const opt=document.createElement('option');
      opt.textContent=accName;
      datalist.appendChild(opt);
    });
    this.newTxAccount.value=null;
  }


  /**
   * populates a  <select> with the carbon accounts of the given company.
   *
   * @param {HTMLSelectElement} selectEl
   * @param {CompanyTable|string} companyParam   â€“ company id or instance
   */
  populateCarbonDropdown(selectEl, companyParam) {
    if (!selectEl) return;

    console.log("Try populating new transaction carbon account dropdown with companyParam: ", companyParam + ", selectEl:", selectEl);

    // placeholder
    selectEl.innerHTML = '';

    // get the right company (depending if id (string) or param (variable with a given value) is given)
    let companyInst = null;
    if (typeof companyParam === 'string') {
      companyInst = window._companyTables.find(c => c.id === companyParam);
    } else {
      companyInst = companyParam;
    }
    if (!companyInst) return;    // stop if not valid

    // get the account
    const { structure, headers } = companyInst;
    const financialCount = structure
      .slice(0, 2)
      .flatMap(g => g.subgroups.flatMap(sg => sg.accounts))
      .length;

    const carbonAccounts = new Set(
      structure
      .slice(2, 4)
      .flatMap(g => g.subgroups.flatMap(sg => sg.accounts))
    );

    const datalist=document.createElement('datalist');
    datalist.id='CarbonAccountsList';
    selectEl.setAttribute('list','CarbonAccountsList');
    
    selectEl.parentElement.appendChild(datalist);
    // populate the dropdown
    headers.forEach((h, idx) => {
      if (idx >= financialCount && carbonAccounts.has(h)) {
        const opt = document.createElement('option');
        opt.value = h;
        datalist.appendChild(opt);
      }

    });
  }



  //function for deleting account
  deleteAccount(idx) {
    //show confirmation message, get index and showing the name in the confirmation message
    const accountName = this.headers[idx];
    const confirmDelete = confirm(`Are you sure you want to delete acccount: "${accountName}" ?`);
    if (!confirmDelete) return;

    //get account loction in data structure and remove header and data
    const loc = this._getAccountLocation(idx);
    if (loc) {
      this.structure[loc.g].subgroups[loc.sg].accounts.splice(loc.acc, 1);
      this.headers.splice(idx, 1);
      this.data.forEach(row => row.splice(idx + 1, 1));
      this._render();
    }
  }

  // Rename an account
  _renameAccount(idx) {
    const oldName = this.headers[idx];
    const newName = prompt("Enter new account name:", oldName);
    if (!newName) return;
    const loc = this._getAccountLocation(idx);

    //rename acccount 
    if (loc) {
      this.structure[loc.g].subgroups[loc.sg].accounts[loc.acc] = newName;
      this.headers[idx] = newName;
      this._render();
    }
  }

  //Add entry for the linked company 
  addLinkedCompanyEntry() {
    //create container for new entry
    const entry = document.createElement("div");
    entry.className = "linkedEntry";
    entry.style.display = "flex";
    entry.style.gap = "0.5rem";
    entry.style.alignItems = "center";
    entry.style.marginBottom = "0.5rem";

    //create dropdwon for selecting another company
    const companySelect = document.createElement("select");
    companySelect.className = "linkedCompanySelect";
    const thisCompanyName = this.companyName;

    //create dropdown with all companies except current one
    window._companyTables.forEach((comp, idx) => {
      if (comp.companyName !== thisCompanyName) {
        const opt = document.createElement("option");
        opt.value = comp.id; //store company ID as value
        opt.dataset.idx = idx; //store index
        opt.textContent = comp.companyName;
        companySelect.appendChild(opt);
      }

    });

    //create dropdwon for select account (populated dynamically)
    const accountSelect = document.createElement("select");
    accountSelect.className = "linkedAccountSelect";

    //input field for entering amount
    const amountInput = document.createElement("input");
    amountInput.className = "linkedAmountInput";
    amountInput.type = "text";
    amountInput.placeholder = "Amount";


    //dropdown for selecting a description amount from this company
    const altDescSelect = document.createElement("select");
    altDescSelect.className = "linkedAltDescSelect";
    this.headers.forEach(acc => {
      const opt = document.createElement("option");
      opt.value = acc;
      opt.textContent = acc;
      altDescSelect.appendChild(opt);
    })

    //button for removing linked entry
    const removeBtn = document.createElement("button");
    removeBtn.textContent = "\u274C";
    removeBtn.className = "btn-small removeLinkedBtn";
    removeBtn.onclick = () => entry.remove();


    //when company is selected, populate dropdown
    companySelect.onchange = () => {

      const selectedId = companySelect.value;
      const company = window._companyTables.find(c => c.id === selectedId);
      if (!company) return;

      //clear and repopulate dropdown based on the selected company
      accountSelect.innerHTML = "";
      company.headers.forEach((acc, i) => {
        const opt = document.createElement("option");
        opt.value = i;
        opt.textContent = acc;
        accountSelect.appendChild(opt);
      });

      console.log("All companies:", window._companyTables.map(c => c.id));
      console.log("Selected ID:", selectedId);
    };


    //append created elements into entry container
    entry.appendChild(companySelect);
    entry.appendChild(accountSelect);
    entry.appendChild(amountInput);
    //entry.appendChild(altDescInput);
    entry.appendChild(altDescSelect);
    entry.appendChild(removeBtn);

    //add new entry to the container of the UI
    this.linkedCompaniesContainer.appendChild(entry);

    //triger the initial population of account dropdown based on first selected company
    companySelect.onchange();

  }

}


// --- Track all CompanyTable instances globally for lookup ---
if (!window._companyTables) window._companyTables = [];
const _origCompanyTable = CompanyTable;
window.CompanyTable = function (...args) {
  const inst = new _origCompanyTable(...args);
  window._companyTables.push(inst);
  return inst;
};
window.CompanyTable.prototype = _origCompanyTable.prototype;

// DOM Content load function
document.addEventListener("DOMContentLoaded", function () {
  //Event listener for form to create company
  const form = document.getElementById("companyForm");
  if (form) {
    form.addEventListener("submit", function (e) {
      console.log("Submit event triggered");
      e.preventDefault();
      console.log("Submitting form...")
      const input = document.getElementById("companyNameInput");
      const name = input?.value?.trim();

      //error checking of company name
      if (!name || name.length === 0) {
        alert("please enter a company name.");
        console.log("Validation failed, company not created");
        input.focus();
        return;
      }
      console.log("Validation passed, creating company");

      //new inputed company name
      const root = document.getElementById("outputCompanyName");

      //create new table with inputted name and default table structure
      const company = new CompanyTable(root, name, undefined, defaultData);

      console.log("Created company:", name);
      console.log("All tracked companies now:", window._companyTables);
      if (typeof loadAndDisplayCompanyOverview === "function") { loadAndDisplayCompanyOverview(); }
      hideAddCompany(); //hide add company pop-up

    });
  }

  //setting up carbon radio buttons in basic
  const table = document.getElementById('businessTable');
  const modal = document.getElementById('transactionModal');
  if (!modal) {
    console.warn("[UI] Container/Modal fehlt, skip:", "transactionModal");
    return;
  }
  const valueContainer = document.getElementById('valueContainer');
  // get carbon-radios and container (from html)
  const carbonRadiosBasic = modal.querySelectorAll('.carbonToggleRadioBasic');

  const carbonFieldsContainerBasic = modal.querySelector('.carbonFieldsContainerBasic');
  //Function for resetting the carbon field in the basic.php site
  function resetCarbonBasic() {
    carbonRadiosBasic.forEach(r => r.checked = false);
    carbonFieldsContainerBasic.classList.add('hidden');
    carbonFieldsContainerBasic.innerHTML = '';
  }
  //get the buttons from basic
  const addBtn = document.getElementById('addTransactionBtn');
  const saveBtn = document.getElementById('saveTransactionBtn');
  const cancelBtn = document.getElementById('cancelBtn');
  const nameInput = document.getElementById('transactionName');
  const closingRow = document.getElementById('closingRow');
  let currentIndex = 34;

  // Listener for carbon radio basic
  carbonRadiosBasic.forEach(radio =>
    radio.addEventListener('change', onCarbonToggleBasic)
  );

  //build the carbon input field in basic.php
  function buildCarbonFieldsBasic() {
    // Amount-Input
    const inp = document.createElement('input');
    inp.type = 'text';
    inp.placeholder = 'Carbon Amount';
    inp.classList.add('transactionInput');
    carbonFieldsContainerBasic.appendChild(inp);

    // get the select with carbon columns
    const carbonSel = document.createElement('select');

    //Adding placeholder
    const placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.disabled = true;
    placeholder.selected = true;
    placeholder.textContent = '-- Select Carbon Account';
    carbonSel.appendChild(placeholder);


    buildCarbonSelect(carbonSel);


    console.log('Carbon-Select options:',
      Array.from(carbonSel.options).map(o => o.textContent)
    );
    carbonSel.classList.add('transactionSelect', 'browser-default');
    carbonFieldsContainerBasic.appendChild(carbonSel);

    // 3) Add-Button
    const btn = document.createElement('button');
    btn.textContent = '➕ add';
    btn.className = 'btn-small';
    btn.onclick = () => {
      const originalValue = inp.value; // Preserve original input format
      const val = parseGermanNumber(originalValue);
      const col = parseInt(carbonSel.value, 10);
      if (isNaN(val) || isNaN(col)) return;



      addEntryBasic({ //adding carbon entry in basic.php
        value: val,
        colIndex: col,
        prefix: '\u{1F33F} ',
        entryClass: 'co2-entry',   // for the saveTransaction-function
        labelOverride: getHeaderInfo()[col].label + " (CO2)",
        originalInput: originalValue
      });


      //reset values
      inp.value = "";
      inp.value = ''; carbonSel.selectedIndex = 0;
    };
    carbonFieldsContainerBasic.appendChild(btn); //append add button

    console.log(findCarbonStartIndex(), getHeaderInfo());
  }

  //Method for basic.php: what happens when carbon is selected, either input field for carbon is added or removed
  function onCarbonToggleBasic(evt) {
    if (evt.target.value === 'carbon') {
      if (carbonFieldsContainerBasic.children.length === 0) {
        buildCarbonFieldsBasic();
      }
      carbonFieldsContainerBasic.classList.remove('hidden');
    } else {
      carbonFieldsContainerBasic.classList.add('hidden');
    }
  }

  /* ---------- Find header names for basic.php---------- */
  function getHeaderInfo() {
    const headerRow = table.rows[2]; // 3rd row
    console.log(table.rows[2]);
    if (!headerRow) return [];

    return Array.from(headerRow.cells).map((cell, i) => ({
      label: cell.textContent.trim(),
      colIndex: i
    }));
  }


  //Finding start index of carbon tables in basic
  function findCarbonStartIndex() {
    const headers = getHeaderInfo();
    let seenPPE = 0;
    const found = headers.find(h => {
      if (h.label === 'PPE') { //As structure is static, find second PPE, which is where carbon table starts
        seenPPE++;
        return seenPPE === 2;         // second â€žPPEâ€œ
      }
      return false;
    });
    return found ? found.colIndex : Infinity;
  }

  //Function to build drop-down selection for financial
  function buildFinancialSelect(selectEl, structure = defaultStructure) {
    if (!selectEl) return;

    //count number of financial columns
    const financialCount = structure.slice(0, 2).flatMap(g => g.subgroups.flatMap(sg => sg.accounts)).length;
    //const carbonStart = findCarbonStartIndex();
    getHeaderInfo()
      .filter(h =>
        h.colIndex >= 2 &&               // starting with coulumn 2 (â€žCashâ€œ)
        h.colIndex < financialCount + 2 &&     // until one column before carbon
        h.label                         // no empty labels
      )
      .forEach(h => {
        const opt = document.createElement('option');
        opt.value = h.colIndex;
        opt.textContent = h.label;
        selectEl.appendChild(opt);
      });
  }
  //Function to build drop-down selection for carbon
  function buildCarbonSelect(selectEl) {
    const headers = getHeaderInfo();
    const carbonStart = findCarbonStartIndex(headers, defaultStructure);

    headers.filter(h => h.colIndex >= carbonStart && h.label)
      .forEach(h => {  //populate dropdown
        const opt = document.createElement('option');
        opt.value = h.colIndex;
        opt.textContent = h.label;
        selectEl.appendChild(opt);
      });
  }


  //Add a transaction to basic
  function addEntryBasic({ value, colIndex, prefix, entryClass, labelOverride, originalInput }) { //labelOverride for Carbon entries to append (CO2) at the end, originalInput to preserve user input format
    const row = document.createElement('div'); //create the new row
    row.className = entryClass;          // e.g. 'entry' or 'co2-entry'
    row.dataset.idx = colIndex;
    row.dataset.amount = value;

    //what happens if labelOverride ="(CO2)" has been passed on then append it, if not append nothing
    const label = labelOverride ?? getHeaderInfo()[colIndex].label;
    // Use originalInput for display if provided, otherwise format the parsed value
    const displayValue = originalInput || formatGermanNumber(value);
    row.textContent = `${prefix}${label}: ${displayValue}`;

    //adding delete button
    const del = document.createElement('button');
    del.textContent = '\u274C';
    del.className = 'btn-small';
    del.onclick = () => row.remove();
    //append the row to the table
    row.appendChild(del);
    //append the row to the table (no delete button needed here - only the main transaction should have delete button in first column)
    valueContainer.appendChild(row);
  }


  function openModal() {
    // 1) Reset Modal State
    valueContainer.innerHTML = '';
    nameInput.value = '';
    resetCarbonBasic();                // Radios & Carbonâ€Container reset

    // â€“ Numberâ€Input
    const finInput = document.createElement('input');
    finInput.type = 'text';
    finInput.placeholder = 'Financial Amount';
    finInput.classList.add('transactionInput');

    // â€“ Select with  Financialâ€Columns
    const finSelect = document.createElement('select');
    finSelect.classList.add('transactionSelect', 'browser-default');

    //add placeholder
    const placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.disabled = true;
    placeholder.selected = true;
    placeholder.textContent = '-- Select Financial Account --';
    finSelect.appendChild(placeholder);


    buildFinancialSelect(finSelect);

    // â€“ Add-Button
    const finBtn = document.createElement('button');
    finBtn.textContent = '➕ Add';
    finBtn.className = 'btn-small';
    finBtn.onclick = () => {
      const originalValue = finInput.value; // Preserve original input format
      const val = parseGermanNumber(originalValue);
      const col = parseInt(finSelect.value, 10);
      if (isNaN(val) || isNaN(col)) {
        alert('Please insert a valid input and select a column.');
        return;
      }
      // add entry to the list
      addEntryBasic({
        value: val,
        colIndex: col,
        prefix: '',
        entryClass: 'entry',
        originalInput: originalValue
      });
      // reset the inputs
      finInput.value = '';
      finSelect.selectedIndex = 0;
      finInput.focus();
    };

    // 3) build the input fields and append them
    const finRow = document.createElement('div');
    finRow.classList.add('value-row');
    finRow.append(finInput, finSelect, finBtn);
    valueContainer.appendChild(finRow);

    // 4) show modal
    modal.classList.add('show');
    nameInput.focus();
  }

  function closeModal() {
    resetCarbonBasic();
    modal.classList.remove('show');
  }

  //Function to update the closing balance
  function updateClosingBalance() {
    const headers = getHeaderInfo(); //get all headers
    const colCount = headers.length;

    while (closingRow.cells.length < colCount) {
      closingRow.insertCell();
    }

    for (let col = 2; col < colCount; col++) {
      let sum = 0;

      // Start from row 3 (Opening Balance) and go until closingRow
      for (let i = 3; i < closingRow.rowIndex; i++) {
        const row = table.rows[i];
        if (!row) continue;

        const cell = row.cells[col];
        if (cell) {
          const cellText = cell.textContent.trim();

          if (cellText && cellText !== '') {
            const num = parseGermanNumber(cellText);

            if (!isNaN(num)) {
              sum += num;
            }
          }
        }
      }

      closingRow.cells[col].textContent = formatGermanNumber(sum);
    }
  }

  /* ---------- save the row ---------- */
  function saveTransaction() {

    // make sure that carbon radio is selected
    const carbonChoice = Array.from(carbonRadiosBasic).find(r => r.checked)?.value;
    if (!carbonChoice) {
      alert('Please choose wether carbon is involved or not');
      return;
    }

    if (!nameInput.value.trim()) { alert('Please insert a transaction description.'); return; }

    // --- Flush Finance ---
    const finInput = document.querySelector('#valueContainer input[type="text"]');
    const finSelect = document.querySelector('#valueContainer select.transactionSelect');
    const finOriginalValue = finInput?.value;
    const finVal = parseGermanNumber(finOriginalValue);
    const finIdx = parseInt(finSelect?.value, 10);
    if (!isNaN(finVal) && !isNaN(finIdx)) {
      addEntryBasic({
        value: finVal,
        colIndex: finIdx,
        prefix: '',
        entryClass: 'entry',
        originalInput: finOriginalValue
      });
    }

    // --- Flush Carbon (if visible) ---
    const carbonInp = document.querySelector('.carbonFieldsContainerBasic input[type="text"]');
    const carbonSel = document.querySelector('.carbonFieldsContainerBasic select.transactionSelect');
    if (carbonInp && carbonSel) {
      // console.log("ðŸ”Ž carbon input raw:", co2Input?.value);
      const rawVal = carbonInp.value.trim();
      const carVal = parseGermanNumber(rawVal);
      const carIdx = parseInt(carbonSel?.value, 10);

      if (rawVal !== '') {
        if (!isNaN(carVal) && !isNaN(carIdx)) {
          addEntryBasic({
            value: carVal,
            colIndex: carIdx,
            prefix: '\uD83C\uDF3F ',
            entryClass: 'co2-entry',
            labelOverride: getHeaderInfo()[carIdx].label + " (CO2)", //Adds if an entry is CO2 or not
            originalInput: rawVal
          });
          console.log("\u2705 Flushed carbon input into .co2-entry:", carVal, carIdx);

          //reset carbon fields
          carbonInp.value = "";
          carbonSel.selectedIndex = 0;
        } else {
          console.warn("\u26A0\uFE0F Carbon input invalid: carVal =", carVal, "carIdx =", carIdx);
          return;
        }

        console.log("\uD83D\uDCBE CO2 entry added manually:", carVal, carIdx);
        console.log("\u2705 Flushed carbon input into .co2-entry");

      } else {
        console.log("â­ï¸ Carbon input is empty â€” skipping flush (already added?)");

      }
    }



    //get all headers
    const headers = getHeaderInfo();
    const closingRow = document.getElementById("closingRow");



    //categorizing into financial and carbon (for error checking)
    const financialChanges = {};
    valueContainer.querySelectorAll('.entry').forEach(e => {
      const idx = parseInt(e.dataset.idx, 10);
      const amount = parseFloat(e.dataset.amount);

      if (!isNaN(idx) && !isNaN(amount)) {
        const accName = getHeaderInfo()[idx].label;
        addFinancialChange(financialChanges, accName, amount, defaultStructure);
      }
    });
    const carbonChanges = {};

    valueContainer.querySelectorAll('.co2-entry').forEach(e => {
      const idx = parseInt(e.dataset.idx, 10);
      const amount = parseFloat(e.dataset.amount);

      if (!isNaN(idx) && !isNaN(amount)) {
        const accName = e.textContent.split(":")[0].replace("\uD83C\uDF3F ", "").trim();
        if (!addCarbonChange(carbonChanges, accName, amount)) {
          console.warn("âš ï¸ Unmapped carbon label:", accName);
        }
      }
    });

    console.log("🌿 carbonChanges before validation:", carbonChanges);



    //financial validation
    const {
      map: financialPattern,
      netTotals: financialTotals,
      isBalanced: { financial: isFinBalanced }
    } = getSignMap(financialChanges, accountCategory, defaultStructure);

    const isValidFinancial = patternMatches(financialPattern, allowedPatternsFinancial, financialTotals);

    if (!isValidFinancial || !isFinBalanced) {
      alert("Financial transaction is invalid or unbalanced");
      return;
    }

    // carbon validation
    if (carbonChoice === "carbon") {
      const {
        map: carbonPattern,
        netTotals: carbonTotals,
        isBalanced: { carbon: isCarbonBalanced }
      } = getSignMap(carbonChanges, carbonAccountCategory, defaultStructure);

      console.log("ðŸ§ª Carbon Pattern:", JSON.stringify(carbonPattern));
      console.log("ðŸ“¦ Carbon Totals:", JSON.stringify(carbonTotals));
      console.log("âœ… Allowed Carbon Patterns:", allowedPatternsCarbon);

      const isInternalCarbonTransfer = Object.keys(carbonChanges).length > 0
        && Object.values(carbonChanges).every(value => Math.abs(value || 0) < 1e-6);
      const isValidCarbon = patternMatches(carbonPattern, allowedPatternsCarbon, carbonTotals) || isInternalCarbonTransfer;

      if (!isValidCarbon || !isCarbonBalanced) {
        alert("Carbon Transaction is invalid or unbalanced");
        return;
      }
    }


    const newRow = table.insertRow(closingRow.rowIndex); // Row straight before "Closing balance"

    // create empty cells for every column
    headers.forEach(() => newRow.insertCell().textContent = '');

    // column 0: Index
    newRow.cells[0].textContent = currentIndex++;


    /* cell 1: Name + Deleteâ€‘Button */
    const nameCell = newRow.cells[1];
    nameCell.className = 'name-cell';
    nameCell.textContent = nameInput.value.trim();

    const deleteBtn = document.createElement('button');
    deleteBtn.textContent = "\u274C";
    deleteBtn.className = 'delete-row';
    deleteBtn.onclick = () => {
      newRow.remove();
      updateClosingBalance(); // update the delete 
      // Dispatch event to notify basic.php to update Sum and Profit rows
      console.log("Sending transactionChanged event after DELETE");
      document.dispatchEvent(new CustomEvent('transactionChanged'));
    };
    nameCell.appendChild(deleteBtn);

    valueContainer //update the new row with the financial and carbon entries
      .querySelectorAll('.entry, .co2-entry')
      .forEach(r => {
        const col = +r.dataset.idx;
        //const originalInput = r.textContent.split(': ')[1]; // Extract the displayed value
        //if (originalInput) newRow.cells[col].textContent = originalInput;
        const displayValue = r.dataset.originalInput || formatGermanNumber(r.dataset.amount);
        newRow.cells[col].textContent = displayValue;
      });

    closeModal();
    updateClosingBalance(); //update the closing balance
    // Dispatch event to notify basic.php to update Sum and Profit rows
    console.log("Sending transactionChanged event after ADD");
    document.dispatchEvent(new CustomEvent('transactionChanged'));
  }

  /* ---------- Event Listener ---------- */
  addBtn.addEventListener('click', openModal);

  // Event Listener for the "➕ Add" (add to entry list) Button in the Modal
  const addValueRowBtn = document.getElementById('addValueRowBtn');
  if (addValueRowBtn) {
    addValueRowBtn.addEventListener('click', function () {
      // get the values from the financial input
      const finInput = document.querySelector('#valueContainer input[type="text"]');
      const finSelect = document.querySelector('#valueContainer select.transactionSelect');

      if (finInput && finSelect) {
        const originalValue = finInput.value;
        const val = parseGermanNumber(originalValue);
        const col = parseInt(finSelect.value, 10);

        if (!isNaN(val) && !isNaN(col) && val !== 0) {
          // add the entry to the list
          addEntryBasic({
            value: val,
            colIndex: col,
            prefix: '',
            entryClass: 'entry',
            originalInput: originalValue
          });

          // Input reset
          finInput.value = '';
          finSelect.selectedIndex = 0;
          finInput.focus();
        } else {
          alert('Please enter a valid amount (not 0) and select a column.');
          return;
        }
      }

      // check the carbon fields (if carbon involved selected)
      const carbonInp = document.querySelector('.carbonFieldsContainerBasic input[type="text"]');
      const carbonSel = document.querySelector('.carbonFieldsContainerBasic select.transactionSelect');

      if (carbonInp && carbonSel && !carbonFieldsContainerBasic.classList.contains('hidden')) {
        const carbonOriginalValue = carbonInp.value;
        const carVal = parseGermanNumber(carbonOriginalValue);
        const carIdx = parseInt(carbonSel.value, 10);

        if (!isNaN(carVal) && !isNaN(carIdx) && carVal !== 0) {
          addEntryBasic({
            value: carVal,
            colIndex: carIdx,
            prefix: '\u{1F33F} ',
            entryClass: 'co2-entry',
            originalInput: carbonOriginalValue
          });

          // Carbon-Inputs reset
          carbonInp.value = '';
          carbonSel.selectedIndex = 0;
        }
      }
    });
  }

  saveBtn.addEventListener('click', saveTransaction); //save transaction
  cancelBtn.addEventListener('click', closeModal);
  window.addEventListener('keydown', e => (e.key === 'Escape' && modal.classList.contains('show')) && closeModal());

  updateClosingBalance();
  // Dispatch initial event to notify basic.php to update Sum and Profit rows
  console.log("Sending transactionChanged event at PAGE LOAD");
  document.dispatchEvent(new CustomEvent('transactionChanged'));
});
//Nick
document.addEventListener("DOMContentLoaded", () => {
  window.saveFullCompanies = async function(silent = false) {
    const allTables = window._companyTables || [];
    const companies = allTables.filter(t => !t.isReadOnly);
    if (!companies.length) {
      if (!silent) alert("No editable companies available to save.");
      return;
    }
    const payload = {
      command: "addCompanyBatch",
      worldId: window.currentWorldId,
      companies: companies.map(c => ({
        companyId: c.companyId || null,
        companyName: c.companyName,
        structure: c.structure,
        data: c.data,
        transactionScopes: c.transactionScopes || []
      }))
    };
    try {
      const res = await fetch("db.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload)
      });
      const result = await res.json();
      if (!silent) alert(result.message || "Speicherung erfolgreich.");
    } catch (err) {
      console.error("Error saving totals:", err);
      if (!silent) alert("Fehler - see console.");
    }
  };
  const batchSaveBtn = document.getElementById("save-full-companies-btn");
  if (batchSaveBtn) {
    batchSaveBtn.addEventListener("click", () => window.saveFullCompanies(false));
  }
  // Auto-save logic on navigation
  if (document.querySelector(".company-view-page")) {
    document.querySelectorAll(".header-nav a, .sidenav a").forEach(link => {
      link.addEventListener("click", async (e) => {
        const href = link.getAttribute("href");
        if (href && !href.includes("buildyourworld.php") && href !== "#" && !href.startsWith("javascript")) {
          e.preventDefault();
          const originalText = link.textContent;
          link.textContent = "Saving...";
          link.style.pointerEvents = "none";
          try { await window.saveFullCompanies(true); } catch(err) { console.error("Auto-save failed", err); }
          window.location.href = href;
        }
      });
    });
  }
});


//Nick
document.addEventListener("DOMContentLoaded", () => {
  const clearBtn = document.getElementById("clearAll");

  if (clearBtn) {
    clearBtn.addEventListener("click", async () => {
      if (!confirm("Do you really want to delete ALL data?")) return;

      try {
        const res = await fetch("db.php", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ command: "clearAllData", worldId: window.currentWorldId })
        });

        const result = await res.json();
        if (result.status === "success") {
          alert("All data cleared successfully.");
          window.location.reload(); // Reload page (to home view)
        } else {
          alert("Deletion error: " + result.message);
        }
      } catch (err) {
        console.error("Deletion error:", err);
        alert("Error deleting â€“ see console.");
      }
    });
  }
});



// Helper function to parse German number format (comma as decimal separator)
function parseGermanNumber(value) {
  return window.BalanceCalculator ? window.BalanceCalculator.parseNumber(value) : (parseFloat(value) || NaN);
}

// Helper function to format number in German format (comma as decimal separator, dot as thousand separator)
function formatGermanNumber(value) {
  return window.BalanceCalculator ? window.BalanceCalculator.formatNumber(value) : String(value);
}

// Opens Opening-Balance-Popup and populates the dropdown
function showOpeningBalancePopup(headers, companyTable) {
  const popup = document.getElementById("openingBalancePopup");
  const overlay = document.getElementById("overlay");
  const entryList = popup.querySelector(".openingBalanceEntryList");
  const accountDropdown = popup.querySelector("#openingBalanceAccount");

  //presence check
  if (!popup || !overlay || !entryList || !accountDropdown) return;

  overlay.style.display = "block";
  popup.style.display = "block";

  entryList.innerHTML = ""; // empty the list of entries
  accountDropdown.innerHTML = ""; // empty the dropdown menu

  // populate the Dropdown-Menu with the headers
  headers.forEach((acc, i) => {
    const opt = document.createElement("option");
    opt.value = i;
    opt.textContent = acc;
    accountDropdown.appendChild(opt);
  });

  // downloading existing opening balance values from the table
  const existingOpeningBalance = companyTable.data.find(r => (r[0] || "").toLowerCase().includes("opening balance"));
  if (existingOpeningBalance) {
    // go through each column and add the values that need to be added
    headers.forEach((accName, i) => {
      const value = existingOpeningBalance[i + 1]; // +1 because the first column is the name 
      if (value !== undefined && value !== "" && value !== 0) {
        // Value is already a number in the data array, no need to parse
        const amount = typeof value === 'number' ? value : parseGermanNumber(value);
        console.log("[OpeningBalance] Loading existing value:", value, "Type:", typeof value, "Amount:", amount);

        if (!isNaN(amount) && amount !== 0) {
          // Create entry for a value to be added with German number formatting
          const entry = document.createElement("div");
          entry.textContent = `${accName}: ${formatGermanNumber(amount)}`;
          entry.dataset.idx = i;
          entry.dataset.amount = amount;

          // add a delete button
          const delBtn = document.createElement("button");
          delBtn.textContent = "\u274C";
          delBtn.className = "btn-small";
          delBtn.onclick = () => entry.remove();
          entry.appendChild(delBtn);

          entryList.appendChild(entry);
        }
      }
    });
  }

  popup.querySelector("#openingBalanceAmount").value = ""; // reset input
  accountDropdown.selectedIndex = 0; // reset the options in dropdown

  popup._companyTable = companyTable; // save the reference to the table
}

// Handler for Add Entry and Confirm Button in Opening Balance Popup
document.addEventListener("DOMContentLoaded", function () {
  const popup = document.getElementById("openingBalancePopup");
  const addBtn = popup.querySelector("#addOpeningBalanceEntryBtn");
  const confirmBtn = popup.querySelector("#confirmOpeningBalanceBtn");
  const cancelBtn = popup.querySelector("#cancelOpeningBalanceBtn");

  // Add new entry
  if (addBtn) {
    addBtn.addEventListener("click", function () {
      const inputField = popup.querySelector("#openingBalanceAmount");
      const inputValue = inputField.value.trim();
      console.log("ðŸ” Opening Balance Add Button - Raw input value:", `"${inputValue}"`);
      console.log("ðŸ” Opening Balance Add Button - Input field type:", inputField.type);

      // Step-by-step debugging
      console.log("ðŸ” Step 1: About to call parseGermanNumber with:", inputValue);
      const amount = parseGermanNumber(inputValue);
      console.log("ðŸ” Step 2: parseGermanNumber returned:", amount, "Type:", typeof amount);

      const accIdx = parseInt(popup.querySelector("#openingBalanceAccount").value, 10);
      const accName = popup.querySelector("#openingBalanceAccount").selectedOptions[0]?.textContent;
      const entryList = popup.querySelector(".openingBalanceEntryList");

      console.log("ðŸ” Opening Balance Add Button - Account info:", { accIdx, accName });

      if (isNaN(amount) || amount === 0 || isNaN(accIdx)) {
        console.log("\u274C Opening Balance Add Button - Invalid input:", { amount, accIdx, isNaN_amount: isNaN(amount), isNaN_accIdx: isNaN(accIdx) });
        alert("Please enter a valid amount and account.");
        return;
      }

      // Check if account has already been added
      const existing = Array.from(entryList.children).some(e => parseInt(e.dataset.idx, 10) === accIdx);
      if (existing) {
        alert("This account was already added.");
        return;
      }

      console.log("ðŸ” Step 3: About to format amount for display:", amount);
      const formattedAmount = formatGermanNumber(amount);
      console.log("ðŸ” Step 4: Formatted amount:", formattedAmount);

      // create a new entry with German number formatting
      const entry = document.createElement("div");
      entry.textContent = `${accName}: ${formattedAmount}`;
      entry.dataset.idx = accIdx;
      entry.dataset.amount = amount; // Store the raw number

      console.log("ðŸ” Step 5: Created entry with dataset.amount:", entry.dataset.amount, "Type:", typeof entry.dataset.amount);

      // add delete button
      const delBtn = document.createElement("button");
      delBtn.textContent = "\u274C";
      delBtn.className = "btn-small";
      delBtn.onclick = () => entry.remove();
      entry.appendChild(delBtn);

      entryList.appendChild(entry);

      // reset input fields
      popup.querySelector("#openingBalanceAmount").value = "";
      popup.querySelector("#openingBalanceAccount").selectedIndex = 0;

      console.log("ðŸ” Step 6: Entry added successfully");
    });
  }

  // confirm opening balance
  if (confirmBtn) {
    confirmBtn.addEventListener("click", function () {
      const entryList = popup.querySelector(".openingBalanceEntryList");
      const companyTable = popup._companyTable;

      // first: check, if there are values in input fields sind and add them automatically
      const amountField = popup.querySelector("#openingBalanceAmount");
      const accountField = popup.querySelector("#openingBalanceAccount");
      const inputValue = amountField.value;
      console.log("ðŸ” Opening Balance Confirm - Raw input value:", inputValue);

      const amount = parseGermanNumber(inputValue);
      console.log("ðŸ” Opening Balance Confirm - Parsed amount:", amount);

      const accIdx = parseInt(accountField.value, 10);

      if (!isNaN(amount) && amount !== 0 && !isNaN(accIdx)) {
        const accName = accountField.selectedOptions[0]?.textContent;

        // check, if account has already been added
        const existing = Array.from(entryList.children).some(e => parseInt(e.dataset.idx, 10) === accIdx);
        if (!existing) {
          console.log("ðŸ” Opening Balance Confirm - Creating entry with amount:", amount);
          // automatically create new entry with German number formatting
          const entry = document.createElement("div");
          entry.textContent = `${accName}: ${formatGermanNumber(amount)}`;
          entry.dataset.idx = accIdx;
          entry.dataset.amount = amount;

          // add delete button
          const delBtn = document.createElement("button");
          delBtn.textContent = "\u274C";
          delBtn.className = "btn-small";
          delBtn.onclick = () => entry.remove();
          entry.appendChild(delBtn);

          entryList.appendChild(entry);

          // set the input fields back
          amountField.value = "";
          accountField.selectedIndex = 0;
        }
      }

      //check if there is at least 1 entry
      const entries = Array.from(entryList.children);
      if (entries.length < 1) {
        alert("Please add at least one account entry.");
        return;
      }

      // create new row for opening balance
      const newRow = Array(companyTable.headers.length + 1).fill("");
      newRow[0] = "Opening Balance";
      entries.forEach(e => {
        const idx = parseInt(e.dataset.idx, 10);
        // The dataset.amount already contains the correct parsed number as string
        // We need to convert it back to number, but it's already in correct format
        const amount = Number(e.dataset.amount);
        console.log("ðŸ” Opening Balance Final - Entry idx:", idx, "amount:", amount, "dataset.amount:", e.dataset.amount);
        if (!isNaN(idx) && !isNaN(amount)) {
          // Store the raw numeric value, let _render() handle formatting
          newRow[idx + 1] = amount;
          console.log("ðŸ” Opening Balance Final - Stored in newRow[" + (idx + 1) + "]:", amount);
        }
      });

      // replace the opening balance line or add it
      const existingIdx = companyTable.data.findIndex(r => (r[0] || "").toLowerCase().includes("opening balance"));
      if (existingIdx >= 0) {
        companyTable.data[existingIdx] = newRow;
      } else {
        companyTable.data.unshift(newRow);
      }

      companyTable._render(); //re-render company table
      hideOpeningBalancePopup(); //hide pop-up
    });
  }

  // Stop and close pop-up
  if (cancelBtn) {
    cancelBtn.addEventListener("click", hideOpeningBalancePopup);
  }
});

// ========== SUPPLY CHAIN DASHBOARD FILTER FUNCTIONALITY ==========
function initSupplyChainFilters() {
  const filterCompany = document.getElementById("filterCompany");
  const filterView = document.getElementById("filterView");

  if (!filterCompany || !filterView) {
    console.log("âš ï¸ Filter elements not found - not on Supply Chain page");
    return;
  }

  console.log("âœ… Filter elements found, initializing...");

  // Helper function to convert company value to company name
  function getCompanyNameFromId(companyId) {
    const mapping = {
      "electronics": "Electronics Supplier",
      "autohaus": "Autohaus Karlsruhe",
      "car": "Car Manufacturer",
      "seat": "Seat Manufacturer",
      "rental": "Rental Company"
    };
    return mapping[companyId] || companyId;
  }

  // Function to apply filters
  function applyFilters() {
    const selectedCompany = filterCompany.value;
    const selectedView = filterView.value;

    console.log("ðŸ” Applying filters:", { company: selectedCompany, view: selectedView });

    // ===== Filter COâ‚‚ TABLE =====
    const co2Table = document.querySelector(".table-co2");
    if (co2Table) {
      const co2Rows = co2Table.querySelectorAll("tr[data-company]");
      console.log("CO2 rows found:", co2Rows.length);
      co2Rows.forEach(row => {
        const company = row.getAttribute("data-company");
        const shouldShowCompany = selectedCompany === "all" || company === selectedCompany;
        const shouldShowView = selectedView === "both" || selectedView === "co2";

        row.style.display = (shouldShowCompany && shouldShowView) ? "" : "none";
      });
    }

    // ===== Filter CASHFLOW TABLE =====
    const cashTable = document.querySelector(".table-cash");
    if (cashTable) {
      const cashRows = cashTable.querySelectorAll("tr[data-company]");
      console.log("Cash rows found:", cashRows.length);
      cashRows.forEach(row => {
        const company = row.getAttribute("data-company");
        const shouldShowCompany = selectedCompany === "all" || company === selectedCompany;
        const shouldShowView = selectedView === "both" || selectedView === "cash";

        row.style.display = (shouldShowCompany && shouldShowView) ? "" : "none";
      });
    }

    // ===== Filter COMPANY SECTIONS (Supply Chain Tables) =====
    const companySections = document.querySelectorAll(".company-section");
    console.log("Company sections found:", companySections.length);
    companySections.forEach(section => {
      const companyName = section.getAttribute("data-company");
      const shouldShowCompany = selectedCompany === "all" || companyName === getCompanyNameFromId(selectedCompany);
      const shouldShow = shouldShowCompany && (selectedView === "both");
      section.style.display = shouldShow ? "" : "none";
    });

    // ===== Filter STAT CARDS (CO2 and Cash totals) =====
    const statCards = document.querySelectorAll(".stat-card");
    statCards.forEach((card, index) => {
      const isCo2Card = index < 2;
      const isCashCard = index >= 2;

      let shouldShow = false;
      if (selectedView === "both") {
        shouldShow = true;
      } else if (selectedView === "co2" && isCo2Card) {
        shouldShow = true;
      } else if (selectedView === "cash" && isCashCard) {
        shouldShow = true;
      }

      card.style.display = shouldShow ? "" : "none";
    });

    // ===== Filter CHART BOXES =====
    const chartBoxes = document.querySelectorAll(".chart-box");
    chartBoxes.forEach((box, index) => {
      const isCo2Box = index === 0;
      const isCashBox = index === 1;

      let shouldShow = false;
      if (selectedView === "both") {
        shouldShow = true;
      } else if (selectedView === "co2" && isCo2Box) {
        shouldShow = true;
      } else if (selectedView === "cash" && isCashBox) {
        shouldShow = true;
      }

      box.style.display = shouldShow ? "" : "none";
    });

    // ===== Filter SECTION TITLES =====
    const sectionTitles = document.querySelectorAll(".section-title");
    sectionTitles.forEach((title, index) => {
      const isCo2Title = index === 0;
      const isCashTitle = index === 1;

      let shouldShow = false;
      if (selectedView === "both") {
        shouldShow = true;
      } else if (selectedView === "co2" && isCo2Title) {
        shouldShow = true;
      } else if (selectedView === "cash" && isCashTitle) {
        shouldShow = true;
      }

      title.style.display = shouldShow ? "" : "none";
    });

    console.log("âœ… Filters applied successfully");
  }

  // Add event listeners
  filterCompany.addEventListener("change", applyFilters);
  filterView.addEventListener("change", applyFilters);

  // Initial filter on page load
  applyFilters();

  console.log("âœ… Supply Chain filters ready");
}

// Initialize when DOM is ready
if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", initSupplyChainFilters);
} else {
  initSupplyChainFilters();
}

// Function to close the opening balance pop-up
function hideOpeningBalancePopup() {
  document.getElementById("overlay").style.display = "none";
  document.getElementById("openingBalancePopup").style.display = "none";
}

/* =========================================================
 *  INBOX (Variante B) â€“ Sidebar + EmpfÃ¤nger bucht selbst
 * =======================================================*/

(function inboxModule() {
  // --- helpers ---
  const $ = (id) => document.getElementById(id);

  function getWorldIdOrNull() {
    if (typeof window.currentWorldId !== "undefined" && window.currentWorldId) return window.currentWorldId;
    return null; // singleplayer â†’ null ist OK (db.php liefert dann trotzdem EintrÃ¤ge des Users, wenn du worldId optional lÃ¤sst)
  }

  function findCompanyTableByCompanyId(companyId) {
    const id = parseInt(companyId, 10);
    if (!Array.isArray(window._companyTables)) return null;
    return window._companyTables.find(c => parseInt(c.companyId, 10) === id) || null;
  }

  function safeParseJSON(x) {
    try { return JSON.parse(x); } catch { return null; }
  }

  // --- sidebar open/close ---
  function openSidebar() {
    const sidebar = $("inbox-sidebar");
    const backdrop = $("inbox-backdrop");
    if (!sidebar || !backdrop) return;

    backdrop.style.display = "block";
    sidebar.style.display = "block";
    loadInbox();
  }

  function closeSidebar() {
    const sidebar = $("inbox-sidebar");
    const backdrop = $("inbox-backdrop");
    if (!sidebar || !backdrop) return;

    sidebar.style.display = "none";
    backdrop.style.display = "none";
  }

  // --- API calls ---
  function loadInbox() {
    const list = $("inbox-list");
    const emptyMsg = $("inbox-empty-msg");
    if (!list) return;

    list.innerHTML = `<div style="color:#777;font-size:0.9rem;">Loading inbox...</div>`;
    if (emptyMsg) emptyMsg.style.display = "none";

    const payload = { command: "getInbox" };
    const wid = getWorldIdOrNull();
    if (wid) payload.worldId = wid;

    fetch("db.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload)
    })
      .then(r => r.json())
      .then(res => {
        if (res.status !== "success") {
          console.error("[Inbox] getInbox error:", res);
          list.innerHTML = `<div style="color:#c00;font-size:0.9rem;">Error loading inbox.</div>`;
          return;
        }
        renderInbox(res.inbox || []);
      })
      .catch(err => {
        console.error("[Inbox] getInbox fetch error:", err);
        list.innerHTML = `<div style="color:#c00;font-size:0.9rem;">Error loading inbox.</div>`;
      });
  }

  function completeInboxEntry(inboxId) {
    return fetch("db.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ command: "completeInboxEntry", inboxId })
    })
      .then(r => r.json())
      .then(res => {
        if (res.status !== "success") {
          console.error("[Inbox] completeInboxEntry error:", res);
          return false;
        }
        return true;
      })
      .catch(err => {
        console.error("[Inbox] completeInboxEntry fetch error:", err);
        return false;
      });
  }

  // --- booking modal (created dynamically, so you donâ€™t have to edit PHP) ---
  function ensureBookModal() {
    if ($("inbox-book-modal")) return;

    const backdrop = document.createElement("div");
    backdrop.id = "inbox-book-backdrop";
    backdrop.style.cssText = `
      display:none; position:fixed; inset:0;
      background: rgba(0,0,0,0.40);
      z-index:100001;
    `;

    const modal = document.createElement("div");
    modal.id = "inbox-book-modal";
    modal.style.cssText = `
      display:none;
      position:fixed;
      top:70px;
      left:50%;
      transform:translateX(-50%);
      width: min(880px, calc(100vw - 24px));
      max-height: calc(100vh - 120px);
      overflow:auto;
      background:#fff;
      border-radius:12px;
      box-shadow:0 10px 40px rgba(0,0,0,0.25);
      z-index:100002;
      padding:14px 16px;
    `;

    modal.innerHTML = `
      <div style="display:flex;justify-content:space-between;gap:12px;align-items:center;margin-bottom:10px;">
        <div>
          <div style="font-weight:800;font-size:1.05rem;">Book invoice</div>
          <div id="inbox-book-subtitle" style="color:#666;font-size:0.9rem;"></div>
        </div>
        <div style="display:flex;gap:8px;">
          <button id="inbox-book-cancel" class="btn-small grey" type="button">Cancel</button>
          <button id="inbox-book-confirm" class="btn-small" type="button">Book</button>
        </div>
      </div>

      <div id="inbox-book-body"></div>
      <div id="inbox-book-hint" style="margin-top:10px;color:#777;font-size:0.85rem;"></div>
    `;

    document.body.appendChild(backdrop);
    document.body.appendChild(modal);

    backdrop.addEventListener("click", closeBookModal);
    $("inbox-book-cancel").addEventListener("click", closeBookModal);
    document.addEventListener("keydown", (e) => { if (e.key === "Escape") closeBookModal(); });
  }

  function openBookModal(entry) {
    ensureBookModal();

    const b = $("inbox-book-backdrop");
    const m = $("inbox-book-modal");
    const body = $("inbox-book-body");
    const subtitle = $("inbox-book-subtitle");
    const hint = $("inbox-book-hint");

    if (!b || !m || !body) return;

    // receiver company table
    const receiverTable = findCompanyTableByCompanyId(entry.receiver_company_id);
    if (!receiverTable) {
      alert("Receiver company table not found in UI. Make sure you loaded companies from DB (so companyId exists).");
      return;
    }

    // payload parse
    const fin = entry.financial_payload ? (safeParseJSON(entry.financial_payload) || []) : [];
    const co2 = entry.carbon_payload ? (safeParseJSON(entry.carbon_payload) || []) : [];

    subtitle.textContent = `${entry.sender_company_name} \u2192 ${entry.receiver_company_name} · ${entry.description || ""}`;

    // build selectable accounts
    const receiverHeaders = Array.isArray(receiverTable.headers) ? receiverTable.headers : [];

    // simple filters
    const finAccounts = receiverHeaders.filter(h => !String(h).includes("(CO2)"));
    const co2Accounts = receiverHeaders.filter(h => String(h).includes("(CO2)"));

    function rowLine(label, amount, accountOptions, defaultSignPlus = true, isCarbon = false, senderScope = null) {
      const wrap = document.createElement("div");
      wrap.style.cssText = "display:grid;grid-template-columns: 1fr 120px 90px 1fr;gap:8px;align-items:center;margin:6px 0;padding:8px;border:1px solid #eee;border-radius:10px;background:#fafafa;";

      const left = document.createElement("div");
      left.style.fontWeight = "700";
      left.textContent = label;

      const amt = document.createElement("div");
      amt.style.fontVariantNumeric = "tabular-nums";
      amt.style.textAlign = "right";
      amt.textContent = formatGermanNumber(amount);

      const sign = document.createElement("select");
      sign.innerHTML = `
        <option value="plus"${defaultSignPlus ? " selected" : ""}>+</option>
        <option value="minus"${!defaultSignPlus ? " selected" : ""}>-</option>
      `;

      const sel = document.createElement("select");
      sel.style.width = "100%";
      sel.innerHTML = `<option value="">-- choose account --</option>` + accountOptions.map(a => `<option value="${String(a).replaceAll('"', '&quot;')}">${a}</option>`).join("");

      wrap.appendChild(left);
      wrap.appendChild(amt);
      wrap.appendChild(sign);
      wrap.appendChild(sel);

      // Add scope selector for carbon entries
      let scopeSel = null;
      if (isCarbon) {
        const scopeWrap = document.createElement("div");
        scopeWrap.style.cssText = "grid-column: 1 / -1; margin-top: 6px; padding: 8px; background: #f0f8ff; border-radius: 6px;";

        const scopeLabel = document.createElement("div");
        scopeLabel.style.cssText = "font-size: 0.85rem; font-weight: 600; margin-bottom: 4px;";
        scopeLabel.textContent = `Carbon Scope${senderScope ? ` (Sender: Scope ${senderScope})` : ''}:`;

        scopeSel = document.createElement("select");
        scopeSel.style.width = "100%";
        // Default to Scope 3 for receiver, but allow change
        const defaultScope = senderScope || '3';
        scopeSel.innerHTML = `
          <option value="1"${defaultScope === '1' ? ' selected' : ''}>Scope 1 - Direct Emissions</option>
          <option value="2"${defaultScope === '2' ? ' selected' : ''}>Scope 2 - Indirect Energy</option>
          <option value="3"${defaultScope === '3' ? ' selected' : ''}>Scope 3 - Supply Chain (Default)</option>
        `;

        scopeWrap.appendChild(scopeLabel);
        scopeWrap.appendChild(scopeSel);
        wrap.appendChild(scopeWrap);
      }

      // store in dataset
      wrap._get = () => ({
        sign: sign.value,
        account: sel.value,
        amount: num,
        scope: scopeSel ? scopeSel.value : null
      });

      return wrap;
    }

    body.innerHTML = "";

    const finTitle = document.createElement("div");
    finTitle.style.cssText = "font-weight:800;margin-top:4px;margin-bottom:6px;";
    finTitle.textContent = "Financial booking (choose your target accounts):";
    body.appendChild(finTitle);

    const finLines = [];
    fin.forEach((x, i) => {
      const label = `${x.account || ("Line " + (i + 1))}`;
      const line = rowLine(label, x.amount, finAccounts, true);
      finLines.push(line);
      body.appendChild(line);
    });

    if (Array.isArray(co2) && co2.length) {
      const co2Title = document.createElement("div");
      co2Title.style.cssText = "font-weight:800;margin-top:14px;margin-bottom:6px;";
      co2Title.textContent = "Carbon booking (choose your CO2 accounts):";
      body.appendChild(co2Title);

      const co2Lines = [];
      co2.forEach((x, i) => {
        const label = `${x.account || ("CO2 Line " + (i + 1))}`;
        const senderScope = x.scope || null; // Get sender's scope if available
        const line = rowLine(label, x.amount, co2Accounts, true, true, senderScope); // isCarbon=true
        co2Lines.push(line);
        body.appendChild(line);
      });
      body._co2Lines = co2Lines;
    } else {
      body._co2Lines = [];
    }

    body._finLines = finLines;
    body._entry = entry;
    body._receiverTable = receiverTable;

    hint.textContent = "Tip: After booking, click 'Save to Database' if you want to persist the booked transaction.";

    // bind confirm
    const confirmBtn = $("inbox-book-confirm");
    confirmBtn.onclick = async () => {
      // validate selections
      const finSel = body._finLines.map(l => l._get());
      const co2Sel = (body._co2Lines || []).map(l => l._get());

      const missing = [...finSel, ...co2Sel].some(x => !x.account);
      if (missing) {
        alert("Please choose an account for every line.");
        return;
      }

      // create new row in receiver table
      const receiver = body._receiverTable;
      const newRow = Array(receiver.headers.length + 1).fill("");
      newRow[0] = `Invoice: ${entry.sender_company_name} - ${entry.description || ""}`;

      function applyLine(selLine) {
        const idx = receiver.headers.findIndex(h => String(h) === String(selLine.account));
        if (idx < 0) return;

        const signed = selLine.sign === "minus" ? -Math.abs(selLine.amount) : Math.abs(selLine.amount);
        newRow[idx + 1] = signed;
      }

      finSel.forEach(applyLine);
      co2Sel.forEach(applyLine);

      receiver.data.push(newRow);
      receiver._render();

      // mark done in backend
      const ok = await completeInboxEntry(entry.id);
      if (ok) loadInbox();

      closeBookModal();
    };

    b.style.display = "block";
    m.style.display = "block";
  }

  function closeBookModal() {
    const b = $("inbox-book-backdrop");
    const m = $("inbox-book-modal");
    if (b) b.style.display = "none";
    if (m) m.style.display = "none";
  }

  // --- render sidebar cards ---
  function renderInbox(entries) {
    const list = $("inbox-list");
    const emptyMsg = $("inbox-empty-msg");
    if (!list) return;

    list.innerHTML = "";

    if (!entries || entries.length === 0) {
      if (emptyMsg) emptyMsg.style.display = "block";
      return;
    }
    if (emptyMsg) emptyMsg.style.display = "none";

    entries.forEach(entry => {
      const fin = entry.financial_payload ? (safeParseJSON(entry.financial_payload) || []) : [];
      const co2 = entry.carbon_payload ? (safeParseJSON(entry.carbon_payload) || []) : [];

      const card = document.createElement("div");
      card.style.cssText = "border:1px solid #eee;border-radius:12px;padding:12px;background:#fafafa;";

      const header = document.createElement("div");
      header.innerHTML = `
        <div style="font-weight:800;">${entry.sender_company_name} \u2192 ${entry.receiver_company_name}</div>
        <div style="color:#333;font-style:italic;margin-top:2px;">${entry.description || ""}</div>
        <div style="color:#777;font-size:0.82rem;margin-top:4px;">${entry.created_at || ""}</div>
      `;
      card.appendChild(header);

      // Financial details section
      if (Array.isArray(fin) && fin.length > 0) {
        const finSection = document.createElement("div");
        finSection.style.cssText = "margin-top:12px;padding:10px;background:#fff;border-radius:8px;border:1px solid #e0e0e0;";

        const finTitle = document.createElement("div");
        finTitle.style.cssText = "font-weight:700;font-size:0.85rem;margin-bottom:6px;color:#009682;";
        finTitle.textContent = "💰 Financial Booking:";
        finSection.appendChild(finTitle);

        const finTable = document.createElement("div");
        finTable.style.cssText = "display:flex;flex-direction:column;gap:4px;";

        fin.forEach(x => {
          const row = document.createElement("div");
          row.style.cssText = "display:flex;justify-content:space-between;align-items:center;padding:4px 6px;background:#f5f5f5;border-radius:6px;";

          const accountSpan = document.createElement("span");
          accountSpan.style.cssText = "font-size:0.85rem;font-weight:500;";
          accountSpan.textContent = x.account || "Unknown Account";

          const amountSpan = document.createElement("span");
          amountSpan.style.cssText = "font-size:0.9rem;font-weight:600;color:#009682;";
          amountSpan.textContent = formatGermanNumber(x.amount) + " EUR";

          row.appendChild(accountSpan);
          row.appendChild(amountSpan);
          finTable.appendChild(row);
        });

        finSection.appendChild(finTable);
        card.appendChild(finSection);
      }

      // Carbon details section
      if (Array.isArray(co2) && co2.length > 0) {
        const co2Section = document.createElement("div");
        co2Section.style.cssText = "margin-top:8px;padding:10px;background:#fff;border-radius:8px;border:1px solid #e0e0e0;";

        const co2Title = document.createElement("div");
        co2Title.style.cssText = "font-weight:700;font-size:0.85rem;margin-bottom:6px;color:#2196F3;";
        co2Title.textContent = "🌍 Carbon Emission:";
        co2Section.appendChild(co2Title);

        const co2Table = document.createElement("div");
        co2Table.style.cssText = "display:flex;flex-direction:column;gap:4px;";

        co2.forEach(x => {
          const row = document.createElement("div");
          row.style.cssText = "display:flex;justify-content:space-between;align-items:center;padding:4px 6px;background:#f5f5f5;border-radius:6px;";

          const accountSpan = document.createElement("span");
          accountSpan.style.cssText = "font-size:0.85rem;font-weight:500;";
          accountSpan.textContent = x.account || "Unknown CO2 Account";

          const amountSpan = document.createElement("span");
          amountSpan.style.cssText = "font-size:0.9rem;font-weight:600;color:#2196F3;";
          amountSpan.textContent = formatGermanNumber(x.amount) + " tCO2";

          row.appendChild(accountSpan);
          row.appendChild(amountSpan);
          co2Table.appendChild(row);
        });

        co2Section.appendChild(co2Table);
        card.appendChild(co2Section);
      }

      const actions = document.createElement("div");
      actions.style.cssText = "display:flex;gap:8px;margin-top:10px;";

      const doneBtn = document.createElement("button");
      doneBtn.className = "btn-small";
      doneBtn.textContent = "Mark as done";
      doneBtn.addEventListener("click", async () => {
        const ok = await completeInboxEntry(entry.id);
        if (ok) loadInbox();
      });

      actions.appendChild(doneBtn);
      card.appendChild(actions);

      list.appendChild(card);
    });
  }

  // --- bind UI once ---
  function bindInboxUI() {
    const toggleBtn = $("inbox-toggle-btn");
    const backdrop = $("inbox-backdrop");
    const closeBtn = $("inbox-close-btn");
    const refreshBtn = $("inbox-refresh-btn");

    if (!toggleBtn) {
      console.warn("[Inbox] inbox-toggle-btn not found in buildyourworld.php");
      return;
    }

    if (toggleBtn._inboxBound) return;
    toggleBtn._inboxBound = true;

    toggleBtn.addEventListener("click", () => {
      const sidebar = $("inbox-sidebar");
      const open = sidebar && getComputedStyle(sidebar).display !== "none";
      if (open) closeSidebar();
      else openSidebar();
    });

    if (backdrop) backdrop.addEventListener("click", closeSidebar);
    if (closeBtn) closeBtn.addEventListener("click", closeSidebar);
    if (refreshBtn) refreshBtn.addEventListener("click", loadInbox);
  }

  // init
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", bindInboxUI);
  } else {
    bindInboxUI();
  }
})();

// =========================================================
// COMPANY OVERVIEW - Show all companies in current world
// =========================================================
async function loadAndDisplayCompanyOverview(passedToken = null) {
  const overview = document.getElementById('companyOverview');
  const list = document.getElementById('companyList');
  const body = document.getElementById('companyOverviewBody');
  const indicator = document.getElementById('worldModeIndicator');

  if (!overview || !list) return;

  const worldId = window.currentWorldId;
  if (!worldId) {
    overview.style.display = 'none';
    if (body) body.style.display = 'block';
    overview.dataset.collapsed = 'false';
    return;
  }

  const world = (window._worlds || []).find(w => Number(w.id) === worldId);
  if (!world) {
    overview.style.display = 'none';
    if (body) body.style.display = 'block';
    overview.dataset.collapsed = 'false';
    return;
  }

  // Set world mode indicator
  const isMulti = Number(world.is_multi_user) === 1;
  if (indicator) {
    indicator.textContent = isMulti ? 'MULTIPLAYER' : 'SINGLEPLAYER';
    indicator.style.background = isMulti ? '#2196F3' : '#4CAF50';
    indicator.style.color = '#fff';
  }

  const myToken = passedToken ?? ++window._currentLoadToken;

  try {
    const res = await fetch('db.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        command: 'getCompaniesForWorldId',
        worldId: worldId
      })
    }).then(r => r.json());

    if (myToken !== window._currentLoadToken) {
      console.warn("loadAndDisplayCompanyOverview: discarding stale result");
      return;
    }

    if (res.status !== 'success') {
      list.innerHTML = '<div style="color:#c00;">Error loading companies.</div>';
      overview.style.display = 'block';
      if (body && overview.dataset.collapsed === 'true') {
        body.style.display = 'none';
      }
      return;
    }

    const savedCompanies = res.companies || [];
    const localTables = window._companyTables || [];
    const localCompanyIds = localTables
      .map(ct => Number(ct.companyId))
      .filter(id => id > 0);
    const localUnsavedCompanies = localTables
      .filter(ct => !ct.companyId || Number(ct.companyId) <= 0 || Number.isNaN(Number(ct.companyId)))
      .map(ct => ({
        id: null,
        name: ct.companyName,
        isLocalUnsaved: true,
        isOwner: true,
        owner_avatar_id: ct.ownerAvatarId || 1,
        owner_display_name: ct.ownerDisplayName || 'Company owner'
      }));
    const savedCompanyCards = savedCompanies.map(company => ({
      ...company,
      isLocalUnsaved: false,
      isOwner: Object.prototype.hasOwnProperty.call(company, 'is_owner')
        ? Number(company.is_owner) === 1
        : localCompanyIds.includes(Number(company.id))
    }));
    const savedNames = new Set(savedCompanyCards.map(company => String(company.name || '').toLowerCase()));
    const companies = [
      ...savedCompanyCards,
      ...localUnsavedCompanies.filter(company => !savedNames.has(String(company.name || '').toLowerCase()))
    ];

    if (companies.length === 0) {
      list.innerHTML = `
        <div class="company-empty-state">
          <div class="company-empty-visual">
            <i class="material-icons">business</i>
          </div>
          <h4>No companies yet.</h4>
          <p>Start by creating a new company.</p>
          <div class="company-empty-actions">
            <button type="button" class="sg-btn" onclick="showAddCompany()">
              <i class="material-icons">add</i>
              New Company
            </button>
          </div>
        </div>
      `;
      overview.style.display = 'block';
      if (body && overview.dataset.collapsed === 'true') {
        body.style.display = 'none';
      }
      return;
    }

    list.innerHTML = '';
    companies.forEach(company => {
      const isOwner = company.isOwner;

      const card = document.createElement('div');
      card.style.cssText = 'padding: 8px 10px; border: 1px solid #dfe8ea; border-radius: 8px; background: #f8fbfb; display: flex; align-items: center; gap: 10px; min-height: 40px; transition: all 0.15s ease;';
      card.addEventListener('mouseenter', () => {
        card.style.borderColor = '#c5d5d8';
        card.style.background = '#f2f7f7';
      });
      card.addEventListener('mouseleave', () => {
        card.style.borderColor = '#dfe8ea';
        card.style.background = '#f8fbfb';
      });

      const nameSpan = document.createElement('span');
      nameSpan.style.cssText = 'min-width: 0; overflow: hidden; color: #172233; font-size: 0.86rem; font-weight: 850; text-overflow: ellipsis; white-space: nowrap; flex: 1;';
      nameSpan.textContent = company.name;

      const ownerAvatar = document.createElement('img');
      ownerAvatar.src = companyOwnerAvatarSrc(company.owner_avatar_id || company.ownerAvatarId || 1);
      ownerAvatar.alt = '';
      ownerAvatar.title = `Owner: ${String(company.owner_display_name || company.ownerDisplayName || 'Company owner')}`;
      ownerAvatar.setAttribute('aria-hidden', 'true');
      ownerAvatar.style.cssText = 'width: 26px; height: 26px; border-radius: 50%; object-fit: cover; flex: 0 0 26px; background: #e8f6f4; border: 1px solid rgba(0,150,130,0.22); box-shadow: 0 2px 6px rgba(15,23,42,0.10);';

      const badge = document.createElement('span');
      badge.style.cssText = 'display: inline-flex; align-items: center; height: 24px; padding: 0 8px; border-radius: 6px; font-size: 0.7rem; font-weight: 850; text-transform: uppercase; letter-spacing: 0.5px;';
      if (isOwner) {
        badge.textContent = company.isLocalUnsaved ? 'Local' : 'Your Company';
        badge.style.background = '#4CAF50';
        badge.style.color = '#ffffff';
      } else {
        badge.textContent = 'Read-only';
        badge.style.background = '#e2e8f0';
        badge.style.color = '#64748b';
      }

      card.appendChild(ownerAvatar);
      card.appendChild(nameSpan);
      card.appendChild(badge);
      
      if (isOwner) {
        const deleteBtn = document.createElement('button');
        deleteBtn.type = 'button';
        deleteBtn.style.cssText = 'display: inline-flex; align-items: center; justify-content: center; height: 26px; padding: 0 12px; border: none; border-radius: 6px; background: #e53935; color: #ffffff; font-size: 0.8rem; font-weight: 700; cursor: pointer; transition: all 0.15s ease; margin-left: auto;';
        deleteBtn.textContent = 'Delete';
        deleteBtn.onmouseover = () => { deleteBtn.style.background = '#c62828'; };
        deleteBtn.onmouseout = () => { deleteBtn.style.background = '#e53935'; };
        deleteBtn.onclick = async () => {
          if (confirm(`Are you sure you want to delete ${company.name}? This will permanently delete all its transactions and data.`)) {
            if (company.id) {
              try {
                const res = await fetch("db.php", {
                  method: "POST",
                  headers: {"Content-Type": "application/json"},
                  body: JSON.stringify({ command: "deleteCompany", companyId: company.id })
                }).then(r => r.json());
                
                if (res.status === 'success') {
                  if (window._companyTables) {
                    const idx = window._companyTables.findIndex(ct => Number(ct.companyId) === Number(company.id));
                    if (idx !== -1) {
                      const ct = window._companyTables[idx];
                      if (ct.wrapper && ct.wrapper.parentNode) ct.wrapper.parentNode.removeChild(ct.wrapper);
                      if (ct.popupDiv && ct.popupDiv.parentNode) ct.popupDiv.parentNode.removeChild(ct.popupDiv);
                      window._companyTables.splice(idx, 1);
                    }
                  }
                  await applyWorldContext(window.currentWorldId);
                } else {
                  alert("Error deleting company: " + res.message);
                }
              } catch (err) {
                alert("Network error.");
              }
            } else {
              if (window._companyTables) {
                const idx = window._companyTables.findIndex(ct => ct.companyName === company.name && (!ct.companyId || Number(ct.companyId) <= 0 || Number.isNaN(Number(ct.companyId))));
                if (idx !== -1) {
                  const ct = window._companyTables[idx];
                  if (ct.wrapper && ct.wrapper.parentNode) ct.wrapper.parentNode.removeChild(ct.wrapper);
                  if (ct.popupDiv && ct.popupDiv.parentNode) ct.popupDiv.parentNode.removeChild(ct.popupDiv);
                  window._companyTables.splice(idx, 1);
                }
              }
              await applyWorldContext(window.currentWorldId);
            }
          }
        };
        card.appendChild(deleteBtn);
      }
      
      list.appendChild(card);
    });

    overview.style.display = 'block';
    if (body && overview.dataset.collapsed === 'true') {
      body.style.display = 'none';
    }

  } catch (err) {
    console.error('[CompanyOverview] Error:', err);
    list.innerHTML = '<div style="color:#c00;">Error loading companies.</div>';
    overview.style.display = 'block';
    if (body && overview.dataset.collapsed === 'true') {
      body.style.display = 'none';
    }
  }
}

// Scroll to a specific company table
function scrollToCompanyTable(companyId, readOnly = false) {
  const companyTable = (window._companyTables || []).find(ct => Number(ct.companyId) === companyId);

  if (!companyTable || !companyTable.container) {
    alert('Company not loaded in UI. Please ensure the company is saved to database and reload the page.');
    return;
  }

  // Scroll to the company
  companyTable.container.scrollIntoView({ behavior: 'smooth', block: 'start' });

  // Highlight briefly
  const originalBg = companyTable.container.style.background;
  companyTable.container.style.background = '#fff9c4';
  companyTable.container.style.transition = 'background 0.3s';

  setTimeout(() => {
    companyTable.container.style.background = originalBg;
  }, 2000);

  // If read-only, show message
  if (readOnly) {
    // Check if already in read-only mode
    if (!companyTable.readOnlyMode) {
      showCompanyReadOnlyNotice(companyTable);
    }
  }
}

// Show read-only notice for a company
function showCompanyReadOnlyNotice(companyTable) {
  if (!companyTable || !companyTable.container) return;

  const existingNotice = companyTable.container.querySelector('.read-only-notice');
  if (existingNotice) return; // Already shown

  const notice = document.createElement('div');
  notice.className = 'read-only-notice';
  notice.style.cssText = 'padding:10px 14px; background:#fffde7; border:1px solid #fbc02d; border-radius:8px; margin-bottom:12px; display:flex; align-items:center; gap:10px;';
  notice.innerHTML = `
    <span style="font-size:1.2rem;">🔒</span>
    <span style="flex:1; font-size:0.9rem; color:#333;">
      <strong>Read-Only Mode:</strong> You are viewing another user's company. You cannot make changes.
    </span>
  `;

  companyTable.container.insertBefore(notice, companyTable.container.firstChild);
  companyTable.readOnlyMode = true;

  // Disable all inputs and buttons in this company
  disableCompanyControls(companyTable);
}

// Disable all interactive elements for a company
function disableCompanyControls(companyTable) {
  if (!companyTable || !companyTable.container) return;

  // Disable buttons
  const buttons = companyTable.container.querySelectorAll('button');
  buttons.forEach(btn => {
    if (!btn.classList.contains('read-only-exempt')) {
      btn.disabled = true;
      btn.style.opacity = '0.5';
      btn.style.cursor = 'not-allowed';
    }
  });

  // Disable inputs
  const inputs = companyTable.container.querySelectorAll('input, select, textarea');
  inputs.forEach(input => {
    input.disabled = true;
    input.style.opacity = '0.7';
  });

  // Make table cells non-editable
  const cells = companyTable.container.querySelectorAll('td[contenteditable="true"]');
  cells.forEach(cell => {
    cell.contentEditable = 'false';
    cell.style.cursor = 'default';
  });
}

// Toggle company overview visibility
function initCompanyOverviewToggle() {
  const toggleBtn = document.getElementById('toggleCompanyOverview');
  const overview = document.getElementById('companyOverview');
  const body = document.getElementById('companyOverviewBody');

  if (!toggleBtn || !overview || !body) return;

  if (!toggleBtn._bound) {
    toggleBtn._bound = true;
    toggleBtn.addEventListener('click', () => {
      const isCollapsed = overview.dataset.collapsed === 'true';
      if (isCollapsed) {
        body.style.display = 'block';
        overview.dataset.collapsed = 'false';
        toggleBtn.innerHTML = '<span>Hide</span><i class="material-icons">expand_less</i>';
      } else {
        body.style.display = 'none';
        overview.dataset.collapsed = 'true';
        toggleBtn.innerHTML = '<span>Show Companies</span><i class="material-icons">expand_more</i>';
      }
    });
  }
}

// Initialize company overview on page load
(function initCompanyOverviewOnLoad() {
  // Account header tooltip logic
document.addEventListener("DOMContentLoaded", () => {
  if (!document.querySelector('.account-header-tooltip')) {
    const accountTooltip = document.createElement("div");
    accountTooltip.className = "account-header-tooltip";
    accountTooltip.setAttribute("role", "tooltip");
    document.body.appendChild(accountTooltip);
    
    function positionAccountTooltip(header) {
      const rect = header.getBoundingClientRect();
      const left = Math.min(window.innerWidth - 112, Math.max(112, rect.left + rect.width / 2));
      const top = Math.min(window.innerHeight - 44, rect.bottom + 10);
      accountTooltip.style.left = `${left}px`;
      accountTooltip.style.top = `${top}px`;
    }

    document.body.addEventListener("pointerover", (e) => {
      const header = e.target.closest(".account-head[data-tooltip]");
      if (header) {
        accountTooltip.textContent = header.dataset.tooltip || "";
        positionAccountTooltip(header);
        accountTooltip.classList.add("is-visible");
      }
    });

    document.body.addEventListener("pointermove", (e) => {
      const header = e.target.closest(".account-head[data-tooltip]");
      if (header) {
        positionAccountTooltip(header);
      }
    });

    document.body.addEventListener("pointerout", (e) => {
      const header = e.target.closest(".account-head[data-tooltip]");
      if (header) {
        accountTooltip.classList.remove("is-visible");
      }
    });
  }
});

// Column Visibility Logic for Balance Tables
window.initBalanceTableVisibility = function(table, toggleBtn, panel, showAllBtn, storageKey) {
  const ACCOUNT_OFFSET = 2;
  const hiddenAccountCols = new Set();
  
  function getCellElements(row) {
    return Array.from(row.children).filter(el => el.tagName === 'TH' || el.tagName === 'TD');
  }

  function loadHiddenColumns() {
    try {
      const saved = JSON.parse(localStorage.getItem(storageKey) || '[]');
      if (Array.isArray(saved)) {
        saved.forEach(value => {
          const col = Number(value);
          if (Number.isInteger(col) && col >= 0 && col < 50) hiddenAccountCols.add(col);
        });
      }
    } catch (error) {
      localStorage.removeItem(storageKey);
    }
  }

  function saveHiddenColumns() {
    localStorage.setItem(storageKey, JSON.stringify(Array.from(hiddenAccountCols)));
  }

  function getColumnMeta() {
    return Array.from(table.querySelectorAll('thead tr:last-child th.account-head')).map((header, accountIndex) => ({
      accountIndex,
      tableColumn: accountIndex + ACCOUNT_OFFSET,
      label: (header.dataset.shortLabel || header.textContent || '').trim(),
      full: header.dataset.tooltip || (header.textContent || '').trim()
    }));
  }

  function syncAccountValueTitles() {
    table.querySelectorAll('tbody td:not(:first-child):not(.tx-desc)').forEach(cell => {
      const value = (cell.textContent || '').trim();
      const parsed = window.BalanceCalculator
        ? window.BalanceCalculator.parseNumber(value)
        : Number(value.replace(/,/g, ''));
      const isLongNumber = value.length >= 9 && !Number.isNaN(parsed);

      if (isLongNumber) {
        cell.title = value;
        cell.dataset.balanceValueTitle = '1';
      } else if (cell.dataset.balanceValueTitle === '1') {
        cell.removeAttribute('title');
        delete cell.dataset.balanceValueTitle;
      }
    });
  }

  function applyVisibleColumns() {
    const metaCols = getColumnMeta();
    const totalCols = metaCols.length + ACCOUNT_OFFSET;
    const visibleCols = Array(totalCols).fill(true);
    
    hiddenAccountCols.forEach(accountIndex => {
      const tableColIndex = accountIndex + ACCOUNT_OFFSET;
      if (tableColIndex >= 0 && tableColIndex < totalCols) {
        visibleCols[tableColIndex] = false;
      }
    });

    // Custom Filter Hook
    if (typeof window.balanceTableCustomFilter === 'function') {
      window.balanceTableCustomFilter(table, visibleCols, metaCols, ACCOUNT_OFFSET);
    }

    // Update colgroup
    Array.from(table.querySelectorAll('colgroup col')).forEach((col, idx) => {
      col.style.display = visibleCols[idx] ? '' : 'none';
    });

    // Update widths via CSS variable
    const visibleAccountCount = visibleCols.reduce((count, visible, idx) => {
      return count + (idx >= ACCOUNT_OFFSET && visible ? 1 : 0);
    }, 0);
    table.style.setProperty('--visible-account-cols', String(Math.max(1, visibleAccountCount)));

    // Update colspans
    table.querySelectorAll('tr').forEach(row => {
      const cells = getCellElements(row);
      let colPos = 0;

      cells.forEach(cell => {
        if (!cell.dataset.origColspan) {
          cell.dataset.origColspan = cell.getAttribute('colspan') || '1';
        }
        const orig = parseInt(cell.dataset.origColspan, 10);
        const start = colPos;
        const end = colPos + orig - 1;

        let visCount = 0;
        for (let c = start; c <= end; c++) {
          if (c >= 0 && c < totalCols && visibleCols[c]) visCount++;
        }

        if (visCount === 0) {
          cell.style.display = 'none';
        } else {
          cell.style.display = '';
          cell.setAttribute('colspan', String(visCount));
        }
        colPos += orig;
      });
    });
    
    renderPanel(metaCols);
    syncAccountValueTitles();
  }

  function renderPanel(metaCols) {
    const hiddenCols = metaCols.filter(col => hiddenAccountCols.has(col.accountIndex));

    if (showAllBtn) {
      showAllBtn.style.display = hiddenCols.length > 0 ? 'inline-flex' : 'none';
    }

    if (!panel) return;
    
    const countBadge = toggleBtn?.querySelector('.hidden-column-count, #hiddenColumnCount');
    if (countBadge) {
      countBadge.textContent = hiddenCols.length;
      if (hiddenCols.length > 0) {
        countBadge.classList.add('has-hidden');
        countBadge.style.display = 'inline-flex';
      } else {
        countBadge.classList.remove('has-hidden');
        countBadge.style.display = 'none';
      }
    }

    if (hiddenCols.length === 0) {
      panel.innerHTML = '<div class="hidden-columns-empty">No hidden columns. Use the small minus button in a column header to hide one.</div>';
      return;
    }

    const grid = document.createElement('div');
    grid.className = 'hidden-columns-grid';

    hiddenCols.forEach(col => {
      const chip = document.createElement('div');
      chip.className = 'hidden-column-chip';

      const name = document.createElement('span');
      name.className = 'hidden-column-name';
      name.title = col.full;
      name.textContent = col.full && col.full !== col.label ? `${col.label} · ${col.full}` : col.label;

      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'hidden-column-show';
      button.dataset.accountIndex = String(col.accountIndex);
      button.textContent = 'Show';

      chip.append(name, button);
      grid.appendChild(chip);
    });

    const localShowAll = document.createElement('button');
    localShowAll.type = 'button';
    localShowAll.className = 'hidden-columns-show-all';
    localShowAll.textContent = 'Show all hidden columns';

    panel.innerHTML = '';
    panel.append(grid, localShowAll);
  }

  function enhanceAccountHeaders() {
    table.querySelectorAll('thead tr:last-child th.account-head').forEach((header, accountIndex) => {
      if (header.dataset.columnControlsReady === '1') return;
      
      const existingDelBtn = header.querySelector('.account-delete-btn');
      const label = header.dataset.shortLabel || (header.textContent || '').replace('\u00D7', '').trim();
      
      header.dataset.shortLabel = label;
      header.dataset.tooltip = header.dataset.tooltip || getAccountTooltipLabel(label);
      header.dataset.accountIndex = String(accountIndex);

      const wrapper = document.createElement('div');
      wrapper.className = 'account-head-content';

      const labelSpan = document.createElement('span');
      labelSpan.className = 'account-head-label';
      labelSpan.textContent = label;

      const actions = document.createElement('div');
      actions.className = 'account-head-actions';

      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'account-column-hide';
      button.dataset.accountIndex = String(accountIndex);
      button.setAttribute('aria-label', `Hide ${header.dataset.tooltip || label} column`);
      button.title = `Hide ${header.dataset.tooltip || label} column`;
      button.innerHTML = '<span class="material-icons" aria-hidden="true">visibility_off</span>';

      actions.appendChild(button);
      if (existingDelBtn) {
        existingDelBtn.innerHTML = '<span class="material-icons" aria-hidden="true">delete_outline</span>';
        actions.appendChild(existingDelBtn);
      }
      wrapper.append(labelSpan, actions);
      header.textContent = '';
      header.appendChild(wrapper);
      
      header.dataset.columnControlsReady = '1';
    });
  }

  function showAll() {
    hiddenAccountCols.clear();
    saveHiddenColumns();
    applyVisibleColumns();
    if (panel) panel.classList.remove('is-open');
    if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
  }

  enhanceAccountHeaders();
  loadHiddenColumns();

  const txDescToggle = table.querySelector('.tx-desc-column-toggle');
  if (txDescToggle && txDescToggle.dataset.collapseReady !== '1') {
    txDescToggle.dataset.collapseReady = '1';
    txDescToggle.addEventListener('click', event => {
      event.stopPropagation();
      const isCollapsed = table.classList.toggle('tx-desc-collapsed');
      txDescToggle.textContent = isCollapsed ? 'Show' : 'Hide';
      txDescToggle.setAttribute('aria-label', isCollapsed
        ? 'Show transaction description column'
        : 'Hide transaction description column');
      txDescToggle.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
      txDescToggle.title = isCollapsed
        ? 'Show transaction description column'
        : 'Hide transaction description column';
    });
  }

  if (toggleBtn && panel) {
    toggleBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      const isOpen = panel.classList.toggle('is-open');
      toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });

    document.addEventListener('click', (e) => {
      if (!panel.contains(e.target) && e.target !== toggleBtn) {
        panel.classList.remove('is-open');
        toggleBtn.setAttribute('aria-expanded', 'false');
      }
    });

    panel.addEventListener('click', event => {
      const showBtn = event.target.closest('.hidden-column-show');
      if (showBtn) {
        hiddenAccountCols.delete(Number(showBtn.dataset.accountIndex));
        saveHiddenColumns();
        applyVisibleColumns();
        return;
      }
      if (event.target.closest('.hidden-columns-show-all')) {
        showAll();
      }
    });
  }

  if (showAllBtn) {
    showAllBtn.addEventListener('click', showAll);
  }

  table.addEventListener('click', event => {
    const hideBtn = event.target.closest('.account-column-hide');
    if (!hideBtn) return;
    event.stopPropagation();
    const accountIndex = Number(hideBtn.dataset.accountIndex);
    if (!Number.isInteger(accountIndex)) return;
    hiddenAccountCols.add(accountIndex);
    saveHiddenColumns();
    applyVisibleColumns();
  });

  applyVisibleColumns();

  return {
    refresh: applyVisibleColumns,
    showAll: showAll
  };
};
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
      initCompanyOverviewToggle();
    });
  } else {
    initCompanyOverviewToggle();
  }
})();

//validate financial account input
function validateFinancialAccountInput(input){

  const AccList=document.querySelector("#FinancialAccountsList");
  const AccListArray = Array.from(AccList.options).map(option => option.value);

  console.log('Validating financial account input:', input.value);

  if(!AccListArray.includes(input.value)){
    alert('Invalid financial account type selected. Please choose a valid account from the list.');
  }
};

//validate carbon account input
function validateCarbonAccountInput(input){
  const AccList=document.querySelector("#CarbonAccountsList");
  const AccListArray = Array.from(AccList.options).map(option => option.value);

  console.log('Validating carbon account input:', input.value);

  if(!AccListArray.includes(input.value)){
    alert('Invalid carbon account type selected. Please choose a valid account from the list.');
    return false
  }
  return true
};





// DEBUG VERSION MARKER - v2.1.0
console.log('🔧 Script.js loaded - DEBUG VERSION 2.1.0 with scope tracking debug logs');
