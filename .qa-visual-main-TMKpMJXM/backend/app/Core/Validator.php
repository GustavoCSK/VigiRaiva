<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Exceptions\ValidacaoException;
use BackedEnum;
use DateTimeImmutable;

/**
 * Validação e conversão de dados de entrada.
 *
 * Cada método valida um campo, guarda a mensagem de erro (se houver) e
 * devolve o valor já convertido para o tipo correto. Ao final, chame
 * lancarSeHouverErros().
 *
 * Exemplo:
 *   $v = new Validator($dados);
 *   $porte = $v->enum('porte', Porte::class, true);
 *   $v->lancarSeHouverErros();
 */
final class Validator
{
    /** @var array<string, string> */
    private array $erros = [];

    /**
     * @param array<string, mixed> $dados Dados brutos recebidos.
     */
    public function __construct(private readonly array $dados)
    {
    }

    /**
     * Indica se o campo foi enviado com algum conteúdo.
     *
     * @param string $campo
     * @return bool
     */
    public function preenchido(string $campo): bool
    {
        $valor = $this->dados[$campo] ?? null;
        return $valor !== null && $valor !== '' && $valor !== [];
    }

    /**
     * Valor de um enum (aceita o valor do case, ex.: "medio").
     *
     * @template T of BackedEnum
     * @param string          $campo
     * @param class-string<T> $classeEnum
     * @param bool            $obrigatorio
     * @param string          $mensagem   Mensagem quando ausente ou inválido.
     * @return T|null
     */
    public function enum(string $campo, string $classeEnum, bool $obrigatorio, string $mensagem = 'Escolha uma opção válida.'): ?BackedEnum
    {
        if (!$this->preenchido($campo)) {
            if ($obrigatorio) {
                $this->erros[$campo] = $mensagem;
            }
            return null;
        }

        $caso = $classeEnum::tryFrom((string) $this->dados[$campo]);
        if ($caso === null) {
            $this->erros[$campo] = $mensagem;
        }

        return $caso;
    }

    /**
     * Valor booleano enviado como 0/1, "true"/"false" ou bool.
     *
     * @param string $campo
     * @param bool   $obrigatorio
     * @param string $mensagem
     * @return bool|null
     */
    public function booleano(string $campo, bool $obrigatorio, string $mensagem = 'Responda sim ou não.'): ?bool
    {
        if (!$this->preenchido($campo) && ($this->dados[$campo] ?? null) !== false) {
            if ($obrigatorio) {
                $this->erros[$campo] = $mensagem;
            }
            return null;
        }

        $valor = filter_var($this->dados[$campo], FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);
        if ($valor === null) {
            $this->erros[$campo] = $mensagem;
        }

        return $valor;
    }

    /**
     * Número inteiro dentro de um intervalo.
     *
     * @param string $campo
     * @param bool   $obrigatorio
     * @param int    $minimo
     * @param int    $maximo
     * @param string $mensagem
     * @return int|null
     */
    public function inteiro(string $campo, bool $obrigatorio, int $minimo = PHP_INT_MIN, int $maximo = PHP_INT_MAX, string $mensagem = 'Informe um número válido.'): ?int
    {
        if (!$this->preenchido($campo)) {
            if ($obrigatorio) {
                $this->erros[$campo] = $mensagem;
            }
            return null;
        }

        $valor = filter_var($this->dados[$campo], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => $minimo, 'max_range' => $maximo],
        ]);
        if ($valor === false) {
            $this->erros[$campo] = $mensagem;
            return null;
        }

        return $valor;
    }

    /**
     * Número decimal (ex.: coordenadas).
     *
     * @param string $campo
     * @param bool   $obrigatorio
     * @param string $mensagem
     * @return float|null
     */
    public function decimal(string $campo, bool $obrigatorio, string $mensagem = 'Informe um número válido.'): ?float
    {
        if (!$this->preenchido($campo)) {
            if ($obrigatorio) {
                $this->erros[$campo] = $mensagem;
            }
            return null;
        }

        $valor = filter_var($this->dados[$campo], FILTER_VALIDATE_FLOAT);
        if ($valor === false) {
            $this->erros[$campo] = $mensagem;
            return null;
        }

        return $valor;
    }

    /**
     * Texto com espaços das pontas removidos e tamanho máximo.
     *
     * @param string $campo
     * @param bool   $obrigatorio
     * @param int    $maximo   Quantidade máxima de caracteres.
     * @param string $mensagem Mensagem quando obrigatório e vazio.
     * @return string|null null quando vazio.
     */
    public function texto(string $campo, bool $obrigatorio, int $maximo = 5000, string $mensagem = 'Preencha este campo.'): ?string
    {
        $valor = trim((string) ($this->dados[$campo] ?? ''));
        if ($valor === '') {
            if ($obrigatorio) {
                $this->erros[$campo] = $mensagem;
            }
            return null;
        }

        if (mb_strlen($valor) > $maximo) {
            $this->erros[$campo] = "Use no máximo {$maximo} caracteres.";
        }

        return $valor;
    }

    /**
     * E-mail válido, normalizado em minúsculas.
     *
     * @param string $campo
     * @param bool   $obrigatorio
     * @return string|null
     */
    public function email(string $campo, bool $obrigatorio): ?string
    {
        $valor = $this->texto($campo, $obrigatorio, 190, 'Informe o e-mail.');
        if ($valor === null) {
            return null;
        }

        if (filter_var($valor, FILTER_VALIDATE_EMAIL) === false) {
            $this->erros[$campo] = 'Informe um e-mail válido.';
        }

        return mb_strtolower($valor);
    }

    /**
     * Data e hora em "YYYY-MM-DDTHH:MM" (datetime-local) ou "YYYY-MM-DD HH:MM[:SS]".
     *
     * @param string $campo
     * @param bool   $obrigatorio
     * @return DateTimeImmutable|null
     */
    public function dataHora(string $campo, bool $obrigatorio): ?DateTimeImmutable
    {
        if (!$this->preenchido($campo)) {
            if ($obrigatorio) {
                $this->erros[$campo] = 'Informe a data e o horário.';
            }
            return null;
        }

        $texto = str_replace('T', ' ', (string) $this->dados[$campo]);
        foreach (['Y-m-d H:i:s', 'Y-m-d H:i'] as $formato) {
            $data = DateTimeImmutable::createFromFormat('!' . $formato, $texto);
            if ($data !== false && $data->format($formato) === $texto) {
                return $data;
            }
        }

        $this->erros[$campo] = 'Data ou horário inválido.';
        return null;
    }

    /**
     * Data simples "YYYY-MM-DD".
     *
     * @param string $campo
     * @return string|null
     */
    public function data(string $campo): ?string
    {
        if (!$this->preenchido($campo)) {
            return null;
        }

        $texto = (string) $this->dados[$campo];
        $data = DateTimeImmutable::createFromFormat('!Y-m-d', $texto);
        if ($data === false || $data->format('Y-m-d') !== $texto) {
            $this->erros[$campo] = 'Data inválida.';
            return null;
        }

        return $texto;
    }

    /**
     * Lista de valores de enum (ex.: lesões marcadas).
     *
     * @template T of BackedEnum
     * @param string          $campo
     * @param class-string<T> $classeEnum
     * @return list<T>
     */
    public function listaDeEnum(string $campo, string $classeEnum): array
    {
        $valores = $this->dados[$campo] ?? [];
        if (!is_array($valores)) {
            $this->erros[$campo] = 'Formato inválido.';
            return [];
        }

        $casos = [];
        foreach (array_unique($valores) as $valor) {
            $caso = $classeEnum::tryFrom((string) $valor);
            if ($caso === null) {
                $this->erros[$campo] = 'Há opções inválidas na seleção.';
                return [];
            }
            $casos[] = $caso;
        }

        return $casos;
    }

    /**
     * Lista de ids inteiros positivos.
     *
     * @param string $campo
     * @return list<int>
     */
    public function listaDeIds(string $campo): array
    {
        $valores = $this->dados[$campo] ?? [];
        if (is_string($valores)) {
            $valores = $valores === '' ? [] : explode(',', $valores);
        }
        if (!is_array($valores)) {
            $this->erros[$campo] = 'Formato inválido.';
            return [];
        }

        $ids = [];
        foreach ($valores as $valor) {
            $id = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false) {
                $this->erros[$campo] = 'Há itens inválidos na seleção.';
                return [];
            }
            $ids[] = $id;
        }

        return array_values(array_unique($ids));
    }

    /**
     * Registra um erro calculado fora deste validador (regra de negócio).
     *
     * @param string $campo
     * @param string $mensagem
     */
    public function adicionarErro(string $campo, string $mensagem): void
    {
        $this->erros[$campo] ??= $mensagem;
    }

    /**
     * @return bool
     */
    public function temErros(): bool
    {
        return $this->erros !== [];
    }

    /**
     * @throws ValidacaoException Quando algum campo é inválido.
     */
    public function lancarSeHouverErros(): void
    {
        if ($this->temErros()) {
            throw new ValidacaoException($this->erros);
        }
    }
}
