/**
 * Hydrates Admin & Coordinator Dashboard Visualizations from embedded JSON payload
 */
document.addEventListener('DOMContentLoaded', () => {
  const payloadEl = document.getElementById('dashboardMetricsPayload');
  if (!payloadEl || !window.DTechCharts) return;

  let data;
  try {
    data = JSON.parse(payloadEl.textContent || '{}');
  } catch {
    return;
  }

  const surveyYear = data.survey_year || '';

  // 1. K-12 Four Exits Doughnut
  DTechCharts.renderDoughnut('chartExitDoughnut', data.exit_distribution || {}, (exitKey) => {
    window.location.href = `${payloadEl.getAttribute('data-tracer-url') || '/coordinator/tracer'}?survey_year=${encodeURIComponent(surveyYear)}&k12_exit=${encodeURIComponent(exitKey)}`;
  });

  // 2. Alumni Population by Batch Year
  const popByBatch = (data.by_batch || []).map((b) => ({
    label: `Batch ${b.batch_year}`,
    subLabel: `JHS: ${b.jhs_count} • SHS: ${b.shs_count}`,
    value: b.total_graduates,
    suffix: '',
    color: 'linear-gradient(90deg, #000098, #2b3be6)',
  }));
  DTechCharts.renderHorizontalBars('chartBatchPopulation', popByBatch, {
    emptyTitle: 'No Alumni Batches Registered Yet',
  });

  // 3. Graduate Outcomes by SHS Strand
  DTechCharts.renderStackedStrandOutcomes('chartStrandOutcomes', data.by_strand || []);

  // 4. Survey Response Rate by Batch
  const rateByBatch = (data.by_batch || []).map((b) => ({
    label: `Batch ${b.batch_year}`,
    subLabel: `${b.respondents} of ${b.total_graduates} responded`,
    value: b.response_rate,
    suffix: '%',
    color: b.response_rate >= 70 ? '#0d8a52' : '#d4ad00',
  }));
  DTechCharts.renderHorizontalBars('chartBatchResponseRate', rateByBatch, {
    maxValue: 100,
    suffix: '%',
    emptyTitle: 'No Batch Participation Data',
  });

  // 5. Survey Response Rate by Strand
  const rateByStrand = (data.by_strand || [])
    .filter((s) => Number(s.total_graduates || 0) > 0)
    .map((s) => ({
      label: s.strand_code,
      subLabel: `${s.respondents} of ${s.total_graduates} responded`,
      value: s.response_rate,
      suffix: '%',
      color: '#000098',
    }));
  DTechCharts.renderHorizontalBars('chartStrandResponseRate', rateByStrand, {
    maxValue: 100,
    suffix: '%',
    emptyTitle: 'No SHS Strand Participation Data',
  });

  // 6. Strand Alignment Comparison
  const alignByStrand = (data.by_strand || [])
    .filter((s) => Number(s.determined_count || 0) > 0)
    .map((s) => ({
      label: s.strand_code,
      subLabel: `${s.aligned_count} aligned / ${s.determined_count} determined`,
      value: s.alignment_rate,
      suffix: '%',
      color: 'linear-gradient(90deg, #0d8a52, #34d399)',
    }));
  DTechCharts.renderHorizontalBars('chartStrandAlignment', alignByStrand, {
    maxValue: 100,
    suffix: '%',
    emptyTitle: 'No Determined Strand Alignment Data Yet',
  });

  // 7. Annual Graduate Outcome Trends
  DTechCharts.renderAnnualTrends('chartAnnualTrends', data.annual_trends || []);
});
