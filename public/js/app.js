// FLAW: Dieses Skript wird manuell und ohne Build-Prozess verwaltet.
document.addEventListener('DOMContentLoaded', function () {
    const deleteLinks = document.querySelectorAll('.delete-link');

    deleteLinks.forEach(function (link) {
        link.addEventListener('click', function (event) {
            // Einfache, blockierende confirm-Box.
            const confirmation = confirm('Möchten Sie diese Aufgabe wirklich löschen?');
            if (!confirmation) {
                event.preventDefault();
            }
        });
    });
});