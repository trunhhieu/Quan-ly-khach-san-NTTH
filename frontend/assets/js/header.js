// Use delegated clicks because the home page creates the signed-in menu
// after loading account data from the API.
document.addEventListener("click", function (event) {
    const userButton = event.target.closest("#userButton");
    const openDropdown = document.querySelector("#userDropdown.show");

    if (userButton) {
        event.preventDefault();
        const dropdown = userButton.closest(".user-menu")?.querySelector("#userDropdown");
        if (openDropdown && openDropdown !== dropdown) {
            openDropdown.classList.remove("show");
        }
        dropdown?.classList.toggle("show");
        return;
    }

    if (!event.target.closest("#userDropdown")) {
        document.querySelectorAll("#userDropdown.show").forEach((dropdown) => {
            dropdown.classList.remove("show");
        });
    }
});
