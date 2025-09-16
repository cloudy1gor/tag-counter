
import { FormSubmitter } from "./modules/FormSubmitter.js";
import { ResultView } from "./modules/ResultView.js";
import { ApiService } from "./modules/ApiService.js";

/**
 * Main application entry point. Initializes form submission, UI, and API service.
 * Sets up event listeners and handles form logic.
 */
document.addEventListener("DOMContentLoaded", () => {
  /**
   * Instance of FormSubmitter for form validation and submission.
   * @type {FormSubmitter}
   */
  const formSubmitter = new FormSubmitter();

  /**
   * Instance of ResultView for displaying results and errors.
   * @type {ResultView}
   */
  const ui = new ResultView();

  /**
   * Instance of ApiService for backend communication.
   * @type {ApiService}
   */
  const api = new ApiService();

  /**
   * Handles form submission, validation, and API request.
   * @async
   */
  formSubmitter.init(async () => {
    ui.hideResults();
    ui.hideError();
    const url = document.getElementById("url").value.trim();
    const element = document.getElementById("element").value.trim().toLowerCase();
    if (!formSubmitter.validateForm(url, element)) {
      return;
    }
    ui.setLoadingState(true);
    try {
      const data = await api.fetchElementCount(url, element);
      if (data.success) {
        ui.displayResults(data);
      } else {
        ui.displayError(data.error);
      }
    } catch (err) {
      ui.displayError("Network error. Please check your connection and try again.");
    } finally {
      ui.setLoadingState(false);
    }
  });
});
