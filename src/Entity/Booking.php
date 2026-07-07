<?php

namespace App\Entity;

use App\Repository\BookingRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BookingRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Booking
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private ?string $customerName = null;

    #[ORM\Column(length: 100)]
    private ?string $customerPhone = null;

    #[ORM\Column(length: 50)]
    private ?string $serviceType = null;

    #[ORM\Column]
    private ?float $weight = null;

    #[ORM\Column]
    private ?float $totalPrice = null;

    #[ORM\Column(length: 20)]
    private ?string $status = 'pending';

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $createdBy = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTime $pickupDate = null;

    private const PRICES = [
        'wash' => 30,
        'dry' => 25,
        'wash_dry' => 50,
        'wash_dry_fold' => 65,
    ];

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    #[ORM\PrePersist]
    #[ORM\PreUpdate]
    public function calculatePrice(): void
    {
        if ($this->serviceType && $this->weight && !$this->totalPrice) {
            $rate = self::PRICES[$this->serviceType] ?? 0;
            $this->totalPrice = $rate * $this->weight;
        }
    }

    public function getId(): ?int { return $this->id; }

    public function getCustomerName(): ?string { return $this->customerName; }
    public function setCustomerName(string $customerName): static { $this->customerName = $customerName; return $this; }

    public function getCustomerPhone(): ?string { return $this->customerPhone; }
    public function setCustomerPhone(string $customerPhone): static { $this->customerPhone = $customerPhone; return $this; }

    public function getServiceType(): ?string { return $this->serviceType; }
    public function setServiceType(string $serviceType): static { $this->serviceType = $serviceType; return $this; }

    public function getWeight(): ?float { return $this->weight; }
    public function setWeight(float $weight): static { $this->weight = $weight; return $this; }

    public function getTotalPrice(): ?float { return $this->totalPrice; }
    public function setTotalPrice(float $totalPrice): static { $this->totalPrice = $totalPrice; return $this; }

    public function getStatus(): ?string { return $this->status; }
    public function setStatus(string $status): static { $this->status = $status; return $this; }

    public function getCreatedBy(): ?User { return $this->createdBy; }
    public function setCreatedBy(?User $createdBy): static { $this->createdBy = $createdBy; return $this; }

    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $createdAt): static { $this->createdAt = $createdAt; return $this; }

    public function getPickupDate(): ?\DateTime { return $this->pickupDate; }
    public function setPickupDate(?\DateTime $pickupDate): static { $this->pickupDate = $pickupDate; return $this; }

    public function getServiceTypeLabel(): string
    {
        return match($this->serviceType) {
            'wash' => 'Wash Only',
            'dry' => 'Dry Only',
            'wash_dry' => 'Wash & Dry',
            'wash_dry_fold' => 'Wash, Dry & Fold',
            default => $this->serviceType,
        };
    }
}