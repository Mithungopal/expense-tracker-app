document.addEventListener("DOMContentLoaded", function () {
    // 1. Double verification security block logic execution confirmation triggers
    const deleteButtons = document.querySelectorAll(".btn-delete-confirm");
    deleteButtons.forEach(button => {
        button.addEventListener("click", function (e) {
            if (!confirm("Are you sure you want to permanently delete this transaction record from ledger accounts?")) {
                e.preventDefault();
            }
        });
    });

    // 2. Real-time dynamic search engine controls filtering mapping values
    const searchInput = document.getElementById("searchTitle");
    const filterCategory = document.getElementById("filterCategory");
    const tableRows = document.querySelectorAll("#expenseTableBody tr");

    function filterLedgerTable() {
        const searchVal = searchInput ? searchInput.value.toLowerCase() : "";
        const categoryVal = filterCategory ? filterCategory.value : "";

        tableRows.forEach(row => {
            if (row.classList.contains("no-data")) return;

            const title = row.getAttribute("data-title").toLowerCase();
            const category = row.getAttribute("data-category");

            const matchesSearch = title.includes(searchVal);
            const matchesCategory = categoryVal === "" || category === categoryVal;

            if (matchesSearch && matchesCategory) {
                row.style.display = "";
            } else {
                row.style.display = "none";
            }
        });
    }

    if (searchInput) searchInput.addEventListener("input", filterLedgerTable);
    if (filterCategory) filterCategory.addEventListener("change", filterLedgerTable);

    // 3. Analytics Chart core graphics rendering
    const chartCanvas = document.getElementById("expenseChart");
    if (chartCanvas) {
        const categories = JSON.parse(chartCanvas.getAttribute("data-categories") || "[]");
        const amounts = JSON.parse(chartCanvas.getAttribute("data-amounts") || "[]");

        if (categories.length > 0) {
            new Chart(chartCanvas, {
                type: 'pie',
                data: {
                    labels: categories,
                    datasets: [{
                        data: amounts,
                        backgroundColor: ['#ef4444', '#3b82f6', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899', '#64748b']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom' } }
                }
            });
        } else {
            chartCanvas.parentElement.innerHTML = "<p style='color:#64748b; text-align:center;'>No active expense values recorded to render distribution chart views!</p>";
        }
    }
});