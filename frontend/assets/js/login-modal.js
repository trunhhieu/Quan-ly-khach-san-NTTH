const loginScriptPath = new URL(document.currentScript.src).pathname.replace(/\/frontend(?=\/assets\/)/, '');
const loginAssetsIndex = loginScriptPath.indexOf('/assets/');
const loginAppRoot = new URL(loginAssetsIndex >= 0 ? loginScriptPath.slice(0, loginAssetsIndex + 1) : '/', window.location.origin);
const loginAuthApiBase = new URL('api/auth/', loginAppRoot);

const openLoginModal =
    document.getElementById("openLoginModal");

const loginModal =
    document.getElementById("loginModal");

const closeLoginModal =
    document.getElementById("closeLoginModal");


/* =========================
   MỞ MODAL
========================= */

if (openLoginModal && loginModal) {

    openLoginModal.addEventListener(
        "click",
        function(event)
        {
            event.preventDefault();

            loginModal.classList.add("show");
        }
    );

}


/* =========================
   ĐÓNG MODAL
========================= */

if (closeLoginModal && loginModal) {

    closeLoginModal.addEventListener(
        "click",
        function()
        {
            loginModal.classList.remove("show");
        }
    );

}


if (loginModal) {

    loginModal.addEventListener(
        "click",
        function(event)
        {
            if (event.target === loginModal) {

                loginModal.classList.remove("show");

            }
        }
    );

}


/* =========================
   ĐĂNG NHẬP
========================= */

const loginForm =
    document.getElementById("loginForm");

const loginButton =
    document.getElementById("loginButton");

const result =
    document.getElementById("result");


if (loginForm) {

    loginForm.addEventListener(
        "submit",
        async function(event)
        {
            event.preventDefault();


            const username =
                document
                    .getElementById("username")
                    .value
                    .trim();


            const password =
                document
                    .getElementById("password")
                    .value;


            /* Xóa thông báo cũ */

            result.className = "";

            result.style.display =
                "none";

            result.textContent =
                "";


            loginButton.disabled =
                true;

            loginButton.textContent =
                "Đang đăng nhập...";


            try {

                const response = await fetch(
                    new URL("login", loginAuthApiBase),
                    {
                        method: "POST",

                        headers: {
                            "Content-Type":
                                "application/json"
                        },

                        body: JSON.stringify({
                            username: username,
                            password: password
                        })
                    }
                );


                const data =
                    await response.json();


                console.log(
                    "LOGIN RESPONSE:",
                    data
                );


                if (data.success) {

                    result.className =
                        "success";

                    result.style.display =
                        "block";

                    result.textContent =
                        data.message;


                    /*
                        Backend đã tạo SESSION.
                        Reload home để header đọc session.
                    */

                    setTimeout(
                        function()
                        {
                            if (data.account_type === "employee") {
                                const destination = data.employee?.role === "Admin"
                                    ? "admin/dashboard.html"
                                    : "staff/dashboard.html";
                                window.location.assign(new URL(destination, loginAppRoot));
                            } else {
                                window.location.reload();
                            }
                        },
                        500
                    );

                }
                else {

                    result.className =
                        "error";

                    result.style.display =
                        "block";

                    result.textContent =
                        data.message;

                }

            }
            catch(error) {

                console.error(error);

                result.className =
                    "error";

                result.style.display =
                    "block";

                result.textContent =
                    "Không thể kết nối đến máy chủ.";

            }
            finally {

                loginButton.disabled =
                    false;

                loginButton.textContent =
                    "Đăng nhập";

            }

        }
    );

}
/* =========================
   SWITCH TO REGISTER
========================= */

const switchToRegister =
    document.getElementById("switchToRegister");

const registerModalElement =
    document.getElementById("registerModal");

if (new URLSearchParams(window.location.search).get('staff_login') === '1' && loginModal) {
    loginModal.classList.add('show');
}


if (switchToRegister) {

    switchToRegister.addEventListener(
        "click",
        function(event)
        {

            event.preventDefault();


            // Đóng modal đăng nhập
            if (loginModal) {

                loginModal.classList.remove(
                    "show"
                );

            }


            // Mở modal đăng ký
            if (registerModalElement) {

                registerModalElement.classList.add(
                    "show"
                );

            }

        }
    );

}
