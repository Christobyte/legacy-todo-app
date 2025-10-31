
document.addEventListener('DOMContentLoaded', function () {
    const deleteLinks = document.querySelectorAll('.delete-link');

    deleteLinks.forEach(function (link) {
        link.addEventListener('click', function (event) {
            const confirmation = confirm('Möchten Sie diese Aufgabe wirklich löschen?');
            if (!confirmation) {
                event.preventDefault();
            }
        });
    });
});

console.log('app.js loaded');