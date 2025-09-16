/**
 * FormSubmitter handles form validation and submission logic for element counting.
 * @class
 */
export class FormSubmitter {
  /**
   * Creates a FormSubmitter instance and binds form elements.
   * @param {string} [formId="elementCounterForm"] - The ID of the form element.
   */
  constructor(formId = "elementCounterForm") {
    this.form = document.getElementById(formId);
    this.urlInput = document.getElementById("url");
    this.elementInput = document.getElementById("element");
  }

  /**
   * Initializes form event listeners and handles submission.
   * @param {Function} onSubmit - Callback to execute on form submit.
   */
  init(onSubmit) {
    this.form.addEventListener("submit", (e) => {
      e.preventDefault();
      onSubmit();
    });
    this.urlInput.addEventListener("input", () => this.validateField("url"));
    this.elementInput.addEventListener("input", () => this.validateField("element"));
    this.urlInput.addEventListener("focus", () => this.clearFieldError("url"));
    this.elementInput.addEventListener("focus", () => this.clearFieldError("element"));
    this.urlInput.addEventListener("invalid", (e) => {
      e.preventDefault();
      this.showFieldError("url", "Please enter a valid URL (e.g., google.com)");
    });
    this.elementInput.addEventListener("invalid", (e) => {
      e.preventDefault();
      this.showFieldError("element", "Please enter a valid HTML element name (e.g., img, div, p)");
    });
  }

  /**
   * Validates the form fields for URL and element name.
   * @param {string} url - The URL to validate.
   * @param {string} element - The HTML element name to validate.
   * @returns {boolean} True if valid, false otherwise.
   */
  validateForm(url, element) {
    let isValid = true;
    if (!url) {
      this.showFieldError("url", "URL is required");
      isValid = false;
    } else if (!this.isValidUrl(url)) {
      this.showFieldError("url", "Please enter a valid URL");
      isValid = false;
    }
    if (!element) {
      this.showFieldError("element", "Element name is required");
      isValid = false;
    } else if (!this.isValidElementName(element)) {
      this.showFieldError("element", "Please enter a valid HTML element name");
      isValid = false;
    }
    return isValid;
  }

  validateField(fieldName) {
    const field = document.getElementById(fieldName);
    const value = field.value.trim();
    if (fieldName === "url" && value) {
      if (!this.isValidUrl(value)) {
        this.showFieldError("url", "Please enter a valid URL");
        return false;
      } else {
        this.clearFieldError("url");
        return true;
      }
    }
    if (fieldName === "element" && value) {
      if (!this.isValidElementName(value)) {
        this.showFieldError("element", "Please enter a valid HTML element name");
        return false;
      } else {
        this.clearFieldError("element");
        return true;
      }
    }
    return true;
  }

  showFieldError(fieldName, message) {
    const errorEl = document.getElementById(fieldName + "Error");
    const fieldEl = document.getElementById(fieldName);
    errorEl.textContent = message;
    errorEl.style.display = "block";
    fieldEl.classList.add("error");
  }

  clearFieldError(fieldName) {
    const errorEl = document.getElementById(fieldName + "Error");
    const fieldEl = document.getElementById(fieldName);
    errorEl.style.display = "none";
    fieldEl.classList.remove("error");
  }

  isValidUrl(url) {
    try {
      if (!url.match(/^https?:\/\//)) {
        url = "http://" + url;
      }
      const urlObj = new URL(url);
      return ["http:", "https:"].includes(urlObj.protocol);
    } catch {
      return false;
    }
  }

  isValidElementName(element) {
    return /^[a-zA-Z][a-zA-Z0-9]*$/.test(element) && element.length <= 20;
  }
}
