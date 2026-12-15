<?php

final class ServicePricing
{
    public static function forAddress(PDO $pdo, string $address, array $serviceIds = [], bool $lock = false): array
    {
        $sql = 'SELECT s.Id, s.ServiceName, COALESCE(p.Price, s.Price) AS Price
            FROM services s
            LEFT JOIN serviceprices p ON p.ServiceId = s.Id AND p.Address = ?';
        $params = [trim($address)];
        if ($serviceIds !== []) {
            $placeholders = implode(', ', array_fill(0, count($serviceIds), '?'));
            $sql .= " WHERE s.Id IN ($placeholders)";
            $params = array_merge($params, $serviceIds);
        }
        $query = $pdo->prepare($sql . ' ORDER BY s.Id' . ($lock ? ' FOR UPDATE' : ''));
        $query->execute($params);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }
}
