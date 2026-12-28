<?php
declare(strict_types=1);

/**
 * Alles wat een pechverhelper met de eigen oproepen doet.
 * Elke query filtert op fk_employee_id: zo kan niemand de oproep van een collega aanpassen.
 */
class HelperCalls
{
    public const PAYOUT = 100.0;

    public const RESOLUTIONS = [
        'repaired' => 'Ter plaatse hersteld',
        'towed' => 'Getakeld',
        'none' => 'Niet opgelost',
    ];

    /**
     * De oproep waar de pechverhelper mee bezig is. Met een id: precies die oproep,
     * anders de verst gevorderde.
     *
     * @return array<string, mixed>|null
     */
    public static function findActive(int $employeeId, ?int $callId = null): ?array
    {
        $statement = Db::getConnection()->prepare(
            "SELECT ac.id, ac.status, ac.breakdown_address, ac.problem_description, ac.requested_at,
                u.first_name, u.last_name, u.phone, v.brand, v.model, v.licence_plate
             FROM assistance_call ac
             LEFT JOIN subscription_vehicle sv ON sv.id = ac.fk_subscription_vehicle_id
             LEFT JOIN vehicle v ON v.id = sv.fk_vehicle_id
             LEFT JOIN customer c ON c.id = v.fk_customer_id
             LEFT JOIN users u ON u.id = c.fk_user_id
             WHERE ac.fk_employee_id = :employee_id
                AND ac.status IN ('assigned', 'accepted', 'en_route', 'on_site')
                AND (:any_call = 1 OR ac.id = :call_id)
             ORDER BY FIELD(ac.status, 'on_site', 'en_route', 'accepted', 'assigned'), ac.requested_at
             LIMIT 1"
        );
        $statement->execute([
            ':employee_id' => $employeeId,
            ':any_call' => $callId === null ? 1 : 0,
            ':call_id' => $callId ?? 0,
        ]);

        return $statement->fetch() ?: null;
    }

    /** Vertrekken. Lukt niet als je al met een andere oproep onderweg bent. */
    public static function depart(int $employeeId, int $callId): bool
    {
        $busy = Db::getConnection()->prepare(
            "SELECT COUNT(*) FROM assistance_call
             WHERE fk_employee_id = :employee_id AND status IN ('en_route', 'on_site')"
        );
        $busy->execute([':employee_id' => $employeeId]);
        if ((int) $busy->fetchColumn() > 0) {
            return false;
        }

        $statement = Db::getConnection()->prepare(
            "UPDATE assistance_call SET status = 'en_route', accepted_at = COALESCE(accepted_at, NOW())
             WHERE id = :id AND fk_employee_id = :employee_id AND status IN ('assigned', 'accepted')"
        );
        $statement->execute([':id' => $callId, ':employee_id' => $employeeId]);

        return $statement->rowCount() === 1;
    }

    public static function arrive(int $employeeId, int $callId): bool
    {
        $statement = Db::getConnection()->prepare(
            "UPDATE assistance_call SET status = 'on_site'
             WHERE id = :id AND fk_employee_id = :employee_id AND status = 'en_route'"
        );
        $statement->execute([':id' => $callId, ':employee_id' => $employeeId]);

        return $statement->rowCount() === 1;
    }

    /** Sluit het dossier af en registreert de uitbetaling van €100, samen of niet. */
    public static function close(int $employeeId, int $callId, string $resolution, string $notes): bool
    {
        if (!isset(self::RESOLUTIONS[$resolution])) {
            return false;
        }

        $connection = Db::getConnection();
        $connection->beginTransaction();
        try {
            $statement = $connection->prepare(
                "UPDATE assistance_call
                 SET status = 'completed', completed_at = NOW(), resolution_type = :resolution, resolution_notes = :notes
                 WHERE id = :id AND fk_employee_id = :employee_id AND status = 'on_site'"
            );
            $statement->execute([
                ':resolution' => $resolution,
                ':notes' => $notes,
                ':id' => $callId,
                ':employee_id' => $employeeId,
            ]);
            if ($statement->rowCount() !== 1) {
                $connection->rollBack();

                return false;
            }

            // paid_at blijft leeg: de uitbetaling is nog in verwerking.
            $payout = $connection->prepare(
                'INSERT INTO employee_payout (fk_assistance_call_id, fk_employee_id, amount)
                 VALUES (:call_id, :employee_id, :amount)'
            );
            $payout->execute([':call_id' => $callId, ':employee_id' => $employeeId, ':amount' => self::PAYOUT]);
            $connection->commit();

            return true;
        } catch (Throwable $error) {
            $connection->rollBack();
            throw $error;
        }
    }

    /** @return array<int, array<string, mixed>> afgehandelde oproepen met hun uitbetaling, nieuwste eerst */
    public static function payouts(int $employeeId): array
    {
        $statement = Db::getConnection()->prepare(
            "SELECT ac.problem_description, ac.breakdown_address,
                COALESCE(ac.completed_at, ac.requested_at) AS done_at,
                COALESCE(p.amount, " . self::PAYOUT . ") AS amount, p.paid_at
             FROM assistance_call ac
             LEFT JOIN employee_payout p ON p.fk_assistance_call_id = ac.id AND p.fk_employee_id = ac.fk_employee_id
             WHERE ac.fk_employee_id = :employee_id AND ac.status IN ('completed', 'solved')
             ORDER BY done_at DESC"
        );
        $statement->execute([':employee_id' => $employeeId]);

        return $statement->fetchAll();
    }
}
