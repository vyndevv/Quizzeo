// Page protégée : un visiteur non connecté est redirigé vers la connexion.
fetch('/api/me.php', { credentials: 'same-origin' }).then(function (res) {
    if (!res.ok) {
        window.location.replace('connexion.html');
        return null;
    }
    return res.json();
}).then(function (json) {
    // Un administrateur n'a accès qu'à la page admin.html.
    if (json && json.user && json.user.role === 'admin') {
        window.location.replace('admin.html');
        return;
    }
}).catch(function () {
    window.location.replace('connexion.html');
});
