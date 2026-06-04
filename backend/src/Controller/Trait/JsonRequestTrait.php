<?php

namespace App\Controller\Trait;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

trait JsonRequestTrait
{
    /**
     * Deserialize request body into a DTO, validate it, and return either
     * the populated DTO or a 422 JsonResponse with error details.
     *
     * @template T of object
     * @param class-string<T> $dtoClass
     * @return T|JsonResponse
     */
    private function parseAndValidate(
        Request $request,
        string $dtoClass,
        SerializerInterface $serializer,
        ValidatorInterface $validator
    ): object {
        $body = $request->getContent();

        if (empty($body)) {
            return new JsonResponse(
                ['error' => 'Request body is empty'],
                Response::HTTP_BAD_REQUEST
            );
        }

        try {
            $dto = $serializer->deserialize($body, $dtoClass, 'json');
        } catch (\Throwable) {
            return new JsonResponse(
                ['error' => 'Invalid JSON payload'],
                Response::HTTP_BAD_REQUEST
            );
        }

        $errors = $validator->validate($dto);
        if (count($errors) > 0) {
            $messages = [];
            foreach ($errors as $error) {
                $messages[$error->getPropertyPath()] = $error->getMessage();
            }
            return new JsonResponse(
                ['errors' => $messages],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        return $dto;
    }
}
