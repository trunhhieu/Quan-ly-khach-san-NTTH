<?php

class BookingReviewService
{
    public function __construct(private PDO $pdo)
    {
    }

    public static function ensureSchema(PDO $pdo): void
    {
        $pdo->exec('CREATE TABLE IF NOT EXISTS booking_review_links (
            BookingId BIGINT UNSIGNED NOT NULL PRIMARY KEY,
            ReviewId BIGINT UNSIGNED NOT NULL UNIQUE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }

    public static function eligible(array $booking): bool
    {
        if (($booking['BookingStatus'] ?? '') !== 'Confirmed' || ($booking['PaymentStatus'] ?? '') !== 'Paid') return false;
        foreach (['ConfirmedBy', 'ConfirmedAt', 'CheckedInBy', 'CheckedInAt', 'CheckedOutBy', 'CheckedOutAt', 'PaymentConfirmedBy', 'PaymentConfirmedAt'] as $field) {
            if (empty($booking[$field])) return false;
        }
        return true;
    }

    private function booking(int $userId, int $bookingId, bool $lock = false): array
    {
        if ($lock) {
            $query = $this->pdo->prepare('SELECT Id FROM bookings WHERE Id = ? AND UserId = ? FOR UPDATE');
            $query->execute([$bookingId, $userId]);
            if (!$query->fetchColumn()) throw new DomainException('Không tìm thấy đơn đặt phòng của bạn.', 404);
        }
        $query = $this->pdo->prepare('SELECT b.BookingStatus, b.PaymentStatus, r.RoomNumber, r.Address, u.Username,
            o.ConfirmedBy, o.ConfirmedAt, o.CheckedInBy, o.CheckedInAt, o.CheckedOutBy, o.CheckedOutAt,
            o.PaymentConfirmedBy, o.PaymentConfirmedAt
            FROM bookings b JOIN rooms r ON r.Id = b.RoomId JOIN users u ON u.Id = b.UserId
            LEFT JOIN staff_booking_operations o ON o.BookingId = b.Id WHERE b.Id = ? AND b.UserId = ?');
        $query->execute([$bookingId, $userId]);
        $booking = $query->fetch(PDO::FETCH_ASSOC);
        if (!$booking) throw new DomainException('Không tìm thấy đơn đặt phòng của bạn.', 404);
        if (!self::eligible($booking)) throw new DomainException('Chỉ có thể đánh giá sau khi nhân viên xác nhận đơn, check-in, check-out và thanh toán thành công.', 403);
        return $booking;
    }

    private function review(int $bookingId): ?array
    {
        $query = $this->pdo->prepare('SELECT r.Id, r.Rating, r.Comment, r.CreatedAt
            FROM booking_review_links l JOIN reviews r ON r.Id = l.ReviewId WHERE l.BookingId = ?');
        $query->execute([$bookingId]);
        $row = $query->fetch(PDO::FETCH_ASSOC);
        return $row ? ['id' => (int) $row['Id'], 'rating' => (int) $row['Rating'], 'comment' => (string) $row['Comment'], 'created_at' => $row['CreatedAt']] : null;
    }

    public function read(int $userId, int $bookingId): ?array
    {
        $this->booking($userId, $bookingId);
        return $this->review($bookingId);
    }

    public function save(int $userId, int $bookingId, mixed $rating, mixed $comment): array
    {
        $rating = filter_var($rating, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
        $comment = is_string($comment) ? trim($comment) : '';
        if (!$rating || !preg_match('/\A.{1,2000}\z/us', $comment) || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $comment)) {
            throw new DomainException('Vui lòng chọn từ 1 đến 5 sao và nhập đánh giá từ 1 đến 2000 ký tự.', 422);
        }
        $this->pdo->beginTransaction();
        try {
            $booking = $this->booking($userId, $bookingId, true);
            $existing = $this->review($bookingId);
            if ($existing) {
                $query = $this->pdo->prepare('UPDATE reviews SET Rating = ?, Comment = ? WHERE Id = ?');
                $query->execute([$rating, $comment, $existing['id']]);
            } else {
                // Clean a stale link if an administrator removed the public review separately.
                $query = $this->pdo->prepare('DELETE FROM booking_review_links WHERE BookingId = ?');
                $query->execute([$bookingId]);
                $query = $this->pdo->prepare('INSERT INTO reviews (Username, RoomNumber, Address, Rating, Comment, CreatedAt) VALUES (?, ?, ?, ?, ?, NOW())');
                $query->execute([$booking['Username'], $booking['RoomNumber'], $booking['Address'], $rating, $comment]);
                $reviewId = (int) $this->pdo->lastInsertId();
                $query = $this->pdo->prepare('INSERT INTO booking_review_links (BookingId, ReviewId) VALUES (?, ?)');
                $query->execute([$bookingId, $reviewId]);
            }
            $review = $this->review($bookingId);
            $this->pdo->commit();
            return $review;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $error;
        }
    }

    public function delete(int $userId, int $bookingId): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->booking($userId, $bookingId, true);
            $review = $this->review($bookingId);
            $query = $this->pdo->prepare('DELETE FROM booking_review_links WHERE BookingId = ?');
            $query->execute([$bookingId]);
            if ($review) {
                $query = $this->pdo->prepare('DELETE FROM reviews WHERE Id = ?');
                $query->execute([$review['id']]);
            }
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $error;
        }
    }
}
