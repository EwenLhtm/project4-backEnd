<?php

namespace App\Service;

use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class RequestValidator
{
    public function __construct(
        private ValidatorInterface $validator
    ) {}

    public function validate(object $data): void
    {
        $errors = $this->validator->validate($data);

        if (count($errors) > 0) {
            $messages = [];

            foreach ($errors as $error) {
                $messages[$error->getPropertyPath()] = $error->getMessage();
            }

            throw new UnprocessableEntityHttpException(
                json_encode($messages, JSON_UNESCAPED_UNICODE)
            );
        }
    }
}