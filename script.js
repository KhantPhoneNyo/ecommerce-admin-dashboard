document.addEventListener("DOMContentLoaded", () => {
  // Mobile Navigation Toggle
  const hamburger = document.querySelector(".hamburger")
  const navLinks = document.querySelector(".nav-links")

  if (hamburger) {
    hamburger.addEventListener("click", () => {
      navLinks.classList.toggle("active")
      hamburger.classList.toggle("active")
    })
  }

  const modal = document.getElementById("authModal")
  const loginBtn = document.getElementById("loginBtn")
  const closeBtn = document.querySelector(".close-btn")
  const authTabs = document.querySelectorAll(".auth-tab")
  const authForms = document.querySelectorAll(".auth-form")

  if (loginBtn) {
    loginBtn.addEventListener("click", () => {
      modal.style.display = "block"
      document.body.style.overflow = "hidden" 
    })
  }

  if (closeBtn) {
    closeBtn.addEventListener("click", () => {
      modal.style.display = "none"
      document.body.style.overflow = "auto" 
    })
  }

  window.addEventListener("click", (event) => {
    if (event.target === modal) {
      modal.style.display = "none"
      document.body.style.overflow = "auto"
    }
  })

  // Tab switching
  authTabs.forEach((tab) => {
    tab.addEventListener("click", function () {
      // Remove active class from all tabs and forms
      authTabs.forEach((t) => t.classList.remove("active"))
      authForms.forEach((f) => f.classList.remove("active"))

      // Add active class to clicked tab
      this.classList.add("active")

      // Show corresponding form
      const formId = this.getAttribute("data-tab") + "-form"
      document.getElementById(formId).classList.add("active")
    })
  })

  // Form validation
  const loginForm = document.querySelector("#login-form form")
  const signupForm = document.querySelector("#signup-form form")

  if (loginForm) {
    loginForm.addEventListener("submit", (e) => {
      e.preventDefault()

      const email = document.getElementById("login-email")
      const password = document.getElementById("login-password")
      let isValid = true

      // Reset error messages
      resetErrors()

      // Validate email
      if (!validateEmail(email.value)) {
        showError(email, "Please enter a valid email address")
        isValid = false
      }

      // Validate password
      if (password.value.length < 6) {
        showError(password, "Password must be at least 6 characters")
        isValid = false
      }

      if (isValid) {
        // Simulate login success
        alert("Login successful!")
        modal.style.display = "none"
        document.body.style.overflow = "auto"
        loginForm.reset()
      }
    })
  }

  if (signupForm) {
    signupForm.addEventListener("submit", (e) => {
      e.preventDefault()

      const username = document.getElementById("signup-username")
      const email = document.getElementById("signup-email")
      const gender = document.getElementById("signup-gender")
      const password = document.getElementById("signup-password")
      const confirmPassword = document.getElementById("signup-confirm-password")
      const terms = document.getElementById("terms")
      let isValid = true

      // Reset error messages
      resetErrors()

      // Validate username
      if (username.value.length < 3) {
        showError(username, "Username must be at least 3 characters")
        isValid = false
      }

      // Validate email
      if (!validateEmail(email.value)) {
        showError(email, "Please enter a valid email address")
        isValid = false
      }

      // Validate gender
      if (gender.value === "") {
        showError(gender, "Please select your gender")
        isValid = false
      }

      if (password.value.length < 6) {
        showError(password, "Password must be at least 6 characters")
        isValid = false
      }

      if (password.value !== confirmPassword.value) {
        showError(confirmPassword, "Passwords do not match")
        isValid = false
      }

      if (!terms.checked) {
        showError(terms, "You must agree to the Terms & Conditions")
        isValid = false
      }

      if (isValid) {
        alert("Account created successfully!")
        modal.style.display = "none"
        document.body.style.overflow = "auto"
        signupForm.reset()
      }
    })
  }

  function validateEmail(email) {
    const re =
      /^(([^<>()[\]\\.,;:\s@"]+(\.[^<>()[\]\\.,;:\s@"]+)*)|(".+"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/
    return re.test(String(email).toLowerCase())
  }

  function showError(input, message) {
    const errorElement = input.nextElementSibling
    if (errorElement && errorElement.classList.contains("error-message")) {
      errorElement.textContent = message
    }
    input.style.borderColor = "var(--error-color)"
  }

  function resetErrors() {
    const errorMessages = document.querySelectorAll(".error-message")
    const inputs = document.querySelectorAll("input, select")

    errorMessages.forEach((error) => {
      error.textContent = ""
    })

    inputs.forEach((input) => {
      input.style.borderColor = "var(--border-color)"
    })
  }

  const addToCartButtons = document.querySelectorAll(".add-to-cart")
  const cartCount = document.querySelector(".cart-btn span")
  let count = 0

  addToCartButtons.forEach((button) => {
    button.addEventListener("click", function () {
      count++
      cartCount.textContent = count

    
      this.classList.add("added")
      setTimeout(() => {
        this.classList.remove("added")
      }, 300)

      const productCard = this.closest(".product-card")
      const productName = productCard.querySelector("h3").textContent
      const productPrice = productCard.querySelector(".price").textContent

      console.log(`Added to cart: ${productName} - ${productPrice}`)

      alert(`${productName} added to cart!`)
    })
  })
})
