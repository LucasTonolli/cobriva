<?php

namespace App\Support;

/**
 * Body of a message template, written with the closed list of named variables
 * ({{nome}}, {{descricao}}, {{valor}}, {{vencimento}}) and sent to Meta with
 * positional placeholders ({{1}}, {{2}}…) in the order they appear.
 */
final readonly class TemplateBody
{
    /**
     * The variables a body may use, with the example value sent to Meta for each one.
     *
     * @var array<string, string>
     */
    public const array VARIABLES = [
        'nome' => 'Maria Silva',
        'descricao' => 'Mensalidade de janeiro',
        'valor' => 'R$ 150,00',
        'vencimento' => '10/01/2027',
    ];

    /**
     * Maximum length of a template body on Meta.
     */
    public const int MAX_LENGTH = 1024;

    private const string PLACEHOLDER_PATTERN = '/\{\{([^{}]*)\}\}/u';

    public function __construct(public string $text) {}

    /**
     * Get the known variables in the order they first appear.
     *
     * @return list<string>
     */
    public function variables(): array
    {
        return array_values(array_unique(array_filter(
            $this->placeholders(),
            fn (string $name): bool => array_key_exists($name, self::VARIABLES),
        )));
    }

    /**
     * Get the body with each known variable replaced by its Meta position ({{1}}, {{2}}…).
     */
    public function toMetaBody(): string
    {
        $positions = array_flip($this->variables());

        return (string) preg_replace_callback(
            self::PLACEHOLDER_PATTERN,
            fn (array $match): string => isset($positions[$match[1]])
                ? '{{'.($positions[$match[1]] + 1).'}}'
                : $match[0],
            $this->text,
        );
    }

    /**
     * Get one example value per variable, in the order of the Meta positions.
     *
     * @return list<string>
     */
    public function examples(): array
    {
        return array_map(fn (string $name): string => self::VARIABLES[$name], $this->variables());
    }

    /**
     * Get the values of the body placeholders, in the order of the Meta positions.
     *
     * @param  array<string, string>  $values  Value of each variable, by name.
     * @return list<string>
     */
    public function parameters(array $values): array
    {
        return array_map(fn (string $name): string => $values[$name], $this->variables());
    }

    /**
     * Get the reasons the body would be refused, empty when it is valid.
     *
     * @return list<string>
     */
    public function errors(): array
    {
        $errors = [];
        $placeholders = $this->placeholders();

        if (mb_strlen($this->text) > self::MAX_LENGTH) {
            $errors[] = __('The message may have at most :max characters.', ['max' => self::MAX_LENGTH]);
        }

        $unknown = array_unique(array_diff($placeholders, array_keys(self::VARIABLES)));

        if ($unknown !== []) {
            $errors[] = __('Unknown variables: :variables. Use only :allowed.', [
                'variables' => self::listOf($unknown),
                'allowed' => self::listOf(array_keys(self::VARIABLES)),
            ]);
        }

        $withoutPlaceholders = (string) preg_replace(self::PLACEHOLDER_PATTERN, '', $this->text);

        if (str_contains($withoutPlaceholders, '{{') || str_contains($withoutPlaceholders, '}}')) {
            $errors[] = __('Write each variable between double braces, like {{nome}}.');
        }

        $repeated = array_unique(array_diff_assoc($placeholders, array_unique($placeholders)));

        if ($repeated !== []) {
            $errors[] = __('Each variable may be used only once: :variables.', ['variables' => self::listOf($repeated)]);
        }

        $trimmed = trim($this->text);

        if (str_starts_with($trimmed, '{{') || str_ends_with($trimmed, '}}')) {
            $errors[] = __('The message cannot start or end with a variable.');
        }

        return $errors;
    }

    /**
     * Get the names of every well-formed placeholder, in order, repetitions included.
     *
     * @return list<string>
     */
    private function placeholders(): array
    {
        preg_match_all(self::PLACEHOLDER_PATTERN, $this->text, $matches);

        return $matches[1];
    }

    /**
     * @param  array<array-key, string>  $names
     */
    private static function listOf(array $names): string
    {
        return implode(', ', array_map(fn (string $name): string => '{{'.$name.'}}', $names));
    }
}
