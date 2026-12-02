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
            const response = await fetch(`search_services.php?${criteria}`, { signal });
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
        if (window.location.search) return; // A normal GET also clears filters stored in the URL.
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
