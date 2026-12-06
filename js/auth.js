document.addEventListener("DOMContentLoaded", () => {
  // Form validation
  const loginForm = document.getElementById("loginForm")
  const signupForm = document.getElementById("signupForm")

  // Password toggle function
  function togglePassword(fieldId) {
    const field = document.getElementById(fieldId)
    const toggle = field.nextElementSibling.querySelector("i")

    if (field.type === "password") {
      field.type = "text"
      toggle.classList.remove("fa-eye")
      toggle.classList.add("fa-eye-slash")
    } else {
      field.type = "password"
      toggle.classList.remove("fa-eye-slash")
      toggle.classList.add("fa-eye")
    }
  }

  // Password strength checker
  function checkPasswordStrength(password) {
    const strengthBar = document.querySelector(".strength-fill")
    const strengthText = document.querySelector(".strength-text")

    if (!strengthBar || !strengthText) return

    let strength = 0
    let text = ""
    let color = ""

    if (password.length >= 8) strength += 25
    if (/[a-z]/.test(password)) strength += 25
    if (/[A-Z]/.test(password)) strength += 25
    if (/[0-9]/.test(password) || /[^A-Za-z0-9]/.test(password)) strength += 25

    if (strength <= 25) {
      text = "Weak"
      color = "#e74c3c"
    } else if (strength <= 50) {
      text = "Fair"
      color = "#f39c12"
    } else if (strength <= 75) {
      text = "Good"
      color = "#f1c40f"
    } else {
      text = "Strong"
      color = "#2ecc71"
    }

    strengthBar.style.width = strength + "%"
    strengthBar.style.backgroundColor = color
    strengthText.textContent = `Password strength: ${text}`
    strengthText.style.color = color
  }

  if (loginForm) {
    loginForm.addEventListener("submit", (e) => {
      e.preventDefault()

      const email = document.getElementById("email")
      const password = document.getElementById("password")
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
        showNotification("Login successful! Redirecting...")
        setTimeout(() => {
          window.location.href = "index.php"
        }, 1500)
      }
    })
  }

  if (signupForm) {
    signupForm.addEventListener("submit", (e) => {
      e.preventDefault()

      const username = document.getElementById("username")
      const email = document.getElementById("email")
      const gender = document.getElementById("gender")
      const password = document.getElementById("password")
      const confirmPassword = document.getElementById("confirmPassword")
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

      // Validate password
      if (password.value.length < 6) {
        showError(password, "Password must be at least 6 characters")
        isValid = false
      }

      // Validate confirm password
      if (password.value !== confirmPassword.value) {
        showError(confirmPassword, "Passwords do not match")
        isValid = false
      }

      // Validate terms
      if (!terms.checked) {
        showError(terms, "You must agree to the Terms & Conditions")
        isValid = false
      }

      if (isValid) {
        // Simulate signup success
        showNotification("Account created successfully! Redirecting to login...")
        setTimeout(() => {
          window.location.href = "login.php"
        }, 1500)
      }
    })
  }

  // Add password strength checking to signup form
  const signupPassword = document.getElementById("password")
  if (signupPassword) {
    signupPassword.addEventListener("input", (e) => {
      checkPasswordStrength(e.target.value)
    })
  }

  // Social login buttons
  const socialButtons = document.querySelectorAll(".social-btn")
  socialButtons.forEach((button) => {
    button.addEventListener("click", (e) => {
      e.preventDefault()
      const provider = button.classList.contains("google-btn") ? "Google" : "Facebook"
      showNotification(`${provider} login is not implemented yet`, "error")
    })
  })

  // Helper functions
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
      input.style.borderColor = ""
    })
  }

  function showNotification(message, type = "success") {
    // Create notification element
    const notification = document.createElement("div")
    notification.className = `notification ${type}`
    notification.textContent = message

    // Style the notification
    notification.style.cssText = `
      position: fixed;
      top: 20px;
      right: 20px;
      background-color: ${type === "success" ? "#2ecc71" : "#e74c3c"};
      color: white;
      padding: 1rem 1.5rem;
      border-radius: 4px;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
      z-index: 1000;
      animation: slideIn 0.3s ease-out;
    `

    // Add to page
    document.body.appendChild(notification)

    // Remove after 3 seconds
    setTimeout(() => {
      notification.style.animation = "slideIn 0.3s ease-out reverse"
      setTimeout(() => {
        if (notification.parentNode) {
          notification.parentNode.removeChild(notification)
        }
      }, 300)
    }, 3000)
  }
})
