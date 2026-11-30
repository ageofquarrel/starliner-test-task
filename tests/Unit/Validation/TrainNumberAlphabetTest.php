<?php

declare(strict_types=1);

namespace Tests\Unit\Validation;

use App\Exceptions\ValidationException;
use App\Support\ErrorMessages;
use App\Validation\TrainRouteRequestValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Тесты замены латинских двойников кириллицей в номере поезда (016A -> 016А).
 *
 * Каждая латинская буква проверяется в обоих регистрах: либо нормализуется, либо отклоняется.
 */
final class TrainNumberAlphabetTest extends TestCase
{
    /**
     * Латинские буквы, у которых есть кириллический двойник.
     *
     * @var string
     */
    private const string LATIN_TWINS = 'ABCEHKMOPTXY';

    /**
     * Кириллические двойники в том же порядке, что и LATIN_TWINS.
     *
     * @var string
     */
    private const string CYRILLIC_TWINS = 'АВСЕНКМОРТХУ';

    /**
     * Латинские буквы без кириллического двойника.
     *
     * @var string
     */
    private const string LATIN_WITHOUT_TWIN = 'DFGIJLNQRSUVWZ';

    /**
     * Все кириллические буквы.
     *
     * @var string
     */
    private const string CYRILLIC_ALL = 'АБВГДЕЖЗИЙКЛМНОПРСТУФХЦЧШЩЪЫЬЭЮЯЁ';

    /**
     * Валидирует запрос с указанным номером поезда и остальными корректными полями.
     */
    private function validate(string $train): array
    {
        return TrainRouteRequestValidator::validate([
            'train' => $train, 'from' => '2000000', 'to' => '2004000', 'day' => 1, 'month' => 1,
        ]);
    }

    /**
     * Латинские буквы-двойники в обоих регистрах и соответствующие им кириллические буквы.
     */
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

    /**
     * Латинский двойник заменяется кириллической буквой.
     */
    #[DataProvider('twinLetters')]
    public function testLatinTwinIsNormalizedToCyrillic(string $latin, string $cyrillic): void
    {
        self::assertSame('016' . $cyrillic, $this->validate('016' . $latin)['train']);
    }

    /**
     * Номер с латинским двойником даёт тот же результат, что и с кириллической буквой.
     */
    #[DataProvider('twinLetters')]
    public function testLatinTwinGivesTheSameResultAsTheCyrillicLetter(string $latin, string $cyrillic): void
    {
        self::assertSame(
            $this->validate('016' . $cyrillic)['train'],
            $this->validate('016' . $latin)['train'],
        );
    }

    /**
     * После нормализации в номере не остаётся латинских букв.
     */
    #[DataProvider('twinLetters')]
    public function testNormalizedResultContainsNoLatinLetters(string $latin): void
    {
        self::assertDoesNotMatchRegularExpression('/[A-Za-z]/', $this->validate('016' . $latin)['train']);
    }

    /**
     * Латинские буквы без кириллического двойника в обоих регистрах.
     */
    public static function latinWithoutTwin(): array
    {
        $cases = [];

        foreach (mb_str_split(self::LATIN_WITHOUT_TWIN) as $letter) {
            $cases["upper {$letter}"] = [$letter];
            $cases["lower " . strtolower($letter)] = [strtolower($letter)];
        }

        return $cases;
    }

    /**
     * Латинская буква без кириллического двойника отклоняется.
     */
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

    /**
     * Латинская буква без двойника отклоняется, даже если рядом есть буква-двойник.
     */
    #[DataProvider('latinWithoutTwin')]
    public function testLatinLetterWithoutTwinIsRejectedEvenNextToATwin(string $letter): void
    {
        $this->expectException(ValidationException::class);

        $this->validate('016A' . $letter);
    }

    /**
     * Все кириллические буквы в обоих регистрах.
     */
    public static function cyrillicLetters(): array
    {
        $cases = [];

        foreach (mb_str_split(self::CYRILLIC_ALL) as $letter) {
            $cases["upper {$letter}"] = [$letter];
            $cases["lower " . mb_strtolower($letter)] = [mb_strtolower($letter)];
        }

        return $cases;
    }

    /**
     * Любая кириллическая буква принимается и приводится к верхнему регистру.
     */
    #[DataProvider('cyrillicLetters')]
    public function testEveryCyrillicLetterIsAcceptedAndUppercased(string $letter): void
    {
        self::assertSame('016' . mb_strtoupper($letter), $this->validate('016' . $letter)['train']);
    }

    /**
     * Буквенная часть из латиницы и кириллицы нормализуется побуквенно.
     */
    public function testMixedScriptSuffixIsNormalizedLetterByLetter(): void
    {
        // латинская A + кириллическая У + латинская Y
        self::assertSame('016АУУ', $this->validate("016A\u{0423}y")['train']);
    }

    /**
     * Латинская O вместо нуля в цифровой части не нормализуется и отклоняется.
     */
    public function testLatinTwinInTheDigitsPartIsStillRejected(): void
    {
        $this->expectException(ValidationException::class);

        $this->validate('O16А');
    }

    /**
     * Буквенная часть длиннее трёх букв отклоняется и после нормализации.
     */
    public function testSuffixLongerThanThreeLettersIsRejectedAfterNormalization(): void
    {
        $this->expectException(ValidationException::class);

        $this->validate('016AAAA');
    }

    /**
     * Номер без букв остаётся валидным.
     */
    public function testNumberWithoutLettersStillValid(): void
    {
        self::assertSame('016', $this->validate('016')['train']);
    }
}
