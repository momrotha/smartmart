
import { Chart } from "@/components/ui/chart"
// SmartMart Application JavaScript

class SmartMart {
  constructor() {
    this.init()
  }

  init() {
    this.setupEventListeners()
    this.initializeComponents()
  }

  setupEventListeners() {
    // Sidebar toggle
    const sidebarToggle = document.getElementById("sidebarToggle")
    if (sidebarToggle) {
      sidebarToggle.addEventListener("click", this.toggleSidebar)
    }

    // Search functionality
    const searchInputs = document.querySelectorAll(".search-input")
    searchInputs.forEach((input) => {
      input.addEventListener("input", this.debounce(this.handleSearch.bind(this), 300))
    })

    // Form validation
    const forms = document.querySelectorAll("form[data-validate]")
    forms.forEach((form) => {
      form.addEventListener("submit", this.validateForm)
    })

    // Confirm dialogs
    const confirmButtons = document.querySelectorAll("[data-confirm]")
    confirmButtons.forEach((button) => {
      button.addEventListener("click", this.handleConfirm)
    })
  }

  initializeComponents() {
    this.initializeCharts()
    this.initializePOS()
    this.initializeNotifications()
  }

  toggleSidebar() {
    const sidebar = document.querySelector(".sidebar")
    sidebar.classList.toggle("collapsed")
  }

  handleSearch(event) {
    const query = event.target.value
    const searchType = event.target.dataset.searchType

    if (query.length < 2) return

    switch (searchType) {
      case "products":
        this.searchProducts(query)
        break
      case "customers":
        this.searchCustomers(query)
        break
      case "orders":
        this.searchOrders(query)
        break
    }
  }

  async searchProducts(query) {
    try {
      const response = await fetch(`/orders/search-products.php?q=${encodeURIComponent(query)}`)
      const products = await response.json()
      this.displaySearchResults(products, "products")
    } catch (error) {
      console.error("Product search error:", error)
    }
  }

  displaySearchResults(results, type) {
    const container = document.getElementById(`${type}-results`)
    if (!container) return

    container.innerHTML = ""

    results.forEach((item) => {
      const element = this.createResultElement(item, type)
      container.appendChild(element)
    })
  }

  createResultElement(item, type) {
    const div = document.createElement("div")
    div.className = "search-result-item"

    switch (type) {
      case "products":
        div.innerHTML = `
                    <div class="d-flex justify-between align-center p-2">
                        <div>
                            <strong>${item.name}</strong>
                            <small class="text-secondary d-block">SKU: ${item.sku}</small>
                        </div>
                        <div class="text-right">
                            <div class="text-primary">$${item.price}</div>
                            <small>Stock: ${item.stock_quantity}</small>
                        </div>
                        <button class="btn btn-primary btn-sm" onclick="addToCart(${item.id})">
                            Add to Cart
                        </button>
                    </div>
                `
        break
    }

    return div
  }

  validateForm(event) {
    const form = event.target
    const requiredFields = form.querySelectorAll("[required]")
    let isValid = true

    requiredFields.forEach((field) => {
      if (!field.value.trim()) {
        this.showFieldError(field, "This field is required")
        isValid = false
      } else {
        this.clearFieldError(field)
      }
    })

    if (!isValid) {
      event.preventDefault()
    }
  }

  showFieldError(field, message) {
    this.clearFieldError(field)

    const errorDiv = document.createElement("div")
    errorDiv.className = "field-error text-danger mt-1"
    errorDiv.textContent = message

    field.parentNode.appendChild(errorDiv)
    field.classList.add("is-invalid")
  }

  clearFieldError(field) {
    const existingError = field.parentNode.querySelector(".field-error")
    if (existingError) {
      existingError.remove()
    }
    field.classList.remove("is-invalid")
  }

  handleConfirm(event) {
    const message = event.target.dataset.confirm
    if (!confirm(message)) {
      event.preventDefault()
    }
  }

  initializeCharts() {
    // Initialize Chart.js charts if available (loaded via CDN)
    if (typeof Chart !== "undefined") {
      this.initializeSalesChart()
      this.initializeRevenueChart()
    }
  }

  initializeSalesChart() {
    const ctx = document.getElementById("salesChart")
    if (!ctx) return

    new Chart(ctx, {
      type: "line",
      data: {
        labels: ["Jan", "Feb", "Mar", "Apr", "May", "Jun"],
        datasets: [
          {
            label: "Sales",
            data: [12, 19, 3, 5, 2, 3],
            borderColor: "#2563eb",
            backgroundColor: "rgba(37, 99, 235, 0.1)",
            tension: 0.4,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
      },
    })
  }

  initializePOS() {
    this.cart = []
    this.setupBarcodeScanner()
  }

  setupBarcodeScanner() {
    const barcodeInput = document.getElementById("barcodeInput")
    if (barcodeInput) {
      barcodeInput.addEventListener("keypress", (e) => {
        if (e.key === "Enter") {
          this.scanBarcode(e.target.value)
          e.target.value = ""
        }
      })
    }
  }

  async scanBarcode(barcode) {
    try {
      const response = await fetch(`/orders/get-product-by-barcode.php?barcode=${barcode}`)
      const product = await response.json()

      if (product.success) {
        this.addToCart(product.data)
      } else {
        this.showNotification("Product not found", "warning")
      }
    } catch (error) {
      console.error("Barcode scan error:", error)
      this.showNotification("Error scanning barcode", "danger")
    }
  }

  addToCart(product) {
    const existingItem = this.cart.find((item) => item.id === product.id)

    if (existingItem) {
      existingItem.quantity += 1
    } else {
      this.cart.push({
        ...product,
        quantity: 1,
      })
    }

    this.updateCartDisplay()
    this.showNotification(`${product.name} added to cart`, "success")
  }

  removeFromCart(productId) {
    this.cart = this.cart.filter((item) => item.id !== productId)
    this.updateCartDisplay()
  }

  updateCartDisplay() {
    const cartContainer = document.getElementById("cartItems")
    const totalContainer = document.getElementById("cartTotal")

    if (!cartContainer) return

    cartContainer.innerHTML = ""
    let total = 0

    this.cart.forEach((item) => {
      const itemTotal = item.price * item.quantity
      total += itemTotal

      const cartItem = document.createElement("div")
      cartItem.className = "cart-item"
      cartItem.innerHTML = `
                <div>
                    <strong>${item.name}</strong>
                    <div class="text-secondary">$${item.price} x ${item.quantity}</div>
                </div>
                <div class="d-flex align-center gap-2">
                    <span>$${itemTotal.toFixed(2)}</span>
                    <button class="btn btn-danger btn-sm" onclick="smartMart.removeFromCart(${item.id})">
                        Remove
                    </button>
                </div>
            `
      cartContainer.appendChild(cartItem)
    })

    if (totalContainer) {
      totalContainer.textContent = `$${total.toFixed(2)}`
    }
  }

  initializeNotifications() {
    // Create notification container if it doesn't exist
    if (!document.getElementById("notifications")) {
      const container = document.createElement("div")
      container.id = "notifications"
      container.className = "notifications-container"
      container.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 9999;
            `
      document.body.appendChild(container)
    }
  }

  showNotification(message, type = "info", duration = 3000) {
    const container = document.getElementById("notifications")
    const notification = document.createElement("div")

    notification.className = `notification alert alert-${type}`
    notification.style.cssText = `
            background: white;
            border-left: 4px solid var(--${type === "info" ? "primary" : type}-color);
            padding: 1rem;
            margin-bottom: 0.5rem;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            animation: slideIn 0.3s ease;
        `
    notification.textContent = message

    container.appendChild(notification)

    setTimeout(() => {
      notification.style.animation = "slideOut 0.3s ease"
      setTimeout(() => {
        if (notification.parentNode) {
          notification.parentNode.removeChild(notification)
        }
      }, 300)
    }, duration)
  }

  debounce(func, wait) {
    let timeout
    return function executedFunction(...args) {
      const later = () => {
        clearTimeout(timeout)
        func(...args)
      }
      clearTimeout(timeout)
      timeout = setTimeout(later, wait)
    }
  }
}

// Initialize application when DOM is loaded
document.addEventListener("DOMContentLoaded", () => {
  window.smartMart = new SmartMart()
})

// Global functions for inline event handlers
function addToCart(productId) {
  // This would typically fetch product data and add to cart
  console.log("Adding product to cart:", productId)
}

function processPayment() {
  const cart = window.smartMart.cart
  if (cart.length === 0) {
    window.smartMart.showNotification("Cart is empty", "warning")
    return
  }

  // Process payment logic here
  window.smartMart.showNotification("Payment processed successfully", "success")
  window.smartMart.cart = []
  window.smartMart.updateCartDisplay()
}
