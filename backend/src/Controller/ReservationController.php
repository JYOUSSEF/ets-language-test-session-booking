<?php

namespace App\Controller;

use App\Document\Reservation;
use App\Document\Session;
use App\Document\User;
use Doctrine\ODM\MongoDB\DocumentManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/reservations')]
class ReservationController extends AbstractController
{
    public function __construct(private DocumentManager $dm) {}

    /**
     * Get current user's reservations with pagination
     */
    #[Route('', name: 'api_reservations_list', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user  = $this->getUser();
        $page  = max(1, (int) $request->query->get('page', 1));
        $limit = min(50, max(1, (int) $request->query->get('limit', 10)));

        $qb    = $this->dm->getRepository(Reservation::class)->createQueryBuilder();
        $total = (clone $qb)
            ->field('userId')
            ->equals($user->getId())
            ->count()
            ->getQuery()
            ->execute();

        $reservations = $qb
            ->field('userId')->equals($user->getId())
            ->sort('reservedAt', 'DESC')
            ->skip(($page - 1) * $limit)
            ->limit($limit)
            ->getQuery()
            ->execute();

        $data = [];
        foreach ($reservations as $reservation) {
            $session = $this->dm->getRepository(Session::class)
                ->find($reservation->getSessionId());
            $data[] = [
                'id' => $reservation->getId(),
                'reservedAt' => $reservation->getReservedAt()
                    ->format(\DateTime::ATOM),
                'session' => $session ? [
                    'id' => $session->getId(),
                    'language' => $session->getLanguage(),
                    'date' => $session->getDate()->format('Y-m-d'),
                    'time' => $session->getTime(),
                    'location' => $session->getLocation(),
                ] : null,
            ];
        }

        return $this->json([
            'data' => $data,
            'pagination' => [
                'page'       => $page,
                'limit'      => $limit,
                'total'      => $total,
                'totalPages' => (int) ceil($total / max(1, $limit)),
            ],
        ]);
    }

    /**
     * Create a reservation
     */
    #[Route('', name: 'api_reservations_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();
        $data = json_decode($request->getContent(), true);

        if (empty($data['sessionId'])) {
            return $this->json(
                ['error' => 'sessionId est requis'],
                Response::HTTP_BAD_REQUEST
            );
        }

        $session = $this->dm->getRepository(Session::class)
            ->find($data['sessionId']);
        if (!$session) {
            return $this->json(
                ['error' => 'Session introuvable'],
                Response::HTTP_NOT_FOUND
            );
        }

        if (!$session->hasAvailableSeats()) {
            return $this->json(
                ['error' => 'Aucune place disponible pour cette session'],
                Response::HTTP_CONFLICT
            );
        }

        $existing = $this->dm->getRepository(Reservation::class)
            ->findOneBy([
                'sessionId' => $data['sessionId'],
                'userId'    => $user->getId(),
            ]);
        if ($existing) {
            return $this->json(
                ['error' => 'Vous avez déjà réservé cette session'],
                Response::HTTP_CONFLICT
            );
        }

        $reservation = new Reservation();
        $reservation->setSessionId($data['sessionId']);
        $reservation->setUserId($user->getId());
        $session->decrementAvailableSeats();

        $this->dm->persist($reservation);
        $this->dm->flush();

        return $this->json([
            'id' => $reservation->getId(),
            'sessionId' => $reservation->getSessionId(),
            'userId' => $reservation->getUserId(),
            'reservedAt' => $reservation->getReservedAt()->format(\DateTime::ATOM),
            'session' => [
                'id' => $session->getId(),
                'language' => $session->getLanguage(),
                'date' => $session->getDate()->format('Y-m-d'),
                'time' => $session->getTime(),
                'location' => $session->getLocation(),
            ],
        ], Response::HTTP_CREATED);
    }

    /**
     * Cancel a reservation (ownership check)
     */
    #[Route('/{id}', name: 'api_reservations_delete', methods: ['DELETE'])]
    public function delete(string $id): JsonResponse
    {
        /** @var User $user */
        $user        = $this->getUser();
        $reservation = $this->dm->getRepository(Reservation::class)->find($id);

        if (!$reservation) {
            return $this->json(
                ['error' => 'Réservation introuvable'],
                Response::HTTP_NOT_FOUND
            );
        }

        if ($reservation->getUserId() !== $user->getId()) {
            return $this->json(
                ['error' => 'Accès refusé'],
                Response::HTTP_FORBIDDEN
            );
        }

        $session = $this->dm->getRepository(Session::class)
            ->find($reservation->getSessionId());
        if ($session) {
            $session->incrementAvailableSeats();
        }

        $this->dm->remove($reservation);
        $this->dm->flush();

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }
}
