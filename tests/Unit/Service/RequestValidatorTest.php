<?php

namespace App\Tests\Unit\Service;

use App\Service\RequestValidator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use PHPUnit\Framework\MockObject\MockObject;

// Ce test vérifie que le service RequestValidator fonctionne correctement
class RequestValidatorTest extends TestCase
{
    /** @var ValidatorInterface&MockObject */
    private ValidatorInterface $validator;
    /** @var RequestValidator&MockObject */
    private RequestValidator $requestValidator;

    protected function setUp(): void
    {
        $this->validator = $this->createMock(ValidatorInterface::class);

        $this->requestValidator = new RequestValidator(
            $this->validator
        );
    }

    // Teste que la validation ne déclenche pas d'exception lorsque les données sont valides
    public function testValidateDoesNotThrowExceptionWhenDataIsValid(): void
    {
        $data = new \stdClass();

        $this->validator
            ->expects(self::once())
            ->method('validate')
            ->with($data)
            ->willReturn(new ConstraintViolationList());

        $this->requestValidator->validate($data);

        self::assertTrue(true);
    }

    // Teste que la validation déclenche une exception lorsque les données sont invalides
    public function testValidateThrowsExceptionWhenDataIsInvalid(): void
    {
        $data = new \stdClass();

        $violation = new ConstraintViolation(
            'Cette valeur ne doit pas être vide.',
            null,
            [],
            null,
            'email',
            ''
        );

        $violations = new ConstraintViolationList([$violation]);

        $this->validator
            ->expects(self::once())
            ->method('validate')
            ->with($data)
            ->willReturn($violations);

        try {
            $this->requestValidator->validate($data);
            self::fail('Une exception aurait dû être déclenchée.');
        } catch (UnprocessableEntityHttpException $exception) {
            self::assertSame(
                '{"email":"Cette valeur ne doit pas être vide."}',
                $exception->getMessage()
            );
        }
    }

    // Teste que la validation retourne toutes les erreurs lorsque plusieurs violations sont présentes
    public function testValidateReturnsAllErrors(): void
    {
        $data = new \stdClass();

        $violations = new ConstraintViolationList([
            new ConstraintViolation(
                'Email invalide.',
                null,
                [],
                null,
                'email',
                'test'
            ),
            new ConstraintViolation(
                'Mot de passe trop court.',
                null,
                [],
                null,
                'password',
                '123'
            )
        ]);

        $this->validator
            ->expects(self::once())
            ->method('validate')
            ->willReturn($violations);

        try {
            $this->requestValidator->validate($data);
            self::fail('Une exception aurait dû être déclenchée.');
        } catch (UnprocessableEntityHttpException $exception) {
            self::assertSame(
                [
                    'email' => 'Email invalide.',
                    'password' => 'Mot de passe trop court.'
                ],
                json_decode($exception->getMessage(), true)
            );
        }
    }
}
