<?php

namespace App\Entity;

use App\Repository\ProductRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
class Product
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80)]
    private string $name;

    #[ORM\Column(length: 80, unique: true)]
    private string $slug;

    #[ORM\Column]
    private int $price;

    #[ORM\Column(length: 80)]
    private string $image;

    #[ORM\Column(length: 500)]
    private string $legend;

    #[ORM\Column(type: 'decimal', precision: 4, scale: 1)]
    private string $lengthCm;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Category $category;

    public function __construct(string $name, string $slug, int $price, string $image, Category $category, string $legend, string $lengthCm)
    {
        $this->name = $name;
        $this->slug = $slug;
        $this->price = $price;
        $this->image = $image;
        $this->category = $category;
        $this->legend = $legend;
        $this->lengthCm = $lengthCm;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getPrice(): int
    {
        return $this->price;
    }

    public function getImage(): string
    {
        return $this->image;
    }

    public function getCategory(): Category
    {
        return $this->category;
    }

    public function getLegend(): string
    {
        return $this->legend;
    }

    public function getLengthCm(): string
    {
        return $this->lengthCm;
    }

    public function setLengthCm(string $lengthCm): void
    {
        $this->lengthCm = $lengthCm;
    }

    public function getLengthLabel(): string
    {
        $value = rtrim(rtrim($this->lengthCm, '0'), '.');

        return str_replace('.', ',', $value);
    }
}
