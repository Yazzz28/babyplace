<?php

namespace App\Entity;

use App\Repository\ScheduleRepository;
use Symfony\Component\Validator\Constraints as Assert;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ScheduleRepository::class)]
class Schedule
{
    public const DAYS = [
        'Monday' => 'Lundi',
        'Tuesday' => 'Mardi',
        'Wednesday' => 'Mercredi',
        'Thursday' => 'Jeudi',
        'Friday' => 'Vendredi',
        'Saturday' => 'Samedi',
        'Sunday' => 'Dimanche',
    ];
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Veuillez renseigner les jours d\'ouverture de la crèche')]
    private ?string $weekdays = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Veuillez renseigner les horaires d\'ouverture de la crèche')]
    private ?string $openingHours = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Veuillez renseigner les horaires de fermeture de la crèche')]
    private ?string $closingHours = null;

    #[ORM\ManyToOne(inversedBy: 'schedule', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false)]
    private ?Creche $creche = null;



    public function getId(): ?int
    {
        return $this->id;
    }

    public function getWeekdays(): ?string
    {
        return $this->weekdays;
    }

    public function setWeekdays(string $weekdays): static
    {
        $this->weekdays = $weekdays;

        return $this;
    }

    public function getOpeningHours(): ?string
    {
        return $this->openingHours;
    }

    public function setOpeningHours(string $openingHours): static
    {
        $this->openingHours = $openingHours;

        return $this;
    }

    public function getClosingHours(): ?string
    {
        return $this->closingHours;
    }

    public function setClosingHours(string $closingHours): static
    {
        $this->closingHours = $closingHours;

        return $this;
    }

    public function getCreche(): ?Creche
    {
        return $this->creche;
    }

    public function setCreche(Creche $creche): static
    {
        $this->creche = $creche;

        return $this;
    }
}
