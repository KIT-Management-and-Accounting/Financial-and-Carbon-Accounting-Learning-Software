// Dashboard.js - Business & Carbon KPI Dashboard

let dashboardData = {
  companies: [],
  accounts: [],
  transactions: [],
  entries: [],
  subgroups: [],
  currentWorldId: 0,
  currentCompanyId: 'all'
};

let allWorlds = []; // Store all worlds for client-side filtering
let financialChartInstance = null;
let co2ChartInstance = null;
let cumulativeCO2ChartInstance = null;
let companyCO2ChartInstance = null;
let scopePieChartInstance = null;
const DASHBOARD_FILTER_STORAGE_KEY = 'bywDashboardFilters';

function getTodayDateValue() {
  const today = new Date();
  return today.getFullYear() + '-' +
    String(today.getMonth() + 1).padStart(2, '0') + '-' +
    String(today.getDate()).padStart(2, '0');
}

function getDefaultDashboardFilterState() {
  const today = getTodayDateValue();
  return {
    worldType: 'all',
    worldId: '0',
    companyValues: ['all'],
    quickPeriod: 'custom',
    startDate: today,
    endDate: today,
    chartPeriod: 'daily'
  };
}

function normalizeDashboardFilterState(state = {}) {
  const defaults = getDefaultDashboardFilterState();
  const normalized = { ...defaults, ...state };
  if (!Array.isArray(normalized.companyValues) || normalized.companyValues.length === 0) {
    normalized.companyValues = defaults.companyValues;
  }
  if (normalized.quickPeriod === 'custom') {
    normalized.startDate = normalized.startDate || defaults.startDate;
    normalized.endDate = normalized.endDate || defaults.endDate;
  }
  return normalized;
}

function getSelectedDashboardCompanyValues() {
  const companySelect = document.getElementById('dashboardCompanySelect');
  if (!companySelect) return ['all'];
  return Array.from(companySelect.selectedOptions || []).map(opt => opt.value);
}

function normalizeDashboardCompanySelection() {
  const companySelect = document.getElementById('dashboardCompanySelect');
  if (!companySelect) return ['all'];

  let selectedValues = getSelectedDashboardCompanyValues();
  if (selectedValues.length === 0) {
    selectedValues = ['all'];
  }

  if (selectedValues.includes('all') && selectedValues.length > 1) {
    const previousValues = readDashboardFilterState().companyValues || ['all'];
    const allWasAlreadySelected = previousValues.includes('all');
    const keepAllOnly = !allWasAlreadySelected;

    Array.from(companySelect.options).forEach(option => {
      option.selected = keepAllOnly
        ? option.value === 'all'
        : option.value !== 'all' && selectedValues.includes(option.value);
    });

    if (typeof M !== 'undefined') {
      M.FormSelect.init(companySelect);
    }
  }

  return getSelectedDashboardCompanyValues();
}

function readDashboardFilterState() {
  if (window._bywDashboardFilterState) return window._bywDashboardFilterState;
  try {
    const saved = sessionStorage.getItem(DASHBOARD_FILTER_STORAGE_KEY);
    if (saved) {
      window._bywDashboardFilterState = normalizeDashboardFilterState(JSON.parse(saved));
      return window._bywDashboardFilterState;
    }
  } catch (error) {
    console.warn('Could not read dashboard filter state:', error);
  }
  return getDefaultDashboardFilterState();
}

function saveDashboardFilterState() {
  const state = {
    worldType: document.getElementById('dashboardWorldType')?.value || 'all',
    worldId: document.getElementById('dashboardWorldSelect')?.value || '0',
    companyValues: normalizeDashboardCompanySelection(),
    quickPeriod: document.getElementById('dashboardQuickPeriod')?.value || 'custom',
    startDate: document.getElementById('dashboardStartDate')?.value || '',
    endDate: document.getElementById('dashboardEndDate')?.value || '',
    chartPeriod: document.getElementById('dashboardChartPeriod')?.value || 'daily'
  };
  window._bywDashboardFilterState = state;
  try {
    sessionStorage.setItem(DASHBOARD_FILTER_STORAGE_KEY, JSON.stringify(state));
  } catch (error) {
    console.warn('Could not save dashboard filter state:', error);
  }
  return state;
}

function setDashboardSelectValue(selectId, value) {
  const select = document.getElementById(selectId);
  if (!select || value === undefined || value === null) return false;
  const stringValue = String(value);
  const hasOption = Array.from(select.options || []).some(opt => opt.value === stringValue);
  if (!hasOption) return false;
  select.value = stringValue;
  return true;
}

function restoreDashboardFilterInputs() {
  const state = readDashboardFilterState();
  setDashboardSelectValue('dashboardWorldType', state.worldType);
  setDashboardSelectValue('dashboardWorldSelect', state.worldId);
  setDashboardSelectValue('dashboardQuickPeriod', state.quickPeriod);
  setDashboardSelectValue('dashboardChartPeriod', state.chartPeriod);

  const startInput = document.getElementById('dashboardStartDate');
  const endInput = document.getElementById('dashboardEndDate');
  if (startInput && typeof state.startDate === 'string') startInput.value = state.startDate;
  if (endInput && typeof state.endDate === 'string') endInput.value = state.endDate;
}

function setDashboardFilterState(state) {
  const normalizedState = normalizeDashboardFilterState(state);
  window._bywDashboardFilterState = normalizedState;
  try {
    sessionStorage.setItem(DASHBOARD_FILTER_STORAGE_KEY, JSON.stringify(normalizedState));
  } catch (error) {
    console.warn('Could not save dashboard filter state:', error);
  }
  restoreDashboardFilterInputs();
  return normalizedState;
}

function resetDashboardFiltersToDefaults() {
  const defaultState = setDashboardFilterState(getDefaultDashboardFilterState());
  updateWorldSelect(defaultState.worldId);

  const companySelect = document.getElementById('dashboardCompanySelect');
  if (companySelect) {
    Array.from(companySelect.options).forEach(option => {
      option.selected = option.value === 'all';
    });
    if (typeof M !== 'undefined') {
      M.FormSelect.init(companySelect);
    }
  }
}

function getDashboardDateRange() {
  const quickPeriod = document.getElementById('dashboardQuickPeriod')?.value || 'custom';
  if (quickPeriod === 'all_time') {
    return { minDate: null, maxDate: null };
  }

  const startDateStr = document.getElementById('dashboardStartDate')?.value || '';
  const endDateStr = document.getElementById('dashboardEndDate')?.value || '';
  const minDate = startDateStr ? new Date(startDateStr) : null;
  const maxDate = endDateStr ? new Date(endDateStr) : null;

  if (minDate) minDate.setHours(0, 0, 0, 0);
  if (maxDate) maxDate.setHours(23, 59, 59, 999);

  return { minDate, maxDate };
}

// Helper to get date from transaction description [YYYY-MM-DD]
function getTransactionDate(tx) {
  if (!tx.description) return new Date(tx.created_at || Date.now());
  const match = tx.description.match(/^\[(\d{4}-\d{2}-\d{2})\]/);
  if (match) return new Date(match[1]);
  return new Date(tx.created_at || Date.now());
}


// Load dashboard data from API
async function loadDashboardData() {
  try {
    const worldSelect = document.getElementById('dashboardWorldSelect');
    const worldId = parseInt(worldSelect.value) || 0;
    dashboardData.currentWorldId = worldId;

    console.log('📊 Loading dashboard data for world:', worldId);

    const response = await fetch('db.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        command: 'getAllData',
        worldId: worldId
      })
    });

    const data = await response.json();

    if (data.status === 'success') {
      dashboardData.companies = data.companies || [];
      dashboardData.accounts = data.accounts || [];
      dashboardData.transactions = data.transactions || [];
      dashboardData.entries = data.entries || [];
      dashboardData.subgroups = data.subgroups || [];

      console.log('✅ Loaded data:', {
        companies: dashboardData.companies.length,
        accounts: dashboardData.accounts.length,
        transactions: dashboardData.transactions.length,
        entries: dashboardData.entries.length
      });

      console.log('📝 Sample entries:', dashboardData.entries.slice(0, 3));

      updateCompanyFilter();
      calculateAndDisplayKPIs();
    } else {
      console.error('❌ Error loading dashboard data:', data.message);
    }
  } catch (error) {
    console.error('❌ Error loading dashboard data:', error);
  }
}

// Update company filter dropdown
function updateCompanyFilter() {
  const companySelect = document.getElementById('dashboardCompanySelect');
  const savedState = readDashboardFilterState();
  const previousSelection = getSelectedDashboardCompanyValues();
  const desiredSelection = Array.isArray(savedState.companyValues) && savedState.companyValues.length > 0
    ? savedState.companyValues
    : previousSelection;

  companySelect.innerHTML = '<option value="all">All Companies</option>';

  dashboardData.companies.forEach(company => {
    const option = document.createElement('option');
    option.value = company.id;
    option.textContent = company.name;
    companySelect.appendChild(option);
  });

  const availableValues = new Set(Array.from(companySelect.options).map(opt => opt.value));
  const restoredSelection = desiredSelection.filter(value => availableValues.has(String(value)));
  const finalSelection = restoredSelection.length > 0 ? restoredSelection : ['all'];
  Array.from(companySelect.options).forEach(option => {
    option.selected = finalSelection.includes(option.value);
  });
  
  if (typeof M !== 'undefined') {
    M.FormSelect.init(companySelect);
  }
}

// Calculate account closing balance for a company
function calculateAccountBalance(companyId, accountName, maxDate = null, minDate = null) {
  // Get all transactions for this company within date range
  const companyTransactions = dashboardData.transactions.filter(tx => {
    if (tx.company_id != companyId) return false;
    const txDate = getTransactionDate(tx);
    if (maxDate && txDate > maxDate) return false;
    if (minDate && txDate < minDate) return false;
    return true;
  });
  const txIds = companyTransactions.map(tx => tx.id);

  // Filter entries for this company's transactions and the specific account
  const entries = dashboardData.entries.filter(e =>
    txIds.includes(e.transaction_id) && e.account_name === accountName
  );

  let balance = 0;
  entries.forEach(e => {
    balance += parseFloat(e.amount) || 0;
  });

  return balance;
}

// Get all accounts for a specific subgroup across companies
function getAccountsInSubgroup(companyId, subgroupName) {
  // Find subgroup ID
  const subgroup = dashboardData.subgroups.find(sg =>
    sg.name === subgroupName && sg.company_id == companyId
  );

  if (!subgroup) return [];

  // Get all accounts in this subgroup
  return dashboardData.accounts.filter(acc =>
    acc.subgroup_id == subgroup.id && acc.company_id == companyId
  );
}

function normalizeDashboardAccountName(name) {
  return String(name || '')
    .replace(/CO₂/gi, 'CO2')
    .replace(/\(CO2\)/gi, '')
    .replace(/\s+/g, ' ')
    .trim()
    .toLowerCase();
}

function dashboardAccountCode(name) {
  return normalizeDashboardAccountName(name)
    .replace(/tco2e?/g, '')
    .replace(/co2e?/g, '')
    .replace(/[^a-z0-9]/g, '');
}

function isDashboardAccount(name, acceptedCodes = [], acceptedNames = []) {
  const code = dashboardAccountCode(name);
  const normalizedName = normalizeDashboardAccountName(name);
  return acceptedCodes.includes(code) ||
    acceptedNames.some(accepted => normalizedName.includes(normalizeDashboardAccountName(accepted)));
}

function isDashboardCarbonAccount(name) {
  return /co2|co₂/i.test(String(name || ''));
}

function isDashboardDirectEmissionAccount(name) {
  return isDashboardAccount(name, ['de'], ['Direct Emissions']);
}

function isDashboardEtiAccount(name) {
  return isDashboardAccount(name, ['eti'], ['Emissions Transferred In', 'Transferred In']);
}

function isDashboardCarbonEquityAccount(name) {
  return isDashboardAccount(name, ['eq', 'equity', 'legacy', 'legacyemissions'], ['Equity', 'Legacy Emissions', 'Legacy']);
}

function dashboardEntryAmount(entry) {
  return parseFloat(entry.amount) || 0;
}

// Normalize carbon amounts so that an increase in emissions is always positive.
// Assets/Expenses: Debit (+) is an increase, so return as is.
// Liabilities/Equity: Credit (-) is an increase, so negate it.
function getNormalizedCarbonAmount(entry) {
  const amount = dashboardEntryAmount(entry);
  const subgroupName = getDashboardSubgroupNameForEntry(entry).toLowerCase();
  if (subgroupName.includes('liabilities') || subgroupName.includes('equity')) {
    return -amount;
  }
  return amount;
}

function calculateAccountsBalance(companyId, accounts, maxDate = null, minDate = null) {
  return accounts.reduce((sum, account) => {
    return sum + calculateAccountBalance(companyId, account.account_name, maxDate, minDate);
  }, 0);
}

function calculateCompanyCarbonStock(companyId, maxDate = null, minDate = null) {
  const ceAssetAccounts = getAccountsInSubgroup(companyId, 'CE in Assets');
  const assetStock = calculateAccountsBalance(companyId, ceAssetAccounts, maxDate, minDate);
  if (Math.abs(assetStock) > 0) return assetStock; // Already positive for emissions

  const ceLiabilityAccounts = getAccountsInSubgroup(companyId, 'CE in liabilities and equity');
  const liabilityStock = calculateAccountsBalance(companyId, ceLiabilityAccounts, maxDate, minDate);
  return -liabilityStock; // Negate so credit balance (emissions) becomes positive
}

function calculateCompanyCarbonFlow(companyId, maxDate = null, minDate = null) {
  const ceExpenseAccounts = getAccountsInSubgroup(companyId, 'CE Expenses');
  const ceOffsetAccounts = getAccountsInSubgroup(companyId, 'Offsets');
  return calculateAccountsBalance(companyId, ceExpenseAccounts, maxDate, minDate) -
    calculateAccountsBalance(companyId, ceOffsetAccounts, maxDate, minDate);
}

function getDashboardAccountForEntry(entry) {
  return dashboardData.accounts.find(account => String(account.id) === String(entry.account_id)) ||
    dashboardData.accounts.find(account =>
      String(account.company_id) === String(entry.company_id) &&
      account.account_name === entry.account_name
    ) ||
    null;
}

function getDashboardSubgroupNameForEntry(entry) {
  const account = getDashboardAccountForEntry(entry);
  if (!account) return '';

  const subgroup = dashboardData.subgroups.find(sg => String(sg.id) === String(account.subgroup_id));
  return subgroup ? subgroup.name : '';
}

function inferDashboardScope(entry) {
  const explicitScope = parseInt(entry.scope, 10);
  if ([1, 2, 3].includes(explicitScope)) return explicitScope;

  if (isDashboardDirectEmissionAccount(entry.account_name)) return 1;
  if (isDashboardEtiAccount(entry.account_name)) return 3;

  return null;
}

function chooseCarbonSignalEntries(entries) {
  const carbonEntries = entries.filter(entry => entry.account_name && isDashboardCarbonAccount(entry.account_name));
  if (carbonEntries.length === 0) return [];

  const byPriority = [
    carbonEntries.filter(entry => getDashboardSubgroupNameForEntry(entry) === 'CE in liabilities and equity'),
    carbonEntries.filter(entry => getDashboardSubgroupNameForEntry(entry) === 'CE in Assets'),
    carbonEntries.filter(entry => ['CE Expenses', 'Offsets'].includes(getDashboardSubgroupNameForEntry(entry)))
  ];

  return byPriority.find(group => group.some(entry => inferDashboardScope(entry))) ||
    byPriority.find(group => group.length > 0) ||
    carbonEntries;
}

function getDashboardCompanyTransactions(companyId, maxDate = null, minDate = null) {
  return dashboardData.transactions.filter(tx => {
    if (tx.company_id != companyId) return false;
    const txDate = getTransactionDate(tx);
    if (maxDate && txDate > maxDate) return false;
    if (minDate && txDate < minDate) return false;
    return true;
  });
}

function calculateScopedCO2ForCompany(companyId, maxDate = null, minDate = null) {
  const companyTransactions = getDashboardCompanyTransactions(companyId, maxDate, minDate);
  const txIds = companyTransactions.map(tx => tx.id);
  const co2Entries = dashboardData.entries.filter(entry =>
    txIds.includes(entry.transaction_id) &&
    entry.account_name &&
    isDashboardCarbonAccount(entry.account_name)
  );

  const transactionMap = new Map();
  co2Entries.forEach(entry => {
    if (!transactionMap.has(entry.transaction_id)) {
      transactionMap.set(entry.transaction_id, []);
    }
    transactionMap.get(entry.transaction_id).push(entry);
  });

  let scope1 = 0;
  let scope2 = 0;
  let scope3 = 0;
  let hasScopedEntries = false;

  transactionMap.forEach((entries, txId) => {
    const signalEntries = chooseCarbonSignalEntries(entries);

    signalEntries.forEach(entry => {
      const scope = inferDashboardScope(entry);
      if (!scope) return;

      hasScopedEntries = true;
      const co2Change = getNormalizedCarbonAmount(entry);
      const changeIndicator = co2Change >= 0 ? '+' : '';
      console.log(`    🌿 Transaction ${txId}: ${changeIndicator}${co2Change} tCO2, Scope: ${scope}`);

      if (scope === 1) {
        scope1 += co2Change;
      } else if (scope === 2) {
        scope2 += co2Change;
      } else if (scope === 3) {
        scope3 += co2Change;
      }
    });
  });

  return {
    scope1,
    scope2,
    scope3,
    total: scope1 + scope2 + scope3,
    hasScopedEntries
  };
}

// Calculate KPIs for selected companies
function calculateAndDisplayKPIs() {
  const companySelect = document.getElementById('dashboardCompanySelect');
  const selectedOptions = Array.from(companySelect.selectedOptions || []).map(opt => opt.value);
  const { minDate, maxDate } = getDashboardDateRange();

  let companies = [];
  if (selectedOptions.includes('all') || selectedOptions.length === 0) {
    companies = dashboardData.companies;
  } else {
    companies = dashboardData.companies.filter(c => selectedOptions.includes(String(c.id)));
  }

  if (companies.length === 0) {
    resetKPIs();
    return;
  }

  // Aggregate financial metrics
  let totalAssets = 0;
  let totalEquity = 0;
  let totalRevenue = 0;
  let totalExpenses = 0;

  // Aggregate CO2 metrics by scope
  let totalCO2 = 0;
  let scope1CO2 = 0;
  let scope2CO2 = 0;
  let scope3CO2 = 0;

  console.log('🧮 Calculating KPIs for', companies.length, 'companies');

  companies.forEach(company => {
    const companyId = company.id;
    console.log('📊 Processing company:', company.name);

    // Calculate Assets (sum of all asset accounts) for the selected period.
    const assetAccounts = getAccountsInSubgroup(companyId, 'Assets');
    assetAccounts.forEach(acc => {
      const balance = calculateAccountBalance(companyId, acc.account_name, maxDate, minDate);
      totalAssets += balance;
    });

    // Calculate Equity for the selected period.
    const equityAccounts = dashboardData.accounts.filter(acc =>
      acc.company_id == companyId && acc.account_name === 'Equity'
    );
    equityAccounts.forEach(acc => {
      totalEquity += calculateAccountBalance(companyId, acc.account_name, maxDate, minDate);
    });

    // Calculate Revenue - Flow (minDate & maxDate)
    const revenueAccounts = getAccountsInSubgroup(companyId, 'Revenues');
    revenueAccounts.forEach(acc => {
      totalRevenue += calculateAccountBalance(companyId, acc.account_name, maxDate, minDate);
    });

    // Calculate Expenses - Flow (minDate & maxDate)
    const expenseAccounts = getAccountsInSubgroup(companyId, 'Expenses');
    expenseAccounts.forEach(acc => {
      totalExpenses += Math.abs(calculateAccountBalance(companyId, acc.account_name, maxDate, minDate));
    });

    // CO2 can be stored in balance-sheet carbon accounts (e.g. MAT (CO2), ETI (CO2))
    // or in CE P&L accounts. Scope signals keep the dashboard aligned with the agreed logic.
    const scopedCO2 = calculateScopedCO2ForCompany(companyId, maxDate, minDate);
    const companyCO2Stock = calculateCompanyCarbonStock(companyId, maxDate, minDate);
    const companyCO2Flow = calculateCompanyCarbonFlow(companyId, maxDate, minDate);
    const fallbackCO2Total = Math.abs(companyCO2Stock) > 0 ? companyCO2Stock : companyCO2Flow;
    const companyCO2Total = scopedCO2.hasScopedEntries ? scopedCO2.total : fallbackCO2Total;

    console.log(`  🌍 Total CO2 for ${company.name}: ${companyCO2Total} tCO2`);

    totalCO2 += companyCO2Total;
    scope1CO2 += scopedCO2.scope1;
    scope2CO2 += scopedCO2.scope2;
    scope3CO2 += scopedCO2.scope3;
  });

  console.log('📊 Final CO2 Totals:', {
    total: totalCO2,
    scope1: scope1CO2,
    scope2: scope2CO2,
    scope3: scope3CO2
  });

  // Calculate derived metrics
  const netProfit = totalRevenue - totalExpenses;
  const absTotalCO2 = Math.abs(totalCO2);
  const absTotalRevenue = Math.abs(totalRevenue);
  const absNetProfit = Math.abs(netProfit);
  const absTotalAssets = Math.abs(totalAssets);
  const absTotalEquity = Math.abs(totalEquity);

  const returnOnSales = absTotalRevenue > 0 ? (netProfit / absTotalRevenue) * 100 : 0;
  const profitMargin = absTotalRevenue > 0 ? (netProfit / absTotalRevenue) * 100 : 0;

  // CO2 Intensity metrics
  const co2PerRevenue = absTotalRevenue > 0 ? (absTotalCO2 / absTotalRevenue) * 1000 : 0; // per 1k EUR
  const co2PerProfit = netProfit > 0 ? (absTotalCO2 / netProfit) * 1000 : 0; // per 1k EUR
  const co2PerAssets = absTotalAssets > 0 ? (absTotalCO2 / absTotalAssets) * 1000 : 0; // per 1k EUR
  const revenuePerAssets = absTotalAssets > 0 ? (absTotalRevenue / absTotalAssets) * 1000 : 0; // per 1k EUR

  // Self-produced vs Purchased
  const selfProducedCO2 = scope1CO2 + scope2CO2;
  const purchasedCO2 = scope3CO2;

  // Update KPI displays
  document.getElementById('kpi-total-assets').textContent = formatNumber(absTotalAssets, 0);
  document.getElementById('kpi-total-equity').textContent = formatNumber(absTotalEquity, 0);
  document.getElementById('kpi-revenue').textContent = formatNumber(absTotalRevenue, 0);
  document.getElementById('kpi-ros').textContent = formatNumber(returnOnSales, 2);

  document.getElementById('kpi-total-co2').textContent = formatNumber(absTotalCO2, 2);
  document.getElementById('kpi-purchased-co2').textContent = formatNumber(Math.abs(purchasedCO2), 2);
  document.getElementById('kpi-selfproduced-co2').textContent = formatNumber(Math.abs(selfProducedCO2), 2);
  document.getElementById('kpi-co2-intensity').textContent = formatNumber(co2PerRevenue, 3);

  // Update scope breakdown
  updateScopeBreakdown(scope1CO2, scope2CO2, scope3CO2, totalCO2);

  // Update financial summary
  document.getElementById('fin-revenue').textContent = formatNumber(absTotalRevenue, 0);
  document.getElementById('fin-expenses').textContent = formatNumber(totalExpenses, 0);
  document.getElementById('fin-profit').textContent = formatNumber(netProfit, 0);
  document.getElementById('fin-margin').textContent = formatNumber(profitMargin, 2);

  // Update relative metrics
  document.getElementById('rel-co2-revenue').textContent = formatNumber(co2PerRevenue, 3);
  document.getElementById('rel-co2-profit').textContent = netProfit > 0 ? formatNumber(co2PerProfit, 3) : 'N/A';
  document.getElementById('rel-co2-assets').textContent = formatNumber(co2PerAssets, 3);
  document.getElementById('rel-revenue-assets').textContent = formatNumber(revenuePerAssets, 2);

  // Update company comparison table
  if (companies.length > 0) {
    updateCompanyComparisonTable(companies, maxDate, minDate);
    document.getElementById('companyComparisonSection').style.display = 'block';
  } else {
    document.getElementById('companyComparisonSection').style.display = 'none';
  }

  // Render Charts
  renderCharts(companies, minDate, maxDate);
}

// Update company comparison table
function updateCompanyComparisonTable(companies, maxDate = null, minDate = null) {
  const tbody = document.getElementById('companyComparisonBody');
  tbody.innerHTML = '';

  companies.forEach(company => {
    const companyId = company.id;

    // Financials
    const assetAccounts = getAccountsInSubgroup(companyId, 'Assets');
    let assets = 0;
    assetAccounts.forEach(acc => assets += calculateAccountBalance(companyId, acc.account_name, maxDate, minDate));

    const revenueAccounts = getAccountsInSubgroup(companyId, 'Revenues');
    let revenue = 0;
    revenueAccounts.forEach(acc => revenue += calculateAccountBalance(companyId, acc.account_name, maxDate, minDate));

    const expenseAccounts = getAccountsInSubgroup(companyId, 'Expenses');
    let expenses = 0;
    expenseAccounts.forEach(acc => expenses += Math.abs(calculateAccountBalance(companyId, acc.account_name, maxDate, minDate)));

    const profit = revenue - expenses;
    const ros = revenue > 0 ? (profit / Math.abs(revenue)) * 100 : 0;

    // CO2: prefer balance-sheet carbon stock (e.g. MAT/ETI) and fall back to CE P&L flow.
    const scopedCO2 = calculateScopedCO2ForCompany(companyId, maxDate, minDate);
    const co2Stock = calculateCompanyCarbonStock(companyId, maxDate, minDate);
    const co2Flow = calculateCompanyCarbonFlow(companyId, maxDate, minDate);
    const fallbackCO2 = Math.abs(co2Stock) > 0 ? co2Stock : co2Flow;
    const co2 = scopedCO2.hasScopedEntries ? scopedCO2.total : fallbackCO2;
    const absCO2 = Math.abs(co2);
    const co2Intensity = Math.abs(revenue) > 0 ? (absCO2 / Math.abs(revenue)) * 1000 : 0;

    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td>${company.name}</td>
      <td>${formatNumber(Math.abs(assets), 0)}</td>
      <td>${formatNumber(Math.abs(revenue), 0)}</td>
      <td>${formatNumber(ros, 2)}%</td>
      <td>${formatNumber(absCO2, 2)}</td>
      <td>${formatNumber(co2Intensity, 3)}</td>
    `;
    tbody.appendChild(tr);
  });
}

// Render Chart.js charts
function renderCharts(companies, minDate, maxDate) {
  const period = document.getElementById('dashboardChartPeriod').value;

  const companyIds = companies.map(c => c.id);
  const companyTransactions = dashboardData.transactions.filter(tx => {
    if (!companyIds.includes(parseInt(tx.company_id))) return false;
    const txDate = getTransactionDate(tx);
    if (minDate && txDate < minDate) return false;
    if (maxDate && txDate > maxDate) return false;
    return true;
  });

  const txIds = companyTransactions.map(tx => tx.id);
  const entries = dashboardData.entries.filter(e => txIds.includes(e.transaction_id));

  const periodsData = {};

  companyTransactions.forEach(tx => {
    const txDate = getTransactionDate(tx);
    let key = '';
    if (period === 'daily') {
      const mm = String(txDate.getMonth() + 1).padStart(2, '0');
      const dd = String(txDate.getDate()).padStart(2, '0');
      key = `${txDate.getFullYear()}-${mm}-${dd}`;
    } else if (period === 'monthly') {
      const mm = String(txDate.getMonth() + 1).padStart(2, '0');
      key = `${txDate.getFullYear()}-${mm}`;
    } else {
      key = String(txDate.getFullYear());
    }

    if (!periodsData[key]) {
      periodsData[key] = {
        txIds: new Set(),
        revenue: 0,
        expenses: 0,
        co2: 0,
        eti: 0,
        equity: 0,
        companiesDE: {},
        companiesCO2: {}
      };
    }
    periodsData[key].txIds.add(tx.id);
  });

  for (const key in periodsData) {
    const pTxIds = Array.from(periodsData[key].txIds);
    const pEntries = entries.filter(e => pTxIds.includes(e.transaction_id));

    companies.forEach(company => {
      const companyId = company.id;
      
      const thisCompanyTxs = companyTransactions.filter(tx => tx.company_id == companyId);
      const thisCompanyTxIds = thisCompanyTxs.map(tx => tx.id);
      const thisCompanyEntries = pEntries.filter(e => thisCompanyTxIds.includes(e.transaction_id));

      const revAccs = getAccountsInSubgroup(companyId, 'Revenues').map(a => a.account_name);
      const expAccs = getAccountsInSubgroup(companyId, 'Expenses').map(a => a.account_name);
      
      thisCompanyEntries.forEach(e => {
        const amount = dashboardEntryAmount(e);
        if (revAccs.includes(e.account_name)) {
          periodsData[key].revenue += amount;
        }
        if (expAccs.includes(e.account_name)) {
          periodsData[key].expenses += Math.abs(amount);
        }
        if (isDashboardDirectEmissionAccount(e.account_name)) {
          periodsData[key].companiesDE[companyId] = (periodsData[key].companiesDE[companyId] || 0) + amount;
        }
        if (isDashboardEtiAccount(e.account_name)) {
          periodsData[key].eti += amount;
        }
        if (
          isDashboardCarbonEquityAccount(e.account_name) &&
          getDashboardSubgroupNameForEntry(e).includes('CE')
        ) {
          periodsData[key].equity += amount;
        }
      });
    });
  }

  const sortedKeys = Object.keys(periodsData).sort();
  const labels = sortedKeys;
  const revData = sortedKeys.map(k => Math.abs(periodsData[k].revenue));
  const profData = sortedKeys.map(k => Math.abs(periodsData[k].revenue) - periodsData[k].expenses);
  const etiData = sortedKeys.map(k => Math.abs(periodsData[k].eti));
  const equityData = sortedKeys.map(k => Math.abs(periodsData[k].equity));

  let runningEquity = 0;
  const cumulativeEquityData = sortedKeys.map(k => {
    runningEquity += periodsData[k].equity;
    return Math.abs(runningEquity);
  });

  // Build datasets for multi-line chart (Direct Emissions per company)
  // Using a distinct color palette just for companies to avoid confusion with Scopes/Financials
  const lineColors = ['#ff9ff3', '#00d2d3', '#5f27cd', '#54a0ff', '#01a3a4', '#ff6b6b', '#c8d6e5', '#222f3e'];
  const directEmissionsDatasets = companies.map((company, index) => {
    return {
      label: 'Direct emissions ' + company.name + ' (tCO₂)',
      data: sortedKeys.map(k => Math.abs(periodsData[k].companiesDE[company.id] || 0)),
      borderColor: lineColors[index % lineColors.length],
      backgroundColor: 'transparent',
      fill: false,
      tension: 0.1
    };
  });

  if (financialChartInstance) financialChartInstance.destroy();
  if (co2ChartInstance) co2ChartInstance.destroy();
  if (cumulativeCO2ChartInstance) cumulativeCO2ChartInstance.destroy();
  if (companyCO2ChartInstance) companyCO2ChartInstance.destroy();

  // Re-map the new charts to the old variables or create new ones
  // Note: we can use the old variables to hold the new chart instances so we can destroy them properly next time
  const etiCtx = document.getElementById('etiChart');
  if (etiCtx) {
    co2ChartInstance = new Chart(etiCtx.getContext('2d'), {
      type: 'line',
      data: {
        labels: labels,
        datasets: [
          { label: 'Selected companies total: ETI Emissions Change (tCO₂)', data: etiData, borderColor: '#f1c40f', backgroundColor: 'rgba(241, 196, 15, 0.1)', fill: true, tension: 0.1 }
        ]
      },
      options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
    });
  }

  const directEmissionsCtx = document.getElementById('directEmissionsChart');
  if (directEmissionsCtx) {
    companyCO2ChartInstance = new Chart(directEmissionsCtx.getContext('2d'), {
      type: 'line',
      data: {
        labels: labels,
        datasets: directEmissionsDatasets
      },
      options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
    });
  }
  
  const equityPeriodCtx = document.getElementById('equityPeriodChart');
  if (equityPeriodCtx) {
    // Re-using financialChartInstance var to store it isn't ideal but we will create a new variable if needed.
    // Instead, let's just make sure we track them globally.
    if (window.equityPeriodChartInstance) window.equityPeriodChartInstance.destroy();
    window.equityPeriodChartInstance = new Chart(equityPeriodCtx.getContext('2d'), {
      type: 'line',
      data: {
        labels: labels,
        datasets: [
          { label: 'Selected companies total: Equity Emissions Change (tCO₂)', data: equityData, borderColor: '#8e44ad', backgroundColor: 'rgba(142, 68, 173, 0.1)', fill: true, tension: 0.1 }
        ]
      },
      options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
    });
  }

  const equityCumulativeCtx = document.getElementById('equityCumulativeChart');
  if (equityCumulativeCtx) {
    cumulativeCO2ChartInstance = new Chart(equityCumulativeCtx.getContext('2d'), {
      type: 'line',
      data: {
        labels: labels,
        datasets: [
          { label: 'Selected companies total: Cumulative Equity Emissions (tCO₂)', data: cumulativeEquityData, borderColor: '#8e44ad', backgroundColor: 'rgba(142, 68, 173, 0.1)', fill: true, tension: 0.1 }
        ]
      },
      options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
    });
  }

  const finCtx = document.getElementById('financialChart');
  if (finCtx) {
    financialChartInstance = new Chart(finCtx.getContext('2d'), {
      type: 'bar',
      data: {
        labels: labels,
        datasets: [
          { label: 'Revenue (EUR)', data: revData, backgroundColor: '#2980b9' },
          { label: 'Profit (EUR)', data: profData, backgroundColor: '#27ae60' }
        ]
      },
      options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
    });
  }
}


// Update scope breakdown visualization
function updateScopeBreakdown(scope1, scope2, scope3, total) {
  const abs1 = Math.abs(scope1);
  const abs2 = Math.abs(scope2);
  const abs3 = Math.abs(scope3);
  const absTotal = Math.abs(total);

  const scope1Pct = absTotal > 0 ? (abs1 / absTotal) * 100 : 0;
  const scope2Pct = absTotal > 0 ? (abs2 / absTotal) * 100 : 0;
  const scope3Pct = absTotal > 0 ? (abs3 / absTotal) * 100 : 0;

  document.getElementById('scope1-value').textContent = formatNumber(abs1, 2) + ' tCO₂e';
  document.getElementById('scope1-percent').textContent = formatNumber(scope1Pct, 1) + '% of total';

  document.getElementById('scope2-value').textContent = formatNumber(abs2, 2) + ' tCO₂e';
  document.getElementById('scope2-percent').textContent = formatNumber(scope2Pct, 1) + '% of total';

  document.getElementById('scope3-value').textContent = formatNumber(abs3, 2) + ' tCO₂e';
  document.getElementById('scope3-percent').textContent = formatNumber(scope3Pct, 1) + '% of total';

  if (scopePieChartInstance) scopePieChartInstance.destroy();
  const pieCtx = document.getElementById('scopePieChart');
  if (pieCtx) {
    scopePieChartInstance = new Chart(pieCtx.getContext('2d'), {
      type: 'doughnut',
      data: {
        labels: ['Scope 1 (Direct)', 'Scope 2 (Energy)', 'Scope 3 (Other)'],
        datasets: [{
          data: [abs1, abs2, abs3],
          backgroundColor: ['#c0392b', '#e67e22', '#16a085'] // Distinct from company and financial colors
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { position: 'bottom' }
        }
      }
    });
  }
}

// Format number with German locale
function formatNumber(num, decimals = 2) {
  if (num === null || num === undefined || isNaN(num)) return '-';
  return num.toLocaleString('de-DE', {
    minimumFractionDigits: decimals,
    maximumFractionDigits: decimals
  });
}

// Reset all KPIs to default state
function resetKPIs() {
  document.getElementById('kpi-total-assets').textContent = '-';
  document.getElementById('kpi-total-equity').textContent = '-';
  document.getElementById('kpi-revenue').textContent = '-';
  document.getElementById('kpi-ros').textContent = '-';
  document.getElementById('kpi-total-co2').textContent = '-';
  document.getElementById('kpi-purchased-co2').textContent = '-';
  document.getElementById('kpi-selfproduced-co2').textContent = '-';
  document.getElementById('kpi-co2-intensity').textContent = '-';

  document.getElementById('scope1-value').textContent = '-';
  document.getElementById('scope2-value').textContent = '-';
  document.getElementById('scope3-value').textContent = '-';
  document.getElementById('scope1-percent').textContent = '-';
  document.getElementById('scope2-percent').textContent = '-';
  document.getElementById('scope3-percent').textContent = '-';

  document.getElementById('fin-revenue').textContent = '-';
  document.getElementById('fin-expenses').textContent = '-';
  document.getElementById('fin-profit').textContent = '-';
  document.getElementById('fin-margin').textContent = '-';

  document.getElementById('rel-co2-revenue').textContent = '-';
  document.getElementById('rel-co2-profit').textContent = '-';
  document.getElementById('rel-co2-assets').textContent = '-';
  document.getElementById('rel-revenue-assets').textContent = '-';
}

// Update world select based on type
function updateWorldSelect(preferredWorldId = null) {
  const typeFilter = document.getElementById('dashboardWorldType').value;
  const worldSelect = document.getElementById('dashboardWorldSelect');

  // Keep the current selection if it still matches the filter
  const previousValue = preferredWorldId !== null && preferredWorldId !== undefined
    ? String(preferredWorldId)
    : (worldSelect.value || '0');

  worldSelect.innerHTML = '<option value="0">All My Companies (Global)</option>';

  const filteredWorlds = allWorlds.filter(world => {
    if (typeFilter === 'all') return true;
    if (typeFilter === 'single') return parseInt(world.is_multi_user) === 0;
    if (typeFilter === 'multi') return parseInt(world.is_multi_user) === 1;
    return true;
  });

  filteredWorlds.forEach(world => {
    const option = document.createElement('option');
    option.value = world.id;
    const typeLabel = parseInt(world.is_multi_user) === 1 ? 'Multiplayer' : 'Singleplayer';
    option.textContent = `${world.name} (${typeLabel})`;
    worldSelect.appendChild(option);
  });

  // Try to restore previous value or default to 0
  if (Array.from(worldSelect.options).some(opt => opt.value === previousValue)) {
    worldSelect.value = previousValue;
  } else {
    worldSelect.value = "0";
  }
}

// Load worlds into dropdown
async function loadWorldsForDashboard() {
  try {
    const response = await fetch('db.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ command: 'getWorlds' })
    });

    const data = await response.json();

    if (data.status === 'success' && data.worlds) {
      allWorlds = data.worlds;
      const savedState = readDashboardFilterState();
      updateWorldSelect(savedState.worldId || '0');
    } else {
      console.error('Error loading worlds:', data.message);
      updateWorldSelect('0'); // Fallback to basic view
    }
  } catch (error) {
    console.error('Error loading worlds:', error);
  }
}

// Initialize dashboard
document.addEventListener('DOMContentLoaded', async () => {
  console.log('🚀 Initializing dashboard...');
  restoreDashboardFilterInputs();
  await loadWorldsForDashboard();
  restoreDashboardFilterInputs();
  await loadDashboardData();

  // Event listeners
  document.getElementById('dashboardWorldType').addEventListener('change', () => {
    updateWorldSelect();
    saveDashboardFilterState();
    loadDashboardData();
  });
  document.getElementById('dashboardWorldSelect').addEventListener('change', () => {
    saveDashboardFilterState();
    loadDashboardData();
  });
  document.getElementById('dashboardCompanySelect').addEventListener('change', () => {
    saveDashboardFilterState();
    calculateAndDisplayKPIs();
  });
  
  const startInput = document.getElementById('dashboardStartDate');
  const endInput = document.getElementById('dashboardEndDate');
  const quickSelect = document.getElementById('dashboardQuickPeriod');

  startInput.addEventListener('change', () => {
    quickSelect.value = 'custom';
    saveDashboardFilterState();
    calculateAndDisplayKPIs();
  });
  
  endInput.addEventListener('change', () => {
    quickSelect.value = 'custom';
    saveDashboardFilterState();
    calculateAndDisplayKPIs();
  });

  quickSelect.addEventListener('change', function() {
    const period = this.value;
    if (period === 'custom') {
      saveDashboardFilterState();
      return;
    }
    
    const today = new Date();
    let startDate = null;
    let endDate = null;
    
    switch(period) {
      case 'all_time':
        startInput.value = '';
        endInput.value = '';
        break;
      case 'this_year':
        startDate = new Date(today.getFullYear(), 0, 1);
        endDate = new Date(today.getFullYear(), 11, 31);
        break;
      case 'last_year':
        startDate = new Date(today.getFullYear() - 1, 0, 1);
        endDate = new Date(today.getFullYear() - 1, 11, 31);
        break;
      case 'this_month':
        startDate = new Date(today.getFullYear(), today.getMonth(), 1);
        endDate = new Date(today.getFullYear(), today.getMonth() + 1, 0);
        break;
      case 'last_month':
        startDate = new Date(today.getFullYear(), today.getMonth() - 1, 1);
        endDate = new Date(today.getFullYear(), today.getMonth(), 0);
        break;
    }
    
    if (startDate && endDate) {
      const format = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
      startInput.value = format(startDate);
      endInput.value = format(endDate);
    }
    
    saveDashboardFilterState();
    calculateAndDisplayKPIs();
  });

  document.getElementById('dashboardChartPeriod').addEventListener('change', () => {
    saveDashboardFilterState();
    calculateAndDisplayKPIs();
  });
  document.getElementById('refreshDashboard').addEventListener('click', () => {
    saveDashboardFilterState();
    loadDashboardData();
  });
});
