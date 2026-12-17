<?php

namespace App\Controller;

use App\Entity\Creche;
use App\Repository\CrecheRepository;
use App\Repository\CalendarRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use App\Security\Voter\OwnerVoter;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class AgendaController extends AbstractController
{
    use CurrentAccountTrait;

    #[Route('creche/gestion/agenda/{id}', name: 'app_agenda')]
    #[IsGranted(OwnerVoter::OWNER, subject: 'creche', statusCode: 404)]
    public function index(
        Creche $creche,
        CalendarRepository $calendarRepository,
        int $id,
        CrecheRepository $crecheRepository
    ): Response {
        if (!$this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        $events = $calendarRepository->findAll();
        $creche = $creche->getId();
        $rdvs = [];
        foreach ($events as $event) {
            if ($event->getCreche()->getId() === $creche) {
                $rdvs[] = [
                    'id' => $event->getId(),
                    'crecheId' => $creche,
                    'start' => $event->getStart()->format('Y-m-d H:i:s'),
                    'end' => $event->getEnd()->format('Y-m-d H:i:s'),
                    'title' => $event->getTitle(),
                    'description' => $event->getDescription(),
                    'backgroundColor' => $event->getBackgroundColor(),
                    'textColor' => $event->getTextColor(),
                    'allDay' => $event->getAllDay(),
                ];
            }
        }

        $data = json_encode($rdvs);
        return $this->render('agenda/agenda.html.twig', compact('data'));
    }

    #[Route('/creneaux', name: 'app_creneaux')]
    public function listReservation(CalendarRepository $calendarRepository): Response
    {
        $events = $this->currentCreche()?->getCalendars() ?? [];

        return $this->render('agenda/requests.html.twig', [
            "events" => $events
        ]);
    }
}
