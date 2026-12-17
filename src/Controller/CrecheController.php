<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Creche;
use App\Entity\Schedule;
use App\Entity\Team;
use App\Form\PhotoType;
use App\Form\TeamType;
use App\Form\CrecheType;
use App\Form\ScheduleType;
use App\Repository\ChildRepository;
use App\Repository\CrecheRepository;
use App\Repository\FamilyRepository;
use App\Repository\CalendarRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Form\RegistrationCrecheType;
use App\Repository\ReservationRepository;
use App\Repository\AdministrationRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use App\Security\Voter\OwnerVoter;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/creche', name: 'creche_')]
class CrecheController extends AbstractController
{
    use CurrentAccountTrait;

    #[Route('/inscription', methods: ['GET', 'POST'], name: 'registration')]
    public function register(Request $request, EntityManagerInterface $entityManager): Response
    {
        if (!$this->getUser()) {
            return $this->redirectToRoute('app_home');
        } elseif (in_array('ROLE_CRECHE', $this->getUser()->getRoles()) && $this->getUser()->getCreche()) {
            return $this->redirectToRoute('creche_edit_index', ['id' => $this->getUser()->getCreche()->getId()]);
        }
        $form = $this->createForm(RegistrationCrecheType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

            // Créez et persistez la crèche
            $creche = $data['creche'];
            $creche->setUser($this->getUser());
            $entityManager->persist($creche);

            // Créez et persistez les photos
            $photos = $data['photo'];
            foreach ($photos as $photo) {
                $photo->setCreche($creche);
                $entityManager->persist($photo);
            }

            // Créez et persistez l'horaire
            $schedules = $data['schedules'];
            foreach ($schedules as $schedule) {
                $schedule->setCreche($creche);
                $entityManager->persist($schedule);
            }

            // Créez et persistez l'équipe
            foreach ($data['teams'] as $team) {
                $team->setCreche($creche);
                $entityManager->persist($team);
            }
            $entityManager->flush();

            return $this->redirectToRoute('creche_edit_index', ['id' => $creche->getId()]);
        }

        return $this->render('registration_creche/index.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    // Vue d'ensemble

    #[Route('/gestion/{id}', methods: ['GET', 'POST'], name: 'edit_index')]
    public function editIndex(
        CrecheRepository $crecheRepository,
        FamilyRepository $familyRepository,
        ReservationRepository $reservationRepo,
        CalendarRepository $calendarRepository,
        ChildRepository $childRepository,
        AdministrationRepository $administrationRepo
    ): Response {
        if (!$this->getUser()) {
            return $this->redirectToRoute('app_home');
        }
        $creche = $crecheRepository->findOneBy(['user' => $this->getUser()]);
        $family = [];
        $reservations = $reservationRepo->findBy([
            'creche' => $this->getUser()->getCreche()->getId()], ['id' => 'DESC'], 1);

        return $this->render('creche/editIndex.html.twig', [
            'reservations' => $reservations,
            'family' => $family,
            'creche' => $creche,
        ]);
    }

    #[Route('/gestion/info/{id}', methods: ['GET', 'POST'], name: 'edit_creche')]
    #[IsGranted(OwnerVoter::OWNER, subject: 'creche', statusCode: 404)]
    public function editCreche(Creche $creche, Request $request, EntityManagerInterface $entityManager): Response
    {
        if (!$this->getUser()) {
            return $this->redirectToRoute('app_home');
        }
        $form = $this->createForm(CrecheType::class, $creche);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('creche_edit_index', ['id' => $creche->getId()]);
        }

        return $this->render('creche/edit/creche.html.twig', [
            'form' => $form->createView(),
            'creche' => $creche,
        ]);
    }

    #[Route('/gestion/planning/{id}', methods: ['GET', 'POST'], name: 'edit_schedule')]
    #[IsGranted(OwnerVoter::OWNER, subject: 'creche', statusCode: 404)]
    public function editSchedule(Creche $creche, Request $request, EntityManagerInterface $entityManager): Response
    {
        // A nursery has at most one schedule: created on first save.
        $schedule = $creche->getSchedule() ?? (new Schedule())->setCreche($creche);
        $form = $this->createForm(ScheduleType::class, $schedule);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($schedule);
            $entityManager->flush();

            return $this->redirectToRoute('creche_edit_index', ['id' => $creche->getId()]);
        }

        return $this->render('creche/edit/schedule.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/gestion/photo/{id}', methods: ['GET', 'POST'], name: 'edit_photo')]
    #[IsGranted(OwnerVoter::OWNER, subject: 'creche', statusCode: 404)]
    public function editPhoto(Creche $creche, Request $request, EntityManagerInterface $entityManager): Response
    {
        if (!$this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        $form = $this->createForm(PhotoType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('creche_edit_index', ['id' => $creche->getId()]);
        }

        return $this->render('creche/edit/photos.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/gestion/equipe/{id}', methods: ['GET', 'POST'], name: 'edit_team')]
    #[IsGranted(OwnerVoter::OWNER, subject: 'creche', statusCode: 404)]
    public function editTeam(Creche $creche, Request $request, EntityManagerInterface $entityManager): Response
    {
        // Each submission adds one member to the nursery's team.
        $member = new Team();
        $form = $this->createForm(TeamType::class, $member);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $member->setCreche($creche);
            $entityManager->persist($member);
            $entityManager->flush();

            return $this->redirectToRoute('creche_edit_team', ['id' => $creche->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('creche/edit/team.html.twig', [
            'form' => $form->createView(),
            'team' => $creche->getTeams(),
        ]);
    }

    #[Route('/requests/{id}', methods: ['GET'], name: 'demandes')]
    #[IsGranted(OwnerVoter::OWNER, subject: 'creche', statusCode: 404)]
    public function requests(Creche $creche, ReservationRepository $reservationRepo): Response
    {
        return $this->render('creche/demandes.html.twig', [
            'reservations' => $reservationRepo->findBy(['creche' => $creche], ['id' => 'DESC']),
        ]);
    }

    #[Route('/demandes/accepter/{id}', methods: ['POST'], name: 'demande_accepter')]
    public function acceptedRequest(
        int $id,
        Request $request,
        ReservationRepository $reservationRepo,
        EntityManagerInterface $entityManager
    ): Response {
        return $this->changeRequestStatus($id, 'accepté', $request, $reservationRepo, $entityManager);
    }

    #[Route('/demandes/refuser/{id}', methods: ['POST'], name: 'demande_refuser')]
    public function deniedRequest(
        int $id,
        Request $request,
        ReservationRepository $reservationRepo,
        EntityManagerInterface $entityManager
    ): Response {
        return $this->changeRequestStatus($id, 'refusé', $request, $reservationRepo, $entityManager);
    }

    #[Route('/demandes/modifier/{id}', methods: ['POST'], name: 'demande_modifier')]
    public function pendingRequest(
        int $id,
        Request $request,
        ReservationRepository $reservationRepo,
        EntityManagerInterface $entityManager
    ): Response {
        return $this->changeRequestStatus($id, 'en attente', $request, $reservationRepo, $entityManager);
    }

    #[Route('/demandes/annuler/{id}', methods: ['POST'], name: 'demande_annuler')]
    public function cancelledRequest(
        int $id,
        Request $request,
        ReservationRepository $reservationRepo,
        EntityManagerInterface $entityManager
    ): Response {
        return $this->changeRequestStatus($id, 'annulé', $request, $reservationRepo, $entityManager);
    }

    /**
     * Only the nursery the request was sent to can change its status, and only with a valid token.
     */
    private function changeRequestStatus(
        int $id,
        string $status,
        Request $request,
        ReservationRepository $reservationRepo,
        EntityManagerInterface $entityManager
    ): Response {
        $creche = $this->currentCreche();
        $reservation = null === $creche ? null : $reservationRepo->findOneBy(['id' => $id, 'creche' => $creche]);
        if (null === $creche || null === $reservation) {
            throw $this->createNotFoundException();
        }
        if (!$this->isCsrfTokenValid('request-status' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
        }

        $reservation->setStatus($status);
        $entityManager->flush();

        return $this->redirectToRoute('creche_demandes', ['id' => $creche->getId()], Response::HTTP_SEE_OTHER);
    }
}
