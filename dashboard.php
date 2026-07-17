

<style>
.filter-bar {
  display: flex;
  gap: 20px;
  padding: 15px 20px;
  background: #f8f9fa;
  border-bottom: 1px solid #dee2e6;
  align-items: center;
  flex-wrap: wrap;
}

.filter-group {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.filter-group label {
  font-size: 0.85rem;
  font-weight: 600;
  color: #495057;
}

.filter-group select,
.filter-group .select-wrapper input.select-dropdown {
  padding: 6px 30px 6px 12px !important;
  border: 1px solid #ced4da !important;
  border-radius: 4px !important;
  min-width: 200px !important;
  box-sizing: border-box !important;
  margin: 0 !important;
  height: 31px !important;
  min-height: 31px !important;
  background-color: white !important;
  font-size: 13.3333px !important;
  font-family: Arial, sans-serif !important;
  color: black !important;
  line-height: normal !important;
  text-overflow: ellipsis !important;
  white-space: nowrap !important;
  overflow: hidden !important;
}

.filter-group .select-wrapper input.select-dropdown:focus {
  border: 1px solid #ced4da !important;
  box-shadow: none !important;
}

.filter-group .select-wrapper .caret {
  fill: #495057 !important;
  right: 10px !important;
  z-index: 1 !important;
}

.importantFigures {
  width: min(100%, 1120px) !important;
  max-width: 1120px !important;
  box-sizing: border-box;
  margin: 0 auto !important;
  padding: 24px 0 56px !important;
  background: transparent !important;
  border-radius: 0 !important;
  box-shadow: none !important;
  text-align: left !important;
}

.importantFigures h4 {
  margin: 0 0 18px 0;
  color: #172233;
  font-size: 1.75rem;
  line-height: 1.15;
  font-weight: 800;
}

.kpi-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(245px, 1fr));
  gap: 14px;
  margin-bottom: 18px;
}

.kpi-card {
  background: white;
  border: 1px solid #dee2e6;
  border-radius: 8px;
  min-height: 132px;
  padding: 18px 16px;
  box-shadow: 0 2px 4px rgba(0,0,0,0.05);
  transition: box-shadow 0.2s;
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
}

.kpi-card:hover {
  box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.kpi-title {
  font-size: 0.875rem;
  color: #6c757d;
  margin-bottom: 10px;
  font-weight: 500;
}

.kpi-value {
  font-size: 1.75rem;
  font-weight: 600;
  color: #212529;
}

.kpi-subtitle {
  font-size: 0.75rem;
  color: #868e96;
  margin-top: 5px;
}

.card-like {
  background: white;
  border: 1px solid #dee2e6;
  border-radius: 8px;
  padding: 18px 22px;
  margin: 18px 0;
  box-shadow: 0 2px 4px rgba(0,0,0,0.05);
}

.card-like h6 {
  margin: 0 0 14px 0;
  color: #172233;
  font-weight: 700;
  font-size: 1.1rem;
  text-align: left;
}

.scope-breakdown-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
  gap: 14px;
}

.scope-item {
  background: #f8f9fa;
  padding: 15px;
  border-radius: 6px;
  border-left: 4px solid #495057;
}

.scope-item.scope1 {
  border-left-color: #c0392b;
}

.scope-item.scope2 {
  border-left-color: #e67e22;
}

.scope-item.scope3 {
  border-left-color: #16a085;
}

.scope-label {
  font-size: 0.875rem;
  color: #495057;
  margin-bottom: 8px;
  font-weight: 500;
}

.scope-value {
  font-size: 1.5rem;
  font-weight: 600;
  color: #212529;
}

.scope-percent {
  font-size: 0.875rem;
  color: #6c757d;
  margin-top: 4px;
}

table {
  width: 100%;
  border-collapse: collapse;
  background: white;
}

table th {
  background: #f8f9fa;
  padding: 12px;
  text-align: left;
  font-weight: 600;
  color: #495057;
  border-bottom: 2px solid #dee2e6;
}

table td {
  padding: 12px;
  border-bottom: 1px solid #dee2e6;
}

table tbody tr:hover {
  background: #f8f9fa;
}

.metric-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
  gap: 14px;
}

.metric-item {
  background: #f8f9fa;
  padding: 15px;
  border-radius: 6px;
  text-align: center;
}

.metric-label {
  font-size: 0.875rem;
  color: #6c757d;
  margin-bottom: 8px;
}

.metric-value {
  font-size: 1.5rem;
  font-weight: 600;
  color: #212529;
}

.metric-unit {
  font-size: 0.75rem;
  color: #868e96;
  margin-top: 4px;
}

.dashboard-chart-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(420px, 1fr));
  gap: 18px;
}

.dashboard-chart-box {
  position: relative;
  min-height: 260px;
  height: 260px;
  width: 100%;
}

.dashboard-chart-box canvas {
  display: block;
  width: 100% !important;
  height: 100% !important;
}

.dashboard-chart-box.scope-pie {
  max-width: 360px;
  margin: 0 auto;
}

@media (max-width: 700px) {
  .importantFigures {
    padding-top: 18px !important;
  }

  .kpi-grid,
  .scope-breakdown-grid,
  .metric-grid,
  .dashboard-chart-grid {
    grid-template-columns: 1fr;
  }

  .dashboard-chart-box {
    min-height: 220px;
    height: 220px;
  }
}
</style>

<!-- Filter Bar -->
<div class="filter-bar">
  <div class="filter-group">
    <label>World Type</label>
    <select id="dashboardWorldType" class="browser-default">
      <option value="all">All Worlds</option>
      <option value="single">Singleplayer</option>
      <option value="multi">Multiplayer</option>
    </select>
  </div>

  <div class="filter-group">
    <label>World</label>
    <select id="dashboardWorldSelect" class="browser-default"></select>
  </div>

  <div class="filter-group">
    <label>Company</label>
    <div class="input-field" style="margin: 0;">
      <select id="dashboardCompanySelect" multiple>
        <option value="all" selected>All Companies</option>
      </select>
    </div>
  </div>

  <div class="filter-group">
    <label>Quick Period</label>
    <select id="dashboardQuickPeriod" class="browser-default">
      <option value="custom">Custom...</option>
      <option value="all_time">All Time</option>
      <option value="this_year">This Year</option>
      <option value="last_year">Last Year</option>
      <option value="this_month">This Month</option>
      <option value="last_month">Last Month</option>
    </select>
  </div>

  <div class="filter-group">
    <label>From Date</label>
    <input type="date" id="dashboardStartDate" class="browser-default" style="padding: 5px; border: 1px solid #ced4da; border-radius: 4px; height: auto;">
  </div>

  <div class="filter-group">
    <label>To Date</label>
    <input type="date" id="dashboardEndDate" class="browser-default" style="padding: 5px; border: 1px solid #ced4da; border-radius: 4px; height: auto;">
  </div>

  <div class="filter-group">
    <label>Chart Period</label>
    <select id="dashboardChartPeriod" class="browser-default">
      <option value="daily">Daily</option>
      <option value="monthly">Monthly</option>
      <option value="yearly">Yearly</option>
    </select>
  </div>

  <button id="refreshDashboard" class="btn-small" style="margin-top: 18px;">
    🔄 Refresh
  </button>
</div>

<!-- Dashboard Content -->
<div class="importantFigures">
  <h4>Key Indicator Overview</h4>

  <!-- Financial KPIs -->
  <div class="kpi-grid">
    <div class="kpi-card">
      <div class="kpi-title">Total Assets</div>
      <div class="kpi-value" id="kpi-total-assets">-</div>
      <div class="kpi-subtitle">EUR <br><span style="font-size: 0.65rem; opacity: 0.8;">Current Ending Balance</span></div>
    </div>

    <div class="kpi-card">
      <div class="kpi-title">Financial Equity</div>
      <div class="kpi-value" id="kpi-total-equity">-</div>
      <div class="kpi-subtitle">EUR <br><span style="font-size: 0.65rem; opacity: 0.8;">Current Ending Balance</span></div>
    </div>

    <div class="kpi-card">
      <div class="kpi-title">Total Revenue</div>
      <div class="kpi-value" id="kpi-revenue">-</div>
      <div class="kpi-subtitle">EUR</div>
    </div>

    <div class="kpi-card">
      <div class="kpi-title">Return on Sales</div>
      <div class="kpi-value" id="kpi-ros">-</div>
      <div class="kpi-subtitle">%</div>
    </div>

    <div class="kpi-card">
      <div class="kpi-title">Total CO₂ Emissions</div>
      <div class="kpi-value" id="kpi-total-co2">-</div>
      <div class="kpi-subtitle">tCO₂e</div>
    </div>

    <div class="kpi-card">
      <div class="kpi-title">Purchased Emissions</div>
      <div class="kpi-value" id="kpi-purchased-co2">-</div>
      <div class="kpi-subtitle">tCO₂e (Scope 3)</div>
    </div>

    <div class="kpi-card">
      <div class="kpi-title">Self-Produced Emissions</div>
      <div class="kpi-value" id="kpi-selfproduced-co2">-</div>
      <div class="kpi-subtitle">tCO₂e (Scope 1+2)</div>
    </div>

    <div class="kpi-card">
      <div class="kpi-title">CO₂ Intensity</div>
      <div class="kpi-value" id="kpi-co2-intensity">-</div>
      <div class="kpi-subtitle">tCO₂e / 1k EUR Revenue</div>
    </div>
  </div>

  <!-- CO2 Scope Breakdown -->
  <div class="card-like">
    <h6>CO₂ Emissions by Scopes in this Period</h6>
    <div class="scope-breakdown-grid">
      <div class="scope-item scope1">
        <div class="scope-label">Scope 1 - Direct Emissions</div>
        <div class="scope-value" id="scope1-value">-</div>
        <div class="scope-percent" id="scope1-percent">-</div>
      </div>

      <div class="scope-item scope2">
        <div class="scope-label">Scope 2 - Energy Emissions</div>
        <div class="scope-value" id="scope2-value">-</div>
        <div class="scope-percent" id="scope2-percent">-</div>
      </div>

      <div class="scope-item scope3">
        <div class="scope-label">Scope 3 - Supply Chain</div>
        <div class="scope-value" id="scope3-value">-</div>
        <div class="scope-percent" id="scope3-percent">-</div>
      </div>
    </div>
  </div>

  <!-- Financial Summary -->
  <div class="card-like">
    <h6>Financial Numbers</h6>
    <div class="metric-grid">
      <div class="metric-item">
        <div class="metric-label">Revenue</div>
        <div class="metric-value" id="fin-revenue">-</div>
        <div class="metric-unit">EUR</div>
      </div>

      <div class="metric-item">
        <div class="metric-label">Expenses</div>
        <div class="metric-value" id="fin-expenses">-</div>
        <div class="metric-unit">EUR</div>
      </div>

      <div class="metric-item">
        <div class="metric-label">Net Profit</div>
        <div class="metric-value" id="fin-profit">-</div>
        <div class="metric-unit">EUR</div>
      </div>

      <div class="metric-item">
        <div class="metric-label">Profit Margin</div>
        <div class="metric-value" id="fin-margin">-</div>
        <div class="metric-unit">%</div>
      </div>
    </div>
  </div>

  <!-- Relative Performance Metrics -->
  <div class="card-like">
    <h6>Relative Performance Metrics</h6>
    <div class="metric-grid">
      <div class="metric-item">
        <div class="metric-label">CO₂ per EUR Revenue</div>
        <div class="metric-value" id="rel-co2-revenue">-</div>
        <div class="metric-unit">tCO₂e / 1k EUR</div>
      </div>

      <div class="metric-item">
        <div class="metric-label">CO₂ per EUR Profit</div>
        <div class="metric-value" id="rel-co2-profit">-</div>
        <div class="metric-unit">tCO₂e / 1k EUR</div>
      </div>

      <div class="metric-item">
        <div class="metric-label">CO₂ per EUR Assets</div>
        <div class="metric-value" id="rel-co2-assets">-</div>
        <div class="metric-unit">tCO₂e / 1k EUR</div>
      </div>

      <div class="metric-item">
        <div class="metric-label">Revenue Efficiency</div>
        <div class="metric-value" id="rel-revenue-assets">-</div>
        <div class="metric-unit">EUR / 1k EUR Assets</div>
      </div>
    </div>
  </div>

  <!-- Company Comparison Table -->
  <div id="companyComparisonSection" class="card-like" style="display: none;">
    <h6>Company Comparison</h6>
    <table id="companyComparisonTable">
      <thead>
        <tr>
          <th>Company</th>
          <th>Assets (EUR)</th>
          <th>Revenue (EUR)</th>
          <th>RoS (%)</th>
          <th>Total CO₂ (t)</th>
          <th>CO₂/Revenue</th>
        </tr>
      </thead>
      <tbody id="companyComparisonBody">
      </tbody>
    </table>
  </div>

  <!-- Charts Section -->
  <div class="card-like">
    <h6>Performance Trends</h6>
    <div class="dashboard-chart-grid">
      <div class="dashboard-chart-box">
        <canvas id="financialChart" width="400" height="200"></canvas>
      </div>
      <div class="dashboard-chart-box">
        <canvas id="etiChart" width="400" height="200"></canvas>
      </div>
    </div>
    
    <h6 style="margin-top: 30px;">Emissions Details</h6>
    <div class="dashboard-chart-grid">
      <div class="dashboard-chart-box">
        <canvas id="directEmissionsChart" width="400" height="200"></canvas>
      </div>
      <div class="dashboard-chart-box">
        <canvas id="equityPeriodChart" width="400" height="200"></canvas>
      </div>
    </div>
    <div class="dashboard-chart-grid" style="margin-top: 20px;">
      <div class="dashboard-chart-box">
        <canvas id="equityCumulativeChart" width="400" height="200"></canvas>
      </div>
      <div class="dashboard-chart-box scope-pie">
        <canvas id="scopePieChart"></canvas>
      </div>
    </div>
  </div>

</div>
