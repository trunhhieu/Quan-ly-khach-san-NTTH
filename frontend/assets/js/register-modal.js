(() => {

    const scriptPath = new URL(document.currentScript.src).pathname.replace(/\/frontend(?=\/assets\/)/, '');
    const assetsIndex = scriptPath.indexOf('/assets/');
    const appRoot = new URL(assetsIndex >= 0 ? scriptPath.slice(0, assetsIndex + 1) : '/', window.location.origin);
    const authApiBase = new URL("api/auth/", appRoot);

    /* =========================
       ELEMENTS
    ========================= */

    const openRegisterModal =
        document.getElementById("openRegisterModal");

    const registerModal =
        document.getElementById("registerModal");

    const closeRegisterModal =
        document.getElementById("closeRegisterModal");


    const modalRegisterForm =
        document.getElementById("modalRegisterForm");


    const registerUsername =
        document.getElementById("registerUsername");

    const registerEmail =
        document.getElementById("registerEmail");

    const registerPhone = document.getElementById("registerPhone");

    const registerPassword =
        document.getElementById("registerPassword");

    const registerOtp =
        document.getElementById("registerOtp");


    const sendOtpButton =
        document.getElementById("sendOtpButton");

    const otpCountdown =
        document.getElementById("otpCountdown");


    const modalRegisterButton =
        document.getElementById("modalRegisterButton");

    const modalRegisterResult =
        document.getElementById("modalRegisterResult");


    const switchToLogin =
        document.getElementById("switchToLogin");

    const loginModalElement =
        document.getElementById("loginModal");


    /* =========================
       VARIABLES
    ========================= */

    let registerUserId = null;

    let otpHasBeenSent = false;

    let countdownTimer = null;


    /* =========================
       OPEN REGISTER MODAL
    ========================= */

    if (openRegisterModal && registerModal) {

        openRegisterModal.addEventListener(
            "click",
            function(event)
            {
                event.preventDefault();

                registerModal.classList.add("show");
            }
        );

    }


    /* =========================
       CLOSE REGISTER MODAL
    ========================= */

    if (closeRegisterModal && registerModal) {

        closeRegisterModal.addEventListener(
            "click",
            function()
            {
                registerModal.classList.remove("show");
            }
        );

    }


    /* =========================
       CLICK OUTSIDE MODAL
    ========================= */

    if (registerModal) {

        registerModal.addEventListener(
            "click",
            function(event)
            {
                if (event.target === registerModal) {

                    registerModal.classList.remove("show");

                }
            }
        );

    }


    /* =========================
       RESULT MESSAGE
    ========================= */

    function showRegisterResult(
        message,
        success
    ) {

        if (!modalRegisterResult) {
            return;
        }


        modalRegisterResult.textContent =
            message;


        modalRegisterResult.className =
            success
                ? "success"
                : "error";


        modalRegisterResult.style.display =
            "block";

    }


    function hideRegisterResult()
    {

        if (!modalRegisterResult) {
            return;
        }


        modalRegisterResult.textContent = "";

        modalRegisterResult.className = "";

        modalRegisterResult.style.display =
            "none";

    }


    /* =========================
       OTP INPUT
       Chỉ cho nhập số
       Tối đa 6 số
    ========================= */

    if (registerOtp) {

        registerOtp.addEventListener(
            "input",
            function()
            {

                // Xóa tất cả ký tự không phải số
                this.value =
                    this.value.replace(/\D/g, "");


                // Chỉ giữ tối đa 6 số
                this.value =
                    this.value.slice(0, 6);

            }
        );

    }


    /* =========================
       VALIDATE INFORMATION
       TRƯỚC KHI GỬI OTP
    ========================= */

    function validateRegisterInformation()
    {

        const phone = registerPhone.value.trim().replace(/[\s().-]+/g, "");
        if (!/^\+?[0-9]{8,15}$/.test(phone)) {
            showRegisterResult("Vui lòng nhập số điện thoại hợp lệ (8–15 chữ số, có thể bắt đầu bằng +).", false);
            registerPhone.focus();
            return false;
        }

        const username =
            registerUsername.value.trim();

        const email =
            registerEmail.value.trim();

        const password =
            registerPassword.value;


        if (
            username === "" ||
            email === "" ||
            password === ""
        ) {

            showRegisterResult(
                "Vui lòng nhập đầy đủ thông tin.",
                false
            );

            return false;
        }


        const emailPattern =
            /^[^\s@]+@[^\s@]+\.[^\s@]+$/;


        if (!emailPattern.test(email)) {

            showRegisterResult(
                "Email không hợp lệ.",
                false
            );

            return false;
        }


        return true;

    }


    /* =========================
       LOCK INFORMATION
       SAU KHI GỬI OTP
    ========================= */

    function lockRegisterInformation()
    {

        registerUsername.disabled = true;
        registerPhone.disabled = true;

        registerEmail.disabled = true;

        registerPassword.disabled = true;

    }


    /* =========================
       COUNTDOWN 60 GIÂY
    ========================= */

    function startOtpCountdown()
    {

        if (countdownTimer) {

            clearInterval(countdownTimer);

        }


        let seconds = 60;


        sendOtpButton.disabled = true;

        sendOtpButton.textContent =
            "Gửi lại";


        otpCountdown.textContent =
            seconds + "s";


        countdownTimer = setInterval(
            function()
            {

                seconds--;


                if (seconds <= 0) {

                    clearInterval(countdownTimer);

                    countdownTimer = null;


                    sendOtpButton.disabled =
                        false;


                    sendOtpButton.textContent =
                        "Gửi lại";


                    otpCountdown.textContent =
                        "";


                    return;
                }


                otpCountdown.textContent =
                    seconds + "s";

            },
            1000
        );

    }


    /* =========================
       SEND OTP
    ========================= */

    if (sendOtpButton) {

        sendOtpButton.addEventListener(
            "click",
            async function()
            {

                hideRegisterResult();


                /*
                    =========================
                    LẦN ĐẦU GỬI OTP
                    =========================
                */

                if (!otpHasBeenSent) {

                    if (
                        !validateRegisterInformation()
                    ) {
                        return;
                    }


                    const username =
                        registerUsername.value.trim();

                    const email =
                        registerEmail.value.trim();

                    const password =
                        registerPassword.value;


                    sendOtpButton.disabled = true;

                    sendOtpButton.textContent =
                        "Đang gửi...";


                    try {

                        const response =
                            await fetch(
                                new URL("register", authApiBase),
                                {
                                    method: "POST",

                                    headers: {
                                        "Content-Type":
                                            "application/json"
                                    },

                                    body: JSON.stringify({
                                        username: username,
                                        phone: registerPhone.value.trim().replace(/[\s().-]+/g, ""),
                                        email: email,
                                        password: password
                                    })
                                }
                            );


                        const data =
                            await response.json();


                        console.log(
                            "REGISTER RESPONSE:",
                            data
                        );


                        if (data.success) {

                            registerUserId =
                                data.userId;


                            otpHasBeenSent =
                                true;


                            lockRegisterInformation();


                            modalRegisterButton.disabled =
                                false;


                            showRegisterResult(
                                data.message ||
                                "Mã OTP đã được gửi đến email của bạn.",
                                true
                            );


                            startOtpCountdown();


                            registerOtp.focus();

                        }
                        else {

                            showRegisterResult(
                                data.message ||
                                "Không thể gửi mã OTP.",
                                false
                            );


                            sendOtpButton.disabled =
                                false;


                            sendOtpButton.textContent =
                                "Gửi mã";

                        }

                    }
                    catch(error) {

                        console.error(error);


                        showRegisterResult(
                            "Không thể kết nối đến máy chủ.",
                            false
                        );


                        sendOtpButton.disabled =
                            false;


                        sendOtpButton.textContent =
                            "Gửi mã";

                    }


                    return;

                }


                /*
                    =========================
                    GỬI LẠI OTP
                    =========================
                */

                if (!registerUserId) {

                    showRegisterResult(
                        "Không tìm thấy tài khoản đăng ký.",
                        false
                    );

                    return;
                }


                sendOtpButton.disabled = true;

                sendOtpButton.textContent =
                    "Đang gửi...";


                try {

                    const response =
                        await fetch(
                            new URL("resend-otp", authApiBase),
                            {
                                method: "POST",

                                headers: {
                                    "Content-Type":
                                        "application/json"
                                },

                                body: JSON.stringify({
                                    userId:
                                        registerUserId
                                })
                            }
                        );


                    const data =
                        await response.json();


                    console.log(
                        "RESEND OTP RESPONSE:",
                        data
                    );


                    if (data.success) {

                        showRegisterResult(
                            data.message ||
                            "Mã OTP mới đã được gửi.",
                            true
                        );


                        /*
                            Xóa OTP cũ người dùng
                            đang nhập trên giao diện.
                        */

                        registerOtp.value = "";

                        registerOtp.focus();


                        /*
                            Chạy lại 60 giây
                        */

                        startOtpCountdown();

                    }
                    else {

                        showRegisterResult(
                            data.message ||
                            "Không thể gửi lại OTP.",
                            false
                        );


                        /*
                            Nếu gửi lại thất bại
                            thì cho phép thử lại.
                        */

                        sendOtpButton.disabled =
                            false;


                        sendOtpButton.textContent =
                            "Gửi lại";


                        otpCountdown.textContent =
                            "";

                    }

                }
                catch(error) {

                    console.error(error);


                    showRegisterResult(
                        "Không thể kết nối đến máy chủ.",
                        false
                    );


                    sendOtpButton.disabled =
                        false;


                    sendOtpButton.textContent =
                        "Gửi lại";


                    otpCountdown.textContent =
                        "";

                }

            }
        );

    }


    /* =========================
       VERIFY OTP
       NÚT ĐĂNG KÝ
    ========================= */

    if (modalRegisterForm) {

        modalRegisterForm.addEventListener(
            "submit",
            async function(event)
            {

                event.preventDefault();


                hideRegisterResult();


                /*
                    Phải gửi OTP trước
                */

                if (
                    !otpHasBeenSent ||
                    !registerUserId
                ) {

                    showRegisterResult(
                        "Vui lòng gửi mã OTP trước.",
                        false
                    );

                    return;
                }


                const otp =
                    registerOtp.value.trim();


                /*
                    OTP phải đúng 6 chữ số
                */

                if (!/^\d{6}$/.test(otp)) {

                    showRegisterResult(
                        "Mã OTP phải gồm đúng 6 chữ số.",
                        false
                    );


                    registerOtp.focus();

                    return;
                }


                modalRegisterButton.disabled =
                    true;


                modalRegisterButton.textContent =
                    "Đang xác minh...";


                try {

                    const response =
                        await fetch(
                            new URL("verify-otp", authApiBase),
                            {
                                method: "POST",

                                headers: {
                                    "Content-Type":
                                        "application/json"
                                },

                                body: JSON.stringify({
                                    userId:
                                        registerUserId,

                                    otp:
                                        otp
                                })
                            }
                        );


                    const data =
                        await response.json();


                    console.log(
                        "VERIFY OTP RESPONSE:",
                        data
                    );


                    if (data.success) {

                        showRegisterResult(
                            data.message ||
                            "Đăng ký thành công.",
                            true
                        );


                        modalRegisterButton.textContent =
                            "Đã đăng ký";


                        /*
                            Backend đã tạo session.

                            Reload home.php để header
                            chuyển sang trạng thái
                            đã đăng nhập.
                        */

                        setTimeout(
                            function()
                            {

                                window.location.reload();

                            },
                            700
                        );

                    }
                    else {

                        showRegisterResult(
                            data.message ||
                            "Mã OTP không chính xác.",
                            false
                        );


                        modalRegisterButton.disabled =
                            false;


                        modalRegisterButton.textContent =
                            "Đăng ký";


                        registerOtp.focus();

                    }

                }
                catch(error) {

                    console.error(error);


                    showRegisterResult(
                        "Không thể kết nối đến máy chủ.",
                        false
                    );


                    modalRegisterButton.disabled =
                        false;


                    modalRegisterButton.textContent =
                        "Đăng ký";

                }

            }
        );

    }


    /* =========================
       SWITCH TO LOGIN
    ========================= */

    if (switchToLogin) {

        switchToLogin.addEventListener(
            "click",
            function(event)
            {

                event.preventDefault();


                if (registerModal) {

                    registerModal.classList.remove(
                        "show"
                    );

                }


                if (loginModalElement) {

                    loginModalElement.classList.add(
                        "show"
                    );

                }

            }
        );

    }

})();
