 <div class="modal-overlay" id="loginModal">

    <div class="login-container">

        <button
            type="button"
            class="modal-close"
            id="closeLoginModal"
        >
            ×
        </button>

        <h1>Đăng nhập</h1>

        <form id="loginForm">

            <div class="form-group">

                <label for="username">
                    Tên đăng nhập
                </label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="Nhập tên đăng nhập"
                    required
                >

            </div>

            <div class="form-group">

                <label for="password">
                    Mật khẩu
                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Nhập mật khẩu"
                    required
                >

            </div>

            <button
                type="submit"
                class="login-button"
                id="loginButton"
            >
                Đăng nhập
            </button>

        </form>

        <div id="result"></div>

        <div class="register-link">

            Chưa có tài khoản?

            <a href="#" id="switchToRegister">
                Đăng ký
            </a>

        </div>

    </div>

</div>
<!-- =========================
     MODAL ĐĂNG KÝ
========================= -->

<div class="modal-overlay" id="registerModal">

    <div class="register-container">

        <button
            type="button"
            class="modal-close"
            id="closeRegisterModal"
        >
            ×
        </button>

        <h1>Đăng ký</h1>

        <form id="modalRegisterForm">

            <div class="form-group">
                <label for="registerUsername">
                    Tên đăng nhập
                </label>

                <input
                    type="text"
                    id="registerUsername"
                    placeholder="Nhập tên đăng nhập"
                    required
                >
            </div>

            <div class="form-group">
                <label for="registerPhone">Số điện thoại</label>
                <input
                    type="tel"
                    id="registerPhone"
                    name="phone"
                    placeholder="Nhập số điện thoại"
                    autocomplete="tel"
                    inputmode="tel"
                    maxlength="25"
                    required
                >
            </div>

            <div class="form-group">
                <label for="registerEmail">
                    Email
                </label>

                <input
                    type="email"
                    id="registerEmail"
                    placeholder="Nhập email"
                    required
                >
            </div>

            <div class="form-group">
                <label for="registerPassword">
                    Mật khẩu
                </label>

                <input
                    type="password"
                    id="registerPassword"
                    placeholder="Nhập mật khẩu"
                    required
                >
            </div>

            <!-- OTP -->
            <div class="form-group">

                <label for="registerOtp">
                    Mã OTP
                </label>

                <div class="otp-row">

                    <input
                        type="text"
                        id="registerOtp"
                        maxlength="6"
                        inputmode="numeric"
                        pattern="[0-9]{6}"
                        placeholder="Nhập mã OTP"
                        required
                         
                    >

                    <button
                        type="button"
                        id="sendOtpButton"
                    >
                        Gửi mã
                    </button>

                    <span id="otpCountdown"></span>

                </div>

            </div>

            <!-- THÔNG BÁO -->
            <div id="modalRegisterResult"></div>

            <!-- NÚT ĐĂNG KÝ -->
            <button
                type="submit"
                class="main-button"
                id="modalRegisterButton"
                disabled
            >
                Đăng ký
            </button>

        </form>

        <div class="login-link">

            Đã có tài khoản?

            <a href="#" id="switchToLogin">
                Đăng nhập
            </a>

        </div>

    </div>

</div>

