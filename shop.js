document.addEventListener("DOMContentLoaded", function () {

    console.log("FashionHub Shop JavaScript Loaded!");

    const searchInput = document.getElementById("searchInput");
    const sortSelect = document.getElementById("sortProducts");
    const filterButtons = document.querySelectorAll(".filter-btn");
    const container = document.getElementById("productContainer");
    const noProducts = document.getElementById("noProducts");

    // CHECK REQUIRED SHOP ELEMENTS
    if (!container || !noProducts) {
        console.error("Shop product elements are missing!");
        return;
    }

    const products = Array.from(
        container.querySelectorAll(".shop-product-card")
    );

    let selectedCategory = "all";

    // STORE ORIGINAL PRODUCT ORDER
    const originalOrder = new Map();

    products.forEach(function (product, index) {
        originalOrder.set(product, index);
    });

    // FILTER AND SORT PRODUCTS
    function filterAndSortProducts() {

        const searchText = searchInput
            ? searchInput.value.toLowerCase().trim()
            : "";

        let visibleProducts = [];

        products.forEach(function (product) {

            const name = (
                product.dataset.name || ""
            ).toLowerCase();

            const category = (
                product.dataset.category || ""
            ).toLowerCase();

            const matchesSearch =
                name.includes(searchText) ||
                category.includes(searchText);

            const matchesCategory =
                selectedCategory === "all" ||
                category === selectedCategory.toLowerCase();

            const isVisible = matchesSearch && matchesCategory;

            product.hidden = !isVisible;

            if (isVisible) {
                visibleProducts.push(product);
            }

        });

        // SORT PRODUCTS
        visibleProducts.sort(function (a, b) {

            const priceA = Number(a.dataset.price);
            const priceB = Number(b.dataset.price);

            const validPriceA = Number.isFinite(priceA) ? priceA : 0;
            const validPriceB = Number.isFinite(priceB) ? priceB : 0;

            const nameA = (
                a.dataset.name || ""
            ).toLowerCase();

            const nameB = (
                b.dataset.name || ""
            ).toLowerCase();

            const idA = Number(a.dataset.id) || 0;
            const idB = Number(b.dataset.id) || 0;

            if (!sortSelect) {
                return originalOrder.get(a) - originalOrder.get(b);
            }

            switch (sortSelect.value) {

                case "price-low":
                    return validPriceA - validPriceB;

                case "price-high":
                    return validPriceB - validPriceA;

                case "name-az":
                    return nameA.localeCompare(nameB);

                case "name-za":
                    return nameB.localeCompare(nameA);

                default:
                    return idB - idA;

            }

        });

        // REARRANGE VISIBLE PRODUCTS
        visibleProducts.forEach(function (product) {
            container.appendChild(product);
        });

        // SHOW EMPTY MESSAGE
        noProducts.hidden = visibleProducts.length > 0;

        // UPDATE ACCESSIBLE RESULT COUNT
        container.setAttribute(
            "aria-label",
            visibleProducts.length + " products displayed"
        );

    }

    // SEARCH
    if (searchInput) {
        searchInput.addEventListener(
            "input",
            filterAndSortProducts
        );
    }

    // SORT
    if (sortSelect) {
        sortSelect.addEventListener(
            "change",
            filterAndSortProducts
        );
    }

    // CATEGORY FILTERS
    filterButtons.forEach(function (button) {

        button.addEventListener("click", function () {

            filterButtons.forEach(function (btn) {

                btn.classList.remove("active");
                btn.setAttribute("aria-pressed", "false");

            });

            this.classList.add("active");
            this.setAttribute("aria-pressed", "true");

            selectedCategory = (
                this.dataset.category || "all"
            ).toLowerCase();

            filterAndSortProducts();

        });

    });

    // INITIALIZE DEFAULT FILTER
    filterButtons.forEach(function (button) {

        const isActive = button.classList.contains("active");

        button.setAttribute(
            "aria-pressed",
            isActive ? "true" : "false"
        );

        if (isActive) {
            selectedCategory = (
                button.dataset.category || "all"
            ).toLowerCase();
        }

    });

    filterAndSortProducts();

});