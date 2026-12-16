// Construit les liens de la navigation principale selon le rôle connecté.

var NAV_LABELS = {
    accueil: "Accueil",
    dashboard: "Dashboard",
    creer: "Créer un quiz",
    rejoindre: "Rejoindre un quiz",
    admin: "Administration"
};

var NAV_HREFS = {
    accueil: "/",
    dashboard: "dashboard.html",
    creer: "createquizz.html",
    rejoindre: "rejoindre.html",
    admin: "admin.html"
};

function navKeysForRole(role) {
    if (role === "admin") return ["accueil", "admin"];
    if (role === "ecole" || role === "entreprise") {
        return ["accueil", "dashboard", "creer", "rejoindre"];
    }
    if (role === "utilisateur") return ["accueil", "dashboard", "rejoindre"];
    // Visiteur non connecté : seuls les liens publics.
    return ["accueil", "rejoindre"];
}

function renderNav(role) {
    var nav = document.querySelector(".mid-section-nav");
    if (!nav) return;

    var list = nav.querySelector("ul");
    if (!list) return;

    var activeLink = list.querySelector("a.active");
    var activeHref = activeLink ? activeLink.getAttribute("href") : null;

    list.innerHTML = "";
    navKeysForRole(role).forEach(function (key) {
        var item = document.createElement("li");
        var link = document.createElement("a");
        link.href = NAV_HREFS[key];
        link.textContent = NAV_LABELS[key];
        if (activeHref && activeHref === NAV_HREFS[key]) {
            link.className = "active";
        }
        item.appendChild(link);
        list.appendChild(item);
    });

    nav.style.visibility = "";
}

// Évite d'afficher les liens fixes le temps de connaître le rôle.
var navRoot = document.querySelector(".mid-section-nav");
if (navRoot) navRoot.style.visibility = "hidden";

fetch("/api/me.php", { credentials: "same-origin" })
    .then(function (res) {
        return res.ok ? res.json() : null;
    })
    .then(function (json) {
        renderNav(json && json.user ? json.user.role : null);
    })
    .catch(function () {
        renderNav(null);
    });
