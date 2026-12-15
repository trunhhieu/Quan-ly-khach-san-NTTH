<?php

class Banner
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }


    /* =========================
       LẤY TẤT CẢ BANNER ĐANG HIỆN
    ========================= */

    public function getActiveBanners(): array
    {
        $sql = "
            SELECT
                id,
                image,
                link,
                sort_order,
                is_active
            FROM banners
            WHERE is_active = 1
            ORDER BY sort_order ASC, id ASC
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}