<div class="two-col section-gap">
  <section class="panel"><h2>Submissions, last 14 days</h2><?= bars($caseOverview['submissions']) ?></section>
  <section class="panel"><h2>Cases by status</h2><?= bars($caseOverview['statuses']) ?></section>
  <section class="panel">
    <h2>Open cases by level</h2>
    <p class="muted small">Cases sitting at a high level show that lower levels are missing their deadlines.</p>
    <?= bars($caseOverview['levels']) ?>
  </section>
</div>

<section class="section-gap">
  <h2>Which offices are slow?</h2>
  <?php if (!$caseOverview['offices']): ?>
    <p class="muted">No office case data yet.</p>
  <?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Office / department</th><th class="right">Cases</th><th class="right">Escalations</th><th class="right">Critical alerts</th><th class="right">Average first response</th></tr></thead>
      <tbody>
      <?php foreach ($caseOverview['offices'] as $office): ?>
        <tr>
          <td><?= e($office['department']) ?></td>
          <td class="right"><?= (int)$office['cases'] ?></td>
          <td class="right"><?= (int)$office['escalations'] ?></td>
          <td class="right"><?= (int)$office['alerts'] ?></td>
          <td class="right"><?= e(dur($office['avg_first'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>
</section>
