<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Gerador de PDF mínimo, sem bibliotecas externas.
 *
 * Desenha texto (Helvetica e Helvetica-Bold), retângulos e linhas em páginas
 * A4. É o suficiente para os relatórios: cabeçalho, gráficos de barras e
 * tabelas. As coordenadas são em pontos (1/72 pol.) a partir do canto
 * SUPERIOR esquerdo, como numa tela; a conversão para o PDF é feita aqui.
 */
final class Pdf
{
    public const A4_RETRATO = [595.28, 841.89];
    public const A4_PAISAGEM = [841.89, 595.28];

    /**
     * Larguras da Helvetica (unidades de 1/1000 do tamanho da fonte) para os
     * caracteres 32 a 126. Os demais usam LARGURA_PADRAO.
     */
    private const LARGURAS = [
        278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278,
        556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556,
        1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778,
        667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556,
        333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556,
        556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584,
    ];
    private const LARGURA_PADRAO = 556;
    /** A Helvetica-Bold é um pouco mais larga; a estimativa fica do lado seguro. */
    private const FATOR_NEGRITO = 1.08;

    /** @var list<string> Conteúdo (operadores PDF) de cada página. */
    private array $paginas = [];

    /**
     * @param array{0: float, 1: float} $tamanho Largura e altura da página.
     */
    public function __construct(private readonly array $tamanho = self::A4_RETRATO)
    {
    }

    /**
     * @return float Largura da página.
     */
    public function largura(): float
    {
        return $this->tamanho[0];
    }

    /**
     * @return float Altura da página.
     */
    public function altura(): float
    {
        return $this->tamanho[1];
    }

    /**
     * Começa uma página nova; os desenhos seguintes vão para ela.
     */
    public function novaPagina(): void
    {
        $this->paginas[] = '';
    }

    /**
     * @return int Quantidade de páginas criadas até agora.
     */
    public function totalPaginas(): int
    {
        return count($this->paginas);
    }

    /**
     * Escreve uma linha de texto.
     *
     * @param float               $x       Esquerda.
     * @param float               $y       Linha de base, a partir do topo.
     * @param string              $texto   Texto em UTF-8.
     * @param float               $tamanho Tamanho da fonte.
     * @param bool                $negrito
     * @param array{int,int,int}  $cor     RGB de 0 a 255.
     * @param int|null            $pagina  Índice da página (padrão: a atual).
     */
    public function texto(float $x, float $y, string $texto, float $tamanho = 10, bool $negrito = false, array $cor = [0, 0, 0], ?int $pagina = null): void
    {
        $this->desenhar(sprintf(
            "BT /%s %s Tf %s rg %s %s Td (%s) Tj ET\n",
            $negrito ? 'F2' : 'F1',
            self::num($tamanho),
            self::cor($cor),
            self::num($x),
            self::num($this->altura() - $y),
            self::escapar(self::paraWinAnsi($texto))
        ), $pagina);
    }

    /**
     * Retângulo preenchido.
     *
     * @param float              $x
     * @param float              $y      Topo do retângulo.
     * @param float              $largura
     * @param float              $altura
     * @param array{int,int,int} $cor
     */
    public function retangulo(float $x, float $y, float $largura, float $altura, array $cor): void
    {
        $this->desenhar(sprintf(
            "%s rg %s %s %s %s re f\n",
            self::cor($cor),
            self::num($x),
            self::num($this->altura() - $y - $altura),
            self::num($largura),
            self::num($altura)
        ));
    }

    /**
     * Linha reta.
     *
     * @param float              $x1
     * @param float              $y1
     * @param float              $x2
     * @param float              $y2
     * @param array{int,int,int} $cor
     * @param float              $espessura
     */
    public function linha(float $x1, float $y1, float $x2, float $y2, array $cor, float $espessura = 0.5): void
    {
        $this->desenhar(sprintf(
            "%s RG %s w %s %s m %s %s l S\n",
            self::cor($cor),
            self::num($espessura),
            self::num($x1),
            self::num($this->altura() - $y1),
            self::num($x2),
            self::num($this->altura() - $y2)
        ));
    }

    /**
     * Largura aproximada de um texto, para alinhar e quebrar linhas.
     *
     * @param string $texto
     * @param float  $tamanho
     * @param bool   $negrito
     * @return float
     */
    public function larguraTexto(string $texto, float $tamanho, bool $negrito = false): float
    {
        $soma = 0;
        foreach (str_split(self::paraWinAnsi($texto)) as $caractere) {
            $codigo = ord($caractere);
            $soma += ($codigo >= 32 && $codigo <= 126) ? self::LARGURAS[$codigo - 32] : self::LARGURA_PADRAO;
        }

        return $soma * $tamanho / 1000 * ($negrito ? self::FATOR_NEGRITO : 1);
    }

    /**
     * Quebra o texto em linhas que cabem na largura. Linhas além do limite
     * são cortadas e a última termina com reticências.
     *
     * @param string $texto
     * @param float  $largura
     * @param float  $tamanho
     * @param int    $maxLinhas
     * @param bool   $negrito
     * @return list<string>
     */
    public function quebrar(string $texto, float $largura, float $tamanho, int $maxLinhas = 3, bool $negrito = false): array
    {
        $palavras = preg_split('/\s+/u', trim($texto)) ?: [];
        $linhas = [];
        $atual = '';

        foreach ($palavras as $palavra) {
            $tentativa = $atual === '' ? $palavra : $atual . ' ' . $palavra;
            if ($this->larguraTexto($tentativa, $tamanho, $negrito) <= $largura) {
                $atual = $tentativa;
                continue;
            }
            if ($atual !== '') {
                $linhas[] = $atual;
            }
            $atual = $this->cortar($palavra, $largura, $tamanho, $negrito, false);
        }
        if ($atual !== '') {
            $linhas[] = $atual;
        }

        if (count($linhas) > $maxLinhas) {
            $linhas = array_slice($linhas, 0, $maxLinhas);
            $linhas[$maxLinhas - 1] = $this->cortar($linhas[$maxLinhas - 1] . '…', $largura, $tamanho, $negrito, true);
        }

        return $linhas === [] ? [''] : $linhas;
    }

    /**
     * Encurta um texto até caber na largura.
     *
     * @param string $texto
     * @param float  $largura
     * @param float  $tamanho
     * @param bool   $negrito
     * @param bool   $reticencias Termina com "…" quando corta.
     * @return string
     */
    public function cortar(string $texto, float $largura, float $tamanho, bool $negrito = false, bool $reticencias = true): string
    {
        if ($this->larguraTexto($texto, $tamanho, $negrito) <= $largura) {
            return $texto;
        }
        $sufixo = $reticencias ? '…' : '';
        $caracteres = preg_split('//u', rtrim($texto, '…'), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        while ($caracteres !== [] && $this->larguraTexto(implode('', $caracteres) . $sufixo, $tamanho, $negrito) > $largura) {
            array_pop($caracteres);
        }

        return implode('', $caracteres) . $sufixo;
    }

    /**
     * Monta o arquivo PDF completo.
     *
     * @return string Conteúdo binário do PDF.
     */
    public function gerar(): string
    {
        if ($this->paginas === []) {
            $this->novaPagina();
        }

        // Objetos 1: catálogo, 2: árvore de páginas, 3 e 4: fontes.
        $objetos = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];
        $filhos = [];
        $proximo = 5;
        foreach ($this->paginas as $conteudo) {
            $compactado = gzcompress($conteudo);
            $idConteudo = $proximo++;
            $idPagina = $proximo++;
            $objetos[$idConteudo] = '<< /Length ' . strlen($compactado) . " /Filter /FlateDecode >>\nstream\n" . $compactado . "\nendstream";
            $objetos[$idPagina] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %s %s] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                self::num($this->largura()),
                self::num($this->altura()),
                $idConteudo
            );
            $filhos[] = $idPagina . ' 0 R';
        }
        $objetos[2] = '<< /Type /Pages /Kids [' . implode(' ', $filhos) . '] /Count ' . count($filhos) . ' >>';
        ksort($objetos);

        $saida = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $posicoes = [];
        foreach ($objetos as $id => $objeto) {
            $posicoes[$id] = strlen($saida);
            $saida .= $id . " 0 obj\n" . $objeto . "\nendobj\n";
        }

        $inicioXref = strlen($saida);
        $total = count($objetos) + 1;
        $saida .= "xref\n0 {$total}\n0000000000 65535 f \n";
        for ($id = 1; $id < $total; $id++) {
            $saida .= sprintf("%010d 00000 n \n", $posicoes[$id]);
        }
        $saida .= "trailer\n<< /Size {$total} /Root 1 0 R >>\nstartxref\n{$inicioXref}\n%%EOF\n";

        return $saida;
    }

    /**
     * @param string   $operadores
     * @param int|null $pagina
     */
    private function desenhar(string $operadores, ?int $pagina = null): void
    {
        if ($this->paginas === []) {
            $this->novaPagina();
        }
        $this->paginas[$pagina ?? array_key_last($this->paginas)] .= $operadores;
    }

    /**
     * Converte UTF-8 para a codificação das fontes padrão do PDF (WinAnsi,
     * igual à Windows-1252). Caracteres sem equivalente viram "?".
     *
     * @param string $texto
     * @return string
     */
    private static function paraWinAnsi(string $texto): string
    {
        $convertido = @iconv('UTF-8', 'CP1252//TRANSLIT//IGNORE', $texto);

        return $convertido === false ? preg_replace('/[^\x20-\x7E]/', '?', $texto) ?? '' : $convertido;
    }

    /**
     * Protege os caracteres especiais de uma string PDF e remove quebras.
     *
     * @param string $texto
     * @return string
     */
    private static function escapar(string $texto): string
    {
        $texto = str_replace(["\r", "\n", "\t"], ' ', $texto);

        return strtr($texto, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']);
    }

    /**
     * @param array{int,int,int} $cor
     * @return string
     */
    private static function cor(array $cor): string
    {
        return implode(' ', array_map(static fn (int $c): string => self::num($c / 255), $cor));
    }

    /**
     * Número com no máximo 3 casas, sem notação científica.
     *
     * @param float|int $valor
     * @return string
     */
    private static function num(float|int $valor): string
    {
        $texto = rtrim(rtrim(number_format((float) $valor, 3, '.', ''), '0'), '.');

        return $texto === '-0' || $texto === '' ? '0' : $texto;
    }
}
