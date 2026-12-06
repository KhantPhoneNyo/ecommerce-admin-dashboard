document.addEventListener("DOMContentLoaded", () => {
  // Mobile Navigation Toggle
  const hamburger = document.querySelector(".hamburger");
  const navLinks = document.querySelector(".nav-links");

  if (hamburger) {
    hamburger.addEventListener("click", () => {
      navLinks.classList.toggle("active");
      hamburger.classList.toggle("active");
    });
  }

  // Auth Modal (if you still use a modal for login/signup on index.php)
  const modal = document.getElementById("authModal");
  const loginBtnModal = document.getElementById("loginBtn"); // Renamed to avoid conflict
  const closeBtn = document.querySelector(".close-btn");
  const authTabs = document.querySelectorAll(".auth-tab");
  const authForms = document.querySelectorAll(".auth-form");

  // Open modal
  if (loginBtnModal) { // Use the renamed variable
    loginBtnModal.addEventListener("click", () => {
      modal.style.display = "block";
      document.body.style.overflow = "hidden"; // Prevent scrolling when modal is open
    });
  }

  // Close modal
  if (closeBtn) {
    closeBtn.addEventListener("click", () => {
      modal.style.display = "none";
      document.body.style.overflow = "auto"; // Re-enable scrolling
    });
  }

  // Close modal when clicking outside
  window.addEventListener("click", (event) => {
    if (event.target === modal) {
      modal.style.display = "none";
      document.body.style.overflow = "auto";
    }
  });

  // Tab switching
  authTabs.forEach((tab) => {
    tab.addEventListener("click", function () {
      // Remove active class from all tabs and forms
      authTabs.forEach((t) => t.classList.remove("active"));
      authForms.forEach((form) => form.classList.remove("active"));

      // Add active class to clicked tab
      this.classList.add("active");

      // Show corresponding form
      const targetFormId = this.getAttribute("data-form");
      const targetForm = document.getElementById(targetFormId);
      if (targetForm) {
        targetForm.classList.add("active");
      }
      resetErrors(); // Clear errors when switching tabs
    });
  });

  // Form Validation (adjust as needed for your forms)
  // This part is a generic example and might need specific adaptation
  const loginForm = document.getElementById("loginForm");
  const signupForm = document.getElementById("signupForm");

  // Helper functions for form validation (these are from your original script.js)
  function showError(input, message) {
    const errorElement = input.nextElementSibling;
    if (errorElement && errorElement.classList.contains("error-message")) {
      errorElement.textContent = message;
    }
    input.style.borderColor = "var(--error-color)";
  }

  function resetErrors() {
    const errorMessages = document.querySelectorAll(".error-message");
    const inputs = document.querySelectorAll("input, select");

    errorMessages.forEach((error) => {
      error.textContent = "";
    });

    inputs.forEach((input) => {
      input.style.borderColor = "var(--border-color)";
    });
  }

  // Add to cart functionality
  const addToCartButtons = document.querySelectorAll(".add-to-cart");
  const cartCount = document.querySelector(".cart-btn span");
  let count = parseInt(cartCount.textContent) || 0; // Initialize from current displayed count

  addToCartButtons.forEach((button) => {
    button.addEventListener("click", function () {
      count++;
      cartCount.textContent = count;

      // Animation effect
      this.classList.add("added");
      setTimeout(() => {
        this.classList.remove("added");
      }, 300);

      // Get product info for potential cart implementation
      const productCard = this.closest(".product-card");
      const productName = productCard ? productCard.querySelector("h3").textContent : "Item";
      const productPrice = productCard ? productCard.querySelector(".price").textContent : "$0.00";

      console.log(`Added to cart: ${productName} - ${productPrice}`);

      // You can add a more sophisticated notification system here
      // alert(`${productName} added to cart!`); // Avoid alert(), use a custom modal or toast
    });
  });

  // *** NEW: Cart Button Redirection ***
  const cartPageBtn = document.getElementById("cartBtn"); // This targets the main cart button in the header
  if (cartPageBtn) {
      cartPageBtn.addEventListener("click", () => {
          window.location.href = 'cart.php'; 
      });
  }
});
