<?php

namespace App\Controller;

use App\Controller\Trait\JsonRequestTrait;
use App\Document\Reservation;
use App\Document\Session;
use App\DTO\SessionDTO;
use Doctrine\ODM\MongoDB\DocumentManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/sessions')]
class SessionController extends AbstractController
{
    use JsonRequestTrait;

    public function __construct(
        private DocumentManager $dm,
        private SerializerInterface $serializer,
        private ValidatorInterface $validator
    ) {}

    #[Route('', name: 'api_sessions_list', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $page  = max(1, (int) $request->query->get('page', 1));
        $limit = min(50, max(1, (int) $request->query->get('limit', 10)));

        $qb    = $this->dm->getRepository(Session::class)->createQueryBuilder();
        $total = (clone $qb)->count()->getQuery()->execute();

        $sessions = $qb->sort('date', 'ASC')
            ->skip(($page - 1) * $limit)
            ->limit($limit)
            ->getQuery()
            ->execute();

        return $this->json([
            'data' => array_map(
                $this->serializeSession(...),
                iterator_to_array($sessions)
            ),
            'pagination' => [
                'page'       => $page,
                'limit'      => $limit,
                'total'      => $total,
                'totalPages' => (int) ceil($total / $limit),
            ],
        ]);
    }

    #[Route('/{id}', name: 'api_sessions_show', methods: ['GET'])]
    public function show(string $id): JsonResponse
    {
$session = $this->dm->getRepository(Session::class)->find($id);

        if (!$session) {
            return $this->json(
                ['error' => 'Session introuvable'],
                Response::HTTP_NOT_FOUND
            );
        }

        return $this->json($this->serializeSession($session));
    }

    #[Route('', name: 'api_sessions_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $dto = $this->parseAndValidate(
            $request,
            SessionDTO::class,
            $this->serializer,
            $this->validator
        );

        if ($dto instanceof JsonResponse) {
            return $dto;
        }

        $session = $this->applyDtoToSession(new Session(), $dto);

        if ($session instanceof JsonResponse) {
            return $session;
        }

        $this->dm->persist($session);
        $this->dm->flush();

        return $this->json(
            $this->serializeSession($session),
            Response::HTTP_CREATED
        );
    }

    #[Route('/{id}', name: 'api_sessions_update', methods: ['PUT', 'PATCH'])]
    public function update(string $id, Request $request): JsonResponse
    {
        $session = $this->dm->getRepository(Session::class)->find($id);

        if (!$session) {
            return $this->json(
                ['error' => 'Session introuvable'],
                Response::HTTP_NOT_FOUND
            );
        }

        $dto = $this->parseAndValidate(
            $request,
            SessionDTO::class,
            $this->serializer,
            $this->validator
        );

        if ($dto instanceof JsonResponse) {
            return $dto;
        }

        $session = $this->applyDtoToSession($session, $dto);

        if ($session instanceof JsonResponse) {
            return $session;
        }

        $this->dm->flush();

        return $this->json($this->serializeSession($session));
    }

    #[Route('/{id}', name: 'api_sessions_delete', methods: ['DELETE'])]
    public function delete(string $id): JsonResponse
    {
        $session = $this->dm->getRepository(Session::class)->find($id);

        if (!$session) {
            return $this->json(
                ['error' => 'Session introuvable'],
                Response::HTTP_NOT_FOUND
            );
        }

        // Remove all reservations linked to this session
        $reservations = $this->dm->getRepository(Reservation::class)
            ->findBy(['sessionId' => $id]);
        foreach ($reservations as $reservation) {
            $this->dm->remove($reservation);
        }

        $this->dm->remove($session);
        $this->dm->flush();

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }

    private function applyDtoToSession(
        Session $session,
        SessionDTO $dto
    ): Session|JsonResponse {
        try {
            $session->setDate(new \DateTime($dto->date));
        } catch (\Exception) {
            return $this->json(
                ['error' => 'Format de date invalide (attendu : YYYY-MM-DD)'],
                Response::HTTP_BAD_REQUEST
            );
        }

        $session->setLanguage($dto->language);
        $session->setTime($dto->time);
        $session->setLocation($dto->location);
        $session->setTotalSeats($dto->totalSeats);

        return $session;
    }

    private function serializeSession(Session $session): array
    {
        return [
            'id'             => $session->getId(),
            'language'       => $session->getLanguage(),
            'date'           => $session->getDate()->format('Y-m-d'),
            'time'           => $session->getTime(),
            'location'       => $session->getLocation(),
            'totalSeats'     => $session->getTotalSeats(),
            'availableSeats' => $session->getAvailableSeats(),
        ];
    }
}
