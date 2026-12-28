<?php
declare(strict_types=1);

class Subscription
{
    private const VALID_STATUSES = [
        'pending',
        'active',
        'expired',
        'cancelled',
        'inactive',
    ];

    // Het jaarabonnement (README, bedrijfsregels): €200 excl. btw per voertuig, 21% btw, 3 oproepen per jaar.
    public const PRICE_EXCL_VAT = 200.00;
    public const VAT_RATE = 21.00;
    public const INCLUDED_CALLS = 3;

    private ?int $id;
    private ?int $customerId;
    private string $status;
    private ?DateTimeImmutable $startDate;
    private ?DateTimeImmutable $endDate;
    private ?int $includedCalls;

    public function __construct(
        ?int $id = null,
        ?int $customerId = null,
        string $status = 'inactive',
        ?DateTimeImmutable $startDate = null,
        ?DateTimeImmutable $endDate = null,
        ?int $includedCalls = null
    ) {
        $this->id = $id;
        $this->customerId = $customerId;
        $this->setStatus($status);
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->includedCalls = $includedCalls;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getCustomerId(): ?int
    {
        return $this->customerId;
    }

    public function setCustomerId(?int $customerId): void
    {
        $this->customerId = $customerId;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        if (!in_array($status, self::VALID_STATUSES, true)) {
            throw new InvalidArgumentException('Invalid subscription status.');
        }

        $this->status = $status;
    }

    public function getStartDate(): ?DateTimeImmutable
    {
        return $this->startDate;
    }

    public function setStartDate(?DateTimeImmutable $startDate): void
    {
        $this->startDate = $startDate;
    }

    public function getEndDate(): ?DateTimeImmutable
    {
        return $this->endDate;
    }

    public function setEndDate(?DateTimeImmutable $endDate): void
    {
        $this->endDate = $endDate;
    }

    public function getIncludedCalls(): ?int
    {
        return $this->includedCalls;
    }

    public function setIncludedCalls(?int $includedCalls): void
    {
        if ($includedCalls !== null && $includedCalls < 0) {
            throw new InvalidArgumentException('Included calls cannot be negative.');
        }

        $this->includedCalls = $includedCalls;
    }

    public function isActive(): bool
    {
        if ($this->status !== 'active' || $this->startDate === null || $this->endDate === null) {
            return false;
        }

        $now = new DateTimeImmutable();

        return $this->startDate <= $now && $this->endDate >= $now;
    }

    public function countCallsThisYear(): int
    {
        if ($this->id === null) {
            throw new LogicException('A saved subscription is required to count assistance calls.');
        }

        if ($this->startDate === null || $this->endDate === null) {
            throw new LogicException('Subscription start and end dates are required to count assistance calls.');
        }

        $statement = Db::getConnection()->prepare(
            'SELECT COUNT(ac.id)
            FROM assistance_call ac
            INNER JOIN subscription_vehicle sv
                ON sv.id = ac.fk_subscription_vehicle_id
            WHERE sv.fk_subscription_id = :subscription_id
                AND ac.requested_at >= :start_date
                AND ac.requested_at <= :end_date
                AND ac.status <> :cancelled_status'
        );
        $statement->execute([
            ':subscription_id' => $this->id,
            ':start_date' => $this->startDate->format('Y-m-d H:i:s'),
            ':end_date' => $this->endDate->format('Y-m-d H:i:s'),
            ':cancelled_status' => 'cancelled',
        ]);

        return (int) $statement->fetchColumn();
    }

    // Start een abonnement van 1 jaar voor een klant (issue #19) en koppelt al zijn voertuigen eraan.
    // Wordt opgeroepen binnen de transactie van Customer::activate().
    // $vehicles: de voertuigen (Vehicle-objecten) die onder het abonnement vallen.
    // $paid = true: de betaling is ontvangen, dan bewaren we ook wanneer (kolom paid_at).
    public static function startForCustomer(int $customerId, array $vehicles, bool $paid): self
    {
        if ($vehicles === []) {
            throw new DomainException('Deze klant heeft nog geen voertuig.');
        }

        $start = new DateTimeImmutable();
        $subscription = new self(null, $customerId, 'active', $start, $start->modify('+1 year'), self::INCLUDED_CALLS);

        $connection = Db::getConnection();
        $statement = $connection->prepare(
            'INSERT INTO subscription (fk_customer_id, status, start_date, end_date, paid_at, vat_rate, included_calls)
            VALUES (:customer, :status, :start, :end, :paid_at, :vat, :calls)'
        );
        $statement->execute([
            ':customer' => $customerId,
            ':status' => 'active',
            ':start' => $start->format('Y-m-d H:i:s'),
            ':end' => $start->modify('+1 year')->format('Y-m-d H:i:s'),
            ':paid_at' => $paid ? $start->format('Y-m-d H:i:s') : null,
            ':vat' => self::VAT_RATE,
            ':calls' => self::INCLUDED_CALLS,
        ]);
        $subscription->setId((int) $connection->lastInsertId());

        // Elk voertuig van de klant valt onder dit abonnement (tabel subscription_vehicle).
        $link = $connection->prepare(
            'INSERT INTO subscription_vehicle (fk_vehicle_id, fk_subscription_id, discount_rate, annual_price_excl_vat)
            VALUES (:vehicle, :subscription, 0, :price)'
        );
        foreach ($vehicles as $vehicle) {
            $link->execute([
                ':vehicle' => $vehicle->getId(),
                ':subscription' => $subscription->getId(),
                ':price' => self::PRICE_EXCL_VAT,
            ]);
        }

        return $subscription;
    }

    // De jaarprijs excl. btw voor dit abonnement: €200 per voertuig.
    public static function priceForVehicles(int $vehicleCount): float
    {
        return self::PRICE_EXCL_VAT * $vehicleCount;
    }
}
