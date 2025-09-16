/**
 * ResultView manages displaying results and errors in the UI.
 * @class
 */
export class ResultView {
  /**
   * Displays the result and statistics in the UI.
   * @param {Object} data - The result data from the API.
   */
  displayResults(data) {
    console.log(data);

    const { result, statistics, cached } = data;
    const cacheIndicator = document.getElementById("cacheIndicator");
    if (cached) {
      cacheIndicator.innerHTML =
        '<span class="cache-badge">Cached Result</span>';
      cacheIndicator.style.display = "block";
    } else {
      cacheIndicator.style.display = "none";
    }

    const requestResults = document.getElementById("requestResults");
    requestResults.innerHTML = `
    <div class="result-item">
      <strong>URL:</strong> <a href="${this.escapeHtml(
        result.url
      )}" target="_blank" rel="noopener">${this.escapeHtml(result.url)}</a>
    </div>
    <div class="result-item">
      <strong>Fetched on:</strong> ${result.timestamp}, took ${
      result.fetchTime
    }ms
    </div>
    <div class="result-item highlight">
      <strong>Element <code>&lt;${result.tag}&gt;</code> appeared ${
      result.count
    } time${result.count !== 1 ? "s" : ""} in page.</strong>
    </div>
  `;

    const statisticsResults = document.getElementById("statisticsResults");
    const domain = new URL(
      result.url.startsWith("http") ? result.url : "http://" + result.url
    ).hostname;
    statisticsResults.innerHTML = `
    <div class="stat-item">
      <strong>${statistics.urls_on_domain}</strong> different URLs from <strong>${domain}</strong> have been fetched
    </div>
    <div class="stat-item">
      Average fetch time from <strong>${domain}</strong> during the last 24 hours is <strong>${statistics.avg_time_domain}ms</strong>
    </div>
    <div class="stat-item">
      There was a total of <strong>${statistics.tag_total_domain}</strong> <code>&lt;${result.tag}&gt;</code> elements from <strong>${domain}</strong>
    </div>
    <div class="stat-item">
      Total of <strong>${statistics.tag_total_global}</strong> <code>&lt;${result.tag}&gt;</code> elements counted in all requests ever made
    </div>
  `;

    this.showResults();
  }

  /**
   * Displays an error message in the UI.
   * @param {string} errorMessage - The error message to show.
   */
  displayError(errorMessage) {
    const errorMessageEl = document.getElementById("errorMessage");
    errorMessageEl.textContent = errorMessage;
    this.showError();
  }

  /**
   * Shows the results section and hides errors.
   */
  showResults() {
    const resultsSection = document.getElementById("results");
    const errorSection = document.getElementById("errorSection");
    resultsSection.style.display = "block";
    errorSection.style.display = "none";
    resultsSection.scrollIntoView({ behavior: "smooth", block: "start" });
  }

  /**
   * Hides the results section.
   */
  hideResults() {
    const resultsSection = document.getElementById("results");
    resultsSection.style.display = "none";
  }

  /**
   * Shows the error section and hides results.
   */
  showError() {
    const errorSection = document.getElementById("errorSection");
    const resultsSection = document.getElementById("results");
    errorSection.style.display = "block";
    resultsSection.style.display = "none";
    errorSection.scrollIntoView({ behavior: "smooth", block: "start" });
  }

  /**
   * Hides the error section.
   */
  hideError() {
    const errorSection = document.getElementById("errorSection");
    errorSection.style.display = "none";
  }

  /**
   * Sets the loading state for the submit button.
   * @param {boolean} loading - Whether to show loading state.
   */
  setLoadingState(loading) {
    const submitBtn = document.getElementById("submitBtn");
    const btnText = document.querySelector(".btn-text");
    const btnLoader = document.getElementById("btnLoader");
    if (loading) {
      submitBtn.disabled = true;
      submitBtn.classList.add("loading");
      btnText.textContent = "Processing...";
      btnLoader.style.display = "inline-block";
    } else {
      submitBtn.disabled = false;
      submitBtn.classList.remove("loading");
      btnText.textContent = "Count Elements";
      btnLoader.style.display = "none";
    }
  }

  /**
   * Escapes HTML in a string to prevent XSS.
   * @param {string} text - The text to escape.
   * @returns {string} The escaped HTML string.
   */
  escapeHtml(text) {
    const div = document.createElement("div");
    div.textContent = text;
    return div.innerHTML;
  }
}
