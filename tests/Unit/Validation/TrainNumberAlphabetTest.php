<?php

declare(strict_types=1);

namespace Tests\Unit\Validation;

use App\Support\ErrorMessages;
use App\Validation\TrainRouteRequestValidator;
use App\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Латинские двойники кириллических букв в номере поезда (016A -> 016А).
 * Каждая латинская буква проверяется в обоих регистрах: либо нормализуется, либо отклоняется.
 */
final class TrainNumberAlphabetTest extends TestCase
{
    private const LATIN_TWINS = 'ABCEHKMOPTXY';
    private const CYRILLIC_TWINS = 'АВСЕНКМОРТХУ';
    private const LATIN_WITHOUT_TWIN = 'DFGIJLNQRSUVWZ';
    private const CYRILLIC_ALL = 'АБВГДЕЖЗИЙКЛМНОПРСТУФХЦЧШЩЪЫЬЭЮЯЁ';

    private function validate(string $train): array
    {
        return TrainRouteRequestValidator::validate([
            'train' => $train, 'from' => '2000000', 'to' => '2004000', 'day' => 1, 'month' => 1,
        ]);
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function twinLetters(): array
    {
        $cases = [];
        $latin = mb_str_split(self::LATIN_TWINS);
        $cyrillic = mb_str_split(self::CYRILLIC_TWINS);

        foreach ($latin as $i => $letter) {
            $cases["upper {$letter}"] = [$letter, $cyrillic[$i]];
            $cases["lower " . strtolower($letter)] = [strtolower($letter), $cyrillic[$i]];
        }

        return $cases;
    }

    #[DataProvider('twinLetters')]
    public function testLatinTwinIsNormalizedToCyrillic(string $latin, string $cyrillic): void
    {
        self::assertSame('016' . $cyrillic, $this->validate('016' . $latin)['train']);
    }

    #[DataProvider('twinLetters')]
    public function testLatinTwinGivesTheSameResultAsTheCyrillicLetter(string $latin, string $cyrillic): void
    {
        self::assertSame(
            $this->validate('016' . $cyrillic)['train'],
            $this->validate('016' . $latin)['train'],
        );
    }

    #[DataProvider('twinLetters')]
    public function testNormalizedResultContainsNoLatinLetters(string $latin): void
    {
        self::assertDoesNotMatchRegularExpression('/[A-Za-z]/', $this->validate('016' . $latin)['train']);
    }

    /** @return array<string, array{0: string}> */
    public static function latinWithoutTwin(): array
    {
        $cases = [];

        foreach (mb_str_split(self::LATIN_WITHOUT_TWIN) as $letter) {
            $cases["upper {$letter}"] = [$letter];
            $cases["lower " . strtolower($letter)] = [strtolower($letter)];
        }

        return $cases;
    }

    #[DataProvider('latinWithoutTwin')]
    public function testLatinLetterWithoutCyrillicTwinIsRejected(string $letter): void
    {
        try {
            $this->validate('016' . $letter);
            self::fail("Latin {$letter} has no Cyrillic twin and must be rejected");
        } catch (ValidationException $e) {
            self::assertSame(['train' => ErrorMessages::TRAIN_INVALID], $e->errors());
        }
    }

    #[DataProvider('latinWithoutTwin')]
    public function testLatinLetterWithoutTwinIsRejectedEvenNextToATwin(string $letter): void
    {
        $this->expectException(ValidationException::class);

        $this->validate('016A' . $letter);
    }

    /** @return array<string, array{0: string}> */
    public static function cyrillicLetters(): array
    {
        $cases = [];

        foreach (mb_str_split(self::CYRILLIC_ALL) as $letter) {
            $cases["upper {$letter}"] = [$letter];
            $cases["lower " . mb_strtolower($letter)] = [mb_strtolower($letter)];
        }

        return $cases;
    }

    #[DataProvider('cyrillicLetters')]
    public function testEveryCyrillicLetterIsAcceptedAndUppercased(string $letter): void
    {
        self::assertSame('016' . mb_strtoupper($letter), $this->validate('016' . $letter)['train']);
    }

    public function testMixedScriptSuffixIsNormalizedLetterByLetter(): void
    {
        // латинская A + кириллическая У + латинская Y
        self::assertSame('016АУУ', $this->validate("016A\u{0423}y")['train']);
    }

    public function testLatinTwinInTheDigitsPartIsStillRejected(): void
    {
        $this->expectException(ValidationException::class);

        $this->validate('O16А');
    }

    public function testSuffixLongerThanThreeLettersIsRejectedAfterNormalization(): void
    {
        $this->expectException(ValidationException::class);

        $this->validate('016AAAA');
    }

    public function testNumberWithoutLettersStillValid(): void
    {
        self::assertSame('016', $this->validate('016')['train']);
    }
}
