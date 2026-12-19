document.addEventListener("DOMContentLoaded", () => {
    const showToast = (message, isError = false) => {
        const toast = document.querySelector(".site-toast");
        if (!toast) return;
        toast.textContent = message;
        toast.classList.toggle("notice-error", isError);
        toast.hidden = false;
        window.clearTimeout(showToast.timeoutId);
        showToast.timeoutId = window.setTimeout(() => { toast.hidden = true; }, 4000);
    };
    const updateCartBadge = (count) => {
        document.querySelectorAll("[data-cart-count]").forEach((counter) => {
            counter.textContent = String(count);
        });
        document.querySelectorAll(".cart-nav-link").forEach((link) => {
            link.setAttribute("aria-label", `Shopping cart, ${count} item${count === 1 ? "" : "s"}`);
        });
    };
    const readJsonResponse = async (response, fallback) => {
        try {
            return await response.json();
        } catch {
            if (response.status === 401) throw new Error("Your session expired. Please sign in again.");
            throw new Error(fallback);
        }
    };

    const authModal = document.querySelector("[data-auth-modal]");
    const syncModalState = () => {
        const modalOpen = [...document.querySelectorAll(".auth-modal")].some((modal) => !modal.hidden);
        document.body.classList.toggle("modal-open", modalOpen);
    };
    const setAuthView = (view) => {
        if (!authModal) return;
        authModal.querySelectorAll("[data-auth-view]").forEach((panel) => {
            panel.hidden = panel.dataset.authView !== view;
        });
        const title = authModal.querySelector("#auth-title");
        if (title) title.textContent = view === "login" ? "Welcome back" : view === "register" ? "Create your account" : "Welcome to Pizza House";
    };
    document.addEventListener("click", (event) => {
        const target = event.target instanceof Element ? event.target : null;
        const openButton = target?.closest("[data-account-open]");
        if (openButton && authModal) {
            authModal.hidden = false;
            syncModalState();
            setAuthView("choice");
            authModal.querySelector(".auth-dialog")?.focus();
            return;
        }
        const selectButton = target?.closest("[data-auth-select]");
        if (selectButton && authModal) {
            const feedback = authModal.querySelector("[data-auth-feedback]");
            if (feedback) feedback.hidden = true;
            setAuthView(selectButton.dataset.authSelect || "choice");
            authModal.querySelector(`[data-auth-view="${selectButton.dataset.authSelect}"] input`)?.focus();
            return;
        }
        if (target?.closest("[data-auth-close]") && authModal) {
            authModal.hidden = true;
            syncModalState();
            return;
        }
        const passwordToggle = target?.closest("[data-password-toggle]");
        if (passwordToggle) {
            const input = passwordToggle.parentElement?.querySelector("input");
            if (input) {
                const reveal = input.type === "password";
                input.type = reveal ? "text" : "password";
                passwordToggle.textContent = reveal ? "Hide" : "Show";
                passwordToggle.setAttribute("aria-label", reveal ? "Hide password" : "Show password");
            }
            return;
        }
        const rewardsOpen = target?.closest("[data-rewards-open]");
        const rewardsModal = document.querySelector("[data-rewards-modal]");
        if (rewardsOpen && rewardsModal) {
            const points = Number(document.querySelector("[data-loyalty-current]")?.textContent || 0);
            const claimButton = rewardsModal.querySelector("[data-reward-claim]");
            const eligibility = rewardsModal.querySelector("[data-reward-eligibility]");
            if (claimButton) claimButton.disabled = points < 300;
            if (eligibility) eligibility.textContent = points < 300
                ? `You need ${300 - points} more points to unlock a free pizza.`
                : "You have enough points to claim a free pizza.";
            if (points < 300) {
                const selection = rewardsModal.querySelector("[data-reward-selection]");
                if (selection) selection.hidden = true;
            }
            rewardsModal.hidden = false;
            syncModalState();
            rewardsModal.querySelector(".auth-dialog")?.focus();
            return;
        }
        if (target?.closest("[data-rewards-close]") && rewardsModal) {
            rewardsModal.hidden = true;
            syncModalState();
            return;
        }
        const claimReward = target?.closest("[data-reward-claim]");
        if (claimReward) {
            const selection = document.querySelector("[data-reward-selection]");
            if (selection) selection.hidden = false;
            return;
        }
        const pizzaChoice = target?.closest("[data-reward-pizza]");
        if (pizzaChoice) {
            const form = document.querySelector("[data-reward-form]");
            const selected = document.querySelector("[data-reward-selected]");
            const image = selected?.querySelector("img");
            const name = selected?.querySelector("[data-selected-name]");
            const price = selected?.querySelector("[data-selected-price]");
            const pizzaId = form?.querySelector('input[name="pizza_id"]');
            if (pizzaId) pizzaId.value = pizzaChoice.dataset.pizzaId || "";
            const redeemButton = form?.querySelector('button[type="submit"]');
            if (redeemButton) redeemButton.disabled = !pizzaId?.value;
            if (image) {
                image.src = pizzaChoice.dataset.image || "";
                image.alt = `${pizzaChoice.dataset.name || "Pizza"} selected for reward`;
            }
            if (name) name.textContent = pizzaChoice.dataset.name || "";
            if (price) price.textContent = `Regular price: RM${Number(pizzaChoice.dataset.price || 0).toFixed(2)} · Reward price: RM0.00`;
            selected?.removeAttribute("hidden");
            document.querySelectorAll("[data-reward-pizza]").forEach((button) => button.classList.toggle("is-selected", button === pizzaChoice));
        }
    });

    if (authModal) {
        const initialView = authModal.dataset.initialView || "choice";
        setAuthView(initialView);
        if (!authModal.hidden) {
            syncModalState();
            authModal.querySelector("[data-auth-view='login'] input")?.focus();
        }
    }
    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape") {
            if (authModal) authModal.hidden = true;
            const rewardsModal = document.querySelector("[data-rewards-modal]");
            if (rewardsModal) rewardsModal.hidden = true;
            syncModalState();
        }
    });
    const authSuccessToast = document.querySelector("[data-auth-success]");
    if (authSuccessToast && !authSuccessToast.hidden) {
        window.setTimeout(() => { authSuccessToast.hidden = true; }, 4000);
    }

    const refreshCart = async () => {
        const currentCart = document.querySelector("#shopping-cart");
        if (!currentCart) return;
        const response = await fetch("cart_section.php", { credentials: "same-origin", cache: "no-store" });
        if (!response.ok) throw new Error("The cart could not be refreshed.");
        const markup = await response.text();
        const parsed = new DOMParser().parseFromString(markup, "text/html");
        const updatedCart = parsed.querySelector("#shopping-cart");
        if (!updatedCart) throw new Error("The cart response was invalid.");
        currentCart.replaceWith(updatedCart);
        const count = [...document.querySelectorAll("#shopping-cart .quantity-value")]
            .reduce((total, item) => total + Number(item.textContent || 0), 0);
        updateCartBadge(count);
    };
    document.addEventListener("submit", async (event) => {
        const form = event.target instanceof HTMLFormElement ? event.target : null;
        if (!form?.matches("[data-cart-form]")) return;
        event.preventDefault();
        const submitButtons = [...form.querySelectorAll('button[type="submit"]')];
        submitButtons.forEach((button) => { button.disabled = true; });
        try {
            const actionUrl = form.getAttribute("action");
            if (!actionUrl) throw new Error("The cart form is missing its action URL.");
            const response = await fetch(actionUrl, {
                method: "POST",
                body: new FormData(form),
                credentials: "same-origin",
                headers: { Accept: "application/json" }
            });
            const result = await readJsonResponse(response, "The server returned an unexpected cart response. Refresh and try again.");
            if (!response.ok || !result.ok) throw new Error(result.message || "The cart could not be updated.");
            if (Number.isInteger(result.cart_count)) updateCartBadge(result.cart_count);
            await refreshCart();
            const cartNotice = document.querySelector("#cart-notice");
            if (cartNotice) {
                cartNotice.textContent = result.message;
                cartNotice.hidden = false;
            }
            showToast(result.message);
        } catch (error) {
            showToast(error instanceof Error ? error.message : "The cart could not be updated.", true);
        } finally {
            submitButtons.forEach((button) => { button.disabled = false; });
        }
    });

    const rewardForm = document.querySelector("[data-reward-form]");
    rewardForm?.addEventListener("submit", async (event) => {
        event.preventDefault();
        const submitButton = rewardForm.querySelector('button[type="submit"]');
        const status = document.querySelector("[data-reward-status]");
        if (submitButton) submitButton.disabled = true;
        try {
            const actionUrl = rewardForm.getAttribute("action");
            if (!actionUrl) throw new Error("The reward form is missing its action URL.");
            const response = await fetch(actionUrl, {
                method: "POST",
                body: new FormData(rewardForm),
                credentials: "same-origin",
                headers: { Accept: "application/json" }
            });
            const result = await readJsonResponse(response, "The server returned an unexpected rewards response. Refresh and try again.");
            if (!response.ok || !result.ok) throw new Error(result.message || "Your reward could not be redeemed.");
            const currentCartCount = Number(document.querySelector("[data-cart-count]")?.textContent || 0);
            updateCartBadge(currentCartCount + 1);
            document.querySelectorAll("[data-loyalty-current]").forEach((element) => { element.textContent = String(result.current_points); });
            document.querySelectorAll("[data-loyalty-redeemed]").forEach((element) => { element.textContent = String(result.total_redeemed); });
            document.querySelectorAll("[data-loyalty-progress]").forEach((element) => {
                const progress = Math.min(100, result.current_points / 300 * 100);
                element.style.width = `${progress}%`;
                element.parentElement?.setAttribute("aria-valuenow", String(Math.min(300, result.current_points)));
            });
            document.querySelectorAll("[data-loyalty-remaining]").forEach((element) => { element.textContent = String(Math.max(0, 300 - result.current_points)); });
            const rewardsModal = document.querySelector("[data-rewards-modal]");
            const newToken = rewardForm.querySelector('input[name="redemption_token"]');
            if (newToken && result.redemption_token) newToken.value = result.redemption_token;
            if (rewardsModal) {
                const enoughPoints = result.current_points >= 300;
                const claimButton = rewardsModal.querySelector("[data-reward-claim]");
                const eligibility = rewardsModal.querySelector("[data-reward-eligibility]");
                const selection = rewardsModal.querySelector("[data-reward-selection]");
                if (claimButton) claimButton.disabled = !enoughPoints;
                if (eligibility) eligibility.textContent = enoughPoints
                    ? "You have enough points to claim another free pizza."
                    : `You need ${300 - result.current_points} more points to unlock a free pizza.`;
                if (!enoughPoints && selection) selection.hidden = true;
                rewardsModal.hidden = true;
                syncModalState();
            }
            showToast(result.message);
        } catch (error) {
            if (status) {
                status.textContent = error instanceof Error ? error.message : "Your reward could not be redeemed.";
                status.hidden = false;
            } else {
                showToast(error instanceof Error ? error.message : "Your reward could not be redeemed.", true);
            }
        } finally {
            if (submitButton) submitButton.disabled = false;
        }
    });

    // One shared menu list keeps carousel descriptions and prices in sync.
    const defaultMenu = [
        { name: "Margherita", description: "Tomato sauce, mozzarella, and basil", price: 20, image: "mergherita.png" },
        { name: "Pepperoni", description: "Mozzarella and pepperoni", price: 25, image: "pepperoni.png" },
        { name: "Garden Veggie", description: "Fresh vegetables and mozzarella", price: 23, image: "garden_veggie.png" },
        { name: "Chicken BBQ", description: "Smoky BBQ sauce, chicken, and mozzarella", price: 25, image: "chicken_bbq.jpg" },
        { name: "Chicken Mushroom", description: "Chicken, mushrooms, and mozzarella", price: 25, image: "chicken_mushroom.png" },
        { name: "Spicy Tuna", description: "Seasoned tuna, spicy sauce, and mozzarella", price: 23, image: "spicy_tuna.png" },
        { name: "Seafood", description: "Seafood toppings, tomato sauce, and mozzarella", price: 28, image: "seafood.png" },
        { name: "Beef Blackpepper", description: "Seasoned beef, black pepper sauce, and mozzarella", price: 30, image: "beef_blackpepper.png" },
        { name: "Wagyu", description: "Premium wagyu beef, signature sauce, and mozzarella", price: 50, image: "wagyu.png" }
    ];
    const menuData = document.querySelector(".menu-showcase")?.dataset.menuItems;
    const menu = menuData
        ? JSON.parse(menuData).map((pizza) => ({ ...pizza, price: Number(pizza.price), image: pizza.image || "", alt: `${pizza.name} pizza` }))
        : defaultMenu;
    // Build the menu carousel from the menu list (or from a menu table if present).
    const carousel = document.querySelector(".pizza-carousel");
    const carouselTrack = document.querySelector(".pizza-carousel-track");
    if (!carousel || !carouselTrack) return;

    const menuRows = document.querySelectorAll("#pizza-menu tbody tr");
    const pizzas = menuRows.length
        ? [...menuRows].map((row) => {
            const cells = row.querySelectorAll("td");
            const image = cells[0]?.querySelector("img");
            return {
                name: cells[1]?.textContent.trim() || "Pizza",
                description: cells[2]?.textContent.trim() || "Freshly made pizza",
                price: cells[3]?.textContent.trim() || "",
                image: image?.getAttribute("src") || "",
                alt: image?.alt || ""
            };
        })
        : menu.map((pizza) => ({ ...pizza, price: `RM${Number(pizza.price).toFixed(2)}`, alt: pizza.alt || `${pizza.name} pizza` }));

    let activeIndex = 0;

    function showActivePizza() {
        const visibleSlots = window.innerWidth <= 700 ? 1 : 2;
        const spacing = window.innerWidth <= 700 ? 132 : 205;

        cards.forEach((card, index) => {
            const count = pizzas.length;
            let offset = (index - activeIndex + count) % count;
            if (offset > Math.floor(count / 2)) offset -= count;

            const distance = Math.abs(offset);
            card.style.setProperty("--card-offset-x", `${offset * spacing}px`);
            card.style.setProperty("--card-rotation", `${offset * -13}deg`);
            card.style.setProperty("--card-scale", String(Math.max(0.56, 1 - distance * 0.17)));
            card.style.zIndex = String(20 - distance);
            card.classList.toggle("is-active", offset === 0);
            card.classList.toggle("is-hidden", distance > visibleSlots);
            const selectButton = card.querySelector(".pizza-card-select");
            selectButton?.setAttribute("aria-pressed", String(offset === 0));
            if (selectButton) selectButton.tabIndex = distance <= visibleSlots ? 0 : -1;
        });
    }

    function createPizzaCard(pizza, index) {
        const card = document.createElement("article");
        card.className = "pizza-carousel-card";
        const selectButton = document.createElement("button");
        selectButton.className = "pizza-card-select";
        selectButton.type = "button";
        selectButton.setAttribute("aria-label", `View ${pizza.name}, ${pizza.price}`);

        const image = document.createElement("img");
        image.className = "carousel-pizza-image";
        image.src = pizza.image;
        image.alt = pizza.alt;

        const name = document.createElement("span");
        name.className = "carousel-pizza-name";
        name.textContent = pizza.name;

        const description = document.createElement("span");
        description.className = "carousel-pizza-description";
        description.textContent = pizza.description;

        const price = document.createElement("span");
        price.className = "carousel-pizza-price";
        price.textContent = pizza.price;

        selectButton.append(image, name, description, price);
        selectButton.addEventListener("click", () => {
            activeIndex = index;
            showActivePizza();
        });
        const addForm = document.createElement("form");
        addForm.action = "cart_action.php";
        addForm.method = "post";
        addForm.className = "carousel-add-form";
        addForm.dataset.cartForm = "";
        const csrf = document.createElement("input");
        csrf.type = "hidden";
        csrf.name = "csrf_token";
        csrf.value = carousel.closest(".menu-showcase")?.dataset.csrf || "";
        const action = document.createElement("input");
        action.type = "hidden";
        action.name = "cart_action";
        action.value = "add";
        const id = document.createElement("input");
        id.type = "hidden";
        id.name = "pizza_id";
        id.value = String(pizza.pizza_id || "");
        const addButton = document.createElement("button");
        addButton.className = "button";
        addButton.type = "submit";
        addButton.textContent = "Add to Cart";
        addForm.append(csrf, action, id, addButton);
        card.append(selectButton, addForm);
        carouselTrack.append(card);
        return card;
    }

    const cards = pizzas.map(createPizzaCard);

    function moveCarousel(step) {
        activeIndex = (activeIndex + step + pizzas.length) % pizzas.length;
        showActivePizza();
    }

    carousel.querySelector(".carousel-previous")?.addEventListener("click", () => moveCarousel(-1));
    carousel.querySelector(".carousel-next")?.addEventListener("click", () => moveCarousel(1));
    carousel.addEventListener("keydown", (event) => {
        if (event.key !== "ArrowLeft" && event.key !== "ArrowRight") return;
        event.preventDefault();
        moveCarousel(event.key === "ArrowRight" ? 1 : -1);
        cards[activeIndex]?.querySelector(".pizza-card-select")?.focus();
    });
    window.addEventListener("resize", showActivePizza);
    showActivePizza();
});
