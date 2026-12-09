/* ---------- Gráficos de barras SVG (sem dependência externa) ----------
   Cada gráfico é um SVG inline com rótulos, eixo, legenda alternativa em texto
   e suporte a navegação por teclado (foco nos elementos <rect> e <a>). ---------- */

const CHART_COLORS = {
  total: "#4D7093",
  ataques: "#a52e31",
  avistamentos: "#4F4F50",
  pequeno: "#4D7093",
  medio: "#7FA3C2",
  grande: "#a52e31",
};

function fmtInt(n) {
  return String(Math.trunc(n));
}

function fmtLabel(value, maxLength = 24) {
  const s = String(value ?? "");
  return s.length > maxLength ? s.slice(0, maxLength - 1) + "…" : s;
}

/** Renderiza um gráfico de barras verticais em SVG dentro do elemento. */
export function barChart(element, {
  width = 560,
  height = 260,
  data = [],        // [{ label, value, color?, note? }]
  title = "",
  yLabel = "Quantidade",
  valueFormat = fmtInt,
  margin = { top: 34, right: 24, bottom: 48, left: 76 },
} = {}) {
  element.innerHTML = "";
  if (!data.length) {
    element.insertAdjacentHTML("beforeend",
      `<p class="empty">Sem dados para exibir.</p>`);
    return;
  }

  const maxValue = Math.max(...data.map((d) => Number(d.value) || 0), 1);
  const plotWidth = width - margin.left - margin.right;
  const plotHeight = height - margin.top - margin.bottom;

  const svg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
  svg.setAttribute("width", width);
  svg.setAttribute("height", height);
  svg.setAttribute("role", "img");
  svg.setAttribute("aria-label", title || "Gráfico de barras");
  svg.style.display = "block";
  svg.style.maxWidth = "100%";
  svg.style.height = "auto";

  const desc = document.createElementNS("http://www.w3.org/2000/svg", "desc");
  desc.textContent = `${title}. Eixo Y: ${yLabel}. Eixo X: categorias. Valores: ${data.map(d => `${d.label}: ${valueFormat(d.value)}`).join(", ")}.`;
  svg.appendChild(desc);

  // Eixo Y e título
  const g = document.createElementNS("http://www.w3.org/2000/svg", "g");
  g.setAttribute("transform", `translate(${margin.left},${margin.top})`);
  svg.appendChild(g);

  // Título do gráfico (texto acima do SVG, fora dele para acessibilidade)
  if (title) {
    const h3 = document.createElement("h3");
    h3.textContent = title;
    h3.style.margin = "0 0 8px";
    h3.style.fontSize = "1rem";
    element.appendChild(h3);
  }

  // Rótulo do eixo Y
  const yAxisLabel = document.createElementNS("http://www.w3.org/2000/svg", "text");
  yAxisLabel.setAttribute("x", -plotHeight / 2);
  yAxisLabel.setAttribute("y", -margin.left + 14);
  yAxisLabel.setAttribute("transform", "rotate(-90)");
  yAxisLabel.setAttribute("text-anchor", "middle");
  yAxisLabel.setAttribute("font-size", "11");
  yAxisLabel.setAttribute("fill", "#646464");
  yAxisLabel.textContent = yLabel;
  g.appendChild(yAxisLabel);

  // Linhas de grade e eixo Y
  const ticks = 5;
  for (let i = 0; i <= ticks; i++) {
    const v = (maxValue / ticks) * i;
    const y = plotHeight - (v / maxValue) * plotHeight;

    const grid = document.createElementNS("http://www.w3.org/2000/svg", "line");
    grid.setAttribute("x1", 0);
    grid.setAttribute("y1", y);
    grid.setAttribute("x2", plotWidth);
    grid.setAttribute("y2", y);
    grid.setAttribute("stroke", "#E5E5E5");
    grid.setAttribute("stroke-width", "1");
    g.appendChild(grid);

    const label = document.createElementNS("http://www.w3.org/2000/svg", "text");
    label.setAttribute("x", -6);
    label.setAttribute("y", y + 4);
    label.setAttribute("text-anchor", "end");
    label.setAttribute("font-size", "10");
    label.setAttribute("fill", "#646464");
    label.textContent = valueFormat(v);
    g.appendChild(label);
  }

  // Barras
  const barWidth = plotWidth / data.length * 0.6;
  const gap = plotWidth / data.length * 0.4;

  data.forEach((d, i) => {
    const value = Number(d.value) || 0;
    const barHeight = (value / maxValue) * plotHeight;
    const x = i * (barWidth + gap);
    const y = plotHeight - barHeight;
    const color = d.color || CHART_COLORS[d.label] || "#4D7093";

    const rect = document.createElementNS("http://www.w3.org/2000/svg", "rect");
    rect.setAttribute("x", x);
    rect.setAttribute("y", y);
    rect.setAttribute("width", barWidth);
    rect.setAttribute("height", barHeight);
    rect.setAttribute("fill", color);
    rect.setAttribute("role", "button");
    rect.setAttribute("tabindex", "0");
    rect.setAttribute("aria-label", `${d.label}: ${valueFormat(value)} ${yLabel}`);
    rect.setAttribute("aria-roledescription", "barra do gráfico");
    rect.style.cursor = "pointer";
    rect.style.outline = "none";
    rect.addEventListener("focus", () => {
      rect.setAttribute("stroke", "#000");
      rect.setAttribute("stroke-width", "2");
    });
    rect.addEventListener("blur", () => {
      rect.removeAttribute("stroke");
    });
    rect.addEventListener("keydown", (e) => {
      if (e.key === "Enter" || e.key === " ") {
        e.preventDefault();
        const ev = new CustomEvent("chart:value", { detail: d, bubbles: true });
        element.dispatchEvent(ev);
      }
    });
    g.appendChild(rect);

    // Valor sobre a barra
    const valText = document.createElementNS("http://www.w3.org/2000/svg", "text");
    valText.setAttribute("x", x + barWidth / 2);
    valText.setAttribute("y", y - 6);
    valText.setAttribute("text-anchor", "middle");
    valText.setAttribute("font-size", "10");
    valText.setAttribute("fill", "#4F4F50");
    valText.textContent = valueFormat(value);
    g.appendChild(valText);

    // Rótulo do eixo X
    const xLabel = document.createElementNS("http://www.w3.org/2000/svg", "text");
    xLabel.setAttribute("x", x + barWidth / 2);
    xLabel.setAttribute("y", plotHeight + 20);
    xLabel.setAttribute("text-anchor", "middle");
    xLabel.setAttribute("font-size", "11");
    xLabel.setAttribute("fill", "#4F4F50");
    xLabel.textContent = fmtLabel(d.label);
    g.appendChild(xLabel);
  });

  element.appendChild(svg);

  // Texto alternativo abaixo do gráfico para leitores de tela
  const summary = document.createElement("p");
  summary.className = "chart-summary";
  summary.style.fontSize = "0.85rem";
  summary.style.color = "#646464";
  summary.style.margin = "6px 0 0";
  summary.textContent = `${title}: ${data.map(d => `${d.label} ${valueFormat(d.value)}`).join(" · ")}.`;
  element.appendChild(summary);

  return svg;
}

/** Limpa o conteúdo de um elemento (útil para re-renderizar). */
export function clearChart(element) {
  element.innerHTML = "";
}

/** Formata um mês (YYYY-MM) para exibição em português. */
export function monthLabel(ym) {
  const [y, m] = ym.split("-").map(Number);
  return new Intl.DateTimeFormat("pt-BR", { month: "short", year: "numeric" }).format(new Date(y, m - 1));
}