<?php
declare(strict_types=1);

class Employee
{
    private ?int $id;
    private ?int $userId;
    private ?string $employeeNo;
    private bool $available;

    public function __construct(
        ?int $id = null,
        ?int $userId = null,
        ?string $employeeNo = null,
        bool $available = false
    ) {
        $this->id = $id;
        $this->userId = $userId;
        $this->employeeNo = $employeeNo;
        $this->available = $available;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getUserId(): ?int
    {
        return $this->userId;
    }

    public function setUserId(?int $userId): void
    {
        $this->userId = $userId;
    }

    public function getEmployeeNo(): ?string
    {
        return $this->employeeNo;
    }

    public function setEmployeeNo(?string $employeeNo): void
    {
        $this->employeeNo = $employeeNo;
    }

    public function isAvailable(): bool
    {
        return $this->available;
    }

    public function setAvailable(bool $available): void
    {
        if ($this->id === null) {
            throw new LogicException('A saved employee is required to update availability.');
        }

        $connection = Db::getConnection();
        $statement = $connection->prepare(
            'UPDATE employee
            SET is_available = :available
            WHERE id = :id'
        );
        $statement->execute([
            ':available' => (int) $available,
            ':id' => $this->id,
        ]);

        if ($statement->rowCount() === 0) {
            $checkStatement = $connection->prepare(
                'SELECT 1 FROM employee WHERE id = :id'
            );
            $checkStatement->execute([':id' => $this->id]);

            if ($checkStatement->fetchColumn() === false) {
                throw new OutOfRangeException('Employee not found.');
            }
        }

        $this->available = $available;
    }

    /**
     * @return self[]
     */
    public static function findAvailable(): array
    {
        $statement = Db::getConnection()->prepare(
            'SELECT id, fk_user_id, employee_no, is_available
            FROM employee
            WHERE is_available = :available
            ORDER BY id'
        );
        $statement->execute([':available' => 1]);

        $employees = [];

        while ($row = $statement->fetch()) {
            $employees[] = new self(
                (int) $row['id'],
                $row['fk_user_id'] === null ? null : (int) $row['fk_user_id'],
                $row['employee_no'],
                (bool) $row['is_available']
            );
        }

        return $employees;
    }

    public static function findIdByUserId(int $userId): ?int
    {
        if ($userId < 1) {
            throw new InvalidArgumentException('User id must be positive.');
        }

        $statement = Db::getConnection()->prepare(
            'SELECT id FROM employee WHERE fk_user_id = :user_id'
        );
        $statement->execute([':user_id' => $userId]);
        $employeeId = $statement->fetchColumn();

        return $employeeId === false ? null : (int) $employeeId;
    }

    public static function findByUserId(int $userId): ?self
    {
        if ($userId < 1) {
            throw new InvalidArgumentException('User id must be positive.');
        }

        $statement = Db::getConnection()->prepare(
            'SELECT id, fk_user_id, employee_no, is_available
            FROM employee
            WHERE fk_user_id = :user_id
            LIMIT 1'
        );
        $statement->execute([':user_id' => $userId]);
        $row = $statement->fetch();

        if ($row === false) {
            return null;
        }

        return new self(
            (int) $row['id'],
            $row['fk_user_id'] === null ? null : (int) $row['fk_user_id'],
            $row['employee_no'],
            (bool) $row['is_available']
        );
    }
}
