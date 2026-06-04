<?php

namespace App\Controller;

use App\Controller\Trait\JsonRequestTrait;
use App\Document\User;
use App\DTO\UpdateUserDTO;
use Doctrine\ODM\MongoDB\DocumentManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/users')]
class UserController extends AbstractController
{
    use JsonRequestTrait;

    public function __construct(
        private DocumentManager $dm,
        private SerializerInterface $serializer,
        private ValidatorInterface $validator
    ) {}

    #[Route('/me', name: 'api_user_me', methods: ['GET'])]
    public function me(): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();

        return $this->json($this->serializeUser($user));
    }

    #[Route('/me', name: 'api_user_update', methods: ['PUT', 'PATCH'])]
    public function update(Request $request): JsonResponse
    {
        $dto = $this->parseAndValidate(
            $request,
            UpdateUserDTO::class,
            $this->serializer,
            $this->validator
        );

        if ($dto instanceof JsonResponse) {
            return $dto;
        }

        /** @var User $user */
        $user = $this->dm->getRepository(User::class)
            ->find($this->getUser()->getId());

        if (!$user) {
            return $this->json(
                ['error' => 'Utilisateur introuvable'],
                Response::HTTP_NOT_FOUND
            );
        }

        if ($dto->email !== $user->getEmail()) {
            $existing = $this->dm->getRepository(User::class)
                ->findOneBy(['email' => $dto->email]);
            if ($existing && $existing->getId() !== $user->getId()) {
                return $this->json(
                    ['error' => 'Cet email est déjà utilisé'],
                    Response::HTTP_CONFLICT
                );
            }
        }

        $user->setName($dto->name);
        $user->setEmail($dto->email);

        $this->dm->flush();

        return $this->json($this->serializeUser($user));
    }

    private function serializeUser(User $user): array
    {
        return [
            'id'        => $user->getId(),
            'name'      => $user->getName(),
            'email'     => $user->getEmail(),
            'createdAt' => $user->getCreatedAt()->format(\DateTime::ATOM),
        ];
    }
}
