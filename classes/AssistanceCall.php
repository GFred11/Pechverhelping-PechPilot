<?php
declare(strict_types=1);

class AssistanceCall
{
    private const VALID_STATUSES = [
        'requested',
        'assigned',
        'en_route',
        'on_site',
        'completed',
        'cancelled',
    ];

    private const VALID_RESOLUTION_TYPES = ['repaired', 'towed', 'none'];

    private ?int $id = null;
    private ?int $subscriptionVehicleId = null;
    private ?int $employeeId = null;
    private string $status = 'requested';
    private ?DateTimeImmutable $requestedAt = null;
    private ?DateTimeImmutable $acceptedAt = null;
    private ?DateTimeImmutable $completedAt = null;
    private ?DateTimeImmutable $cancelledAt = null;
    private ?string $breakdownAddress = null;
    private ?float $latitude = null;
    private ?float $longitude = null;
    private ?string $problemDescription = null;
    private ?int $callNoInYear = null;
    private ?float $extraFeeInclVat = null;
    private ?string $resolutionType = 'none';
    private ?string $towDestination = null;
    private ?string $resolutionNotes = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getSubscriptionVehicleId(): ?int
    {
        return $this->subscriptionVehicleId;
    }

    public function setSubscriptionVehicleId(?int $subscriptionVehicleId): void
    {
        $this->subscriptionVehicleId = $subscriptionVehicleId;
    }

    public function getEmployeeId(): ?int
    {
        return $this->employeeId;
    }

    public function setEmployeeId(?int $employeeId): void
    {
        $this->employeeId = $employeeId;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        if (!in_array($status, self::VALID_STATUSES, true)) {
            throw new InvalidArgumentException('Invalid assistance call status.');
        }

        $this->status = $status;
    }

    public function getRequestedAt(): ?DateTimeImmutable
    {
        return $this->requestedAt;
    }

    public function setRequestedAt(?DateTimeImmutable $requestedAt): void
    {
        $this->requestedAt = $requestedAt;
    }

    public function getAcceptedAt(): ?DateTimeImmutable
    {
        return $this->acceptedAt;
    }

    public function setAcceptedAt(?DateTimeImmutable $acceptedAt): void
    {
        $this->acceptedAt = $acceptedAt;
    }

    public function getCompletedAt(): ?DateTimeImmutable
    {
        return $this->completedAt;
    }

    public function setCompletedAt(?DateTimeImmutable $completedAt): void
    {
        $this->completedAt = $completedAt;
    }

    public function getCancelledAt(): ?DateTimeImmutable
    {
        return $this->cancelledAt;
    }

    public function setCancelledAt(?DateTimeImmutable $cancelledAt): void
    {
        $this->cancelledAt = $cancelledAt;
    }

    public function getBreakdownAddress(): ?string
    {
        return $this->breakdownAddress;
    }

    public function setBreakdownAddress(?string $breakdownAddress): void
    {
        $this->breakdownAddress = $breakdownAddress;
    }

    public function getLatitude(): ?float
    {
        return $this->latitude;
    }

    public function setLatitude(?float $latitude): void
    {
        $this->latitude = $latitude;
    }

    public function getLongitude(): ?float
    {
        return $this->longitude;
    }

    public function setLongitude(?float $longitude): void
    {
        $this->longitude = $longitude;
    }

    public function getProblemDescription(): ?string
    {
        return $this->problemDescription;
    }

    public function setProblemDescription(?string $problemDescription): void
    {
        $this->problemDescription = $problemDescription;
    }

    public function getCallNoInYear(): ?int
    {
        return $this->callNoInYear;
    }

    public function setCallNoInYear(?int $callNoInYear): void
    {
        $this->callNoInYear = $callNoInYear;
    }

    public function getExtraFeeInclVat(): ?float
    {
        return $this->extraFeeInclVat;
    }

    public function setExtraFeeInclVat(?float $extraFeeInclVat): void
    {
        $this->extraFeeInclVat = $extraFeeInclVat;
    }

    public function getResolutionType(): ?string
    {
        return $this->resolutionType;
    }

    public function setResolutionType(?string $resolutionType): void
    {
        if ($resolutionType !== null && !in_array($resolutionType, self::VALID_RESOLUTION_TYPES, true)) {
            throw new InvalidArgumentException('Invalid assistance call resolution type.');
        }

        $this->resolutionType = $resolutionType;
    }

    public function getTowDestination(): ?string
    {
        return $this->towDestination;
    }

    public function setTowDestination(?string $towDestination): void
    {
        $this->towDestination = $towDestination;
    }

    public function getResolutionNotes(): ?string
    {
        return $this->resolutionNotes;
    }

    public function setResolutionNotes(?string $resolutionNotes): void
    {
        $this->resolutionNotes = $resolutionNotes;
    }

    public function save(): void
    {
        $values = [
            ':fk_subscription_vehicle_id' => $this->subscriptionVehicleId,
            ':fk_employee_id' => $this->employeeId,
            ':status' => $this->status,
            ':requested_at' => self::formatDate($this->requestedAt),
            ':accepted_at' => self::formatDate($this->acceptedAt),
            ':completed_at' => self::formatDate($this->completedAt),
            ':cancelled_at' => self::formatDate($this->cancelledAt),
            ':breakdown_address' => $this->breakdownAddress,
            ':latitude' => $this->latitude,
            ':longitude' => $this->longitude,
            ':problem_description' => $this->problemDescription,
            ':call_no_in_year' => $this->callNoInYear,
            ':extra_fee_incl_vat' => $this->extraFeeInclVat,
            ':resolution_type' => $this->resolutionType,
            ':tow_destination' => $this->towDestination,
            ':resolution_notes' => $this->resolutionNotes,
        ];
        $columns = array_map(
            static fn (string $placeholder): string => substr($placeholder, 1),
            array_keys($values)
        );
        $connection = Db::getConnection();

        if ($this->id === null) {
            $sql = 'INSERT INTO assistance_call (' . implode(', ', $columns) . ')
                VALUES (' . implode(', ', array_keys($values)) . ')';
            $connection->prepare($sql)->execute($values);
            $this->id = (int) $connection->lastInsertId();

            return;
        }

        $assignments = array_map(
            static fn (string $placeholder): string => substr($placeholder, 1) . ' = ' . $placeholder,
            array_keys($values)
        );
        $values[':id'] = $this->id;
        $statement = $connection->prepare(
            'UPDATE assistance_call SET ' . implode(', ', $assignments) . ' WHERE id = :id'
        );
        $statement->execute($values);

        if ($statement->rowCount() === 0) {
            $checkStatement = $connection->prepare('SELECT 1 FROM assistance_call WHERE id = :id');
            $checkStatement->execute([':id' => $this->id]);

            if ($checkStatement->fetchColumn() === false) {
                throw new OutOfRangeException('Assistance call not found.');
            }
        }
    }

    public static function findById(int $id): ?self
    {
        if ($id < 1) {
            throw new InvalidArgumentException('Assistance call id must be positive.');
        }

        $statement = Db::getConnection()->prepare(
            'SELECT * FROM assistance_call WHERE id = :id'
        );
        $statement->execute([':id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : self::fromRow($row);
    }

    /**
     * @return self[]
     */
    public static function findOpen(): array
    {
        $statement = Db::getConnection()->prepare(
            'SELECT * FROM assistance_call
            WHERE status IN (:requested_status, :legacy_open_status)
            ORDER BY requested_at ASC'
        );
        $statement->execute([
            ':requested_status' => 'requested',
            ':legacy_open_status' => 'open',
        ]);

        $calls = [];
        while ($row = $statement->fetch()) {
            $calls[] = self::fromRow($row);
        }

        return $calls;
    }

    /**
     * Actieve oproepen met klant, voertuig en pechverhelper erbij, oudste eerst.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function findOpenWithDetails(): array
    {
        // LEFT JOIN: een oproep blijft zichtbaar, ook als klant of voertuig ontbreekt.
        $statement = Db::getConnection()->prepare(
            'SELECT ac.id, ac.status, ac.breakdown_address, ac.problem_description,
                ac.call_no_in_year, ac.extra_fee_incl_vat, ac.requested_at,
                TIMESTAMPDIFF(MINUTE, ac.requested_at, NOW()) AS waiting_minutes,
                u.first_name, u.last_name, u.phone,
                v.brand, v.model, v.licence_plate,
                eu.first_name AS helper_first, eu.last_name AS helper_last
            FROM assistance_call ac
            LEFT JOIN subscription_vehicle sv ON sv.id = ac.fk_subscription_vehicle_id
            LEFT JOIN vehicle v ON v.id = sv.fk_vehicle_id
            LEFT JOIN customer c ON c.id = v.fk_customer_id
            LEFT JOIN users u ON u.id = c.fk_user_id
            LEFT JOIN employee e ON e.id = ac.fk_employee_id
            LEFT JOIN users eu ON eu.id = e.fk_user_id
            WHERE ac.status IN (\'requested\', \'open\', \'assigned\', \'accepted\', \'en_route\', \'on_site\')
            ORDER BY ac.requested_at ASC'
        );
        $statement->execute();

        $calls = [];
        while ($row = $statement->fetch()) {
            $calls[] = [
                'id' => (int) $row['id'],
                'status' => self::normalizeStoredStatus($row['status']),
                'helperName' => trim($row['helper_first'] . ' ' . $row['helper_last']),
                'requestedAt' => $row['requested_at'],
                'customerName' => trim($row['first_name'] . ' ' . $row['last_name']),
                'phone' => $row['phone'],
                'vehicle' => trim($row['brand'] . ' ' . $row['model']),
                'licencePlate' => $row['licence_plate'],
                'address' => $row['breakdown_address'],
                'problem' => $row['problem_description'],
                'waitingMinutes' => $row['waiting_minutes'] === null
                    ? null
                    : max(0, (int) $row['waiting_minutes']),
                'callNoInYear' => $row['call_no_in_year'] === null ? null : (int) $row['call_no_in_year'],
                'extraFeeInclVat' => (float) $row['extra_fee_incl_vat'],
            ];
        }

        return $calls;
    }

    /**
     * Toegewezen oproepen van de ingelogde dépanneur.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function findAssignedForEmployee(int $employeeId): array
    {
        if ($employeeId < 1) {
            throw new InvalidArgumentException('Employee id must be positive.');
        }

        $statement = Db::getConnection()->prepare(
            'SELECT id, breakdown_address, problem_description, requested_at,
                TIMESTAMPDIFF(MINUTE, requested_at, NOW()) AS waiting_minutes
            FROM assistance_call
            WHERE fk_employee_id = :employee_id
                AND status = :assigned_status
            ORDER BY requested_at DESC'
        );
        $statement->execute([
            ':employee_id' => $employeeId,
            ':assigned_status' => 'assigned',
        ]);

        $calls = [];
        while ($row = $statement->fetch()) {
            $calls[] = [
                'id' => (int) $row['id'],
                'address' => $row['breakdown_address'],
                'problem' => $row['problem_description'],
                'requestedAt' => $row['requested_at'],
                'waitingMinutes' => $row['waiting_minutes'] === null
                    ? null
                    : max(0, (int) $row['waiting_minutes']),
            ];
        }

        return $calls;
    }

    /**
     * De eerste actieve oproep van een dépanneur.
     *
     * @return array<string, mixed>|null
     */
    public static function findActiveForEmployee(int $employeeId): ?array
    {
        if ($employeeId < 1) {
            throw new InvalidArgumentException('Employee id must be positive.');
        }

        $statement = Db::getConnection()->prepare(
            'SELECT ac.id, ac.status, ac.breakdown_address, ac.problem_description,
                ac.requested_at, ac.accepted_at,
                TIMESTAMPDIFF(MINUTE, ac.requested_at, NOW()) AS elapsed_minutes,
                u.first_name, u.last_name, u.phone
            FROM assistance_call ac
            LEFT JOIN subscription_vehicle sv ON sv.id = ac.fk_subscription_vehicle_id
            LEFT JOIN vehicle v ON v.id = sv.fk_vehicle_id
            LEFT JOIN customer c ON c.id = v.fk_customer_id
            LEFT JOIN users u ON u.id = c.fk_user_id
            WHERE ac.fk_employee_id = :employee_id
                AND ac.status IN (:assigned_status, :en_route_status, :on_site_status)
            ORDER BY ac.requested_at DESC
            LIMIT 1'
        );
        $statement->execute([
            ':employee_id' => $employeeId,
            ':assigned_status' => 'assigned',
            ':en_route_status' => 'en_route',
            ':on_site_status' => 'on_site',
        ]);
        $row = $statement->fetch();

        if ($row === false) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'status' => self::normalizeStoredStatus($row['status']),
            'customerName' => trim($row['first_name'] . ' ' . $row['last_name']),
            'phone' => $row['phone'],
            'address' => $row['breakdown_address'],
            'problem' => $row['problem_description'],
            'requestedAt' => $row['requested_at'],
            'acceptedAt' => $row['accepted_at'],
            'elapsedMinutes' => $row['elapsed_minutes'] === null
                ? null
                : max(0, (int) $row['elapsed_minutes']),
        ];
    }

    public static function setStatusForEmployee(int $callId, int $employeeId, string $status): void
    {
        if ($callId < 1 || $employeeId < 1) {
            throw new InvalidArgumentException('Call and employee ids must be positive.');
        }
        if (!in_array($status, self::VALID_STATUSES, true)) {
            throw new InvalidArgumentException('Invalid assistance call status.');
        }

        $statement = Db::getConnection()->prepare(
            'UPDATE assistance_call
            SET status = :status
            WHERE id = :call_id
                AND fk_employee_id = :employee_id'
        );
        $statement->execute([
            ':status' => $status,
            ':call_id' => $callId,
            ':employee_id' => $employeeId,
        ]);

        if ($statement->rowCount() === 0) {
            throw new OutOfRangeException('Actieve oproep niet gevonden.');
        }
    }

    /**
     * Cijfers voor de kaarten boven de lijst met oproepen.
     *
     * @return array{active: int, today: int, completedToday: int}
     */
    public static function dispatchStats(): array
    {
        // Actief = nog niet afgerond of geannuleerd (met de oude statusnamen erbij).
        $row = Db::getConnection()->query(
            "SELECT
                SUM(status IN ('requested', 'open', 'assigned', 'accepted', 'en_route', 'on_site')) AS active,
                SUM(DATE(requested_at) = CURDATE()) AS today,
                SUM(DATE(requested_at) = CURDATE() AND status IN ('completed', 'solved')) AS completed_today
            FROM assistance_call"
        )->fetch();

        // SUM geeft NULL bij een lege tabel; (int) maakt daar 0 van.
        return [
            'active' => (int) $row['active'],
            'today' => (int) $row['today'],
            'completedToday' => (int) $row['completed_today'],
        ];
    }

    private static function fromRow(array $row): self
    {
        $call = new self();
        $call->id = (int) $row['id'];
        $call->subscriptionVehicleId = $row['fk_subscription_vehicle_id'] === null
            ? null
            : (int) $row['fk_subscription_vehicle_id'];
        $call->employeeId = $row['fk_employee_id'] === null ? null : (int) $row['fk_employee_id'];
        $call->status = self::normalizeStoredStatus($row['status']);
        $call->requestedAt = self::parseDate($row['requested_at']);
        $call->acceptedAt = self::parseDate($row['accepted_at']);
        $call->completedAt = self::parseDate($row['completed_at']);
        $call->cancelledAt = self::parseDate($row['cancelled_at']);
        $call->breakdownAddress = $row['breakdown_address'];
        $call->latitude = $row['latitude'] === null ? null : (float) $row['latitude'];
        $call->longitude = $row['longitude'] === null ? null : (float) $row['longitude'];
        $call->problemDescription = $row['problem_description'];
        $call->callNoInYear = $row['call_no_in_year'] === null ? null : (int) $row['call_no_in_year'];
        $call->extraFeeInclVat = $row['extra_fee_incl_vat'] === null
            ? null
            : (float) $row['extra_fee_incl_vat'];
        $call->resolutionType = $row['resolution_type'];
        $call->towDestination = $row['tow_destination'];
        $call->resolutionNotes = $row['resolution_notes'];

        return $call;
    }

    private static function normalizeStoredStatus(?string $status): string
    {
        if ($status === null) {
            throw new UnexpectedValueException('Assistance call status cannot be null.');
        }

        $legacyStatuses = [
            'open' => 'requested',
            'accepted' => 'assigned',
            'solved' => 'completed',
        ];
        $status = $legacyStatuses[$status] ?? $status;

        if (!in_array($status, self::VALID_STATUSES, true)) {
            throw new UnexpectedValueException('Unknown assistance call status in database.');
        }

        return $status;
    }

    private static function parseDate(?string $date): ?DateTimeImmutable
    {
        return $date === null ? null : new DateTimeImmutable($date);
    }

    private static function formatDate(?DateTimeImmutable $date): ?string
    {
        return $date === null ? null : $date->format('Y-m-d H:i:s');
    }
}
