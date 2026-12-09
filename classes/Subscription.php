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
}
