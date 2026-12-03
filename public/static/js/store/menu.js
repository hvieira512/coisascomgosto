/*
 * The phone menu closes when a link in it is chosen. Bootstrap hands focus back
 * to the menu button once the sheet has gone, which would scroll back up to it,
 * so a link to a place on this page is followed only after that.
 */
const menu = document.getElementById("store-nav");

menu.addEventListener("click", (event) => {
    const link = event.target.closest("a[href]");
    if (!link || !menu.classList.contains("show")) return;

    const sheet = bootstrap.Offcanvas.getOrCreateInstance(menu);
    const target = link.pathname === location.pathname && link.hash && document.querySelector(link.hash);
    if (target) {
        event.preventDefault();
        menu.addEventListener("hidden.bs.offcanvas", () => {
            history.pushState(null, "", link.hash);
            target.scrollIntoView();
        }, { once: true });
    }
    sheet.hide();
});
