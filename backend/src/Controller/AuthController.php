<?php

namespace App\Controller;

use App\Controller\Trait\JsonRequestTrait;
use App\Document\User;
use App\DTO\RegisterDTO;
use Doctrine\ODM\MongoDB\DocumentManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/auth')]
class AuthController extends AbstractController
{
    use JsonRequestTrait;

    public function __construct(
        private DocumentManager $dm,
        private UserPasswordHasherInterface $passwordHasher,
        private SerializerInterface $serializer,
        private ValidatorInterface $validator
    ) {}

    #[Route('/register', name: 'api_auth_register', methods: ['POST'])]
    public function register(Request $request): JsonResponse
    {
        $dto = $this->parseAndValidate(
            $request,
            RegisterDTO::class,
            $this->serializer,
            $this->validator
        );

        if ($dto instanceof JsonResponse) {
            return $dto;
        }

        $existing = $this->dm->getRepository(User::class)
            ->findOneBy(['email' => $dto->email]);
        if ($existing) {
            return $this->json(
                ['error' => 'Cet email est déjà utilisé'],
                Response::HTTP_CONFLICT
            );
        }

        $user = new User();
        $user->setName($dto->name);
        $user->setEmail($dto->email);
        $user->setPassword(
            $this->passwordHasher->hashPassword($user, $dto->password)
        );

        $this->dm->persist($user);
        $this->dm->flush();

        return $this->json(
            [
                'message' => 'Compte créé avec succès',
                'user' => [
                    'id'    => $user->getId(),
                    'name'  => $user->getName(),
                    'email' => $user->getEmail(),
                ],
            ],
            Response::HTTP_CREATED
        );
    }

    /** Handled by Symfony security (json_login) + LexikJWT */
    #[Route('/login', name: 'api_auth_login', methods: ['POST'])]
    public function login(): never
    {
        throw new \LogicException(
            'This route is intercepted by the security firewall.'
        );
    }
}
