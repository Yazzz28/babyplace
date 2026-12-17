<?php

namespace App\Controller;

use DateTimeImmutable;
use App\Entity\Creche;
use App\Entity\Calendar;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use App\Security\Voter\OwnerVoter;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ApiController extends AbstractController
{
    #[Route('/rdv/{id}/edit', name: 'rdv_event_edit', methods: ['PUT'])]
    #[IsGranted(OwnerVoter::OWNER, subject: 'calendar', statusCode: 404)]
    public function majEvent(?Calendar $calendar, Request $request, EntityManagerInterface $entityManager): Response
    {
         // on récupère les données
         // on inject en json

         $donnees = json_decode($request->getContent());

         $calendar->setTitle($donnees->title);
         $calendar->setDescription($donnees->description);
         $calendar->setStart(new DateTimeImmutable($donnees->start));
        if ($donnees->allDay) {
            $calendar->setEnd(new DateTimeImmutable($donnees->start));
        } else {
            $calendar->setEnd(new DateTimeImmutable($donnees->end));
        }
         $calendar->setAllDay($donnees->allDay);
         $calendar->setBackgroundColor($donnees->backgroundColor);
         $calendar->setTextColor($donnees->textColor);
         $calendar->setTitle($donnees->title);

         $entityManager->persist($calendar);
         $entityManager->flush();

        $data = $this->allEvent($calendar);

         return $this->render('agenda/agenda.html.twig', compact('data'));
    }

    private function allEvent(Calendar $calendar): string
    {
        // Only the events of the nursery that owns the edited event.
        $events = $calendar->getCreche()?->getCalendars() ?? [];
        //$creche = new Creche();
        //$var = $creche->getId();

        $rdvs = [];

        foreach ($events as $event) {
            $rdvs[] = [
                'id' => $event->getId(),
                'crecheId' => 1,
                'start' => $event->getStart()->format('Y-m-d H:i:s'),
                'end' => $event->getEnd()->format('Y-m-d H:i:s'),
                'title' => $event->getTitle(),
                'description' => $event->getDescription(),
                'backgroundColor' => $event->getBackgroundColor(),
                'textColor' => $event->getTextColor(),
                'allDay' => $event->getAllDay(),
            ];
        }
         $data = json_encode($rdvs);

         return $data;
    }
}
