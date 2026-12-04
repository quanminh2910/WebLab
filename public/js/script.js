function getStoredValue(key) {
    try {
        return window.localStorage.getItem(key);
    } catch (error) {
        return null;
    }
}

function setStoredValue(key, value) {
    try {
        window.localStorage.setItem(key, value);
    } catch (error) {
        // The interaction still works when browser storage is unavailable.
    }
}

function getThemeCookie() {
    try {
        const prefix = "spa_theme=";
        const cookie = document.cookie.split(";").map(value => value.trim())
            .find(value => value.startsWith(prefix));
        const theme = cookie ? decodeURIComponent(cookie.slice(prefix.length)) : null;
        return theme === "dark" || theme === "light" ? theme : null;
    } catch (error) {
        return null;
    }
}

function rememberTheme(theme) {
    if (theme !== "dark" && theme !== "light") {
        return false;
    }
    try {
        const maxAge = 30 * 24 * 60 * 60;
        const expires = new Date(Date.now() + maxAge * 1000).toUTCString();
        const secure = window.location.protocol === "https:" ? "; Secure" : "";
        document.cookie = `spa_theme=${theme}; Max-Age=${maxAge}; Expires=${expires}; Path=/; SameSite=Lax${secure}`;
        return getThemeCookie() === theme;
    } catch (error) {
        // The toggle still works for this page when browser cookies are blocked.
        return false;
    }
}

document.addEventListener("DOMContentLoaded", function () {
    const themeToggle = document.querySelector("#theme-toggle");

    if (!themeToggle) {
        return;
    }

    const themeIcon = document.querySelector("#theme-icon");
    const themeLabel = document.querySelector("#theme-label");
    const cookieTheme = getThemeCookie();
    const legacyTheme = getStoredValue("spa-theme");
    const validLegacyTheme = legacyTheme === "dark" || legacyTheme === "light"
        ? legacyTheme : null;
    const prefersDark = window.matchMedia("(prefers-color-scheme: dark)").matches;
    let currentTheme = cookieTheme || validLegacyTheme || (prefersDark ? "dark" : "light");

    // Migrate the old preference once; a valid cookie is always authoritative.
    if (validLegacyTheme && (cookieTheme || rememberTheme(validLegacyTheme))) {
        try {
            window.localStorage.removeItem("spa-theme");
        } catch (error) {
            // Favorites and the selected theme work even when storage is unavailable.
        }
    }

    function applyTheme(theme) {
        const isDark = theme === "dark";

        document.documentElement.dataset.theme = theme;
        themeToggle.setAttribute("aria-pressed", String(isDark));
        themeToggle.setAttribute("aria-label", isDark
            ? "Switch to light mode"
            : "Switch to dark mode");
        themeIcon.textContent = isDark ? "☀" : "☾";
        themeLabel.textContent = isDark ? "Light mode" : "Dark mode";
    }

    applyTheme(currentTheme);

    themeToggle.addEventListener("click", function () {
        currentTheme = currentTheme === "dark" ? "light" : "dark";
        applyTheme(currentTheme);
        rememberTheme(currentTheme);
    });
});

document.addEventListener("DOMContentLoaded", function () {
    const searchForm = document.querySelector("#service-search");

    if (!searchForm) {
        return;
    }

    const searchInput = document.querySelector("#service-search-input");
    const categoryButtons = document.querySelectorAll(".category-filter");
    const results = document.querySelector("#service-results");
    const searchButton = searchForm.querySelector("button[type=submit]");
    const searchStatus = document.querySelector("#search-status");
    const searchRecovery = document.querySelector("#search-recovery");
    const favoriteStatus = document.querySelector("#favorite-status");
    let favoriteMessageTimer;
    let searchTimer;
    let activeSearch;
    let favoriteServices = new Set();

    try {
        const storedFavorites = JSON.parse(getStoredValue("spa-favorites") || "[]");

        if (Array.isArray(storedFavorites)) {
            favoriteServices = new Set(storedFavorites);
        }
    } catch (error) {
        favoriteServices = new Set();
    }

    async function loadServices(signal) {
        const criteria = new URLSearchParams({ q: searchInput.value.trim(), category: searchButton.value });
        try {
            const response = await fetch(`index.php?page=search_services&${criteria}`, { signal });
            if (!response.ok) throw new Error("Search request failed");
            const cards = await response.text();
            if (signal.aborted) return;

            // PHP renders these cards with the same escaped template as the initial catalog.
            results.innerHTML = cards;
            restoreFavoriteButtons();
            const count = results.childElementCount;
            searchRecovery.hidden = count > 0;
            searchStatus.textContent = count === 0 ? "No services match your search."
                : `Showing ${count} service${count === 1 ? "" : "s"}.`;
        } catch (error) {
            if (signal.aborted) return;
            results.replaceChildren();
            searchStatus.textContent = "We couldn't load the services. Select Search to try again.";
        }
        results.setAttribute("aria-busy", "false");
    }

    function scheduleSearch(delay) {
        window.clearTimeout(searchTimer);
        activeSearch?.abort();
        activeSearch = new AbortController();
        searchRecovery.hidden = true;
        results.setAttribute("aria-busy", "true");
        searchStatus.textContent = "Searching…";
        searchTimer = window.setTimeout(loadServices, delay, activeSearch.signal);
    }

    searchInput.addEventListener("input", () => scheduleSearch(200));
    searchRecovery.addEventListener("submit", event => {
        // If the URL itself holds a search (?q= or &category=), let the normal GET reload clear it.
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has("q") || urlParams.has("category")) return;
        event.preventDefault();
        searchInput.value = "";
        searchInput.focus();
        searchForm.requestSubmit(document.querySelector('.category-filter[value="all"]'));
    });
    searchForm.addEventListener("submit", function (event) {
        event.preventDefault();
        if (event.submitter) searchButton.value = event.submitter.value;
        categoryButtons.forEach(function (button) {
            const selected = button.value === searchButton.value;
            button.classList.toggle("active", selected);
            button.setAttribute("aria-pressed", String(selected));
        });
        scheduleSearch(0);
    });

    function updateFavoriteButton(button, isFavorite) {
        const serviceName = button.dataset.service;
        const icon = button.querySelector("span");

        button.classList.toggle("is-favorite", isFavorite);
        button.setAttribute("aria-pressed", String(isFavorite));
        button.setAttribute("aria-label", isFavorite
            ? `Remove ${serviceName} from favorites`
            : `Add ${serviceName} to favorites`);
        icon.textContent = isFavorite ? "♥" : "♡";
    }

    function restoreFavoriteButtons() {
        results.querySelectorAll(".favorite-button").forEach(function (button) {
            updateFavoriteButton(button, favoriteServices.has(button.dataset.service));
        });
    }
    restoreFavoriteButtons();

    // Listen on the grid so a newly returned card can be favorited immediately.
    results.addEventListener("click", function (event) {
        const button = event.target.closest(".favorite-button");
        if (!button) return;
        const serviceName = button.dataset.service;
        const isFavorite = !favoriteServices.has(serviceName);

        if (isFavorite) {
            favoriteServices.add(serviceName);
        } else {
            favoriteServices.delete(serviceName);
        }
        updateFavoriteButton(button, isFavorite);
        setStoredValue("spa-favorites", JSON.stringify(Array.from(favoriteServices)));
        favoriteStatus.textContent = isFavorite
            ? `${serviceName} added to favorites.`
            : `${serviceName} removed from favorites.`;
        favoriteStatus.hidden = false;
        window.clearTimeout(favoriteMessageTimer);
        favoriteMessageTimer = window.setTimeout(function () {
            favoriteStatus.hidden = true;
        }, 2500);
    });
});

// Ask before running an action button marked with data-confirm (e.g. cancelling a booking).
// Inline onclick handlers are blocked by the site's Content Security Policy, so this lives here.
document.addEventListener("click", function (event) {
    const button = event.target.closest("[data-confirm]");
    if (button && !window.confirm(button.dataset.confirm)) {
        event.preventDefault();
    }
});

// ---------------------------------------------------------------------------
// Client-side form validation for forms marked with data-validate.
// It gives instant feedback in the browser; PHP still validates every request
// on the server, because JavaScript can be switched off or bypassed.
// ---------------------------------------------------------------------------

// Returns an error message for one field, or "" when the value is acceptable.
function validationMessage(field, form) {
    const value = field.type === "password" ? field.value : field.value.trim();

    if (field.required && value === "") {
        return "This field is required.";
    }
    if (value === "") {
        return "";
    }
    if (field.type === "email" && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
        return "Enter a valid email address, for example name@example.com.";
    }
    if (field.minLength > 0 && value.length < field.minLength) {
        return `Use at least ${field.minLength} characters.`;
    }
    if (field.type === "number") {
        const number = Number(value);
        if (!Number.isInteger(number)) {
            return "Enter a whole number.";
        }
        if (field.min !== "" && number < Number(field.min)) {
            return `Enter a number of at least ${field.min}.`;
        }
        if (field.max !== "" && number > Number(field.max)) {
            return `Enter a number no greater than ${field.max}.`;
        }
    }
    if (field.pattern && !new RegExp(`^(?:${field.pattern})$`).test(value)) {
        return "Use lowercase letters, numbers, and single hyphens only.";
    }
    // data-match="#other": both fields must be identical (password confirmation).
    if (field.dataset.match) {
        const other = form.querySelector(field.dataset.match);
        if (other && field.value !== other.value) {
            return "The passwords must match exactly.";
        }
    }
    // data-not-less-than="#other": this number must be >= the other one (max vs. min duration).
    if (field.dataset.notLessThan) {
        const other = form.querySelector(field.dataset.notLessThan);
        if (other && other.value !== "" && Number(value) < Number(other.value)) {
            return "The maximum duration cannot be less than the minimum duration.";
        }
    }
    return "";
}

// Shows or clears the error message under a field, using Bootstrap's invalid styling.
function showFieldError(field, message) {
    field.classList.toggle("is-invalid", message !== "");
    field.setAttribute("aria-invalid", message !== "" ? "true" : "false");

    let box = field.parentElement.querySelector(".js-error");
    if (!box) {
        box = document.createElement("div");
        box.className = "invalid-feedback js-error";
        box.id = `${field.id}-js-error`;
        field.insertAdjacentElement("afterend", box);
        field.setAttribute("aria-describedby",
            `${field.getAttribute("aria-describedby") || ""} ${box.id}`.trim());
    }
    box.textContent = message;

    // Hide any older message printed by the server for this field.
    field.parentElement.querySelectorAll(".invalid-feedback:not(.js-error)").forEach(function (old) {
        old.hidden = true;
    });
}

document.querySelectorAll("form[data-validate]").forEach(function (form) {
    form.noValidate = true; // Use these messages instead of the browser's pop-up bubbles.
    const fields = Array.from(form.querySelectorAll("input, textarea, select"))
        .filter((field) => field.id && !["hidden", "checkbox", "submit", "button"].includes(field.type));

    form.addEventListener("submit", function (event) {
        let firstInvalid = null;
        fields.forEach(function (field) {
            const message = validationMessage(field, form);
            showFieldError(field, message);
            if (message !== "" && firstInvalid === null) {
                firstInvalid = field;
            }
        });
        if (firstInvalid !== null) {
            event.preventDefault(); // Do not send the form until it is fixed.
            firstInvalid.focus();
        }
    });

    // After a field has been marked wrong, re-check it while the user types.
    fields.forEach(function (field) {
        field.addEventListener("input", function () {
            if (field.classList.contains("is-invalid")) {
                showFieldError(field, validationMessage(field, form));
            }
        });
    });
});
