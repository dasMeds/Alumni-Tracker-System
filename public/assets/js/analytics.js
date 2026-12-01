/**
 * DTech Interactive SVG & Canvas Chart Engine (Zero External Dependencies)
 * Renders K-12 Exit Doughnuts, Grouped Batch/Strand Bars, Alignment Bars & Annual Trends.
 */
window.DTechCharts = (() => {
  const PALETTE = {
    Higher_Education: '#000098',
    Employment: '#0d8a52',
    Entrepreneurship: '#d4ad00',
    Middle_Level_Skills: '#2563eb',
    Unemployed: '#c53030',
  };

  const LABELS = {
    Higher_Education: 'Higher Education',
    Employment: 'Employment',
    Entrepreneurship: 'Entrepreneurship',
    Middle_Level_Skills: 'Middle-Level Skills / TESDA',
    Unemployed: 'Unemployed',
  };

  const escapeHtml = (str) => {
    const div = document.createElement('div');
    div.textContent = String(str ?? '');
    return div.innerHTML;
  };

  /**
   * Renders an interactive SVG Doughnut + Legend with optional drill-down callback
   */
  const renderDoughnut = (containerId, exitDistribution, onSliceClick) => {
    const el = document.getElementById(containerId);
    if (!el) return;

    const entries = Object.entries(exitDistribution || {});
    const total = entries.reduce((acc, [, v]) => acc + Number(v || 0), 0);

    if (total === 0) {
      el.innerHTML = '<div class="empty-state"><h3>No Tracer Responses Yet</h3><p>Submit or filter tracer responses to visualize K–12 Four Exits distribution.</p></div>';
      return;
    }

    const radius = 64;
    const circumference = 2 * Math.PI * radius;
    let offset = 0;

    let circlesSvg = '';
    let legendHtml = '';

    entries.forEach(([key, rawVal]) => {
      const val = Number(rawVal || 0);
      const pct = ((val / total) * 100).toFixed(1);
      const len = (val / total) * circumference;
      const color = PALETTE[key] || '#64748b';
      const label = LABELS[key] || key;

      if (val > 0) {
        circlesSvg += `<circle cx="90" cy="90" r="${radius}" fill="transparent"
          stroke="${color}" stroke-width="26"
          stroke-dasharray="${len} ${circumference - len}"
          stroke-dashoffset="${-offset}"
          data-exit-key="${escapeHtml(key)}"
          style="cursor:pointer;transition:opacity 0.15s;"
        ><title>${escapeHtml(label)}: ${val} (${pct}%)</title></circle>`;
        offset += len;
      }

      legendHtml += `<div class="d-flex justify-between align-center small mb-1" data-exit-key="${escapeHtml(key)}" style="cursor:pointer;padding:0.28rem 0.45rem;border-radius:6px;">
        <span class="d-flex align-center gap-1">
          <span style="width:11px;height:11px;border-radius:3px;background:${color};display:inline-block;"></span>
          <strong>${escapeHtml(label)}</strong>
        </span>
        <span><strong>${val}</strong> <span class="text-muted">(${pct}%)</span></span>
      </div>`;
    });

    el.innerHTML = `
      <div class="d-flex align-center gap-3 flex-wrap" style="justify-content:center;">
        <svg width="180" height="180" viewBox="0 0 180 180" role="img" aria-label="K-12 Four Exits Doughnut Chart">
          <g transform="rotate(-90 90 90)">
            <circle cx="90" cy="90" r="${radius}" fill="transparent" stroke="#eef1f8" stroke-width="26"></circle>
            ${circlesSvg}
          </g>
          <text x="90" y="86" text-anchor="middle" font-size="22" font-weight="800" fill="#141b2d">${total}</text>
          <text x="90" y="105" text-anchor="middle" font-size="11" fill="#6b768c">Respondents</text>
        </svg>
        <div style="flex:1;min-width:210px;">${legendHtml}</div>
      </div>
    `;

    if (typeof onSliceClick === 'function') {
      el.querySelectorAll('[data-exit-key]').forEach((node) => {
        node.addEventListener('click', () => onSliceClick(node.getAttribute('data-exit-key')));
      });
    }
  };

  /**
   * Renders horizontal SVG/CSS bar rows (e.g. Response Rate by Batch/Strand or Alignment Comparison)
   */
  const renderHorizontalBars = (containerId, items, options = {}) => {
    const el = document.getElementById(containerId);
    if (!el) return;

    if (!items || items.length === 0) {
      el.innerHTML = `<div class="empty-state"><h3>${escapeHtml(options.emptyTitle || 'No Data Available')}</h3></div>`;
      return;
    }

    const maxVal = options.maxValue || Math.max(1, ...items.map((i) => Number(i.value || 0)));
    const suffix = options.suffix || '';
    const barColor = options.color || 'linear-gradient(90deg, #000098, #2563eb)';

    const rowsHtml = items.map((item) => {
      const v = Number(item.value || 0);
      const widthPct = Math.min(100, Math.max(0, (v / maxVal) * 100)).toFixed(1);
      const sub = item.subLabel ? `<div class="text-muted" style="font-size:0.74rem;">${escapeHtml(item.subLabel)}</div>` : '';
      return `
        <div class="svg-bar-row" ${item.filterAttr ? `data-drill="${escapeHtml(item.filterAttr)}" style="cursor:pointer;"` : ''}>
          <div>
            <strong>${escapeHtml(item.label)}</strong>
            ${sub}
          </div>
          <div class="svg-bar-track" title="${escapeHtml(item.label)}: ${v}${suffix}">
            <div class="svg-bar-fill" style="width:${widthPct}%;background:${item.color || barColor};"></div>
          </div>
          <div class="svg-bar-count">${v}${escapeHtml(suffix)}</div>
        </div>
      `;
    }).join('');

    el.innerHTML = `<div class="svg-bar-list">${rowsHtml}</div>`;
  };

  /**
   * Renders Stacked Bar Chart of Outcomes per SHS Strand or Population per Batch
   */
  const renderStackedStrandOutcomes = (containerId, strandRows) => {
    const el = document.getElementById(containerId);
    if (!el) return;

    const active = (strandRows || []).filter((r) => Number(r.total_graduates || 0) > 0 || Number(r.respondents || 0) > 0);
    if (active.length === 0) {
      el.innerHTML = '<div class="empty-state"><h3>No SHS Graduate Records Yet</h3><p>Import or register SHS graduates to compare outcomes across strands.</p></div>';
      return;
    }

    const maxResp = Math.max(1, ...active.map((r) => Number(r.respondents || 0)));
    const keys = Object.keys(PALETTE);

    const html = active.map((r) => {
      const resp = Number(r.respondents || 0);
      const segments = keys.map((k) => {
        const cnt = Number(r[k] || 0);
        if (cnt <= 0) return '';
        const pct = ((cnt / maxResp) * 100).toFixed(2);
        return `<div style="width:${pct}%;background:${PALETTE[k]};height:100%;" title="${escapeHtml(r.strand_code)} — ${escapeHtml(LABELS[k])}: ${cnt}"></div>`;
      }).join('');

      return `
        <div class="svg-bar-row">
          <div>
            <strong>${escapeHtml(r.strand_code)}</strong>
            <div class="text-muted" style="font-size:0.73rem;">${resp} / ${Number(r.total_graduates)} traced</div>
          </div>
          <div class="svg-bar-track" style="display:flex;">
            ${segments}
          </div>
          <div class="svg-bar-count">${Number(r.alignment_rate).toFixed(0)}% aligned</div>
        </div>
      `;
    }).join('');

    el.innerHTML = `<div class="svg-bar-list">${html}</div>`;
  };

  /**
   * Renders SVG Grouped / Multi-Year Trend Chart
   */
  const renderAnnualTrends = (containerId, trendRows) => {
    const el = document.getElementById(containerId);
    if (!el) return;

    if (!trendRows || trendRows.length === 0) {
      el.innerHTML = '<div class="empty-state"><h3>No Annual Trend Data</h3><p>Multi-year graduate outcome comparisons appear once tracer surveys are recorded.</p></div>';
      return;
    }

    const keys = Object.keys(PALETTE);
    const maxYearTotal = Math.max(
      1,
      ...trendRows.map((r) => keys.reduce((s, k) => s + Number(r[k] || 0), 0))
    );

    const html = trendRows.map((r) => {
      const total = keys.reduce((s, k) => s + Number(r[k] || 0), 0);
      const segments = keys.map((k) => {
        const c = Number(r[k] || 0);
        if (c <= 0) return '';
        const w = ((c / maxYearTotal) * 100).toFixed(2);
        return `<div style="width:${w}%;background:${PALETTE[k]};height:100%;" title="SY ${r.survey_year} — ${LABELS[k]}: ${c}"></div>`;
      }).join('');

      return `
        <div class="svg-bar-row">
          <div><strong>Survey ${escapeHtml(r.survey_year)}</strong></div>
          <div class="svg-bar-track" style="display:flex;">${segments}</div>
          <div class="svg-bar-count">${total} total</div>
        </div>
      `;
    }).join('');

    el.innerHTML = `<div class="svg-bar-list">${html}</div>`;
  };

  return {
    PALETTE,
    LABELS,
    renderDoughnut,
    renderHorizontalBars,
    renderStackedStrandOutcomes,
    renderAnnualTrends,
  };
})();
