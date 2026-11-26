<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Pdf;
use DateTimeImmutable;

/**
 * Transforma o relatório (RN12) em PDF: cabeçalho da Vigilância Sanitária,
 * gráficos de barras (bairro, tipo de ocorrência, porte e status) e a tabela
 * com os campos escolhidos. Página A4 deitada, para caberem mais colunas.
 */
final class RelatorioPdfService
{
    private const MARGEM = 36;
    private const COR_DESTAQUE = [15, 92, 153];
    private const COR_DESTAQUE_FUNDO = [227, 238, 248];
    private const COR_TEXTO = [29, 27, 24];
    private const COR_SUAVE = [92, 88, 80];
    private const COR_BORDA = [217, 212, 201];
    private const COR_LISTRA = [246, 244, 239];
    private const COR_TRILHO = [239, 236, 229];

    /** Bairros que aparecem no gráfico; o resto vira "Outros bairros". */
    private const MAX_BARRAS = 10;

    private const TAMANHO_TABELA = 7.5;
    private const ALTURA_LINHA_TABELA = 9.5;
    private const MAX_LINHAS_CELULA = 3;

    private Pdf $pdf;
    private float $y = 0;

    /**
     * @param array{cabecalho: array<string, mixed>, colunas: list<array{chave: string, rotulo: string}>, linhas: list<list<string>>, graficos: list<array{titulo: string, itens: list<array{rotulo: string, total: int}>}>} $relatorio
     * @return string Conteúdo do PDF.
     */
    public function gerar(array $relatorio): string
    {
        $this->pdf = new Pdf(Pdf::A4_PAISAGEM);
        $this->pdf->novaPagina();
        $this->y = self::MARGEM;

        $this->cabecalho($relatorio['cabecalho']);
        $this->graficos($relatorio['graficos']);
        $this->tabela($relatorio['colunas'], $relatorio['linhas']);
        $this->rodapes((string) $relatorio['cabecalho']['titulo']);

        return $this->pdf->gerar();
    }

    /**
     * @param array<string, mixed> $cabecalho
     */
    private function cabecalho(array $cabecalho): void
    {
        $largura = $this->pdf->largura() - 2 * self::MARGEM;
        $this->pdf->retangulo(self::MARGEM, $this->y, $largura, 46, self::COR_DESTAQUE);
        $this->pdf->texto(self::MARGEM + 14, $this->y + 19, 'Vigilância Sanitária de Canoinhas', 9, false, [255, 255, 255]);
        $this->pdf->texto(self::MARGEM + 14, $this->y + 36, (string) $cabecalho['titulo'], 15, true, [255, 255, 255]);
        $this->y += 62;

        $filtros = is_array($cabecalho['filtros']) && $cabecalho['filtros'] !== []
            ? implode('   |   ', array_map(static fn ($nome, $valor): string => "{$nome}: {$valor}", array_keys($cabecalho['filtros']), $cabecalho['filtros']))
            : 'Sem filtros: todo o período.';
        foreach ($this->pdf->quebrar('Filtros: ' . $filtros, $largura, 9, 3) as $linha) {
            $this->pdf->texto(self::MARGEM, $this->y, $linha, 9, false, self::COR_TEXTO);
            $this->y += 12;
        }

        $geradoEm = (new DateTimeImmutable((string) $cabecalho['gerado_em']))->format('d/m/Y \à\s H:i');
        $this->pdf->texto(
            self::MARGEM,
            $this->y,
            sprintf('Total de registros: %d.   Gerado em %s por %s.', (int) $cabecalho['total'], $geradoEm, (string) $cabecalho['gerado_por']),
            9,
            true,
            self::COR_TEXTO
        );
        $this->y += 12;
        $this->pdf->texto(self::MARGEM, $this->y, (string) $cabecalho['observacao'], 8, false, self::COR_SUAVE);
        $this->y += 18;
    }

    /**
     * Gráficos em grade de duas colunas.
     *
     * @param list<array{titulo: string, itens: list<array{rotulo: string, total: int}>}> $graficos
     */
    private function graficos(array $graficos): void
    {
        $espaco = 24;
        $larguraColuna = ($this->pdf->largura() - 2 * self::MARGEM - $espaco) / 2;

        foreach (array_chunk($graficos, 2) as $par) {
            $alturas = array_map(fn (array $grafico): float => $this->alturaGrafico($grafico), $par);
            $alturaLinha = max($alturas);
            $this->garantirEspaco($alturaLinha);
            foreach ($par as $indice => $grafico) {
                $this->grafico($grafico, self::MARGEM + $indice * ($larguraColuna + $espaco), $this->y, $larguraColuna);
            }
            $this->y += $alturaLinha + 14;
        }
    }

    /**
     * @param array{titulo: string, itens: list<array{rotulo: string, total: int}>} $grafico
     * @return float
     */
    private function alturaGrafico(array $grafico): float
    {
        return 22 + max(1, min(count($grafico['itens']), self::MAX_BARRAS + 1)) * 15;
    }

    /**
     * Barras horizontais com rótulo, quantidade e percentual.
     *
     * @param array{titulo: string, itens: list<array{rotulo: string, total: int}>} $grafico
     * @param float $x
     * @param float $y
     * @param float $largura
     */
    private function grafico(array $grafico, float $x, float $y, float $largura): void
    {
        $this->pdf->texto($x, $y + 10, $grafico['titulo'], 10, true, self::COR_TEXTO);
        $this->pdf->linha($x, $y + 15, $x + $largura, $y + 15, self::COR_BORDA);
        $y += 22;

        $itens = self::agruparExcedente($grafico['itens']);
        if ($itens === []) {
            $this->pdf->texto($x, $y + 9, 'Sem registros no período.', 8.5, false, self::COR_SUAVE);
            return;
        }

        $soma = array_sum(array_column($itens, 'total'));
        $maior = max(array_column($itens, 'total')) ?: 1;
        $larguraRotulo = $largura * 0.34;
        $larguraValor = 62;
        $larguraBarra = $largura - $larguraRotulo - $larguraValor - 8;

        foreach ($itens as $item) {
            $rotulo = $this->pdf->cortar($item['rotulo'], $larguraRotulo - 6, 8.5);
            $this->pdf->texto($x, $y + 9, $rotulo, 8.5, false, self::COR_TEXTO);
            $inicioBarra = $x + $larguraRotulo;
            $this->pdf->retangulo($inicioBarra, $y + 2, $larguraBarra, 9, self::COR_TRILHO);
            $this->pdf->retangulo($inicioBarra, $y + 2, max(1.5, $larguraBarra * $item['total'] / $maior), 9, self::COR_DESTAQUE);
            $valor = sprintf('%d (%s%%)', $item['total'], number_format($soma ? $item['total'] * 100 / $soma : 0, 1, ',', ''));
            $this->pdf->texto($inicioBarra + $larguraBarra + 6, $y + 9, $valor, 8.5, true, self::COR_TEXTO);
            $y += 15;
        }
    }

    /**
     * Junta o que passar de MAX_BARRAS em um item "Outros".
     *
     * @param list<array{rotulo: string, total: int}> $itens Já em ordem decrescente.
     * @return list<array{rotulo: string, total: int}>
     */
    private static function agruparExcedente(array $itens): array
    {
        if (count($itens) <= self::MAX_BARRAS + 1) {
            return $itens;
        }
        $resto = array_slice($itens, self::MAX_BARRAS);

        return [
            ...array_slice($itens, 0, self::MAX_BARRAS),
            ['rotulo' => 'Outros (' . count($resto) . ')', 'total' => array_sum(array_column($resto, 'total'))],
        ];
    }

    /**
     * Tabela com os campos escolhidos; o cabeçalho se repete a cada página.
     *
     * @param list<array{chave: string, rotulo: string}> $colunas
     * @param list<list<string>>                         $linhas
     */
    private function tabela(array $colunas, array $linhas): void
    {
        $this->garantirEspaco(60);
        $this->pdf->texto(self::MARGEM, $this->y + 10, 'Registros', 11, true, self::COR_TEXTO);
        $this->y += 20;

        $larguras = $this->largurasColunas($colunas, $linhas);
        $this->cabecalhoTabela($colunas, $larguras);

        if ($linhas === []) {
            $this->pdf->texto(self::MARGEM + 4, $this->y + 12, 'Nenhum registro oficial com estes filtros.', 9, false, self::COR_SUAVE);
            $this->y += 18;
            return;
        }

        foreach ($linhas as $numero => $linha) {
            $celulas = [];
            $maxLinhas = 1;
            foreach ($linha as $indice => $valor) {
                $celulas[$indice] = $this->pdf->quebrar($valor, $larguras[$indice] - 6, self::TAMANHO_TABELA, self::MAX_LINHAS_CELULA);
                $maxLinhas = max($maxLinhas, count($celulas[$indice]));
            }
            $altura = $maxLinhas * self::ALTURA_LINHA_TABELA + 5;

            if ($this->garantirEspaco($altura)) {
                $this->cabecalhoTabela($colunas, $larguras);
            }
            if ($numero % 2 === 1) {
                $this->pdf->retangulo(self::MARGEM, $this->y, array_sum($larguras), $altura, self::COR_LISTRA);
            }

            $x = self::MARGEM;
            foreach ($celulas as $indice => $texto) {
                foreach ($texto as $n => $parte) {
                    $this->pdf->texto($x + 3, $this->y + 9 + $n * self::ALTURA_LINHA_TABELA, $parte, self::TAMANHO_TABELA, false, self::COR_TEXTO);
                }
                $x += $larguras[$indice];
            }
            $this->y += $altura;
            $this->pdf->linha(self::MARGEM, $this->y, self::MARGEM + array_sum($larguras), $this->y, self::COR_BORDA, 0.3);
        }
    }

    /**
     * @param list<array{chave: string, rotulo: string}> $colunas
     * @param list<float>                                $larguras
     */
    private function cabecalhoTabela(array $colunas, array $larguras): void
    {
        $alturas = array_map(
            fn (array $coluna, float $largura): int => count($this->pdf->quebrar($coluna['rotulo'], $largura - 6, self::TAMANHO_TABELA, 2, true)),
            $colunas,
            $larguras
        );
        $altura = max($alturas) * self::ALTURA_LINHA_TABELA + 6;
        $this->pdf->retangulo(self::MARGEM, $this->y, array_sum($larguras), $altura, self::COR_DESTAQUE_FUNDO);

        $x = self::MARGEM;
        foreach ($colunas as $indice => $coluna) {
            foreach ($this->pdf->quebrar($coluna['rotulo'], $larguras[$indice] - 6, self::TAMANHO_TABELA, 2, true) as $n => $parte) {
                $this->pdf->texto($x + 3, $this->y + 10 + $n * self::ALTURA_LINHA_TABELA, $parte, self::TAMANHO_TABELA, true, self::COR_DESTAQUE);
            }
            $x += $larguras[$indice];
        }
        $this->y += $altura;
    }

    /**
     * Divide a largura útil conforme o tamanho do conteúdo de cada coluna,
     * com um mínimo para os títulos e um máximo para textos longos.
     *
     * @param list<array{chave: string, rotulo: string}> $colunas
     * @param list<list<string>>                         $linhas
     * @return list<float>
     */
    private function largurasColunas(array $colunas, array $linhas): array
    {
        $disponivel = $this->pdf->largura() - 2 * self::MARGEM;
        $amostra = array_slice($linhas, 0, 200);

        $desejadas = [];
        foreach ($colunas as $indice => $coluna) {
            $maior = $this->pdf->larguraTexto($coluna['rotulo'], self::TAMANHO_TABELA, true) * 0.6;
            foreach ($amostra as $linha) {
                $maior = max($maior, $this->pdf->larguraTexto($linha[$indice] ?? '', self::TAMANHO_TABELA));
            }
            $desejadas[] = min(max($maior + 8, 40), 220);
        }

        $fator = $disponivel / array_sum($desejadas);

        return array_map(static fn (float $largura): float => $largura * $fator, $desejadas);
    }

    /**
     * Pula para uma nova página se a altura não couber.
     *
     * @param float $altura
     * @return bool true quando abriu página nova.
     */
    private function garantirEspaco(float $altura): bool
    {
        if ($this->y + $altura <= $this->pdf->altura() - self::MARGEM - 14) {
            return false;
        }
        $this->pdf->novaPagina();
        $this->y = self::MARGEM;

        return true;
    }

    /**
     * Título e "Página X de Y" no rodapé de todas as páginas.
     *
     * @param string $titulo
     */
    private function rodapes(string $titulo): void
    {
        $total = $this->pdf->totalPaginas();
        $base = $this->pdf->altura() - self::MARGEM + 8;
        for ($pagina = 0; $pagina < $total; $pagina++) {
            $this->pdf->texto(self::MARGEM, $base, $titulo . ' - Vigilância Sanitária de Canoinhas', 7.5, false, self::COR_SUAVE, $pagina);
            $texto = sprintf('Página %d de %d', $pagina + 1, $total);
            $x = $this->pdf->largura() - self::MARGEM - $this->pdf->larguraTexto($texto, 7.5);
            $this->pdf->texto($x, $base, $texto, 7.5, false, self::COR_SUAVE, $pagina);
        }
    }
}
