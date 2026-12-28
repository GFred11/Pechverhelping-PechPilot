<?php
declare(strict_types=1);

// Een factuur (tabel `invoice`) met haar factuurlijnen (tabel `invoice_line`).
// Issue #19: bij het activeren van een klant krijgt die een factuur voor het jaarabonnement:
//   €200 excl. btw + 21% btw (€42) = €242 incl. btw. Die bedragen worden hier in PHP berekend.
class Invoice
{
    private const PAYMENT_DAYS = 30;   // binnen 30 dagen te betalen

    private ?int $id = null;
    private string $invoiceNo = '';
    private int $customerId = 0;
    private float $subtotalExclVat = 0.0;
    private float $vatAmount = 0.0;
    private float $totalInclVat = 0.0;
    private ?DateTimeImmutable $invoiceDate = null;
    private ?DateTimeImmutable $dueDate = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getInvoiceNo(): string
    {
        return $this->invoiceNo;
    }

    public function getCustomerId(): int
    {
        return $this->customerId;
    }

    public function getSubtotalExclVat(): float
    {
        return $this->subtotalExclVat;
    }

    public function getVatAmount(): float
    {
        return $this->vatAmount;
    }

    public function getTotalInclVat(): float
    {
        return $this->totalInclVat;
    }

    public function getInvoiceDate(): ?DateTimeImmutable
    {
        return $this->invoiceDate;
    }

    public function getDueDate(): ?DateTimeImmutable
    {
        return $this->dueDate;
    }

    // De btw op een bedrag, afgerond op 2 cijfers: 200 aan 21% → 42.00
    public static function calculateVat(float $amountExclVat, float $vatRate): float
    {
        if ($amountExclVat < 0 || $vatRate < 0) {
            throw new InvalidArgumentException('Bedrag en btw-percentage mogen niet negatief zijn.');
        }
        return round($amountExclVat * $vatRate / 100, 2);
    }

    // Maakt een factuur met één lijn voor een abonnement, en geeft ze terug.
    // Bv. 1 voertuig: 1 × €200 = €200 excl. btw, + 21% btw = €242.
    // $paid = true: de admin heeft de betaling al ontvangen → status 'paid' + een rij in `payment`.
    // Wordt opgeroepen binnen de transactie van Customer::activate().
    public static function createForSubscription(
        int $customerId,
        int $subscriptionId,
        string $description,
        int $quantity,
        float $unitPriceExclVat,
        float $vatRate,
        bool $paid
    ): self {
        if ($quantity < 1) {
            throw new InvalidArgumentException('Een factuurlijn heeft minstens 1 stuk.');
        }

        $invoice = new self();
        $invoice->customerId = $customerId;
        $invoice->subtotalExclVat = round($unitPriceExclVat * $quantity, 2);
        $invoice->vatAmount = self::calculateVat($invoice->subtotalExclVat, $vatRate);
        $invoice->totalInclVat = round($invoice->subtotalExclVat + $invoice->vatAmount, 2);
        $invoice->invoiceDate = new DateTimeImmutable();
        $invoice->dueDate = $invoice->invoiceDate->modify('+' . self::PAYMENT_DAYS . ' days');

        $connection = Db::getConnection();

        $statement = $connection->prepare(
            'INSERT INTO invoice (fk_customer_id, invoice_date, due_date,
                subtotal_excl_vat, vat_amount, total_incl_vat, status)
            VALUES (:customer, :date, :due, :subtotal, :vat, :total, :status)'
        );
        $statement->execute([
            ':customer' => $customerId,
            ':date' => $invoice->invoiceDate->format('Y-m-d H:i:s'),
            ':due' => $invoice->dueDate->format('Y-m-d H:i:s'),
            ':subtotal' => $invoice->subtotalExclVat,
            ':vat' => $invoice->vatAmount,
            ':total' => $invoice->totalInclVat,
            ':status' => $paid ? 'paid' : 'open',
        ]);
        $invoice->id = (int) $connection->lastInsertId();

        // Het factuurnummer maken we uit het id van de factuur: elk id is uniek, dus ook het nummer
        // (ook als twee admins tegelijk activeren). Bv. id 12 in 2026 → PP-2026-0012.
        $invoice->invoiceNo = 'PP-' . $invoice->invoiceDate->format('Y') . '-' . sprintf('%04d', $invoice->id);
        $number = $connection->prepare('UPDATE invoice SET invoice_no = :no WHERE id = :id');
        $number->execute([':no' => $invoice->invoiceNo, ':id' => $invoice->id]);

        $line = $connection->prepare(
            'INSERT INTO invoice_line (fk_invoice_id, fk_subscription_id, description, quantity,
                unit_price_excl_vat, vat_rate, total_excl_vat)
            VALUES (:invoice, :subscription, :description, :quantity, :price, :rate, :total)'
        );
        $line->execute([
            ':invoice' => $invoice->id,
            ':subscription' => $subscriptionId,
            ':description' => $description . ($quantity === 1 ? ' (1 voertuig)' : ' (' . $quantity . ' voertuigen)'),
            ':quantity' => $quantity,
            ':price' => round($unitPriceExclVat, 2),
            ':rate' => $vatRate,
            ':total' => $invoice->subtotalExclVat,
        ]);

        if ($paid) {
            // De admin registreert de betaling (geen online betaling, zie docs/ANALYSE.md vraag 3).
            $payment = $connection->prepare(
                'INSERT INTO payment (fk_invoice_id, paid_at, amount, method, reference)
                VALUES (:invoice, :paid_at, :amount, :method, :reference)'
            );
            $payment->execute([
                ':invoice' => $invoice->id,
                ':paid_at' => $invoice->invoiceDate->format('Y-m-d H:i:s'),
                ':amount' => $invoice->totalInclVat,
                ':method' => 'transfer',
                ':reference' => 'Ontvangen bij activatie (Bancontact / overschrijving)',
            ]);
        }

        return $invoice;
    }
}
