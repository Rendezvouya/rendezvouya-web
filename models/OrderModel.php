<?php

declare(strict_types=1);

class OrderModel
{
    private int $id = 0;
    private int $userId = 0;
    private string $customerName = '';
    private string $customerPhone = '';
    private string $governorate = '';
    private string $deliveryAddress = '';
    private string $paymentMethod = 'card';
    private string $cardHolder = '';
    private string $cardLast4 = '';
    private float $totalTnd = 0.0;
    private string $status = 'paid';
    private string $itemsSummary = '';
    private string $createdAt = '';

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getUserId(): int { return $this->userId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }

    public function getCustomerName(): string { return $this->customerName; }
    public function setCustomerName(string $customerName): void { $this->customerName = $customerName; }

    public function getCustomerPhone(): string { return $this->customerPhone; }
    public function setCustomerPhone(string $customerPhone): void { $this->customerPhone = $customerPhone; }

    public function getGovernorate(): string { return $this->governorate; }
    public function setGovernorate(string $governorate): void { $this->governorate = $governorate; }

    public function getDeliveryAddress(): string { return $this->deliveryAddress; }
    public function setDeliveryAddress(string $deliveryAddress): void { $this->deliveryAddress = $deliveryAddress; }

    public function getPaymentMethod(): string { return $this->paymentMethod; }
    public function setPaymentMethod(string $paymentMethod): void { $this->paymentMethod = $paymentMethod; }

    public function getCardHolder(): string { return $this->cardHolder; }
    public function setCardHolder(string $cardHolder): void { $this->cardHolder = $cardHolder; }

    public function getCardLast4(): string { return $this->cardLast4; }
    public function setCardLast4(string $cardLast4): void { $this->cardLast4 = $cardLast4; }

    public function getTotalTnd(): float { return $this->totalTnd; }
    public function setTotalTnd(float $totalTnd): void { $this->totalTnd = $totalTnd; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }

    public function getItemsSummary(): string { return $this->itemsSummary; }
    public function setItemsSummary(string $itemsSummary): void { $this->itemsSummary = $itemsSummary; }

    public function getCreatedAt(): string { return $this->createdAt; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }

    public static function fromArray(array $row): self
    {
        $order = new self();
        $order->setId((int) ($row['id'] ?? 0));
        $order->setUserId((int) ($row['user_id'] ?? 0));
        $order->setCustomerName((string) ($row['customer_name'] ?? ''));
        $order->setCustomerPhone((string) ($row['customer_phone'] ?? ''));
        $order->setGovernorate((string) ($row['governorate'] ?? ''));
        $order->setDeliveryAddress((string) ($row['delivery_address'] ?? ''));
        $order->setPaymentMethod((string) ($row['payment_method'] ?? 'card'));
        $order->setCardHolder((string) ($row['card_holder'] ?? ''));
        $order->setCardLast4((string) ($row['card_last4'] ?? ''));
        $order->setTotalTnd((float) ($row['total_tnd'] ?? 0.0));
        $order->setStatus((string) ($row['status'] ?? 'paid'));
        $order->setItemsSummary((string) ($row['items_summary'] ?? ''));
        $order->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $order;
    }
}
