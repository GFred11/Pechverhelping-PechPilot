<?php
declare(strict_types=1);

/**
 * Cijfers voor het admindashboard. Alle bedragen zijn exclusief btw.
 *
 * Omzet  = abonnementen (maand van de startdatum) + extra oproepen.
 * Kosten = uitbetalingen aan de pechverhelpers voor afgehandelde oproepen.
 */
class Report
{
    private const VAT_FACTOR = 1.21;
    private const PAYOUT_PER_CALL = 100.0;

    // 'solved', 'open' en 'accepted' zijn oude statusnamen die nog in de database staan.
    private const DONE = "('completed', 'solved')";
    private const ACTIVE = "('requested', 'open', 'assigned', 'accepted', 'en_route', 'on_site')";

    private int $year;

    public function __construct(int $year)
    {
        $this->year = $year;
    }

    public function getYear(): int
    {
        return $this->year;
    }

    /** @return int[] jaren waarvoor er gegevens zijn, nieuwste eerst */
    public static function availableYears(): array
    {
        $years = Db::getConnection()->query(
            'SELECT YEAR(start_date) AS y FROM subscription WHERE start_date IS NOT NULL
             UNION
             SELECT YEAR(requested_at) FROM assistance_call WHERE requested_at IS NOT NULL'
        )->fetchAll(PDO::FETCH_COLUMN);

        $years[] = date('Y');
        $years = array_unique(array_map('intval', $years));
        rsort($years);

        return $years;
    }

    /** Klanten met een actief abonnement op de gegeven datum. */
    public static function activeCustomers(DateTimeImmutable $on): int
    {
        $statement = Db::getConnection()->prepare(
            "SELECT COUNT(DISTINCT fk_customer_id) FROM subscription
             WHERE status IN ('active', 'expired')
                AND DATE(start_date) <= :day_start AND DATE(end_date) >= :day_end"
        );
        $day = $on->format('Y-m-d');
        $statement->execute([':day_start' => $day, ':day_end' => $day]);

        return (int) $statement->fetchColumn();
    }

    /**
     * Cijfers per maand (1 t/m 12).
     *
     * @return array<int, array{vehicles: int, subscriptions: float, extraCalls: int, extra: float, handled: int, costs: float}>
     */
    public function months(): array
    {
        $months = array_fill(1, 12, [
            'vehicles' => 0,
            'subscriptions' => 0.0,
            'extraCalls' => 0,
            'extra' => 0.0,
            'handled' => 0,
            'costs' => 0.0,
        ]);

        foreach ($this->query(
            "SELECT MONTH(s.start_date) AS m, COUNT(sv.id) AS n, SUM(sv.annual_price_excl_vat) AS total
             FROM subscription s
             INNER JOIN subscription_vehicle sv ON sv.fk_subscription_id = s.id
             WHERE s.status IN ('active', 'expired') AND YEAR(s.start_date) = :year
             GROUP BY MONTH(s.start_date)"
        ) as $row) {
            $months[(int) $row['m']]['vehicles'] = (int) $row['n'];
            $months[(int) $row['m']]['subscriptions'] = (float) $row['total'];
        }

        foreach ($this->query(
            "SELECT MONTH(requested_at) AS m, COUNT(*) AS n, SUM(extra_fee_incl_vat) AS total
             FROM assistance_call
             WHERE extra_fee_incl_vat > 0 AND status <> 'cancelled' AND YEAR(requested_at) = :year
             GROUP BY MONTH(requested_at)"
        ) as $row) {
            $months[(int) $row['m']]['extraCalls'] = (int) $row['n'];
            $months[(int) $row['m']]['extra'] = (float) $row['total'] / self::VAT_FACTOR;
        }

        // Is er nog geen uitbetaling geregistreerd, dan rekenen we met de vaste €100.
        foreach ($this->query(
            'SELECT MONTH(COALESCE(ac.completed_at, ac.requested_at)) AS m, COUNT(*) AS n,
                SUM(COALESCE(p.amount, ' . self::PAYOUT_PER_CALL . ')) AS total
             FROM assistance_call ac
             LEFT JOIN (
                SELECT fk_assistance_call_id, SUM(amount) AS amount
                FROM employee_payout GROUP BY fk_assistance_call_id
             ) p ON p.fk_assistance_call_id = ac.id
             WHERE ac.status IN ' . self::DONE . '
                AND YEAR(COALESCE(ac.completed_at, ac.requested_at)) = :year
             GROUP BY MONTH(COALESCE(ac.completed_at, ac.requested_at))'
        ) as $row) {
            $months[(int) $row['m']]['handled'] = (int) $row['n'];
            $months[(int) $row['m']]['costs'] = (float) $row['total'];
        }

        return $months;
    }

    /**
     * Jaartotalen, opgeteld uit de maanden.
     *
     * @param array<int, array<string, int|float>> $months resultaat van months()
     * @return array<string, int|float>
     */
    public static function totals(array $months): array
    {
        $totals = [];
        foreach (['vehicles', 'subscriptions', 'extraCalls', 'extra', 'handled', 'costs'] as $key) {
            $totals[$key] = array_sum(array_column($months, $key));
        }
        $totals['revenue'] = $totals['subscriptions'] + $totals['extra'];
        $totals['profit'] = $totals['revenue'] - $totals['costs'];

        return $totals;
    }

    public static function countActiveCalls(): int
    {
        return (int) Db::getConnection()->query(
            'SELECT COUNT(*) FROM assistance_call WHERE status IN ' . self::ACTIVE
        )->fetchColumn();
    }

    /** @return array<int, array<string, mixed>> de nieuwste lopende oproepen */
    public static function liveCalls(int $limit = 5): array
    {
        $statement = Db::getConnection()->prepare(
            'SELECT ac.id, ac.status, ac.requested_at, ac.breakdown_address,
                cu.first_name AS customer_first, cu.last_name AS customer_last,
                eu.first_name AS employee_first, eu.last_name AS employee_last
             FROM assistance_call ac
             LEFT JOIN subscription_vehicle sv ON sv.id = ac.fk_subscription_vehicle_id
             LEFT JOIN vehicle v ON v.id = sv.fk_vehicle_id
             LEFT JOIN customer c ON c.id = v.fk_customer_id
             LEFT JOIN users cu ON cu.id = c.fk_user_id
             LEFT JOIN employee e ON e.id = ac.fk_employee_id
             LEFT JOIN users eu ON eu.id = e.fk_user_id
             WHERE ac.status IN ' . self::ACTIVE . '
             ORDER BY ac.requested_at DESC
             LIMIT :max'
        );
        $statement->bindValue(':max', $limit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    private function query(string $sql): array
    {
        $statement = Db::getConnection()->prepare($sql);
        $statement->execute([':year' => $this->year]);

        return $statement->fetchAll();
    }
}
