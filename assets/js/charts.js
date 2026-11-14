/* Admin dashboard charts — requires Chart.js 4 (CDN, lightweight, documented dependency) */
(function () {
  'use strict';
  if (!window.Chart || !window.CHART_DATA) return;
  const d = window.CHART_DATA;
  const brand = '#7c3aed';

  const growthEl = document.getElementById('growthChart');
  if (growthEl) new Chart(growthEl, {
    type: 'line',
    data: { labels: d.months, datasets: [{ label: 'Students', data: d.growth, borderColor: brand, backgroundColor: 'rgba(124,58,237,.12)', fill: true, tension: .35 }] },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } },
  });

  const planEl = document.getElementById('planChart');
  if (planEl) new Chart(planEl, {
    type: 'doughnut',
    data: { labels: d.planLabels, datasets: [{ data: d.planCounts, backgroundColor: ['#7c3aed', '#a78bfa', '#c4b5fd', '#6d28d9', '#8b5cf6'] }] },
    options: { plugins: { legend: { position: 'bottom' } } },
  });

  const revEl = document.getElementById('revenueChart');
  if (revEl) new Chart(revEl, {
    type: 'bar',
    data: { labels: d.months, datasets: [{ label: 'UGX', data: d.revenue, backgroundColor: brand, borderRadius: 8 }] },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } },
  });

  const finEl = document.getElementById('financeRevenueChart');
  if (finEl) new Chart(finEl, {
    type: 'bar',
    data: { labels: d.financeMonths || d.months, datasets: [{ label: 'UGX', data: d.financeRevenue || d.revenue, backgroundColor: '#6d28d9', borderRadius: 8 }] },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } },
  });

  const catEl = document.getElementById('categoryRevenueChart');
  if (catEl && d.categoryLabels) new Chart(catEl, {
    type: 'doughnut',
    data: { labels: d.categoryLabels, datasets: [{ data: d.categoryTotals, backgroundColor: ['#7c3aed', '#a78bfa', '#c4b5fd', '#6d28d9', '#8b5cf6', '#4c1d95'] }] },
    options: { plugins: { legend: { position: 'bottom' } } },
  });
})();
