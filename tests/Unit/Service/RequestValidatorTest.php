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
        // Données de test valides
        $data = new \stdClass();

        // Configure le mock pour retourner une liste de violations vide
        $this->validator
            ->expects(self::once())
            ->method('validate')
            ->with($data)
            ->willReturn(new ConstraintViolationList());

        // Appelle la méthode validate du service
        $this->requestValidator->validate($data);

        // Vérifie qu'aucune exception n'a été déclenchée
        self::assertTrue(true);
    }

    // Teste que la validation déclenche une exception lorsque les données sont invalides
    public function testValidateThrowsExceptionWhenDataIsInvalid(): void
    {
        // Données de test invalides
        $data = new \stdClass();

        // Crée une violation de contrainte pour simuler une erreur de validation
        $violation = new ConstraintViolation(
            'Cette valeur ne doit pas être vide.',
            null,
            [],
            null,
            'email',
            ''
        );

        // Crée une liste de violations contenant la violation simulée
        $violations = new ConstraintViolationList([$violation]);

        // Configure le mock pour retourner la liste de violations
        $this->validator
            ->expects(self::once())
            ->method('validate')
            ->with($data)
            ->willReturn($violations);

        // Appelle la méthode validate du service et vérifie qu'une exception est déclenchée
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
        // Données de test invalides
        $data = new \stdClass();

        // Crée plusieurs violations de contrainte pour simuler des erreurs de validation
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

        // Configure le mock pour retourner la liste de violations
        $this->validator
            ->expects(self::once())
            ->method('validate')
            ->willReturn($violations);

        // Appelle la méthode validate du service et vérifie qu'une exception est déclenchée avec toutes les erreurs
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
