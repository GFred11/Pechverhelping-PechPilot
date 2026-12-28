<?php
declare(strict_types=1);

/**
 * Lijsten voor de adminpagina's Klanten, Pechverhelpers, Financiën en Profiel.
 * Alle SQL staat hier; de pagina's tonen alleen het resultaat.
 */
class Overview
{
    /** @return array<int, array<string, mixed>> één rij per klant, met het nieuwste abonnement */
    public static function customers(): array
    {
        return Db::getConnection()->query(
            "SELECT c.id AS customer_id, u.is_active, u.first_name, u.last_name, u.email, c.customer_no,
                (SELECT COUNT(*) FROM vehicle v WHERE v.fk_customer_id = c.id) AS vehicle_count,
                s.status, s.end_date, s.included_calls,
                (SELECT GROUP_CONCAT(CONCAT_WS(' ', v.brand, v.model, v.licence_plate) SEPARATOR ', ')
                   FROM vehicle v WHERE v.fk_customer_id = c.id) AS vehicles,
                (SELECT COUNT(*) FROM assistance_call ac
                   INNER JOIN subscription_vehicle sv ON sv.id = ac.fk_subscription_vehicle_id
                   WHERE sv.fk_subscription_id = s.id AND ac.status <> 'cancelled') AS calls,
                (SELECT COALESCE(SUM(i.total_incl_vat), 0) FROM invoice i
                   WHERE i.fk_customer_id = c.id AND i.status = 'open') AS open_amount
             FROM customer c
             INNER JOIN users u ON u.id = c.fk_user_id
             LEFT JOIN subscription s ON s.id = (
                SELECT MAX(s2.id) FROM subscription s2 WHERE s2.fk_customer_id = c.id
             )
             ORDER BY u.last_name, u.first_name"
        )->fetchAll();
    }

    /** @return array<int, array<string, mixed>> één rij per pechverhelper */
    public static function helpers(): array
    {
        $statement = Db::getConnection()->prepare(
            "SELECT u.first_name, u.last_name, u.phone, u.email, e.employee_no, e.is_available,
                (SELECT ac.status FROM assistance_call ac
                   WHERE ac.fk_employee_id = e.id
                     AND ac.status IN ('assigned', 'accepted', 'en_route', 'on_site')
                   ORDER BY ac.requested_at DESC LIMIT 1) AS current_status,
                (SELECT COUNT(*) FROM assistance_call ac
                   WHERE ac.fk_employee_id = e.id AND ac.status <> 'cancelled'
                     AND ac.requested_at >= :month_start) AS calls_month,
                (SELECT COALESCE(SUM(p.amount), 0) FROM employee_payout p
                   WHERE p.fk_employee_id = e.id) AS paid,
                (SELECT MAX(ac.requested_at) FROM assistance_call ac
                   WHERE ac.fk_employee_id = e.id) AS last_call
             FROM employee e
             INNER JOIN users u ON u.id = e.fk_user_id
             ORDER BY u.last_name, u.first_name"
        );
        $statement->execute([':month_start' => date('Y-m-01')]);

        return $statement->fetchAll();
    }

    /** @return array<int, array<string, mixed>> alle facturen, nieuwste eerst */
    public static function invoices(): array
    {
        return Db::getConnection()->query(
            "SELECT i.invoice_no, i.invoice_date, i.due_date, i.total_incl_vat, i.status,
                u.first_name, u.last_name, u.email,
                (SELECT GROUP_CONCAT(l.description SEPARATOR ', ')
                   FROM invoice_line l WHERE l.fk_invoice_id = i.id) AS description
             FROM invoice i
             LEFT JOIN customer c ON c.id = i.fk_customer_id
             LEFT JOIN users u ON u.id = c.fk_user_id
             ORDER BY i.invoice_date DESC, i.id DESC"
        )->fetchAll();
    }

    /** @return array<string, mixed>|null gegevens van de ingelogde gebruiker */
    public static function profile(int $userId): ?array
    {
        $statement = Db::getConnection()->prepare(
            'SELECT first_name, last_name, email, phone, role FROM users WHERE id = :id'
        );
        $statement->execute([':id' => $userId]);

        return $statement->fetch() ?: null;
    }
}
