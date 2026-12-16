document.addEventListener("DOMContentLoaded", function () {

    // =====================================
    // PRODUCT SIZE SELECTION
    // =====================================

    const sizeButtons = document.querySelectorAll(".size-btn");
    const selectedSize = document.getElementById("selectedSize");

    sizeButtons.forEach(function (button) {

        button.addEventListener("click", function () {

            if (button.disabled) {
                return;
            }

            sizeButtons.forEach(function (btn) {
                btn.classList.remove("selected");
                btn.setAttribute("aria-pressed", "false");
            });

            button.classList.add("selected");
            button.setAttribute("aria-pressed", "true");

            if (selectedSize) {
                selectedSize.value =
                    button.dataset.size || button.textContent.trim();
            }

        });

    });


    // =====================================
    // QUANTITY CONTROLS
    // =====================================

    const quantity = document.getElementById("quantity");
    const increase = document.getElementById("increase");
    const decrease = document.getElementById("decrease");
    const cartQuantity = document.getElementById("cartQuantity");

    function updateQuantity(value) {

        if (!quantity || quantity.disabled) {
            return;
        }

        const minimum = Number(quantity.min) || 1;
        const maximum = Math.min(
            10,
            quantity.max !== ""
                ? Number(quantity.max)
                : 10
        );

        if (maximum < minimum) {
            return;
        }

        value = Math.floor(Number(value));

        if (!Number.isFinite(value)) {
            value = minimum;
        }

        value = Math.max(minimum, Math.min(maximum, value));

        quantity.value = value;

        if (cartQuantity) {
            cartQuantity.value = value;
        }

    }


    if (increase && quantity) {

        increase.addEventListener("click", function () {

            updateQuantity(Number(quantity.value) + 1);

        });

    }


    if (decrease && quantity) {

        decrease.addEventListener("click", function () {

            updateQuantity(Number(quantity.value) - 1);

        });

    }


    if (quantity) {

        quantity.addEventListener("input", function () {

            if (quantity.value !== "") {
                updateQuantity(quantity.value);
            }

        });

        quantity.addEventListener("change", function () {

            updateQuantity(quantity.value);

        });

    }


    // =====================================
    // CART FORM VALIDATION
    // =====================================

    const cartForm = document.getElementById("cartForm");

    if (cartForm) {

        cartForm.addEventListener("submit", function (event) {

            if (selectedSize && selectedSize.value === "") {

                event.preventDefault();

                alert("Please select a size.");

                return;
            }

            if (quantity) {

                const qty = Number(quantity.value);
                const maximum = Number(quantity.max);

                if (
                    !Number.isInteger(qty) ||
                    qty < 1 ||
                    (Number.isFinite(maximum) && qty > maximum)
                ) {

                    event.preventDefault();

                    alert("Please enter a valid quantity.");

                    return;
                }

            }

        });

    }


    // =====================================
    // WISHLIST BUTTON FEEDBACK
    // =====================================

    const wishlistForms = document.querySelectorAll(".wishlist-form");

    wishlistForms.forEach(function (form) {

        form.addEventListener("submit", function () {

            const button = form.querySelector("button[type='submit']");

            if (button) {
                button.disabled = true;
                button.textContent = "Adding...";
            }

        });

    });

});
