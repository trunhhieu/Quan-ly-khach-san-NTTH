<dialog id="roomPaymentDialog" class="room-payment-dialog" aria-labelledby="roomPaymentTitle">
    <div class="room-payment-heading">
        <h2 id="roomPaymentTitle">Thanh toán</h2>
        <button type="button" id="roomPaymentClose" class="room-payment-close" aria-label="Đóng">&times;</button>
    </div>
    <form id="roomPaymentForm" class="room-payment-form">
        <div class="room-payment-total">
            <span>Tổng số tiền</span>
            <strong id="roomPaymentTotal"></strong>
        </div>
        <label for="roomPaymentMethod">Phương thức thanh toán</label>
        <select id="roomPaymentMethod" name="payment_method" required>
            <option value="pay_at_hotel">Thanh toán tại khách sạn</option>
        </select>
        <p class="room-payment-note">Thanh toán khi đến khách sạn. Đơn đặt phòng sẽ chờ nhân viên xác nhận.</p>
        <label class="room-payment-terms" for="roomPaymentTerms">
            <input type="checkbox" id="roomPaymentTerms" name="terms_accepted" value="1" required>
            <span>Tôi đồng ý với <a href="policies.php" target="_blank" rel="noopener">điều khoản và dịch vụ</a> của khách sạn.</span>
        </label>
        <button type="submit" id="roomPaymentConfirm" class="room-booking-button" disabled>Tiếp tục xác nhận đặt phòng</button>
    </form>
</dialog>
