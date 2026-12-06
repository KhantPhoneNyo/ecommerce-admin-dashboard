document.addEventListener("DOMContentLoaded", () => {
  // Form validation
  const form = document.getElementById("checkoutForm")
  const inputs = form.querySelectorAll("input[required], select[required]")

  // Real-time validation
  inputs.forEach((input) => {
    input.addEventListener("blur", validateField)
    input.addEventListener("input", clearError)
  })

  // Payment method toggle
  const paymentMethods = document.querySelectorAll('input[name="paymentMethod"]')
  const creditCardDetails = document.getElementById("creditCardDetails")

  paymentMethods.forEach((method) => {
    method.addEventListener("change", function () {
      if (this.value === "credit_card") {
        creditCardDetails.style.display = "block"
        enableCreditCardValidation()
      } else {
        creditCardDetails.style.display = "none"
        disableCreditCardValidation()
      }
    })
  })

  // Credit card formatting
  const cardNumber = document.getElementById("cardNumber")
  const expiryDate = document.getElementById("expiryDate")
  const cvv = document.getElementById("cvv")

  if (cardNumber) {
    cardNumber.addEventListener("input", formatCardNumber)
  }

  if (expiryDate) {
    expiryDate.addEventListener("input", formatExpiryDate)
  }

  if (cvv) {
    cvv.addEventListener("input", formatCVV)
  }

  // Form submission
  form.addEventListener("submit", handleFormSubmit)
})

function validateField(e) {
  const field = e.target
  const value = field.value.trim()
  const fieldName = field.name

  clearError(field)

  if (!value && field.required) {
    showError(field, "This field is required")
    return false
  }

  // Specific validations
  switch (fieldName) {
    case "email":
      if (!isValidEmail(value)) {
        showError(field, "Please enter a valid email address")
        return false
      }
      break

    case "phone":
      if (!isValidPhone(value)) {
        showError(field, "Please enter a valid phone number")
        return false
      }
      break

    case "zipCode":
      if (!isValidZipCode(value)) {
        showError(field, "Please enter a valid ZIP code")
        return false
      }
      break

    case "cardNumber":
      if (!isValidCardNumber(value)) {
        showError(field, "Please enter a valid card number")
        return false
      }
      break

    case "expiryDate":
      if (!isValidExpiryDate(value)) {
        showError(field, "Please enter a valid expiry date")
        return false
      }
      break

    case "cvv":
      if (!isValidCVV(value)) {
        showError(field, "Please enter a valid CVV")
        return false
      }
      break
  }

  return true
}

function clearError(field) {
  if (typeof field === "object" && field.target) {
    field = field.target
  }

  field.classList.remove("error")
  const errorMsg = field.parentNode.querySelector(".error-message")
  if (errorMsg) {
    errorMsg.textContent = ""
  }
}

function showError(field, message) {
  field.classList.add("error")
  const errorMsg = field.parentNode.querySelector(".error-message")
  if (errorMsg) {
    errorMsg.textContent = message
  }
}

function isValidEmail(email) {
  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
  return emailRegex.test(email)
}

function isValidPhone(phone) {
  const phoneRegex = /^[+]?[1-9][\d]{0,15}$/
  return phoneRegex.test(phone.replace(/[\s\-$$$$]/g, ""))
}

function isValidZipCode(zip) {
  const zipRegex = /^\d{5}(-\d{4})?$/
  return zipRegex.test(zip)
}

function isValidCardNumber(cardNumber) {
  const cleaned = cardNumber.replace(/\s/g, "")
  return cleaned.length >= 13 && cleaned.length <= 19 && /^\d+$/.test(cleaned)
}

function isValidExpiryDate(expiry) {
  const expiryRegex = /^(0[1-9]|1[0-2])\/\d{2}$/
  if (!expiryRegex.test(expiry)) return false

  const [month, year] = expiry.split("/")
  const currentDate = new Date()
  const currentYear = currentDate.getFullYear() % 100
  const currentMonth = currentDate.getMonth() + 1

  const expYear = Number.parseInt(year)
  const expMonth = Number.parseInt(month)

  if (expYear < currentYear || (expYear === currentYear && expMonth < currentMonth)) {
    return false
  }

  return true
}

function isValidCVV(cvv) {
  return /^\d{3,4}$/.test(cvv)
}

function formatCardNumber(e) {
  const value = e.target.value.replace(/\s/g, "")
  let formattedValue = value.replace(/(.{4})/g, "$1 ").trim()

  if (formattedValue.length > 19) {
    formattedValue = formattedValue.substring(0, 19)
  }

  e.target.value = formattedValue
}

function formatExpiryDate(e) {
  let value = e.target.value.replace(/\D/g, "")

  if (value.length >= 2) {
    value = value.substring(0, 2) + "/" + value.substring(2, 4)
  }

  e.target.value = value
}

function formatCVV(e) {
  const value = e.target.value.replace(/\D/g, "")
  e.target.value = value.substring(0, 4)
}

function enableCreditCardValidation() {
  const cardFields = ["cardNumber", "expiryDate", "cvv", "cardName"]
  cardFields.forEach((fieldId) => {
    const field = document.getElementById(fieldId)
    if (field) {
      field.required = true
    }
  })
}

function disableCreditCardValidation() {
  const cardFields = ["cardNumber", "expiryDate", "cvv", "cardName"]
  cardFields.forEach((fieldId) => {
    const field = document.getElementById(fieldId)
    if (field) {
      field.required = false
      clearError(field)
    }
  })
}

function handleFormSubmit(e) {
  e.preventDefault()

  // Validate all fields
  const form = e.target
  const inputs = form.querySelectorAll("input[required], select[required]")
  let isValid = true

  inputs.forEach((input) => {
    if (!validateField({ target: input })) {
      isValid = false
    }
  })

  if (!isValid) {
    showNotification("Please fix the errors in the form", "error")
    return
  }

  // Show loading overlay
  const loadingOverlay = document.getElementById("loadingOverlay")
  loadingOverlay.classList.add("show")

  // Simulate processing time
  setTimeout(() => {
    form.submit()
  }, 2000)
}

function applyPromoCode() {
  const promoCode = document.getElementById("promoCode").value.trim()

  if (!promoCode) {
    showNotification("Please enter a promo code", "error")
    return
  }

  // Simulate promo code validation
  const validCodes = ["SAVE10", "WELCOME20", "BIKE15"]

  if (validCodes.includes(promoCode.toUpperCase())) {
    showNotification("Promo code applied successfully!", "success")
    // Here you would update the pricing
  } else {
    showNotification("Invalid promo code", "error")
  }
}

function showNotification(message, type = "info") {
  const notification = document.createElement("div")
  notification.className = `notification ${type}`
  notification.textContent = message

  notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background-color: ${type === "success" ? "#28a745" : type === "error" ? "#dc3545" : "#007bff"};
        color: white;
        padding: 1rem 1.5rem;
        border-radius: 6px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        z-index: 10000;
        animation: slideIn 0.3s ease-out;
    `

  document.body.appendChild(notification)

  setTimeout(() => {
    notification.style.animation = "slideIn 0.3s ease-out reverse"
    setTimeout(() => {
      if (notification.parentNode) {
        notification.parentNode.removeChild(notification)
      }
    }, 300)
  }, 3000)
}

// Add CSS animation for notifications
const style = document.createElement("style")
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
`
document.head.appendChild(style)
