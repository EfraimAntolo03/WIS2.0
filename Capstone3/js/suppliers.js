document.addEventListener("DOMContentLoaded", () => {
  // Include dashboard.js functionality
  const dashboardScript = document.createElement("script")
  dashboardScript.src = "js/dashboard.js"
  document.head.appendChild(dashboardScript)

  // Request Items Modal
  const requestItemsButtons = document.querySelectorAll(".request-items-btn")

  requestItemsButtons.forEach((button) => {
    button.addEventListener("click", function () {
      const supplierId = this.getAttribute("data-supplier-id")
      const supplierName = this.getAttribute("data-supplier-name")

      document.getElementById("supplier_id").value = supplierId
      document.getElementById("supplier_name").value = supplierName
      document.getElementById("message").value =
        `Requesting items from ${supplierName}. Please specify items, quantity, and ETA.`

      const requestModal = new bootstrap.Modal(document.getElementById("requestItemsModal"))
      requestModal.show()
    })
  })
})

