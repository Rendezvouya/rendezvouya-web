<?php

declare(strict_types=1);

class ProductModel
{
    private int $id = 0;
    private int $categoryId = 0;
    private string $categoryName = '';
    private string $name = '';
    private string $sku = '';
    private float $priceTnd = 0.0;
    private int $stock = 0;
    private bool $cnamReimbursable = false;
    private string $description = '';
    private string $createdAt = '';

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getCategoryId(): int { return $this->categoryId; }
    public function setCategoryId(int $categoryId): void { $this->categoryId = $categoryId; }

    public function getCategoryName(): string { return $this->categoryName; }
    public function setCategoryName(string $categoryName): void { $this->categoryName = $categoryName; }

    public function getName(): string { return $this->name; }
    public function setName(string $name): void { $this->name = $name; }

    public function getSku(): string { return $this->sku; }
    public function setSku(string $sku): void { $this->sku = $sku; }

    public function getPriceTnd(): float { return $this->priceTnd; }
    public function setPriceTnd(float $priceTnd): void { $this->priceTnd = $priceTnd; }

    public function getStock(): int { return $this->stock; }
    public function setStock(int $stock): void { $this->stock = $stock; }

    public function isCnamReimbursable(): bool { return $this->cnamReimbursable; }
    public function setCnamReimbursable(bool $cnamReimbursable): void { $this->cnamReimbursable = $cnamReimbursable; }

    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): void { $this->description = $description; }

    public function getCreatedAt(): string { return $this->createdAt; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }

    public static function fromArray(array $row): self
    {
        $product = new self();
        $product->setId((int) ($row['id'] ?? 0));
        $product->setCategoryId((int) ($row['category_id'] ?? 0));
        $product->setCategoryName((string) ($row['category_name'] ?? ''));
        $product->setName((string) ($row['name'] ?? ''));
        $product->setSku((string) ($row['sku'] ?? ''));
        $product->setPriceTnd((float) ($row['price_tnd'] ?? 0.0));
        $product->setStock((int) ($row['stock'] ?? 0));
        $product->setCnamReimbursable((bool) ($row['cnam_reimbursable'] ?? false));
        $product->setDescription((string) ($row['description'] ?? ''));
        $product->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $product;
    }
}
