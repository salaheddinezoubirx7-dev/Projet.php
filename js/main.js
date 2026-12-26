document.addEventListener("DOMContentLoaded", () => {
    const toggle = document.getElementById("nav-toggle");
    const burger = document.querySelector(".burger");
    if (toggle && burger) {
        const sync = () => burger.setAttribute("aria-expanded", toggle.checked ? "true" : "false");
        toggle.addEventListener("change", sync);
        burger.addEventListener("keydown", (event) => {
            if (event.key === "Enter" || event.key === " ") {
                event.preventDefault();
                toggle.checked = !toggle.checked;
                sync();
            }
        });
        document.addEventListener("keydown", (event) => {
            if (event.key === "Escape" && toggle.checked) {
                toggle.checked = false;
                sync();
            }
        });
        document.querySelectorAll("#nav-menu a").forEach((link) => {
            link.addEventListener("click", () => {
                toggle.checked = false;
                sync();
            });
        });
        sync();
    }

    document.querySelectorAll(".flash__close").forEach((button) => {
        button.addEventListener("click", () => button.closest(".flash")?.remove());
    });
    window.setTimeout(() => {
        document.querySelectorAll(".flash").forEach((flash) => flash.remove());
    }, 6000);
});
