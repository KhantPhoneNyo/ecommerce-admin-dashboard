document.addEventListener("DOMContentLoaded", () => {
    // DOM elements for price range display
    const priceRangeMin = document.getElementById('priceRangeMin');
    const priceRangeMax = document.getElementById('priceRangeMax');
    const displayMinPrice = document.getElementById('displayMinPrice');
    const displayMaxPrice = document.getElementById('displayMaxPrice');
    const filterForm = document.getElementById('filterForm'); // Get the form element

    // Function to update the displayed price values next to the sliders
    function updatePriceDisplay() {
        let minVal = parseInt(priceRangeMin.value);
        let maxVal = parseInt(priceRangeMax.value);

        // Ensure min is not greater than max, and if so, swap
        if (minVal > maxVal) {
            [minVal, maxVal] = [maxVal, minVal]; // Swap values using array destructuring
            priceRangeMin.value = minVal; // Update slider in case of swap
            priceRangeMax.value = maxVal; // Update slider in case of swap
        }

        displayMinPrice.textContent = '$' + minVal.toLocaleString();
        displayMaxPrice.textContent = '$' + maxVal.toLocaleString();
    }

    // Attach event listeners for price range sliders
    if (priceRangeMin && priceRangeMax && displayMinPrice && displayMaxPrice) {
        priceRangeMin.addEventListener('input', updatePriceDisplay);
        priceRangeMax.addEventListener('input', updatePriceDisplay);

        // Trigger form submission on price range change (when user releases the slider)
        priceRangeMin.addEventListener('change', function() {
            filterForm.submit();
        });
        priceRangeMax.addEventListener('change', function() {
            filterForm.submit();
        });

        // Set initial display on page load
        updatePriceDisplay();
    }


    // View Toggle (Grid/List) - Using vanilla JS as you're moving away from jQuery in this file
    const viewButtons = document.querySelectorAll(".view-btn");
    const productsGrid = document.getElementById("productsGrid");

    if (viewButtons.length > 0 && productsGrid) {
        viewButtons.forEach((btn) => {
            btn.addEventListener("click", (e) => {
                viewButtons.forEach((b) => b.classList.remove("active"));
                e.currentTarget.classList.add("active");
                const view = e.currentTarget.dataset.view;
                if (view === 'list') {
                    productsGrid.classList.add('list-view');
                } else {
                    productsGrid.classList.remove('list-view');
                }
            });
        });
    }

    // Trigger form submission on filter checkbox changes
    // This targets all checkboxes within the filter form for categories and brands.
    const filterCheckboxes = document.querySelectorAll('#filterForm input[type="checkbox"]');
    if (filterCheckboxes.length > 0 && filterForm) {
        filterCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                filterForm.submit();
            });
        });
    }

    // Trigger form submission on sort_by select change
    const sortBySelect = document.getElementById('sortBy');
    if (sortBySelect && filterForm) {
        sortBySelect.addEventListener('change', function() {
            filterForm.submit();
        });
    }

    // Clear Filters functionality
    const clearFiltersBtn = document.querySelector('.clear-filters[type="button"]');
    if (clearFiltersBtn) {
        clearFiltersBtn.addEventListener('click', function() {
            window.location.href = 'products.php'; // Simply reload the page without GET parameters
        });
    }

    // Note: Add to Cart functionality in products.php is handled by a direct form submission to addtocart.php.
    // If you plan to implement AJAX for adding to cart, you'd add those listeners here.
    // For now, the existing form in products.php is sufficient for server-side cart handling.
});