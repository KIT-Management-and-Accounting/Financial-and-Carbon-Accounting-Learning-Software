/**
 * Shared Calculation Logic for Balance Tables
 * Used by both studentGame.php (Test Your Knowledge) and buildyourworld.php (Build Your World).
 */

window.BalanceCalculator = {
  /**
   * Parses a formatted number string into a float.
   * Handles both German formatting (e.g. 1.234,56) and standard floats.
   */
  parseNumber(valueStr) {
    if (valueStr === undefined || valueStr === null) return NaN;
    
    // If it's already a number
    if (typeof valueStr === 'number') return valueStr;
    
    let str = String(valueStr).trim();
    if (str === '') return NaN;
    
    // Remove everything except digits, comma, dot, and minus
    const cleaned = str.replace(/[^\d,.\-]/g, '');
    if (cleaned === '') return NaN;
    
    // English format: remove commas, keeping dot for decimal
    return parseFloat(cleaned.replace(/,/g, ''));
  },

  /**
   * Formats a float back into a string with English formatting (e.g. 1,234.56).
   */
  formatNumber(value) {
    if (isNaN(value) || value === null || value === undefined) return '';
    
    const isNegative = value < 0;
    const absValue = Math.abs(value);
    
    // Round to max 2 decimals, convert to string
    let strVal = (Math.round(absValue * 100) / 100).toString();
    
    let [integerPart, decimalPart] = strVal.split('.');
    
    // Add thousand separators (comma)
    integerPart = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    
    // Combine back with dot
    let formatted = decimalPart ? `${integerPart}.${decimalPart}` : integerPart;
    
    // Add negative sign if needed
    return isNegative ? `-${formatted}` : formatted;
  },

  /**
   * Calculates the sum of a specific column given a set of rows.
   * @param {Array<HTMLElement>} rows - Array of <tr> elements to sum.
   * @param {number} colIndex - The index of the column to sum.
   * @param {boolean} useDataAttribute - If true, uses td[data-colidx="X"] (studentGame), otherwise uses children[X] (script.js).
   * @returns {number} The calculated sum.
   */
  calculateColumnSum(rows, colIndex, useDataAttribute = false) {
    let sum = 0;
    rows.forEach(tr => {
      // Skip summary rows
      if (tr.classList.contains("closing-balance-row") || 
          tr.classList.contains("sum-groups-row") || 
          tr.classList.contains("profit-row")) {
        return;
      }
      
      let cellText = "";
      if (useDataAttribute) {
        const td = tr.querySelector(`td[data-colidx="${colIndex}"]`);
        if (td) cellText = td.textContent;
      } else {
        const td = tr.children[colIndex];
        if (td) cellText = td.textContent;
      }
      
      const val = this.parseNumber(cellText);
      if (!isNaN(val)) sum += val;
    });
    return sum;
  }
};
