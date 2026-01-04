<?php

namespace App\Entity;

use App\Repository\BookRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Serializer\Annotation\Ignore; // DODANE: Import dla Ignore

#[ORM\Entity(repositoryClass: BookRepository::class)]
class Book
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: "Tytuł książki nie może być pusty.")]
    private ?string $title = null;

    #[ORM\Column]
    #[Assert\NotBlank(message: "Rok publikacji jest wymagany.")]
    #[Assert\GreaterThanOrEqual(0, message: "Rok publikacji nie może być ujemny.")]
    private ?int $year = null;

    #[ORM\ManyToOne(inversedBy: 'books')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotBlank(message: "Książka musi mieć przypisanego autora.")]
    private ?Author $author = null;

    /**
     * @var Collection<int, Copy>
     */
    #[ORM\OneToMany(mappedBy: 'book', targetEntity: Copy::class, orphanRemoval: true)]
    #[Ignore] // DODANE: Zapobiega Circular Reference przy relacji Książka -> Egzemplarz
    private Collection $copies;

    public function __construct()
    {
        $this->copies = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;
        return $this;
    }

    public function getYear(): ?int
    {
        return $this->year;
    }

    public function setYear(int $year): static
    {
        $this->year = $year;
        return $this;
    }

    public function getAuthor(): ?Author
    {
        return $this->author;
    }

    public function setAuthor(?Author $author): static
    {
        $this->author = $author;
        return $this;
    }

    /**
     * @return Collection<int, Copy>
     */
    public function getCopies(): Collection
    {
        return $this->copies;
    }

    public function addCopy(Copy $copy): static
    {
        if (!$this->copies->contains($copy)) {
            $this->copies->add($copy);
            $copy->setBook($this);
        }
        return $this;
    }

    public function removeCopy(Copy $copy): static
    {
        if ($this->copies->removeElement($copy)) {
            if ($copy->getBook() === $this) {
                $copy->setBook(null);
            }
        }
        return $this;
    }
}