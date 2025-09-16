/**
 * ApiService handles communication with the backend API for element counting.
 * @class
 */
export class ApiService {
  /**
   * Sends a POST request to the API to count HTML elements on a given page.
   * @param {string} url - The URL of the page to analyze.
   * @param {string} element - The HTML element name to count.
   * @returns {Promise<Object>} The response data from the API.
   * @throws {Error} If the request fails or the API returns an error.
   */
  async fetchElementCount(url, element) {
    const response = await fetch("api/tag-counter.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify({ url, element }),
    });
    if (!response.ok) {
      const errorData = await response.json();
      throw new Error(errorData.error || "Request failed");
    }
    return await response.json();
  }
}
